<?php

require_once __DIR__ . '/../../modelo/9box/ResultadoEvaluacion.php';
require_once __DIR__ . '/../../modelo/9box/PeriodoConfiguracion.php';
require_once __DIR__ . '/../../modelo/9box/ParametroSistema.php';
require_once __DIR__ . '/../../modelo/9box/Competencia.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/NineBoxNegocio.php';

/**
 * Resultado de la evaluacion de cada colaborador en un periodo: valores de los ejes del 9Box segun la
 * composicion configurada del periodo (Configuración por período > Composición de los ejes).
 *
 * Cada componente aporta un porcentaje de cumplimiento (0 a 100):
 *   OBJETIVOS              administrativos: puntaje de sus objetivos / OBJETIVOS_PUNTAJE_MAXIMO;
 *                          operarios (categoria Configuraciones::KOPERATIVO): respuestas de la evaluacion de objetivos operativos (0 a 4)
 *   FUNCIONES              porcentaje de la evaluacion de funciones (completo cuando esta finalizada)
 *   COMPETENCIAS_JEFE      respuestas del jefe en la evaluacion de competencias, sobre el maximo de la escala del
 *                          periodo (niveles del mantenedor de competencias; los periodos cerrados, la fijada al cerrarse)
 *   COMPETENCIAS_ASIGNADO  respuestas del evaluador asignado en la misma evaluacion (los operarios pueden no
 *                          tenerlo: si falta cuenta 0, como siempre, pero no deja su resultado pendiente)
 * Operarios en un periodo con la regla COMPETENCIAS_OPERARIOS deshabilitada (Configuración por período > Reglas): no
 * se les evalua competencias; esos componentes no aplican (NO_APLICA), el potencial queda sin valor sin dejar el
 * resultado pendiente y no se ubican en la matriz (en_matriz = false, sin_competencias = true).
 *
 * Valor del eje = promedio ponderado de sus componentes x maximo del eje / 100.
 * Si a un componente le falta su evaluacion: obligatorio -> cuenta 0 y el resultado queda pendiente;
 * opcional -> su peso se reparte entre los demas componentes del eje.
 * Es la unica implementacion del calculo: reportes, graficos, Excel y conteo de la matriz la usan.
 */
class ResultadoEvaluacionNegocio extends ModeloNegocioBase
{
    const ESCALA_OBJETIVOS_OPERATIVOS = 4;
    const OBJETIVOS_PUNTAJE_MAXIMO = 80;
    /** Regla del periodo: evaluacion de competencias de los operarios (categoria Configuraciones::KOPERATIVO). */
    const REGLA_COMPETENCIAS_OPERARIOS = 'COMPETENCIAS_OPERARIOS';

    /** Composicion y resultados ya calculados por periodo (un reporte los usa en cada fila). */
    private static $composiciones = [];
    private static $resultados = [];
    /** Escala de competencias por periodo. */
    private static $escalas = [];
    /** Reglas del periodo: periodo => codigo => activo. */
    private static $reglas = [];
    /** Empresa, area y sub area de cada colaborador del periodo: periodo => usuario_id => [...] */
    private static $estructuras = [];

    /**
     * @return ResultadoEvaluacionNegocio
     */
    static function create()
    {
        return parent::create();
    }

    /* Composicion del periodo -------------------------------------------------------------------- */

    /**
     * Ejes del periodo con sus componentes de peso mayor a 0.
     *
     * @return array ['X' => ['nombre', 'maximo', 'componentes' => [['codigo', 'nombre', 'peso', 'obligatorio'], ...]], 'Y' => ...]
     */
    public function obtenerComposicion($periodoId = null)
    {
        $periodoId = NineBoxNegocio::create()->resolverPeriodo($periodoId);
        if (!isset(self::$composiciones[$periodoId])) {
            $ejes = [];
            foreach (NineBoxNegocio::create()->obtenerConfiguracion($periodoId)['ejes'] as $codigo => $eje) {
                $ejes[$codigo] = ['nombre' => $eje['nombre'], 'maximo' => (float) $eje['maximo'], 'componentes' => []];
            }
            foreach ((array) PeriodoConfiguracion::create()->obtenerComponentes($periodoId) as $componente) {
                if ((float) $componente['peso'] > 0 && isset($ejes[$componente['eje']])) {
                    $ejes[$componente['eje']]['componentes'][] = [
                        'codigo' => $componente['codigo'],
                        'nombre' => $componente['nombre'],
                        'peso' => (float) $componente['peso'],
                        'obligatorio' => (int) $componente['obligatorio'] === 1,
                    ];
                }
            }
            self::$composiciones[$periodoId] = $ejes;
        }
        return self::$composiciones[$periodoId];
    }

    /** Escala con que se califican las competencias del periodo: [valor, nombre, descripcion, color, origen]. */
    public function escalaCompetencias($periodoId = null)
    {
        $periodoId = NineBoxNegocio::create()->resolverPeriodo($periodoId);
        if (!isset(self::$escalas[$periodoId])) {
            self::$escalas[$periodoId] = (array) Competencia::create()->listarEscalaPeriodo($periodoId);
        }
        return self::$escalas[$periodoId];
    }

    /** Mayor valor de la escala de competencias del periodo (null si no tiene niveles). */
    public function maximoEscalaCompetencias($periodoId = null)
    {
        $valores = array_map('intval', array_column($this->escalaCompetencias($periodoId), 'valor'));
        return empty($valores) ? null : max($valores);
    }

    /** Peso (%) del componente en el periodo; 0 si no participa. */
    public function pesoComponente($periodoId, $codigo)
    {
        foreach ($this->obtenerComposicion($periodoId) as $eje) {
            foreach ($eje['componentes'] as $componente) {
                if ($componente['codigo'] === $codigo) {
                    return $componente['peso'];
                }
            }
        }
        return 0.0;
    }

    /** Texto de la composicion de un eje, p. ej. "Funciones del puesto 100%". */
    public function describirEje($periodoId, $eje)
    {
        $composicion = $this->obtenerComposicion($periodoId);
        if (!isset($composicion[$eje])) {
            return '';
        }
        return implode(' + ', array_map(function ($componente) {
            return $componente['nombre'] . ' ' . $this->numero($componente['peso']) . '%';
        }, $composicion[$eje]['componentes']));
    }

    /**
     * Encabezado del eje en los reportes: nombres de sus componentes sin el detalle entre parentesis,
     * p. ej. "Funciones del puesto", "Objetivos + Funciones del puesto" o "Competencias".
     */
    public function tituloEje($periodoId, $eje)
    {
        $composicion = $this->obtenerComposicion($periodoId);
        if (!isset($composicion[$eje])) {
            return '';
        }
        $nombres = [];
        foreach ($composicion[$eje]['componentes'] as $componente) {
            $nombres[trim(preg_replace('/\s*\(.*\)\s*$/u', '', $componente['nombre']))] = true;
        }
        return empty($nombres) ? $composicion[$eje]['nombre'] : implode(' + ', array_keys($nombres));
    }

    /**
     * Agrega a cada periodo (filas con periodo_id o id) los encabezados, la composicion y el maximo de sus ejes,
     * para que los reportes muestren lo que evalua el periodo elegido (objetivos, funciones...).
     */
    public function completarPeriodos($periodos)
    {
        $periodos = (array) $periodos;
        foreach ($periodos as $i => $periodo) {
            $periodoId = isset($periodo['periodo_id']) ? $periodo['periodo_id'] : (isset($periodo['id']) ? $periodo['id'] : null);
            if (empty($periodoId)) {
                continue;
            }
            $composicion = $this->obtenerComposicion($periodoId);
            $periodos[$i] = array_merge($periodo, [
                'titulo_desempenio' => $this->tituloEje($periodoId, 'X'),
                'titulo_potencial' => $this->tituloEje($periodoId, 'Y'),
                'composicion_desempenio' => $this->describirEje($periodoId, 'X'),
                'composicion_potencial' => $this->describirEje($periodoId, 'Y'),
                'componentes_desempenio' => $this->pesosEje($composicion, 'X'),
                'componentes_potencial' => $this->pesosEje($composicion, 'Y'),
                'maximo_desempenio' => isset($composicion['X']) ? $composicion['X']['maximo'] : null,
                'maximo_potencial' => isset($composicion['Y']) ? $composicion['Y']['maximo'] : null,
                'usa_objetivos' => $this->pesoComponente($periodoId, 'OBJETIVOS') > 0,
                'usa_funciones' => $this->pesoComponente($periodoId, 'FUNCIONES') > 0,
                'escala_competencias' => $this->escalaCompetencias($periodoId),
            ]);
        }
        return $periodos;
    }

    /* Resultados -------------------------------------------------------------------------------------- */

    /**
     * Resultado de todos los colaboradores evaluados en el periodo, indexado por usuario_id.
     *
     * @return array usuario_id => resultado (ver calcular)
     */
    public function obtenerResultados($periodoId = null)
    {
        $periodoId = NineBoxNegocio::create()->resolverPeriodo($periodoId);
        if (!isset(self::$resultados[$periodoId])) {
            $composicion = $this->obtenerComposicion($periodoId);
            $puntajeObjetivos = $this->puntajeMaximoObjetivos();
            $escalaCompetencias = $this->maximoEscalaCompetencias($periodoId);
            $resultados = [];
            $estructuras = [];
            foreach ((array) ResultadoEvaluacion::create()->obtenerXPeriodo($periodoId) as $fila) {
                $resultados[(int) $fila['usuario_id']] = $this->calcular($fila, $composicion, $puntajeObjetivos, $escalaCompetencias, $periodoId);
                $estructuras[(int) $fila['usuario_id']] = [
                    'empresa' => isset($fila['empresa_id']) ? (int) $fila['empresa_id'] : null,
                    'area' => isset($fila['area_id']) ? (int) $fila['area_id'] : null,
                    'sub_area' => isset($fila['sub_area_id']) ? (int) $fila['sub_area_id'] : null,
                ];
            }
            self::$resultados[$periodoId] = $resultados;
            self::$estructuras[$periodoId] = $estructuras;
        }
        return self::$resultados[$periodoId];
    }

    /**
     * Avance de la evaluacion por estructura organizacional: participantes del periodo y evaluados (resultado
     * completo segun la composicion del periodo) por empresa, area y sub area del colaborador.
     *
     * @return array ['empresa' => [id => ['participantes' => n, 'evaluados' => n]], 'area' => [...], 'sub_area' => [...]]
     */
    public function avancePorEstructura($periodoId = null)
    {
        $periodoId = NineBoxNegocio::create()->resolverPeriodo($periodoId);
        $resultados = $this->obtenerResultados($periodoId);
        $avance = ['empresa' => [], 'area' => [], 'sub_area' => []];
        foreach (self::$estructuras[$periodoId] as $usuarioId => $estructura) {
            foreach ($estructura as $nivel => $id) {
                if ($id === null) {
                    continue;
                }
                if (!isset($avance[$nivel][$id])) {
                    $avance[$nivel][$id] = ['participantes' => 0, 'evaluados' => 0];
                }
                $avance[$nivel][$id]['participantes']++;
                $avance[$nivel][$id]['evaluados'] += $resultados[$usuarioId]['resultado_completo'] ? 1 : 0;
            }
        }
        return $avance;
    }

    /**
     * Resultado de un colaborador de la categoria que aun no tiene ninguna evaluacion en el periodo: sirve para saber
     * que evaluaciones se le exigen (componentes_estado y componentes_pendientes) con las mismas reglas del calculo,
     * p. ej. al operario no se le exige el evaluador asignado.
     */
    public function resultadoSinEvaluaciones($categoriaId, $periodoId = null)
    {
        $periodoId = NineBoxNegocio::create()->resolverPeriodo($periodoId);
        $fila = ['categoria_id' => $categoriaId];
        foreach (['objetivo_puntaje', 'operativo_suma', 'operativo_preguntas', 'funcion_porcentaje', 'funcion_estado',
                     'competencia_suma_jefe', 'competencia_suma_asignado', 'competencia_preguntas', 'usuario_asignado_id'] as $campo) {
            $fila[$campo] = null;
        }
        return $this->calcular($fila, $this->obtenerComposicion($periodoId), $this->puntajeMaximoObjetivos(),
            $this->maximoEscalaCompetencias($periodoId), $periodoId);
    }

    /** Resultado de un colaborador en el periodo, o null si no fue evaluado. */
    public function obtenerResultado($usuarioId, $periodoId = null)
    {
        $resultados = $this->obtenerResultados($periodoId);
        return isset($resultados[(int) $usuarioId]) ? $resultados[(int) $usuarioId] : null;
    }

    /**
     * Agrega a cada fila de un reporte el resultado de su colaborador. Las filas traen usuario_id o, en los
     * reportes por estructura, el id de una evaluacion asignada (evaluacion_asignada_id / evaluacion_potencial_id).
     *
     * @return array filas con los campos de resultado (ver calcular) y usuario_id
     */
    public function completarFilas($filas, $periodoId = null)
    {
        $filas = (array) $filas;
        if (empty($filas)) {
            return $filas;
        }
        $resultados = $this->obtenerResultados($periodoId);
        $usuarios = $this->usuariosDeEvaluaciones($filas);
        $vacio = $this->resultadoVacio($this->obtenerComposicion($periodoId));

        foreach ($filas as $i => $fila) {
            $usuarioId = $this->usuarioDeFila($fila, $usuarios);
            $resultado = $usuarioId !== null && isset($resultados[$usuarioId]) ? $resultados[$usuarioId] : $vacio;
            $filas[$i] = array_merge($fila, $resultado, ['usuario_id' => $usuarioId]);
        }
        return $filas;
    }

    /**
     * Calcula los ejes de un colaborador.
     *
     * @param array $fila fila de sp_resultado_evaluacion_periodo
     * @param int $escalaCompetencias maximo de la escala de competencias del periodo (maximoEscalaCompetencias); sin
     *                                indicar, la del periodo de la fila o la del periodo actual
     * @param int|null $periodoId periodo de la fila (reglas del periodo); sin indicar, el de la fila o el abierto
     * @return array valor_desempenio y valor_potencial (null si no hay ninguna evaluacion del eje),
     *               en_matriz (false: sin potencial no se ubica en la matriz) y sin_competencias (operario al que no se
     *               le evalua competencias en el periodo),
     *               desempenio_completo, potencial_completo, resultado_completo, componentes_pendientes (nombres),
     *               componentes_estado (codigo => COMPLETA, EN_PROCESO, PENDIENTE o NO_APLICA), maximo_desempenio, maximo_potencial,
     *               porcentaje_<componente> y valor_<componente> (aporte al eje) de cada componente, y los ids y
     *               estados de las evaluaciones (objetivo_id, operativo_id, competencia_id, funcion_evaluacion_id...)
     */
    public function calcular(array $fila, array $composicion, $puntajeObjetivos = self::OBJETIVOS_PUNTAJE_MAXIMO, $escalaCompetencias = null, $periodoId = null)
    {
        if ($periodoId === null && isset($fila['periodo_id'])) {
            $periodoId = $fila['periodo_id'];
        }
        if ($escalaCompetencias === null) {
            $escalaCompetencias = $this->maximoEscalaCompetencias($periodoId);
        }
        $evaluaCompetencias = $this->evaluaCompetencias($fila['categoria_id'], $periodoId);
        $porcentajes = $this->porcentajesComponentes($fila, $puntajeObjetivos, $escalaCompetencias, $evaluaCompetencias);
        $resultado = $this->resultadoVacio($composicion);
        $resultado['en_matriz'] = $evaluaCompetencias;
        $resultado['sin_competencias'] = !$evaluaCompetencias;
        foreach (['X' => 'desempenio', 'Y' => 'potencial'] as $eje => $nombre) {
            if (!isset($composicion[$eje])) {
                continue;
            }
            $calculo = $this->calcularEje($composicion[$eje], $porcentajes);
            $resultado['valor_' . $nombre] = $calculo['valor'];
            $resultado[$nombre . '_completo'] = $calculo['completo'];
            foreach ($calculo['aportes'] as $codigo => $aporte) {
                $resultado['valor_' . strtolower($codigo)] = $aporte;
            }
        }
        foreach ($porcentajes as $codigo => $porcentaje) {
            $resultado['porcentaje_' . strtolower($codigo)] = $porcentaje['valor'] === null ? null : round($porcentaje['valor'], 2);
        }
        $resultado['resultado_completo'] = $resultado['desempenio_completo'] && $resultado['potencial_completo'];
        $resultado['componentes_pendientes'] = $this->pendientes($composicion, $porcentajes);
        $resultado['componentes_estado'] = $this->estadosComponentes($composicion, $porcentajes, $fila);

        foreach (['categoria_id', 'objetivo_id', 'objetivo_estado', 'objetivo_estado_descripcion', 'operativo_id', 'competencia_id',
                     'usuario_asignado_id', 'funcion_evaluacion_id', 'funcion_estado', 'funcion_calibracion_estado'] as $campo) {
            $resultado[$campo] = isset($fila[$campo]) ? $fila[$campo] : null;
        }
        return $resultado;
    }

    /* Secuencia del proceso -------------------------------------------------------------------------------- */

    /** Si la regla del periodo (Configuración por período > Reglas, catalogo regla_periodo) esta activa. */
    public function reglaActiva($periodoId, $codigo)
    {
        $periodoId = NineBoxNegocio::create()->resolverPeriodo($periodoId);
        if (!isset(self::$reglas[$periodoId])) {
            self::$reglas[$periodoId] = [];
            foreach ((array) PeriodoConfiguracion::create()->obtenerReglas($periodoId) as $regla) {
                self::$reglas[$periodoId][$regla['codigo']] = (int) $regla['activo'] === 1;
            }
        }
        return !empty(self::$reglas[$periodoId][$codigo]);
    }

    /**
     * Si a un colaborador de la categoria se le evalua competencias en el periodo: a todos, salvo a los operarios cuando
     * la regla COMPETENCIAS_OPERARIOS del periodo esta deshabilitada (sin la regla en el catalogo se evalua, como antes).
     */
    public function evaluaCompetencias($categoriaId, $periodoId = null)
    {
        if ((int) $categoriaId !== Configuraciones::KOPERATIVO) {
            return true;
        }
        $periodoId = NineBoxNegocio::create()->resolverPeriodo($periodoId);
        $this->reglaActiva($periodoId, self::REGLA_COMPETENCIAS_OPERARIOS);
        return !isset(self::$reglas[$periodoId][self::REGLA_COMPETENCIAS_OPERARIOS]) || self::$reglas[$periodoId][self::REGLA_COMPETENCIAS_OPERARIOS];
    }

    /**
     * Componentes obligatorios de la composicion del periodo que le faltan al colaborador para tener su resultado
     * completo (nombres, p. ej. ["Funciones del puesto", "Competencias (evaluador asignado)"]). Vacio = completo.
     */
    public function componentesPendientes($usuarioId, $periodoId = null)
    {
        $resultado = ObjectUtil::isEmpty($usuarioId) ? null : $this->obtenerResultado($usuarioId, $periodoId);
        if ($resultado !== null) {
            return $resultado['componentes_pendientes'];
        }
        return $this->pendientes($this->obtenerComposicion($periodoId), []);
    }

    /* Apoyo ----------------------------------------------------------------------------------------------- */

    /**
     * Estado de cada componente de la composicion (codigo => estado): COMPLETA, EN_PROCESO (con avance pero sin
     * terminar, p. ej. funciones calificadas sin finalizar), PENDIENTE (sin evaluacion o sin respuestas) o NO_APLICA
     * (no se le exige: el evaluador asignado de un operario que no tiene evaluador asignado).
     * Un operario con evaluador asignado que aun no responde queda PENDIENTE en esa evaluacion, aunque su resultado
     * no lo espere (el resultado del operario no depende del evaluador asignado).
     */
    private function estadosComponentes(array $composicion, array $porcentajes, array $fila)
    {
        $estados = [];
        foreach ($composicion as $eje) {
            foreach ($eje['componentes'] as $componente) {
                $p = isset($porcentajes[$componente['codigo']]) ? $porcentajes[$componente['codigo']] : ['valor' => null, 'completo' => false];
                if (!empty($p['no_aplica'])) {
                    $estados[$componente['codigo']] = 'NO_APLICA';
                } elseif ($p['valor'] !== null) {
                    $estados[$componente['codigo']] = $p['completo'] ? 'COMPLETA' : 'EN_PROCESO';
                } elseif ($p['completo']) {
                    $estados[$componente['codigo']] = empty($fila['usuario_asignado_id']) ? 'NO_APLICA' : 'PENDIENTE';
                } else {
                    $estados[$componente['codigo']] = 'PENDIENTE';
                }
            }
        }
        return $estados;
    }

    /** Nombres de los componentes obligatorios de la composicion sin evaluacion completa. */
    private function pendientes(array $composicion, array $porcentajes)
    {
        $pendientes = [];
        foreach ($composicion as $eje) {
            foreach ($eje['componentes'] as $componente) {
                if ($componente['obligatorio'] && (!isset($porcentajes[$componente['codigo']]) || !$porcentajes[$componente['codigo']]['completo'])) {
                    $pendientes[] = $componente['nombre'];
                }
            }
        }
        return $pendientes;
    }

    /**
     * Porcentaje (0-100, null si no hay evaluacion) y si esta completo, por componente. Sin evaluacion de competencias
     * en el periodo ($evaluaCompetencias = false) sus componentes no aplican: sin valor, completos y con no_aplica.
     */
    private function porcentajesComponentes(array $fila, $puntajeObjetivos, $escalaCompetencias, $evaluaCompetencias = true)
    {
        $noAplica = ['valor' => null, 'completo' => true, 'no_aplica' => true];
        $operario = (int) $fila['categoria_id'] === Configuraciones::KOPERATIVO;
        if ($operario) {
            $objetivos = $this->porcentajeRespuestas($fila['operativo_suma'], $fila['operativo_preguntas'], self::ESCALA_OBJETIVOS_OPERATIVOS);
        } else {
            $objetivos = $fila['objetivo_puntaje'] === null || $puntajeObjetivos <= 0 ? null : $fila['objetivo_puntaje'] * 100 / $puntajeObjetivos;
        }
        $funciones = $fila['funcion_porcentaje'] === null ? null : (float) $fila['funcion_porcentaje'];

        return [
            'OBJETIVOS' => ['valor' => $objetivos, 'completo' => $objetivos !== null],
            'FUNCIONES' => ['valor' => $funciones, 'completo' => $fila['funcion_estado'] === 'FINALIZADA'],
            'COMPETENCIAS_JEFE' => $evaluaCompetencias
                ? $this->componenteRespuestas($fila['competencia_suma_jefe'], $fila['competencia_preguntas'], $escalaCompetencias) : $noAplica,
            'COMPETENCIAS_ASIGNADO' => $evaluaCompetencias
                ? $this->componenteRespuestas($fila['competencia_suma_asignado'], $fila['competencia_preguntas'], $escalaCompetencias, $operario) : $noAplica,
        ];
    }

    /** $completoSinRespuestas: el componente no deja pendiente el resultado aunque falten sus respuestas. */
    private function componenteRespuestas($suma, $preguntas, $escala, $completoSinRespuestas = false)
    {
        $valor = $this->porcentajeRespuestas($suma, $preguntas, $escala);
        return ['valor' => $valor, 'completo' => $valor !== null || $completoSinRespuestas];
    }

    private function porcentajeRespuestas($suma, $preguntas, $escala)
    {
        return $suma === null || (int) $preguntas <= 0 || (int) $escala <= 0 ? null : $suma * 100 / ($preguntas * $escala);
    }

    /**
     * Promedio ponderado de los componentes del eje, escalado al maximo del eje.
     * Obligatorio sin evaluacion: cuenta 0 y deja el eje pendiente. Opcional sin evaluacion: no cuenta (su peso se reparte).
     * Componente que no aplica al colaborador: no cuenta; si ninguno aplica, el eje queda sin valor pero completo.
     */
    private function calcularEje(array $eje, array $porcentajes)
    {
        $pesoTotal = 0.0;
        $acumulado = 0.0;
        $conDatos = false;
        $completo = true;
        $noAplica = false;
        $porcentajesUsados = [];
        foreach ($eje['componentes'] as $componente) {
            $porcentaje = isset($porcentajes[$componente['codigo']]) ? $porcentajes[$componente['codigo']] : ['valor' => null, 'completo' => false];
            if (!empty($porcentaje['no_aplica'])) {
                $noAplica = true;
                continue;
            }
            if ($porcentaje['valor'] === null && !$componente['obligatorio']) {
                continue;
            }
            $pesoTotal += $componente['peso'];
            $acumulado += $componente['peso'] * (float) $porcentaje['valor'];
            $porcentajesUsados[$componente['codigo']] = $componente;
            $conDatos = $conDatos || $porcentaje['valor'] !== null;
            $completo = $completo && ($porcentaje['completo'] || !$componente['obligatorio']);
        }
        if (!$conDatos || $pesoTotal <= 0) {
            return ['valor' => null, 'completo' => $noAplica && $pesoTotal <= 0, 'aportes' => []];
        }

        // Aporte de cada componente al valor del eje (columnas del Excel de Talento Humano)
        $aportes = [];
        foreach ($porcentajesUsados as $codigo => $componente) {
            $aportes[$codigo] = round($componente['peso'] * (float) $porcentajes[$codigo]['valor'] / $pesoTotal * $eje['maximo'] / 100, 2);
        }
        return ['valor' => round($acumulado / $pesoTotal * $eje['maximo'] / 100, 2), 'completo' => $completo, 'aportes' => $aportes];
    }

    private function resultadoVacio(array $composicion)
    {
        $resultado = [
            'valor_desempenio' => null, 'valor_potencial' => null, 'en_matriz' => true, 'sin_competencias' => false,
            'desempenio_completo' => false, 'potencial_completo' => false, 'resultado_completo' => false,
            'componentes_estado' => [],
            'maximo_desempenio' => isset($composicion['X']) ? $composicion['X']['maximo'] : null,
            'maximo_potencial' => isset($composicion['Y']) ? $composicion['Y']['maximo'] : null,
        ];
        foreach (['OBJETIVOS', 'FUNCIONES', 'COMPETENCIAS_JEFE', 'COMPETENCIAS_ASIGNADO'] as $codigo) {
            $resultado['porcentaje_' . strtolower($codigo)] = null;
            $resultado['valor_' . strtolower($codigo)] = null;
        }
        foreach (['objetivo_id', 'objetivo_estado', 'objetivo_estado_descripcion', 'operativo_id', 'competencia_id',
                     'usuario_asignado_id', 'funcion_evaluacion_id', 'funcion_estado', 'funcion_calibracion_estado'] as $campo) {
            $resultado[$campo] = null;
        }
        return $resultado;
    }

    /** usuario_id de cada evaluacion asignada que traen las filas sin usuario_id. */
    private function usuariosDeEvaluaciones(array $filas)
    {
        $ids = [];
        foreach ($filas as $fila) {
            if (empty($fila['usuario_id'])) {
                foreach (['evaluacion_asignada_id', 'evaluacion_potencial_id'] as $campo) {
                    if (!empty($fila[$campo])) {
                        $ids[(int) $fila[$campo]] = true;
                    }
                }
            }
        }
        $usuarios = [];
        if (!empty($ids)) {
            foreach ((array) ResultadoEvaluacion::create()->obtenerUsuariosXEvaluacionAsignada(implode(',', array_keys($ids))) as $fila) {
                $usuarios[(int) $fila['id']] = (int) $fila['usuario_id'];
            }
        }
        return $usuarios;
    }

    private function usuarioDeFila(array $fila, array $usuarios)
    {
        if (!empty($fila['usuario_id'])) {
            return (int) $fila['usuario_id'];
        }
        foreach (['evaluacion_asignada_id', 'evaluacion_potencial_id'] as $campo) {
            if (!empty($fila[$campo]) && isset($usuarios[(int) $fila[$campo]])) {
                return $usuarios[(int) $fila[$campo]];
            }
        }
        return null;
    }

    private function puntajeMaximoObjetivos()
    {
        $valor = ParametroSistema::create()->obtenerValor(ParametroSistema::OBJETIVOS_PUNTAJE_MAXIMO, self::OBJETIVOS_PUNTAJE_MAXIMO);
        return is_numeric($valor) && $valor > 0 ? (float) $valor : self::OBJETIVOS_PUNTAJE_MAXIMO;
    }

    /** Codigo y peso de cada componente del eje (encabezados compactos de los reportes). */
    private function pesosEje(array $composicion, $eje)
    {
        if (!isset($composicion[$eje])) {
            return [];
        }
        return array_map(function ($componente) {
            return ['codigo' => $componente['codigo'], 'peso' => $this->numero($componente['peso'])];
        }, $composicion[$eje]['componentes']);
    }

    private function numero($valor)
    {
        return rtrim(rtrim(number_format((float) $valor, 2, '.', ''), '0'), '.');
    }
}
