<?php

require_once __DIR__ . '/../../modelo/9box/MiEvaluacion.php';
require_once __DIR__ . '/../../modelo/9box/Funcion.php';
require_once __DIR__ . '/../../modelo/9box/ParametroSistema.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/ResultadoEvaluacionNegocio.php';
require_once __DIR__ . '/EvaluacionFuncionNegocio.php';

/**
 * Mi evaluación (Ev. Desempeño > Mi evaluación): el colaborador ve, por período, su evaluación de competencias
 * personales y su evaluación de funciones. Solo lectura y solo lo propio: todo se busca con el usuario de la sesión.
 *
 * Solo ve los períodos en los que inició su proceso de feedback (05/11/2026: "en el feedback recién se van a poder
 * visualizar sus evaluaciones, antes no"; parámetro MI_EVALUACION_ESTADOS_FEEDBACK): antes no ve la opción del menú y este
 * negocio no envía nada de esa evaluación. En esos períodos ve qué se le evaluó (sus competencias con su definición y lo
 * que significa cada nivel; las funciones de su puesto) y cada evaluación muestra sus resultados si ya finalizó:
 *   competencias: estado 12 (calificaron el jefe y el evaluador asignado); al operario sin evaluador asignado le basta
 *                 el jefe, como en el resultado del período. Nivel y comentario de cada evaluador; el del evaluador
 *                 asignado es el vigente (el calibrado por Talento Humano si lo hay).
 *   funciones:    FINALIZADA, y calibrada si FUNCIONES_CALIBRACION_OBLIGATORIA = 1. Nivel vigente y comentario de cada
 *                 función, cumplimiento y comentario general del líder.
 * finalizada: finalizaron todas las evaluaciones que le corresponden en el período.
 * Nunca se envía el sustento ni el comentario de la calibración, la calificación anterior a calibrar, la auditoría ni
 * los archivos: los procedimientos sp_mi_evaluacion_* devuelven solo lo vigente y aquí se arma cada campo a mano.
 */
class MiEvaluacionNegocio extends ModeloNegocioBase
{
    /** Opción del menú "Mi evaluación" (opcion.url): solo se muestra a quien ya inició su feedback (puedeMostrarMenu). */
    const OPCION_MENU = 'MiEvaluacion/mi_evaluacion.php';
    /** Estados del feedback desde los que se ve la evaluación si falta el parámetro MI_EVALUACION_ESTADOS_FEEDBACK. */
    const ESTADOS_FEEDBACK_VISIBLE = 'ENVIADO,VISTO,CONFIRMADO';
    /** evaluacion_estado de la evaluación de competencias: 10 calificó el evaluador asignado, 11 el jefe, 12 ambos. */
    const COMPETENCIAS_JEFE_COMPLETO = [11, 12];
    const COMPETENCIAS_ASIGNADO_COMPLETO = [10, 12];
    /** Estados que ve el colaborador. SIN_GENERAR: aún no se genera su evaluación de competencias. */
    const SIN_GENERAR = 'SIN_GENERAR';
    const PENDIENTE = 'PENDIENTE';
    const EN_PROCESO = 'EN_PROCESO';
    const FINALIZADA = 'FINALIZADA';
    /** Funciones finalizada por el líder, a la espera de la calibración obligatoria de Talento Humano. */
    const EN_REVISION = 'EN_REVISION';
    const FUNCION_SIN_INICIAR = 'SIN_INICIAR';
    const FUNCION_PENDIENTE = 'PENDIENTE';
    const CALIBRADA = 'CALIBRADA';

    /**
     * @return MiEvaluacionNegocio
     */
    static function create()
    {
        return parent::create();
    }

    /** Si el usuario ve la opción "Mi evaluación": ya inició su feedback en algún período. */
    public function puedeMostrarMenu($usuarioId)
    {
        return !empty($this->periodosVisibles($usuarioId));
    }

    /**
     * Períodos visibles del colaborador y su evaluación en el período pedido (si no es uno de ellos: el abierto o el más
     * reciente).
     *
     * @return array {periodos, periodoId, periodo, competencias|null, funciones|null, aplican, finalizadas, finalizada}
     */
    public function obtener($usuarioId, $periodoId)
    {
        $periodos = $this->periodosVisibles($usuarioId);
        $periodo = $this->elegirPeriodo($periodos, $periodoId);
        $respuesta = ['periodos' => $periodos, 'periodoId' => null, 'periodo' => null, 'competencias' => null, 'funciones' => null,
            'aplican' => 0, 'finalizadas' => 0, 'finalizada' => false];
        if ($periodo === null) {
            return $respuesta;
        }

        $resumen = MiEvaluacion::create()->obtenerResumen($usuarioId, $periodo['id']);
        $resumen = ObjectUtil::isEmpty($resumen) ? [] : $resumen[0];
        $corresponde = $this->evaluacionesDelPeriodo($periodo['id'], $this->valor($resumen, 'categoria_id'));
        $participa = !empty($resumen['participante']);
        $respuesta['periodoId'] = $periodo['id'];
        $respuesta['periodo'] = $periodo['periodo'];
        $respuesta['competencias'] = $this->competencias($usuarioId, $periodo['id'], $resumen, $participa && $corresponde['competencias']);
        $respuesta['funciones'] = $this->funciones($resumen, $participa && $corresponde['funciones']);

        $evaluaciones = array_filter([$respuesta['competencias'], $respuesta['funciones']]);
        $respuesta['aplican'] = count($evaluaciones);
        $respuesta['finalizadas'] = count(array_filter($evaluaciones, function ($e) {
            return $e['finalizada'];
        }));
        $respuesta['finalizada'] = $respuesta['aplican'] > 0 && $respuesta['finalizadas'] === $respuesta['aplican'];
        return $respuesta;
    }

    /* Competencias personales ---------------------------------------------------------------------------------- */

    /**
     * Evaluación de competencias del período: avance de cada evaluador y competencias; las calificaciones y los
     * comentarios solo cuando finalizó. null si no tiene ni le corresponde.
     */
    private function competencias($usuarioId, $periodoId, array $resumen, $corresponde)
    {
        $escala = array_map(function ($n) {
            return ['valor' => (int) $n['valor'], 'nombre' => $n['nombre'], 'descripcion' => $n['descripcion'], 'color' => $n['color']];
        }, (array) ResultadoEvaluacionNegocio::create()->escalaCompetencias($periodoId));
        $cabecera = MiEvaluacion::create()->obtenerCompetencias($usuarioId, $periodoId);
        if (ObjectUtil::isEmpty($cabecera)) {
            return !$corresponde ? null : [
                'estado' => self::SIN_GENERAR, 'finalizada' => false,
                'jefe' => ['nombre' => $this->valor($resumen, 'lider'), 'completo' => false],
                'asignado' => ['nombre' => null, 'completo' => false, 'aplica' => true],
                'comentarioJefe' => null, 'comentarioAsignado' => null, 'escala' => $escala, 'competencias' => [],
            ];
        }

        $c = $cabecera[0];
        $estado = (int) $c['estado_evaluacion_id'];
        $jefeCompleto = in_array($estado, self::COMPETENCIAS_JEFE_COMPLETO, true);
        $asignadoCompleto = in_array($estado, self::COMPETENCIAS_ASIGNADO_COMPLETO, true);
        // El operario sin evaluador asignado no lo necesita (ResultadoEvaluacionNegocio: COMPETENCIAS_ASIGNADO)
        $operario = (int) $this->valor($resumen, 'categoria_id') === Configuraciones::KOPERATIVO;
        $asignadoAplica = !($operario && empty($c['usuario_asignado_id']));
        $finalizada = $jefeCompleto && ($asignadoCompleto || !$asignadoAplica);

        $competencias = array_map(function ($p) use ($finalizada) {
            $competencia = [
                'numero' => (int) $p['numero'], 'descripcion' => $p['descripcion'], 'competencia_id' => $p['competencia_id'],
                'competencia_descripcion' => $p['competencia_descripcion'], 'competencia_definicion' => $p['competencia_definicion'],
            ];
            for ($nivel = 1; $nivel <= 5; $nivel++) {
                $competencia['competencia_nivel' . $nivel] = $p['competencia_nivel' . $nivel];
            }
            if ($finalizada) {
                $competencia['valor_jefe'] = $this->entero($p['valor_jefe']);
                $competencia['comentario_jefe'] = $p['comentario_jefe'];
                $competencia['valor_asignado'] = $this->entero($p['valor_asignado']);
                $competencia['comentario_asignado'] = $p['comentario_asignado'];
            }
            return $competencia;
        }, (array) MiEvaluacion::create()->listarCompetencias($c['id']));

        return [
            'estado' => $finalizada ? self::FINALIZADA : ($jefeCompleto || $asignadoCompleto ? self::EN_PROCESO : self::PENDIENTE),
            'finalizada' => $finalizada,
            'jefe' => ['nombre' => $c['jefe'] ?: $this->valor($resumen, 'lider'), 'completo' => $jefeCompleto],
            'asignado' => ['nombre' => $c['asignado'], 'completo' => $asignadoCompleto, 'aplica' => $asignadoAplica],
            'comentarioJefe' => $finalizada ? $c['comentario_jefe'] : null,
            'comentarioAsignado' => $finalizada && $asignadoAplica ? $c['comentario_asignado'] : null,
            'escala' => $escala,
            'competencias' => $competencias,
        ];
    }

    /* Funciones del puesto ------------------------------------------------------------------------------------- */

    /**
     * Evaluación de funciones del período: estado y funciones; el nivel y comentario de cada una, el cumplimiento y el
     * comentario del líder solo cuando finalizó. null si no tiene ni le corresponde.
     */
    private function funciones(array $resumen, $corresponde)
    {
        $existe = !empty($resumen['funcion_id']);
        if (!$existe && !$corresponde) {
            return null;
        }
        $negocio = EvaluacionFuncionNegocio::create();
        $estado = $existe ? $resumen['funcion_estado'] : self::FUNCION_SIN_INICIAR;
        $finalizadaLider = $estado === self::FINALIZADA;
        $finalizada = $finalizadaLider && (!$negocio->calibracionObligatoria() || $resumen['funcion_calibracion_estado'] === self::CALIBRADA);

        // Iniciada: las de la evaluación (PENDIENTE aún se actualiza con el puesto cuando el líder la abre); si no, las del puesto
        $filas = $existe && $estado !== self::FUNCION_PENDIENTE
            ? (array) MiEvaluacion::create()->listarFunciones($resumen['funcion_id'])
            : $this->funcionesDelPuesto($this->valor($resumen, 'cargo_id'));
        $funciones = array_map(function ($f) use ($finalizada) {
            $funcion = ['orden' => (int) $f['orden'], 'descripcion' => $f['descripcion'], 'detalle' => $f['detalle']];
            if ($finalizada) {
                $funcion['valor'] = $this->entero($f['valor']);
                $funcion['porcentaje'] = $f['porcentaje'] === null ? null : (float) $f['porcentaje'];
                $funcion['comentario'] = $f['comentario'];
            }
            return $funcion;
        }, $filas);

        return [
            'estado' => $finalizadaLider && !$finalizada ? self::EN_REVISION : $estado,
            'finalizada' => $finalizada,
            'lider' => $this->valor($resumen, 'funcion_evaluador') ?: $this->valor($resumen, 'lider'),
            'puesto' => $this->valor($resumen, 'puesto'),
            'fechaFinalizacion' => $finalizada ? $resumen['funcion_fecha_finalizacion'] : null,
            'porcentaje' => $finalizada && $resumen['funcion_porcentaje'] !== null ? (float) $resumen['funcion_porcentaje'] : null,
            'comentario' => $finalizada ? $resumen['funcion_comentario'] : null,
            'escala' => array_map(function ($n) {
                return ['valor' => (int) $n['valor'], 'nombre' => $n['nombre'], 'descripcion' => $n['descripcion'], 'porcentaje' => (float) $n['porcentaje'],
                    'rango_minimo' => $n['rango_minimo'], 'rango_maximo' => $n['rango_maximo'], 'color' => $n['color']];
            }, (array) $negocio->listarEscala()),
            'funciones' => $funciones,
        ];
    }

    /** Funciones activas del puesto (las que copia la evaluación al iniciarla). */
    private function funcionesDelPuesto($cargoId)
    {
        if (empty($cargoId)) {
            return [];
        }
        return array_values(array_filter((array) Funcion::create()->obtenerXCargo($cargoId), function ($f) {
            return (int) $f['estado'] === 1;
        }));
    }

    /* Apoyo ---------------------------------------------------------------------------------------------------- */

    /** Períodos en los que el colaborador ya inició su proceso de feedback: los únicos de los que ve su evaluación. */
    private function periodosVisibles($usuarioId)
    {
        $estados = array_map('trim', explode(',', (string) ParametroSistema::create()->obtenerValor(
            ParametroSistema::MI_EVALUACION_ESTADOS_FEEDBACK, self::ESTADOS_FEEDBACK_VISIBLE)));
        $visibles = array_filter((array) MiEvaluacion::create()->listarPeriodos($usuarioId), function ($p) use ($estados) {
            return in_array($p['feedback_estado'], $estados, true);
        });
        return array_values(array_map(function ($p) {
            return ['id' => (int) $p['id'], 'periodo' => $p['periodo'], 'estado' => (int) $p['estado'], 'estado_periodo' => $p['estado_periodo']];
        }, $visibles));
    }

    /**
     * Si el período evalúa competencias y funciones (componentes con peso; competencias no aplica al operario si la
     * regla del período lo excluye). Sin composición configurada: solo se muestran las evaluaciones que ya existen.
     */
    private function evaluacionesDelPeriodo($periodoId, $categoriaId)
    {
        try {
            $resultados = ResultadoEvaluacionNegocio::create();
            return [
                'competencias' => $resultados->pesoComponente($periodoId, 'COMPETENCIAS_JEFE') + $resultados->pesoComponente($periodoId, 'COMPETENCIAS_ASIGNADO') > 0
                    && $resultados->evaluaCompetencias($categoriaId, $periodoId),
                'funciones' => $resultados->pesoComponente($periodoId, 'FUNCIONES') > 0,
            ];
        } catch (Exception $e) {
            return ['competencias' => false, 'funciones' => false];
        }
    }

    /** Período pedido si es del colaborador; si no, el abierto o el más reciente (null si no tiene). */
    private function elegirPeriodo(array $periodos, $periodoId)
    {
        foreach ($periodos as $p) {
            if (!ObjectUtil::isEmpty($periodoId) && $p['id'] === (int) $periodoId) {
                return $p;
            }
        }
        foreach ($periodos as $p) {
            if ($p['estado'] === 1) {
                return $p;
            }
        }
        return empty($periodos) ? null : $periodos[0];
    }

    private function valor(array $fila, $campo)
    {
        return isset($fila[$campo]) ? $fila[$campo] : null;
    }

    private function entero($valor)
    {
        return $valor === null ? null : (int) $valor;
    }
}
