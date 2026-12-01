<?php

require_once __DIR__ . '/../../modelo/9box/Indicadores.php';
require_once __DIR__ . '/../../modelo/9box/Periodo.php';
require_once __DIR__ . '/../../modelo/9box/Pdi.php';
require_once __DIR__ . '/../../modelo/9box/Colaborador.php';
require_once __DIR__ . '/../../modelo/9box/ParametroSistema.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';
require_once __DIR__ . '/../../util/ExcelArchivoUtil.php';
require_once __DIR__ . '/ResultadoEvaluacionNegocio.php';
require_once __DIR__ . '/NineBoxNegocio.php';
require_once __DIR__ . '/PdiNegocio.php';
require_once __DIR__ . '/PosicionEstrategicaNegocio.php';

/**
 * Indicadores y tablero de seguimiento (Indicadores > Tablero de seguimiento): estado integral del proceso del
 * periodo sobre los participantes (Reg. Participantes), con filtros por empresa, gerencia, area, puesto, nivel y estado
 * de la evaluacion. Empresa, gerencia y area se combinan en cascada; sin empresa elegida el tablero es el consolidado
 * y agrega el comparativo por empresa (empresa del colaborador, que llega de SAP; gerencia del area, area.gerencia).
 *
 * Evaluaciones que se miden: los componentes de la composicion del periodo (Configuración por período > Composición de
 * los ejes), p. ej. Funciones del puesto (desempeño) y Competencias del jefe y del evaluador asignado (potencial).
 * Estado de la evaluacion de cada colaborador (resultado de ResultadoEvaluacionNegocio, con la composicion del periodo):
 *   COMPLETADA  resultado completo: todas las evaluaciones obligatorias de la composicion completas (tiene cuadrante);
 *   EN_PROCESO  alguna evaluacion completa o con avance, pero el resultado aun no esta completo;
 *   PENDIENTE   tiene evaluaciones registradas sin respuestas;
 *   NO_INICIADA no tiene ninguna evaluacion en el periodo.
 * Avance por evaluacion: colaboradores con cada componente completo (sin contar a quienes no se les exige).
 * Feedback completado: enviado al colaborador (enviado, visto o confirmado). PDI activo: vigente.
 * Alertas: evaluacion vencida (periodo terminado sin resultado completo), feedback pendiente (evaluacion completa sin
 * feedback enviado), PDI sin seguimiento (vigente y paso el plazo de Configuración PDI), colaborador en riesgo
 * (desempeño bajo en el 9Box) y sin evaluacion. Pendientes criticos = colaboradores con al menos una alerta.
 * Tendencia: diferencia en puntos porcentuales frente al periodo anterior, con los mismos filtros.
 * Campana de Gauss: colaboradores con el desempeño (eje X) completo, por clase de la escala de funciones segun su
 * porcentaje (funcion_escala.rango_minimo y letra: A Excelencia ... E No cumple), frente a la distribucion esperada
 * (forzada) de INDICADORES_GAUSS_DISTRIBUCION.
 * Sin nivel: colaboradores sin puesto, con puesto sin categoria o con categoria sin nivel de competencias.
 * Lo ven los perfiles de INDICADORES_PERFILES_ACCESO (Talento Humano), con todos los colaboradores.
 */
class IndicadoresNegocio extends ModeloNegocioBase
{
    const ESTADOS_EVALUACION = [
        'COMPLETADA' => ['Completadas', '2E9E6A'], 'EN_PROCESO' => ['En proceso', '5B8DEF'],
        'PENDIENTE' => ['Pendientes', 'F5A623'], 'NO_INICIADA' => ['No iniciadas', 'B8C2D3'],
    ];
    /** Estado de la evaluacion de un colaborador (filas del Excel y detalle de las alertas). */
    const ESTADO_COLABORADOR = ['COMPLETADA' => 'Completada', 'EN_PROCESO' => 'En proceso', 'PENDIENTE' => 'Pendiente', 'NO_INICIADA' => 'No iniciada'];
    const ESTADOS_COMPONENTE = ['COMPLETA' => 'Completa', 'EN_PROCESO' => 'En proceso', 'PENDIENTE' => 'Pendiente', 'NO_APLICA' => 'No aplica'];
    const ESTADOS_FEEDBACK = ['SIN_REGISTRAR' => 'Sin registrar', 'BORRADOR' => 'Borrador', 'ENVIADO' => 'Enviado',
        'VISTO' => 'Visto', 'CONFIRMADO' => 'Confirmado'];
    const FEEDBACK_ENVIADO = ['ENVIADO', 'VISTO', 'CONFIRMADO'];
    const GRUPOS_PDI = [
        'EN_ELABORACION' => ['En elaboración o revisión', '5B8DEF', ['BORRADOR', 'PENDIENTE_APROBACION', 'EN_REVISION_TH', 'OBSERVADO']],
        'VIGENTE' => ['Aprobados por TH (vigentes)', '2E9E6A', ['VIGENTE']],
        'CERRADO' => ['Cerrados', 'B8C2D3', ['CERRADO']],
    ];
    const ESTADOS_PDI = ['BORRADOR' => 'Borrador', 'PENDIENTE_APROBACION' => 'Pendiente de aprobación',
        'EN_REVISION_TH' => 'En revisión de Talento Humano', 'OBSERVADO' => 'Rechazado', 'VIGENTE' => 'Vigente', 'CERRADO' => 'Cerrado'];
    const ALERTAS = [
        'EVALUACION_VENCIDA' => ['Evaluaciones vencidas', 'alta', 'El período terminó y la evaluación del colaborador no está completa.'],
        'FEEDBACK_PENDIENTE' => ['Feedback pendiente', 'media', 'Evaluación completa sin feedback enviado al colaborador.'],
        'PDI_SIN_SEGUIMIENTO' => ['PDI sin seguimiento', 'alta', 'Plan vigente que superó el plazo entre seguimientos.'],
        'RIESGO_9BOX' => ['Colaboradores en riesgo (9-box)', 'media', 'Resultado con desempeño bajo en la matriz 9Box.'],
        'SIN_EVALUACION' => ['Sin evaluación asignada', 'media', 'Participante del período sin ninguna evaluación registrada.'],
    ];
    /** Pantallas a las que enlaza el tablero ("Ver detalle"), si el usuario las tiene. */
    const ENLACES = [
        'matriz' => 'Reportes/grafico_rrhh.php', 'niveles' => 'Colaborador/colaborador.php',
        'evaluaciones' => 'Reportes/reporte_general.php', 'feedback' => 'Feedback/feedback.php',
        'pdi' => 'Pdi/seguimiento.php', 'integracion' => 'Colaborador/colaborador.php', 'participantes' => 'PRP/registro_prp.php',
    ];
    /** Valor de los filtros para "sin nivel", "sin empresa" y "sin gerencia". */
    const SIN_NIVEL = 'SIN';
    const SIN_EMPRESA = 'SIN';
    const SIN_GERENCIA = 'SIN';
    /** Por que un colaborador no tiene nivel organizacional. */
    const MOTIVOS_SIN_NIVEL = [
        'SIN_PUESTO' => 'Sin puesto asignado',
        'PUESTO_SIN_CATEGORIA' => 'Puesto sin nivel',
        'CATEGORIA_SIN_NIVEL' => 'Nivel sin nivel de competencias',
        'NIVEL_INACTIVO' => 'Nivel de competencias inactivo',
    ];
    const PARAMETRO_GAUSS = 'INDICADORES_GAUSS_DISTRIBUCION';
    const MESES = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
    const DIAS_SEGUIMIENTO_DEFECTO = 90;

    private static $colaboradores = [];
    /** Clases de la escala de desempeño (campana de Gauss), de A a E. */
    private static $escalaDesempenio = null;

    /**
     * @return IndicadoresNegocio
     */
    static function create()
    {
        return parent::create();
    }

    /**
     * Todo el tablero del periodo (o el abierto) con los filtros: area, puesto, nivel, estado y posiciones estrategicas
     * (solo los colaboradores que hoy ocupan un puesto estrategico; PosicionEstrategicaNegocio valida el perfil).
     */
    public function obtenerTablero($usuarioId, $periodoId, $filtros)
    {
        $this->validarAcceso($usuarioId);
        $periodos = $this->listarPeriodos();
        $periodo = $this->elegirPeriodo($periodos, $periodoId);
        if ($periodo === null) {
            return ['periodos' => [], 'periodoId' => null];
        }
        $filtros = $this->normalizarFiltros($filtros, array_column($this->componentesPeriodo($periodo['id']), 'codigo'));
        $filtros['estrategica'] = PosicionEstrategicaNegocio::create()->validarFiltro($usuarioId, $filtros['estrategica'] ? 1 : 0);
        $todos = $this->colaboradores($periodo);
        $filtros = $this->ajustarCascada($todos, $filtros);
        $filtrados = $this->filtrar($todos, $filtros);
        $anterior = $this->periodoAnterior($periodos, $periodo);

        return [
            'periodos' => array_map(function ($p) {
                return ['id' => (int) $p['id'], 'nombre' => $p['periodo'], 'estado' => $p['estado_periodo']];
            }, $periodos),
            'periodoId' => (int) $periodo['id'],
            'periodo' => $periodo['periodo'],
            'modelo' => (string) $periodo['modelo_evaluacion'],
            'periodoAnterior' => $anterior === null ? null : $anterior['periodo'],
            'filtros' => $filtros,
            'opcionesFiltro' => $this->opcionesFiltro($todos, $periodo['id'], $filtros),
            'total' => count($filtrados),
            'kpis' => $this->kpis($filtrados, $anterior === null ? null : $this->filtrar($this->colaboradores($anterior), $filtros)),
            'matriz' => $this->matriz($periodo, $filtrados),
            'niveles' => $this->niveles($filtrados),
            'sinNivel' => $this->sinNivel($filtrados),
            'gauss' => $this->gauss($filtrados),
            // Consolidado (sin empresa elegida): los mismos indicadores por empresa
            'empresas' => $filtros['empresa'] === null ? $this->empresas($filtrados) : [],
            'estados' => $this->estados($filtrados),
            'evaluaciones' => $this->evaluaciones($periodo, $filtrados),
            'feedbackMensual' => $this->feedbackMensual($periodo, $filtrados),
            'pdi' => $this->pdi($filtrados),
            'areas' => $this->areas($filtrados),
            'alertas' => $this->alertas($filtrados, $periodo),
            'integracion' => $this->integracion(),
            'enlaces' => $this->enlaces($usuarioId),
            // El filtro de posiciones estrategicas solo se muestra a quien puede usarlo
            'posicionesEstrategicas' => PosicionEstrategicaNegocio::create()->puedeUsar($usuarioId),
            'generado' => date('d/m/Y H:i'),
        ];
    }

    /** Excel con un colaborador por fila (datos consolidados del tablero con los filtros aplicados). */
    public function exportarConsolidado($usuarioId, $periodoId, $filtros)
    {
        $tablero = $this->obtenerTablero($usuarioId, $periodoId, $filtros);
        if (empty($tablero['periodoId'])) {
            throw new WarningException('No hay períodos para exportar.');
        }
        $periodo = $this->buscarPeriodo($tablero['periodoId']);
        // Una columna por cada evaluacion de la composicion del periodo, con su estado
        $componentes = $this->componentesPeriodo($periodo['id']);
        $filas = [];
        foreach ($this->filtrar($this->colaboradores($periodo), $tablero['filtros']) as $c) {
            $estadosComponentes = [];
            foreach ($componentes as $comp) {
                $estadosComponentes[] = self::ESTADOS_COMPONENTE[$c['componentes'][$comp['codigo']]];
            }
            $clase = $this->claseDesempenio($c['desempenio_porcentaje']);
            $filas[] = array_merge([$c['documento'], $c['nombres'], $c['empresa'], $c['gerencia'], $c['area'], $c['puesto'], $c['nivel'],
                self::ESTADO_COLABORADOR[$c['estado']]], $estadosComponentes, [implode(', ', $c['evaluaciones_pendientes']),
                $c['desempenio'] === null ? '' : round($c['desempenio'], 2), $c['potencial'] === null ? '' : round($c['potencial'], 2),
                $clase === null ? '' : $clase['letra'] . ' · ' . $clase['nombre'],
                $c['cuadrante'] === null ? '' : $c['cuadrante']['codigo'] . ' ' . $c['cuadrante']['titulo'],
                self::ESTADOS_FEEDBACK[$c['feedback_estado']], $c['pdi_estado'] === null ? 'Sin plan' : self::ESTADOS_PDI[$c['pdi_estado']],
                implode(' / ', array_map(function ($a) {
                    return self::ALERTAS[$a][0];
                }, $c['alertas']))]);
        }
        $cabeceras = array_merge(['Documento', 'Colaborador', 'Empresa', 'Gerencia', 'Área', 'Puesto', 'Nivel', 'Estado de la evaluación'],
            array_map(function ($comp) {
                return 'Ev. ' . $comp['nombre'];
            }, $componentes),
            ['Evaluaciones pendientes', 'Desempeño', 'Potencial', 'Clase de desempeño (Gauss)', 'Cuadrante 9Box', 'Feedback', 'PDI', 'Alertas']);
        $anchos = array_merge([12, 36, 24, 28, 28, 32, 26, 18], array_fill(0, count($componentes), 20), [40, 12, 12, 26, 24, 14, 26, 46]);
        $libro = ExcelArchivoUtil::crearLibro('Datos consolidados', $cabeceras, $filas, $anchos);
        return ExcelArchivoUtil::libroABase64($libro, 'indicadores_' . $this->slug($tablero['periodo']) . '_' . date('Ymd_His') . '.xlsx');
    }

    /**
     * Excel de PDI y planes de desarrollo del periodo (mismo formato que Seguimiento PDI > Exportar), solo con los
     * colaboradores del tablero con los filtros aplicados.
     */
    public function exportarPdi($usuarioId, $periodoId, $filtros)
    {
        $tablero = $this->obtenerTablero($usuarioId, $periodoId, $filtros);
        if (empty($tablero['periodoId'])) {
            throw new WarningException('No hay períodos para exportar.');
        }
        $usuarios = array_column($this->filtrar($this->colaboradores($this->buscarPeriodo($tablero['periodoId'])), $tablero['filtros']), 'usuario_id');
        return PdiNegocio::create()->exportarSeguimiento($usuarioId, $tablero['periodoId'], $usuarios);
    }

    /* Calculos del tablero ------------------------------------------------------------------------------- */

    /** Indicadores principales y su tendencia frente al periodo anterior (puntos porcentuales). */
    private function kpis(array $colaboradores, $anteriores)
    {
        $actual = $this->medir($colaboradores);
        $previo = $anteriores === null ? null : $this->medir($anteriores);
        $kpis = [];
        foreach ($actual as $clave => $medida) {
            // Sin colaboradores en alguno de los dos periodos (con los filtros) no hay con que comparar
            $kpis[$clave] = $medida + ['tendencia' => $previo === null || $previo[$clave]['base'] === 0 || $medida['base'] === 0 ? null
                : round($medida['porcentaje'] - $previo[$clave]['porcentaje'], 1)];
        }
        return $kpis;
    }

    private function medir(array $colaboradores)
    {
        $total = count($colaboradores);
        $cuenta = ['evaluaciones' => 0, 'feedback' => 0, 'pdi' => 0, 'criticos' => 0];
        foreach ($colaboradores as $c) {
            $cuenta['evaluaciones'] += $c['estado'] === 'COMPLETADA' ? 1 : 0;
            $cuenta['feedback'] += $c['feedback_enviado'] ? 1 : 0;
            $cuenta['pdi'] += $c['pdi_estado'] === 'VIGENTE' ? 1 : 0;
            $cuenta['criticos'] += empty($c['alertas']) ? 0 : 1;
        }
        $medidas = [];
        foreach ($cuenta as $clave => $valor) {
            $medidas[$clave] = ['valor' => $valor, 'base' => $total, 'porcentaje' => $this->porcentaje($valor, $total)];
        }
        return $medidas;
    }

    /** Cuadrantes del 9Box del periodo con los colaboradores de resultado completo en cada uno. */
    private function matriz(array $periodo, array $colaboradores)
    {
        try {
            $configuracion = NineBoxNegocio::create()->obtenerConfiguracion($periodo['id']);
        } catch (WarningException $e) {
            return ['configurada' => false, 'mensaje' => $e->getMessage()];
        }
        $totales = [];
        $evaluados = 0;
        $fueraMatriz = 0;
        foreach ($colaboradores as $c) {
            $fueraMatriz += $c['fuera_matriz'] ? 1 : 0;
            if ($c['cuadrante'] !== null) {
                $clave = $c['cuadrante']['nivelDesempenio'] . '-' . $c['cuadrante']['nivelPotencial'];
                $totales[$clave] = (isset($totales[$clave]) ? $totales[$clave] : 0) + 1;
                $evaluados++;
            }
        }
        $cuadrantes = [];
        foreach ($configuracion['cuadrantes'] as $clave => $q) {
            $total = isset($totales[$clave]) ? $totales[$clave] : 0;
            // Numero de la matriz de Talento Humano: el del codigo ("B6" -> "6. Profesional Alto")
            $cuadrantes[] = ['codigo' => $q['codigo'], 'numero' => preg_replace('/\D+/', '', $q['codigo']), 'titulo' => $q['titulo'], 'color' => $q['color'],
                'nivelDesempenio' => (int) $q['nivel_desempenio'], 'nivelPotencial' => (int) $q['nivel_potencial'],
                'total' => $total, 'porcentaje' => $this->porcentaje($total, $evaluados)];
        }
        return ['configurada' => true, 'evaluados' => $evaluados, 'fueraMatriz' => $fueraMatriz, 'cuadrantes' => $cuadrantes,
            'ejeX' => $configuracion['ejes']['X']['nombre'], 'ejeY' => $configuracion['ejes']['Y']['nombre'],
            'ejeVertical' => $this->ejeVertical($periodo['id'])];
    }

    /**
     * Eje de la matriz que va en vertical en el periodo (periodo.matriz_eje_vertical): 'X' desempeño en vertical y
     * potencial en horizontal (matriz de Talento Humano) o 'Y' potencial en vertical (matriz original).
     */
    private function ejeVertical($periodoId)
    {
        $fila = Indicadores::create()->obtenerPeriodo($periodoId);
        return !ObjectUtil::isEmpty($fila) && $fila[0]['matriz_eje_vertical'] === 'X' ? 'X' : 'Y';
    }

    /** Colaboradores por nivel organizacional (nivel de competencias de la categoria del puesto). */
    private function niveles(array $colaboradores)
    {
        $niveles = [];
        foreach ((array) Colaborador::create()->obtenerNiveles() as $n) {
            $niveles[(string) $n['id']] = ['id' => (string) $n['id'], 'nombre' => $n['nombre'], 'grado' => $n['grado'],
                'color' => $n['color'], 'total' => 0];
        }
        $niveles[self::SIN_NIVEL] = ['id' => self::SIN_NIVEL, 'nombre' => 'Sin nivel asignado', 'grado' => '', 'color' => 'D5DCE6', 'total' => 0];
        foreach ($colaboradores as $c) {
            $clave = $c['motivo_sin_nivel'] === null ? $c['nivel_id'] : self::SIN_NIVEL;
            $niveles[$clave]['total']++;
        }
        if ($niveles[self::SIN_NIVEL]['total'] === 0) {
            unset($niveles[self::SIN_NIVEL]);
        }
        return $this->conPorcentaje(array_values($niveles), count($colaboradores));
    }

    /** Colaboradores sin nivel organizacional: cuantos, por que y los puestos sin categoria con mas colaboradores. */
    private function sinNivel(array $colaboradores)
    {
        $motivos = [];
        foreach (self::MOTIVOS_SIN_NIVEL as $codigo => $nombre) {
            $motivos[$codigo] = ['codigo' => $codigo, 'nombre' => $nombre, 'total' => 0];
        }
        $puestos = [];
        $total = 0;
        foreach ($colaboradores as $c) {
            if ($c['motivo_sin_nivel'] === null) {
                continue;
            }
            $total++;
            $motivos[$c['motivo_sin_nivel']]['total']++;
            if ($c['motivo_sin_nivel'] === 'PUESTO_SIN_CATEGORIA') {
                $puestos[$c['puesto']] = (isset($puestos[$c['puesto']]) ? $puestos[$c['puesto']] : 0) + 1;
            }
        }
        arsort($puestos);
        $principales = [];
        foreach (array_slice($puestos, 0, 10, true) as $nombre => $cantidad) {
            $principales[] = ['nombre' => (string) $nombre, 'total' => $cantidad];
        }
        return ['total' => $total, 'puestosSinCategoria' => count($puestos), 'puestos' => $principales,
            'motivos' => array_values(array_filter($motivos, function ($m) {
                return $m['total'] > 0;
            }))];
    }

    /**
     * Campana de Gauss: colaboradores con el desempeño completo por clase de la escala de funciones (A Excelencia ...
     * E No cumple) segun su porcentaje, frente a la distribucion esperada (INDICADORES_GAUSS_DISTRIBUCION).
     */
    private function gauss(array $colaboradores)
    {
        $escala = $this->escalaDesempenio();
        if (empty($escala)) {
            return ['configurada' => false,
                'mensaje' => 'Configure el rango y la clase de cada nivel de la escala de funciones (Configuración > Funciones > Escala).'];
        }
        $clases = [];
        foreach ($escala as $letra => $e) {
            $clases[$letra] = $e + ['total' => 0];
        }
        $evaluados = 0;
        $calibrados = 0;
        $suma = 0.0;
        foreach ($colaboradores as $c) {
            $clase = $this->claseDesempenio($c['desempenio_porcentaje']);
            if ($clase !== null) {
                $clases[$clase['letra']]['total']++;
                $evaluados++;
                $calibrados += $c['calibrado'] ? 1 : 0;
                $suma += $c['desempenio_porcentaje'];
            }
        }
        $esperada = $this->distribucionEsperada(count($clases));
        $i = 0;
        foreach ($clases as $letra => $cl) {
            $porcentaje = $this->porcentaje($cl['total'], $evaluados);
            $clases[$letra]['porcentaje'] = $porcentaje;
            $clases[$letra]['esperado'] = $esperada === null ? null : $esperada[$i];
            $clases[$letra]['diferencia'] = $esperada === null || $evaluados === 0 ? null : round($porcentaje - $esperada[$i], 1);
            $i++;
        }
        $promedio = $evaluados > 0 ? round($suma / $evaluados, 1) : null;
        return ['configurada' => true, 'evaluados' => $evaluados, 'calibrados' => $calibrados, 'clases' => array_values($clases),
            'promedio' => $promedio, 'promedioClase' => $this->claseDesempenio($promedio),
            'esperadaValida' => $esperada !== null,
            'parametro' => (string) ParametroSistema::create()->obtenerValor(self::PARAMETRO_GAUSS, '')];
    }

    /** Clases de la escala de desempeño, de A a E: letra, nombre, color, minimo y maximo (%). */
    private function escalaDesempenio()
    {
        if (self::$escalaDesempenio === null) {
            self::$escalaDesempenio = [];
            foreach ((array) Indicadores::create()->listarEscalaDesempenio() as $e) {
                self::$escalaDesempenio[$e['letra']] = ['letra' => $e['letra'], 'nombre' => $e['nombre'], 'color' => $e['color'],
                    'minimo' => (float) $e['rango_minimo'], 'maximo' => $e['rango_maximo'] === null ? null : (float) $e['rango_maximo']];
            }
        }
        return self::$escalaDesempenio;
    }

    /** Clase del porcentaje de desempeño: la de mayor minimo que no lo supera (80.5 -> "Cumple totalmente"); null sin dato. */
    private function claseDesempenio($porcentaje)
    {
        if ($porcentaje === null) {
            return null;
        }
        $valor = round((float) $porcentaje, 2);
        $elegida = null;
        foreach ($this->escalaDesempenio() as $clase) {
            if ($clase['minimo'] <= $valor && ($elegida === null || $clase['minimo'] > $elegida['minimo'])) {
                $elegida = $clase;
            }
        }
        return $elegida;
    }

    /** % esperado por clase (orden A..E) del parametro; null si no tiene un valor por clase o no suma 100. */
    private function distribucionEsperada($clases)
    {
        $texto = (string) ParametroSistema::create()->obtenerValor(self::PARAMETRO_GAUSS, '');
        $valores = array_map('trim', explode(',', $texto));
        if (count($valores) !== $clases || count(array_filter($valores, 'is_numeric')) !== $clases) {
            return null;
        }
        $valores = array_map('floatval', $valores);
        return min($valores) < 0 || abs(array_sum($valores) - 100) > 0.5 ? null : $valores;
    }

    /**
     * Comparativo por empresa (consolidado): participantes, los indicadores principales y el desempeño promedio de
     * cada empresa, en orden alfabetico.
     */
    private function empresas(array $colaboradores)
    {
        $grupos = [];
        foreach ($colaboradores as $c) {
            $clave = $c['empresa_id'] === null ? self::SIN_EMPRESA : (string) $c['empresa_id'];
            if (!isset($grupos[$clave])) {
                $grupos[$clave] = ['id' => $clave, 'nombre' => $c['empresa'] ?: 'Sin empresa', 'colaboradores' => []];
            }
            $grupos[$clave]['colaboradores'][] = $c;
        }
        $empresas = [];
        foreach ($grupos as $g) {
            $porcentajes = array_values(array_filter(array_column($g['colaboradores'], 'desempenio_porcentaje'), function ($p) {
                return $p !== null;
            }));
            $promedio = empty($porcentajes) ? null : round(array_sum($porcentajes) / count($porcentajes), 1);
            $clase = $this->claseDesempenio($promedio);
            $empresas[] = ['id' => $g['id'], 'nombre' => $g['nombre'], 'total' => count($g['colaboradores']),
                'indicadores' => $this->medir($g['colaboradores']), 'desempenioEvaluados' => count($porcentajes),
                'desempenioPromedio' => $promedio, 'desempenioClase' => $clase === null ? null : $clase['letra'] . ' · ' . $clase['nombre']];
        }
        usort($empresas, function ($a, $b) {
            return strcmp($a['nombre'], $b['nombre']);
        });
        return $empresas;
    }

    private function estados(array $colaboradores)
    {
        $estados = [];
        foreach (self::ESTADOS_EVALUACION as $codigo => $e) {
            $estados[$codigo] = ['codigo' => $codigo, 'nombre' => $e[0], 'color' => $e[1], 'total' => 0];
        }
        foreach ($colaboradores as $c) {
            $estados[$c['estado']]['total']++;
        }
        return $this->conPorcentaje(array_values($estados), count($colaboradores));
    }

    /**
     * Avance de cada evaluacion de la composicion del periodo: completas, en proceso, pendientes y a quienes no se les
     * exige (no aplica). El porcentaje es sobre los colaboradores a quienes se les exige.
     */
    private function evaluaciones(array $periodo, array $colaboradores)
    {
        $evaluaciones = [];
        foreach ($this->componentesPeriodo($periodo['id']) as $comp) {
            $cuenta = ['COMPLETA' => 0, 'EN_PROCESO' => 0, 'PENDIENTE' => 0, 'NO_APLICA' => 0];
            foreach ($colaboradores as $c) {
                $cuenta[$c['componentes'][$comp['codigo']]]++;
            }
            $base = count($colaboradores) - $cuenta['NO_APLICA'];
            $evaluaciones[] = [
                'codigo' => $comp['codigo'], 'nombre' => $comp['nombre'], 'eje' => $comp['eje'], 'ejeNombre' => $comp['ejeNombre'],
                'peso' => $comp['peso'], 'obligatorio' => $comp['obligatorio'],
                'completas' => $cuenta['COMPLETA'], 'enProceso' => $cuenta['EN_PROCESO'], 'pendientes' => $cuenta['PENDIENTE'],
                'noAplica' => $cuenta['NO_APLICA'], 'base' => $base, 'porcentaje' => $this->porcentaje($cuenta['COMPLETA'], $base),
            ];
        }
        return $evaluaciones;
    }

    /**
     * Feedback enviados por mes del periodo (maximo 12 meses) y la tasa acumulada de completitud. Un feedback enviado
     * antes del inicio cuenta en el primer mes y uno enviado despues del fin, en el ultimo.
     */
    private function feedbackMensual(array $periodo, array $colaboradores)
    {
        $inicio = new DateTime(substr($periodo['fecha_inicio'], 0, 7) . '-01');
        $fin = new DateTime(substr($periodo['fecha_fin'], 0, 7) . '-01');
        $meses = [];
        for ($mes = clone $inicio; $mes <= $fin && count($meses) < 12; $mes->modify('+1 month')) {
            $meses[$mes->format('Y-m')] = ['clave' => $mes->format('Y-m'), 'nombre' => self::MESES[(int) $mes->format('n') - 1],
                'anio' => $mes->format('Y'), 'enviados' => 0];
        }
        $claves = array_keys($meses);
        foreach ($colaboradores as $c) {
            if (!$c['feedback_enviado'] || empty($c['feedback_fecha']) || empty($claves)) {
                continue;
            }
            $clave = substr($c['feedback_fecha'], 0, 7);
            $clave = $clave < $claves[0] ? $claves[0] : ($clave > end($claves) ? end($claves) : $clave);
            if (isset($meses[$clave])) {
                $meses[$clave]['enviados']++;
            }
        }
        $acumulado = 0;
        $total = count($colaboradores);
        $hoy = date('Y-m');
        foreach ($meses as $clave => $mes) {
            $acumulado += $mes['enviados'];
            // La tasa no se proyecta a los meses que aun no llegan
            $meses[$clave]['tasa'] = $clave > $hoy ? null : $this->porcentaje($acumulado, $total);
        }
        return array_values($meses);
    }

    private function pdi(array $colaboradores)
    {
        $grupos = [];
        foreach (self::GRUPOS_PDI as $codigo => $g) {
            $grupos[$codigo] = ['codigo' => $codigo, 'nombre' => $g[0], 'color' => $g[1], 'total' => 0];
        }
        $planes = 0;
        foreach ($colaboradores as $c) {
            if ($c['pdi_grupo'] !== null) {
                $grupos[$c['pdi_grupo']]['total']++;
                $planes++;
            }
        }
        return ['planes' => $planes, 'grupos' => $this->conPorcentaje(array_values($grupos), $planes)];
    }

    /** Avance de evaluaciones por gerencia / area, de menor a mayor avance. */
    private function areas(array $colaboradores)
    {
        $areas = [];
        foreach ($colaboradores as $c) {
            $clave = $c['area_id'] === null ? 0 : $c['area_id'];
            if (!isset($areas[$clave])) {
                $areas[$clave] = ['id' => $clave, 'nombre' => $c['area'] ?: 'Sin área', 'total' => 0, 'completadas' => 0];
            }
            $areas[$clave]['total']++;
            $areas[$clave]['completadas'] += $c['estado'] === 'COMPLETADA' ? 1 : 0;
        }
        foreach ($areas as $clave => $a) {
            $areas[$clave]['pendientes'] = $a['total'] - $a['completadas'];
            $areas[$clave]['avance'] = $this->porcentaje($a['completadas'], $a['total']);
        }
        usort($areas, function ($a, $b) {
            return $a['avance'] === $b['avance'] ? $b['pendientes'] - $a['pendientes'] : ($a['avance'] < $b['avance'] ? -1 : 1);
        });
        return $areas;
    }

    /** Alertas con los colaboradores de cada una (para "Ver todas"). */
    private function alertas(array $colaboradores, array $periodo)
    {
        $alertas = [];
        foreach (self::ALERTAS as $codigo => $a) {
            $alertas[$codigo] = ['codigo' => $codigo, 'titulo' => $a[0], 'nivel' => $a[1], 'descripcion' => $a[2], 'colaboradores' => []];
        }
        $alertas['PDI_SIN_SEGUIMIENTO']['titulo'] = 'PDI sin seguimiento > ' . $this->diasSeguimiento($periodo['id']) . ' días';
        foreach ($colaboradores as $c) {
            foreach ($c['alertas'] as $codigo) {
                $alertas[$codigo]['colaboradores'][] = ['nombres' => $c['nombres'], 'documento' => $c['documento'], 'area' => $c['area'],
                    'puesto' => $c['puesto'], 'detalle' => $this->detalleAlerta($codigo, $c)];
            }
        }
        foreach ($alertas as $codigo => $a) {
            $alertas[$codigo]['cantidad'] = count($a['colaboradores']);
        }
        return array_values($alertas);
    }

    private function detalleAlerta($codigo, array $c)
    {
        switch ($codigo) {
            case 'FEEDBACK_PENDIENTE':
                return 'Feedback: ' . self::ESTADOS_FEEDBACK[$c['feedback_estado']];
            case 'PDI_SIN_SEGUIMIENTO':
                return 'Último seguimiento o aprobación: ' . (new DateTime($c['pdi_base']))->format('d/m/Y');
            case 'RIESGO_9BOX':
                return $c['cuadrante']['codigo'] . ' · ' . $c['cuadrante']['titulo'];
            default:
                // Evaluacion vencida o sin evaluacion: las evaluaciones obligatorias que le faltan
                return empty($c['evaluaciones_pendientes']) ? 'Evaluación: ' . self::ESTADO_COLABORADOR[$c['estado']]
                    : 'Falta: ' . implode(', ', $c['evaluaciones_pendientes']);
        }
    }

    /** Ultima sincronizacion con SAP y colaboradores activos. */
    private function integracion()
    {
        $estado = (array) Colaborador::create()->obtenerEstadoSincronizacion();
        $resumen = (array) Colaborador::create()->obtenerResumen();
        $e = empty($estado) ? [] : $estado[0];
        return [
            'fuenteDisponible' => !empty($e['fuente_disponible']),
            'estado' => isset($e['estado']) ? $e['estado'] : null,
            'fecha' => isset($e['fecha']) ? $e['fecha'] : null,
            'origen' => isset($e['origen']) ? $e['origen'] : null,
            'personasNuevas' => isset($e['personas_nuevas']) ? (int) $e['personas_nuevas'] : 0,
            'mensaje' => isset($e['mensaje']) ? $e['mensaje'] : null,
            'activos' => empty($resumen) ? 0 : (int) $resumen[0]['activos'],
            'activosSap' => empty($resumen) ? 0 : (int) $resumen[0]['activos_sap'],
        ];
    }

    private function enlaces($usuarioId)
    {
        $opciones = [];
        foreach ((array) Indicadores::create()->listarOpciones($usuarioId) as $o) {
            $opciones[$o['url']] = ['id' => (int) $o['id'], 'url' => $o['url']];
        }
        $enlaces = [];
        foreach (self::ENLACES as $clave => $url) {
            $enlaces[$clave] = isset($opciones[$url]) ? $opciones[$url] : null;
        }
        return $enlaces;
    }

    /* Colaboradores del periodo ----------------------------------------------------------------------------- */

    /** Participantes del periodo con el estado de su evaluacion, cuadrante, feedback, PDI y alertas. */
    private function colaboradores(array $periodo)
    {
        $periodoId = (int) $periodo['id'];
        if (isset(self::$colaboradores[$periodoId])) {
            return self::$colaboradores[$periodoId];
        }
        $resultados = ResultadoEvaluacionNegocio::create()->obtenerResultados($periodoId);
        $feedbackHabilitado = ResultadoEvaluacionNegocio::create()->reglaActiva($periodoId, 'FEEDBACK');
        $nineBox = NineBoxNegocio::create();
        $dias = $this->diasSeguimiento($periodoId);
        $hoy = date('Y-m-d');
        $vencido = substr((string) $periodo['fecha_fin'], 0, 10) < $hoy;
        $niveles = [];
        foreach ((array) Colaborador::create()->obtenerNiveles() as $n) {
            $niveles[(string) $n['id']] = $n['nombre'];
        }
        $componentes = $this->componentesPeriodo($periodoId);
        $sinEvaluaciones = [];

        $colaboradores = [];
        foreach ((array) Indicadores::create()->listarParticipantes($periodoId) as $f) {
            $r = isset($resultados[(int) $f['usuario_id']]) ? $resultados[(int) $f['usuario_id']] : null;
            // Sin evaluaciones en el periodo: lo que se le exige sale del mismo calculo para su categoria (al operario no
            // se le exige el evaluador asignado)
            $base = $r === null ? $this->resultadoSinEvaluaciones($sinEvaluaciones, $f['categoria_id'], $periodoId) : $r;
            $estadosComponentes = [];
            $conAvance = false;
            foreach ($componentes as $comp) {
                $estadoComp = isset($base['componentes_estado'][$comp['codigo']]) ? $base['componentes_estado'][$comp['codigo']] : 'PENDIENTE';
                $estadosComponentes[$comp['codigo']] = $estadoComp;
                $conAvance = $conAvance || in_array($estadoComp, ['COMPLETA', 'EN_PROCESO'], true);
            }
            $estado = $r === null ? 'NO_INICIADA' : ($r['resultado_completo'] ? 'COMPLETADA' : ($conAvance ? 'EN_PROCESO' : 'PENDIENTE'));
            $cuadrante = null;
            if ($estado === 'COMPLETADA') {
                try {
                    $cuadrante = (array) $nineBox->clasificar($r['valor_desempenio'], $r['valor_potencial'], $periodoId);
                } catch (WarningException $e) {
                    $cuadrante = null;
                }
            }
            $feedbackEstado = $f['feedback_estado'] === null ? 'SIN_REGISTRAR' : $f['feedback_estado'];
            $feedbackEnviado = in_array($feedbackEstado, self::FEEDBACK_ENVIADO, true);
            $pdiGrupo = null;
            foreach (self::GRUPOS_PDI as $codigo => $g) {
                $pdiGrupo = in_array($f['pdi_estado'], $g[2], true) ? $codigo : $pdiGrupo;
            }
            $sinSeguimiento = $f['pdi_estado'] === 'VIGENTE' && !empty($f['pdi_base_seguimiento'])
                && (new DateTime($f['pdi_base_seguimiento']))->modify('+' . $dias . ' days')->format('Y-m-d') < $hoy;

            $alertas = [];
            if ($vencido && $estado !== 'COMPLETADA') {
                $alertas[] = 'EVALUACION_VENCIDA';
            }
            if ($feedbackHabilitado && $estado === 'COMPLETADA' && !$feedbackEnviado) {
                $alertas[] = 'FEEDBACK_PENDIENTE';
            }
            if ($sinSeguimiento) {
                $alertas[] = 'PDI_SIN_SEGUIMIENTO';
            }
            if ($cuadrante !== null && (int) $cuadrante['nivelDesempenio'] === 1) {
                $alertas[] = 'RIESGO_9BOX';
            }
            if ($estado === 'NO_INICIADA') {
                $alertas[] = 'SIN_EVALUACION';
            }
            $nivelId = $f['nivel_id'] === null ? null : (string) $f['nivel_id'];
            $motivoSinNivel = $this->motivoSinNivel($f, $niveles);
            $colaboradores[] = [
                'usuario_id' => (int) $f['usuario_id'], 'nombres' => $this->limpio($f['nombres']), 'documento' => (string) $f['documento_numero'],
                'empresa_id' => $f['empresa_id'] === null ? null : (int) $f['empresa_id'], 'empresa' => $this->limpio($f['empresa']),
                'gerencia' => $this->limpio($f['gerencia']),
                'area_id' => $f['area_id'] === null ? null : (int) $f['area_id'], 'area' => $this->limpio($f['area']),
                'cargo_id' => $f['cargo_id'] === null ? null : (int) $f['cargo_id'], 'puesto' => $this->limpio($f['puesto']),
                'nivel_id' => $nivelId, 'nivel' => $motivoSinNivel === null ? $niveles[$nivelId] : 'Sin nivel asignado',
                'motivo_sin_nivel' => $motivoSinNivel,
                'estado' => $estado, 'componentes' => $estadosComponentes,
                'evaluaciones_pendientes' => isset($base['componentes_pendientes']) ? (array) $base['componentes_pendientes'] : [],
                'desempenio' => $r === null ? null : $r['valor_desempenio'], 'potencial' => $r === null ? null : $r['valor_potencial'],
                'desempenio_porcentaje' => $this->porcentajeDesempenio($r),
                // Evaluacion de funciones del lider (N+1) calibrada por Talento Humano
                'calibrado' => $r !== null && $r['funcion_calibracion_estado'] === 'CALIBRADA',
                'cuadrante' => $cuadrante,
                // Resultado completo que no se ubica en la matriz (operario sin evaluacion de competencias en el periodo)
                'fuera_matriz' => $estado === 'COMPLETADA' && empty($r['en_matriz']),
                'feedback_estado' => $feedbackEstado, 'feedback_enviado' => $feedbackEnviado, 'feedback_fecha' => $f['feedback_fecha_envio'],
                'pdi_estado' => $f['pdi_estado'], 'pdi_grupo' => $pdiGrupo, 'pdi_base' => $f['pdi_base_seguimiento'],
                'alertas' => $alertas,
            ];
        }
        return self::$colaboradores[$periodoId] = $colaboradores;
    }

    /** Por que el participante no tiene nivel organizacional (MOTIVOS_SIN_NIVEL); null si lo tiene ($niveles: los activos). */
    private function motivoSinNivel(array $f, array $niveles)
    {
        if ($f['nivel_id'] !== null && isset($niveles[(string) $f['nivel_id']])) {
            return null;
        }
        if ($f['cargo_id'] === null) {
            return 'SIN_PUESTO';
        }
        if ($f['categoria_id'] === null) {
            return 'PUESTO_SIN_CATEGORIA';
        }
        return $f['nivel_id'] === null ? 'CATEGORIA_SIN_NIVEL' : 'NIVEL_INACTIVO';
    }

    /** Desempeño (eje X) en porcentaje de su maximo, solo si esta completo (campana de Gauss); null si no. */
    private function porcentajeDesempenio($resultado)
    {
        if ($resultado === null || !$resultado['desempenio_completo'] || $resultado['valor_desempenio'] === null
            || empty($resultado['maximo_desempenio'])) {
            return null;
        }
        return round($resultado['valor_desempenio'] * 100 / $resultado['maximo_desempenio'], 2);
    }

    /** Resultado de quien aun no tiene evaluaciones, por categoria (cache en $cache); null si el 9Box no esta configurado. */
    private function resultadoSinEvaluaciones(array &$cache, $categoriaId, $periodoId)
    {
        $clave = $categoriaId === null ? 'sin' : (string) $categoriaId;
        if (!array_key_exists($clave, $cache)) {
            try {
                $cache[$clave] = ResultadoEvaluacionNegocio::create()->resultadoSinEvaluaciones($categoriaId, $periodoId);
            } catch (WarningException $e) {
                $cache[$clave] = null;
            }
        }
        return $cache[$clave];
    }

    /**
     * Evaluaciones de la composicion del periodo (componentes con peso): codigo, nombre, eje (X desempeño, Y potencial),
     * nombre del eje, peso (%) y si es obligatoria para tener el resultado completo. Vacio si el 9Box no esta configurado.
     */
    private function componentesPeriodo($periodoId)
    {
        try {
            $composicion = ResultadoEvaluacionNegocio::create()->obtenerComposicion($periodoId);
        } catch (WarningException $e) {
            return [];
        }
        $componentes = [];
        foreach ($composicion as $eje => $datos) {
            foreach ($datos['componentes'] as $comp) {
                $componentes[] = $comp + ['eje' => $eje, 'ejeNombre' => $datos['nombre']];
            }
        }
        return $componentes;
    }

    private function filtrar(array $colaboradores, array $filtros)
    {
        return array_values(array_filter($colaboradores, function ($c) use ($filtros) {
            return $this->cumpleEstructura($c, $filtros)
                && $this->cumpleEstrategica($c, $filtros)
                && ($filtros['puesto'] === null || $c['cargo_id'] === $filtros['puesto'])
                && ($filtros['nivel'] === null || ($filtros['nivel'] === self::SIN_NIVEL ? $c['motivo_sin_nivel'] !== null
                        : $c['motivo_sin_nivel'] === null && $c['nivel_id'] === $filtros['nivel']))
                && ($filtros['estado'] === null || $this->cumpleEstado($c, $filtros['estado']));
        }));
    }

    /**
     * Quita los filtros de la cascada (gerencia, area y puesto) que no tienen participantes con los anteriores, p. ej. el
     * area de otra empresa al cambiar de empresa o de periodo: el combo ya no la ofrece y el tablero no queda vacio.
     */
    private function ajustarCascada(array $colaboradores, array $filtros)
    {
        $orden = ['empresa', 'gerencia', 'area', 'puesto'];
        foreach ($orden as $i => $filtro) {
            if ($filtros[$filtro] === null) {
                continue;
            }
            $hasta = isset($orden[$i + 1]) && $orden[$i + 1] !== 'puesto' ? $orden[$i + 1] : null;
            $existe = false;
            foreach ($colaboradores as $c) {
                if ($this->cumpleEstructura($c, $filtros, $hasta)
                    && ($filtro !== 'puesto' || ($c['cargo_id'] === $filtros['puesto'] && $this->cumpleEstrategica($c, $filtros)))) {
                    $existe = true;
                    break;
                }
            }
            $filtros[$filtro] = $existe ? $filtros[$filtro] : null;
        }
        return $filtros;
    }

    /**
     * Filtros de la estructura en cascada: empresa (id o SIN), gerencia (nombre o SIN) y area. $hasta limita los que se
     * aplican, para armar las opciones de cada combo con los anteriores ('empresa' no aplica ninguno).
     */
    private function cumpleEstructura(array $c, array $filtros, $hasta = null)
    {
        $orden = ['empresa', 'gerencia', 'area'];
        $aplicar = $hasta === null ? $orden : array_slice($orden, 0, array_search($hasta, $orden, true));
        foreach ($aplicar as $filtro) {
            $valor = $filtros[$filtro];
            if ($valor === null) {
                continue;
            }
            switch ($filtro) {
                case 'empresa':
                    $cumple = $valor === self::SIN_EMPRESA ? $c['empresa_id'] === null : $c['empresa_id'] === $valor;
                    break;
                case 'gerencia':
                    $cumple = $valor === self::SIN_GERENCIA ? $c['gerencia'] === '' : $c['gerencia'] === $valor;
                    break;
                default:
                    $cumple = $c['area_id'] === $valor;
            }
            if (!$cumple) {
                return false;
            }
        }
        return true;
    }

    /**
     * Filtro de estado: el del resultado del periodo (COMPLETADA, EN_PROCESO...) o el de una evaluacion en particular
     * ("FUNCIONES:PENDIENTE"). Si el periodo no tiene esa evaluacion, nadie cumple el filtro.
     */
    private function cumpleEstado(array $c, $estado)
    {
        if (strpos($estado, ':') === false) {
            return $c['estado'] === $estado;
        }
        list($codigo, $estadoComponente) = explode(':', $estado, 2);
        return isset($c['componentes'][$codigo]) && $c['componentes'][$codigo] === $estadoComponente;
    }

    /**
     * Filtros validos o null: empresa (id o SIN), gerencia (nombre o SIN), area y puesto (ids), nivel (id o SIN) y
     * estado (del resultado o "CODIGO:ESTADO" de una evaluacion de la composicion del periodo, $codigos).
     */
    private function normalizarFiltros($filtros, array $codigos)
    {
        $filtros = (array) $filtros;
        $texto = function ($clave) use ($filtros) {
            return isset($filtros[$clave]) && is_scalar($filtros[$clave]) ? trim((string) $filtros[$clave]) : '';
        };
        $entero = function ($clave) use ($texto) {
            return ctype_digit($texto($clave)) ? (int) $texto($clave) : null;
        };
        $empresa = $texto('empresa');
        $gerencia = $texto('gerencia');
        $nivel = $texto('nivel');
        $estado = $texto('estado');
        $partes = explode(':', $estado, 2);
        $estadoEvaluacion = count($partes) === 2 && in_array($partes[0], $codigos, true) && isset(self::ESTADOS_COMPONENTE[$partes[1]]);
        return [
            'empresa' => $empresa === self::SIN_EMPRESA ? $empresa : $entero('empresa'),
            'gerencia' => $gerencia === '' || mb_strlen($gerencia, 'UTF-8') > 100 ? null : $gerencia,
            'area' => $entero('area'),
            'puesto' => $entero('puesto'),
            'nivel' => $nivel === self::SIN_NIVEL || ctype_digit($nivel) ? $nivel : null,
            'estado' => isset(self::ESTADOS_EVALUACION[$estado]) || $estadoEvaluacion ? $estado : null,
            'estrategica' => $texto('estrategica') === '1',
        ];
    }

    /** Sin el filtro, todos; con "Posiciones estrategicas", quien hoy ocupa un puesto estrategico. */
    private function cumpleEstrategica(array $colaborador, array $filtros)
    {
        return empty($filtros['estrategica']) || PosicionEstrategicaNegocio::create()->esEstrategico($colaborador['usuario_id']);
    }

    /**
     * Empresas, gerencias, areas, puestos y niveles de los participantes del periodo, y los estados: los del resultado
     * del periodo (todas las evaluaciones obligatorias) y los de cada evaluacion de la composicion, agrupados
     * (gruposEstado). En cascada: las gerencias son las de la empresa elegida; las areas, las de la empresa y la
     * gerencia; los puestos, los de la empresa, la gerencia y el area.
     */
    private function opcionesFiltro(array $colaboradores, $periodoId, array $filtros)
    {
        $empresas = [];
        $gerencias = [];
        $areas = [];
        $puestos = [];
        foreach ($colaboradores as $c) {
            $empresas[$c['empresa_id'] === null ? self::SIN_EMPRESA : $c['empresa_id']] = $c['empresa'] ?: 'Sin empresa';
            if ($this->cumpleEstructura($c, $filtros, 'gerencia')) {
                $gerencias[$c['gerencia'] === '' ? self::SIN_GERENCIA : $c['gerencia']] = $c['gerencia'] ?: 'Sin gerencia';
            }
            if ($c['area_id'] !== null && $this->cumpleEstructura($c, $filtros, 'area')) {
                $areas[$c['area_id']] = $c['area'];
            }
            // Con "Posiciones estrategicas", solo sus puestos
            if ($c['cargo_id'] !== null && $this->cumpleEstructura($c, $filtros) && $this->cumpleEstrategica($c, $filtros)) {
                $puestos[$c['cargo_id']] = $c['puesto'];
            }
        }
        asort($empresas);
        asort($gerencias);
        asort($areas);
        asort($puestos);
        $lista = function (array $valores) {
            $opciones = [];
            foreach ($valores as $id => $texto) {
                $opciones[] = ['value' => (string) $id, 'text' => $texto];
            }
            return $opciones;
        };
        $niveles = [];
        foreach ((array) Colaborador::create()->obtenerNiveles() as $n) {
            $niveles[] = ['value' => (string) $n['id'], 'text' => $n['numero'] . '. ' . $n['nombre']];
        }
        $niveles[] = ['value' => self::SIN_NIVEL, 'text' => 'Sin nivel asignado'];
        $grupos = [['value' => 'RESULTADO', 'label' => 'Resultado del período (todas las evaluaciones obligatorias)']];
        $estados = [];
        foreach (self::ESTADOS_EVALUACION as $codigo => $e) {
            $estados[] = ['value' => $codigo, 'text' => 'Resultado del período: ' . mb_strtolower($e[0], 'UTF-8'), 'optgroup' => 'RESULTADO'];
        }
        foreach ($this->componentesPeriodo($periodoId) as $comp) {
            $grupos[] = ['value' => 'EV_' . $comp['codigo'], 'label' => 'Evaluación: ' . $comp['nombre']];
            $usados = array_count_values(array_map(function ($c) use ($comp) {
                return $c['componentes'][$comp['codigo']];
            }, $colaboradores));
            foreach (self::ESTADOS_COMPONENTE as $codigo => $nombre) {
                // "En proceso" (solo funciones calificadas sin finalizar) y "No aplica" solo si alguien del periodo esta asi
                if (in_array($codigo, ['COMPLETA', 'PENDIENTE'], true) || !empty($usados[$codigo])) {
                    $estados[] = ['value' => $comp['codigo'] . ':' . $codigo, 'text' => $comp['nombre'] . ': ' . mb_strtolower($nombre, 'UTF-8'),
                        'optgroup' => 'EV_' . $comp['codigo']];
                }
            }
        }
        return ['empresas' => $lista($empresas), 'gerencias' => $lista($gerencias), 'areas' => $lista($areas), 'puestos' => $lista($puestos),
            'niveles' => $niveles, 'estados' => $estados, 'gruposEstado' => $grupos];
    }

    /* Apoyo -------------------------------------------------------------------------------------------------- */

    private function validarAcceso($usuarioId)
    {
        $fila = Pdi::create()->obtenerContextoUsuario($usuarioId);
        $perfiles = ObjectUtil::isEmpty($fila) ? [] : array_filter(explode(',', (string) $fila[0]['perfiles']));
        $permitidos = array_map('trim', explode(',', (string) ParametroSistema::create()->obtenerValor(ParametroSistema::INDICADORES_PERFILES_ACCESO, '2,4')));
        if (count(array_intersect($perfiles, $permitidos)) === 0) {
            throw new WarningException('Su perfil no tiene acceso al tablero de indicadores.');
        }
    }

    /** Periodos abiertos y cerrados, del mas reciente al mas antiguo. */
    private function listarPeriodos()
    {
        return array_values(array_filter((array) Periodo::create()->obtenerPeriodos(), function ($p) {
            return in_array((int) $p['estado'], [1, 3], true);
        }));
    }

    private function elegirPeriodo(array $periodos, $periodoId)
    {
        foreach ($periodos as $p) {
            if ((int) $p['id'] === (int) $periodoId) {
                return $p;
            }
        }
        foreach ($periodos as $p) {
            if ((int) $p['estado'] === 1) {
                return $p;
            }
        }
        return empty($periodos) ? null : $periodos[0];
    }

    private function buscarPeriodo($periodoId)
    {
        return $this->elegirPeriodo($this->listarPeriodos(), $periodoId);
    }

    /** El periodo inmediatamente anterior en la lista (ordenada del mas reciente al mas antiguo). */
    private function periodoAnterior(array $periodos, array $periodo)
    {
        foreach ($periodos as $i => $p) {
            if ((int) $p['id'] === (int) $periodo['id']) {
                return isset($periodos[$i + 1]) ? $periodos[$i + 1] : null;
            }
        }
        return null;
    }

    private function diasSeguimiento($periodoId)
    {
        $fila = Pdi::create()->obtenerConfiguracion($periodoId);
        return ObjectUtil::isEmpty($fila) || empty($fila[0]['dias_seguimiento']) ? self::DIAS_SEGUIMIENTO_DEFECTO : (int) $fila[0]['dias_seguimiento'];
    }

    private function conPorcentaje(array $grupos, $total)
    {
        foreach ($grupos as $i => $g) {
            $grupos[$i]['porcentaje'] = $this->porcentaje($g['total'], $total);
        }
        return $grupos;
    }

    private function porcentaje($parte, $total)
    {
        return $total > 0 ? round($parte * 100 / $total, 1) : 0;
    }

    private function limpio($texto)
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $texto));
    }

    private function slug($texto)
    {
        return trim(preg_replace('/[^A-Za-z0-9-]+/', '_', (string) $texto), '_');
    }
}
