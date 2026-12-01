<?php

require_once __DIR__ . '/FeedbackNegocio.php';

/**
 * Reporte de feedback (Feedback > Reporte de feedback), para Talento Humano: avance del feedback del periodo por
 * empresa, area y lider, tiempo hasta la lectura confirmada, avisos por correo y resultados de las preguntas cerradas
 * (escala y opciones) de los feedback entregados.
 *
 * Universo: el mismo del Proceso de feedback (registro de participantes del periodo y quienes ya tienen feedback).
 * Solo lo ven los perfiles de FEEDBACK_PERFILES_ADMINISTRACION. Los filtros (empresa, area, lider y estado) se aplican
 * aqui: la pantalla y el Excel muestran los mismos numeros.
 * Estado del reporte: el del feedback y, sin feedback, EVALUACION_PENDIENTE (con la regla FEEDBACK_EVALUACION aun no
 * puede recibirlo) o SIN_INICIAR (ya puede recibirlo y su lider aun no lo registra).
 */
class FeedbackReporteNegocio extends FeedbackNegocio
{
    const ESTADOS_REPORTE = [
        'EVALUACION_PENDIENTE' => 'Evaluación pendiente',
        'SIN_INICIAR' => 'Sin iniciar',
        'BORRADOR' => 'Borrador',
        'ENVIADO' => 'Enviado (sin ver)',
        'VISTO' => 'Visto sin confirmar',
        'CONFIRMADO' => 'Lectura confirmada',
    ];
    /** Feedback ya entregado al colaborador. */
    const ESTADOS_ENTREGADOS = ['ENVIADO', 'VISTO', 'CONFIRMADO'];
    const FILTROS = ['empresaId', 'areaId', 'liderId'];

    /**
     * @return FeedbackReporteNegocio
     */
    static function create()
    {
        return parent::create();
    }

    /**
     * Reporte del periodo (sin indicar, el abierto) con los filtros aplicados.
     *
     * @param array $filtros empresaId, areaId, liderId (0 = sin lider) y estado (clave de ESTADOS_REPORTE); vacio = todos
     */
    public function obtenerReporte($usuarioId, $periodoId, $filtros)
    {
        $reporte = $this->armarReporte($usuarioId, $periodoId, $filtros);
        // Las respuestas una por una solo se usan en el Excel; la pantalla muestra los resultados por pregunta
        unset($reporte['respuestas']);
        return $reporte;
    }

    /**
     * Feedback de un colaborador del reporte, completo (lo que registro el lider, las respuestas y la lectura), con el
     * resultado del 9Box. Consultarlo no lo marca como visto: eso solo pasa cuando lo abre el colaborador.
     */
    public function verFeedback($usuarioId, $feedbackId)
    {
        $this->validarAdministracion($usuarioId);
        $detalle = $this->obtenerDetalle($usuarioId, $feedbackId);
        unset($detalle['historial']);
        return $detalle;
    }

    /** Excel del reporte con los mismos filtros: resumen, por lider, por area, preguntas y detalle con las respuestas. */
    public function exportarReporte($usuarioId, $periodoId, $filtros)
    {
        $r = $this->armarReporte($usuarioId, $periodoId, $filtros);
        if (empty($r['periodoId'])) {
            throw new WarningException('No hay períodos con feedback para exportar.');
        }
        $grupo = function ($titulo, $detalle) {
            return [$titulo, $detalle, 'Colaboradores', 'Evaluación pendiente', 'Sin iniciar', 'Borrador', 'Entregados', '% entregados',
                'Lectura confirmada', '% confirmados', 'Días promedio hasta confirmar', 'Avisos por correo'];
        };
        $anchosGrupo = [36, 36, 14, 14, 12, 12, 12, 13, 14, 13, 16, 14];
        $libro = ExcelArchivoUtil::crearLibro('Resumen', ['Indicador', 'Valor', 'Qué mide'], $this->filasResumen($r), [34, 26, 100]);
        ExcelArchivoUtil::agregarHoja($libro, 'Por líder', $grupo('Líder directo', 'Áreas'), $this->filasGrupo($r['porLider']), $anchosGrupo);
        ExcelArchivoUtil::agregarHoja($libro, 'Por área', $grupo('Área', 'Empresa'), $this->filasGrupo($r['porArea']), $anchosGrupo);
        ExcelArchivoUtil::agregarHoja($libro, 'Preguntas', ['N°', 'Pregunta', 'Tipo', 'Respondidas', 'Resultado', 'Detalle'],
            $this->filasPreguntas($r['preguntas']), [6, 60, 12, 13, 26, 90]);
        list($cabeceras, $filas, $anchos) = $this->hojaDetalle($r);
        ExcelArchivoUtil::agregarHoja($libro, 'Detalle', $cabeceras, $filas, $anchos);
        $libro->setActiveSheetIndex(0);
        return ExcelArchivoUtil::libroABase64($libro, 'reporte_feedback_' . $r['periodo'] . '_' . date('Ymd_His') . '.xlsx');
    }

    /* Datos ------------------------------------------------------------------------------------------- */

    private function armarReporte($usuarioId, $periodoId, $filtros)
    {
        $this->validarAdministracion($usuarioId);
        $periodos = (array) Feedback::create()->listarPeriodos();
        $periodo = $this->elegirPeriodo($periodos, $periodoId);
        if ($periodo === null) {
            return ['periodos' => [], 'periodoId' => null, 'estados' => self::ESTADOS_REPORTE];
        }
        $todos = $this->colaboradoresReporte($periodo['id']);
        $filtros = $this->limpiarFiltros($filtros);
        $filas = array_values(array_filter($todos, function ($c) use ($filtros) {
            return $this->cumpleFiltros($c, $filtros);
        }));
        $entregados = [];
        foreach ($filas as $c) {
            if (in_array($c['estado_reporte'], self::ESTADOS_ENTREGADOS, true)) {
                $entregados[(int) $c['feedback_id']] = true;
            }
        }
        $respuestas = array_values(array_filter((array) Feedback::create()->listarRespuestasPeriodo($periodo['id']), function ($r) use ($entregados) {
            return isset($entregados[(int) $r['feedback_id']]);
        }));

        return [
            'periodos' => $periodos,
            'periodoId' => (int) $periodo['id'],
            'periodo' => $this->nombrePeriodo($periodo),
            'habilitado' => (int) $periodo['feedback_habilitado'] === 1,
            'requiereEvaluacion' => ResultadoEvaluacionNegocio::create()->reglaActiva($periodo['id'], self::REGLA_EVALUACION),
            'estados' => self::ESTADOS_REPORTE,
            'filtros' => $filtros,
            'opciones' => $this->opcionesFiltro($todos),
            'resumen' => $this->indicadores($filas),
            'porLider' => $this->agrupar($filas, 'lider_id', 'lider', 'Sin líder directo', 'area'),
            'porArea' => $this->agrupar($filas, 'area_id', 'area', 'Sin área', 'empresa'),
            'preguntas' => $this->resultadosPreguntas($respuestas),
            'colaboradores' => $filas,
            'respuestas' => $respuestas,
        ];
    }

    private function validarAdministracion($usuarioId)
    {
        if (!$this->obtenerContexto($usuarioId)['administracion']) {
            throw new WarningException('El reporte de feedback es solo para Talento Humano.');
        }
    }

    /** Colaboradores del periodo con su estado en el reporte (EVALUACION_PENDIENTE, SIN_INICIAR o el del feedback). */
    private function colaboradoresReporte($periodoId)
    {
        $colaboradores = $this->marcarEvaluacion((array) Feedback::create()->listarColaboradores($periodoId, null), $periodoId);
        foreach ($colaboradores as $i => $c) {
            $colaboradores[$i]['estado_reporte'] = $c['estado_feedback'] !== 'SIN_REGISTRAR' ? $c['estado_feedback']
                : ($c['evaluacion_completa'] ? 'SIN_INICIAR' : 'EVALUACION_PENDIENTE');
            $colaboradores[$i]['lider_id'] = (int) $c['lider_id'];
        }
        return $colaboradores;
    }

    /** Ids enteros (null = todos; liderId 0 = sin lider) y el estado si es valido. */
    private function limpiarFiltros($filtros)
    {
        $filtros = (array) $filtros;
        $limpios = [];
        foreach (self::FILTROS as $campo) {
            $valor = isset($filtros[$campo]) ? $filtros[$campo] : null;
            $limpios[$campo] = $valor === null || $valor === '' || !is_numeric($valor) ? null : (int) $valor;
        }
        $estado = isset($filtros['estado']) ? (string) $filtros['estado'] : '';
        $limpios['estado'] = isset(self::ESTADOS_REPORTE[$estado]) ? $estado : null;
        return $limpios;
    }

    private function cumpleFiltros(array $c, array $filtros)
    {
        return ($filtros['empresaId'] === null || (int) $c['empresa_id'] === $filtros['empresaId'])
            && ($filtros['areaId'] === null || (int) $c['area_id'] === $filtros['areaId'])
            && ($filtros['liderId'] === null || $c['lider_id'] === $filtros['liderId'])
            && ($filtros['estado'] === null || $c['estado_reporte'] === $filtros['estado']);
    }

    /** Empresas, areas (con su empresa) y lideres del periodo, sin filtrar, para los combos. */
    private function opcionesFiltro(array $colaboradores)
    {
        $empresas = $areas = $lideres = [];
        foreach ($colaboradores as $c) {
            if (!empty($c['empresa_id'])) {
                $empresas[(int) $c['empresa_id']] = ['id' => (int) $c['empresa_id'], 'nombre' => (string) $c['empresa']];
            }
            if (!empty($c['area_id'])) {
                $areas[(int) $c['area_id']] = ['id' => (int) $c['area_id'], 'nombre' => (string) $c['area'], 'empresaId' => (int) $c['empresa_id']];
            }
            $lideres[$c['lider_id']] = ['id' => $c['lider_id'], 'nombre' => $c['lider_id'] ? $this->nombre($c['lider']) : 'Sin líder directo'];
        }
        return ['empresas' => $this->ordenarPorNombre($empresas), 'areas' => $this->ordenarPorNombre($areas), 'lideres' => $this->ordenarPorNombre($lideres)];
    }

    /* Indicadores ------------------------------------------------------------------------------------- */

    /**
     * Conteo por estado del reporte y metricas: entregados (enviado, visto o confirmado) sobre el total, lectura
     * confirmada sobre los entregados, pendientes por jefe (sin iniciar + borrador) sobre los que ya pueden recibir
     * feedback, dias promedio entre el envio y la lectura confirmada y avisos por correo al colaborador.
     */
    private function indicadores(array $filas)
    {
        $conteo = array_fill_keys(array_keys(self::ESTADOS_REPORTE), 0);
        $dias = [];
        $avisos = $comentarios = 0;
        foreach ($filas as $c) {
            $conteo[$c['estado_reporte']]++;
            if ($c['dias_confirmacion'] !== null) {
                $dias[] = (int) $c['dias_confirmacion'];
            }
            $avisos += (int) $c['notificaciones'];
            $comentarios += trim((string) $c['comentario_colaborador']) === '' ? 0 : 1;
        }
        $total = count($filas);
        $entregados = $conteo['ENVIADO'] + $conteo['VISTO'] + $conteo['CONFIRMADO'];
        $habilitados = $total - $conteo['EVALUACION_PENDIENTE'];
        $pendientes = $conteo['SIN_INICIAR'] + $conteo['BORRADOR'];
        return [
            'total' => $total,
            'conteo' => $conteo,
            'entregados' => $entregados,
            'pctEntregados' => $this->porcentaje($entregados, $total),
            'confirmados' => $conteo['CONFIRMADO'],
            'pctConfirmados' => $this->porcentaje($conteo['CONFIRMADO'], $entregados),
            'sinConfirmar' => $conteo['ENVIADO'] + $conteo['VISTO'],
            'habilitados' => $habilitados,
            'pendientesJefe' => $pendientes,
            'pctPendientes' => $this->porcentaje($pendientes, $habilitados),
            'diasConfirmacion' => empty($dias) ? null : round(array_sum($dias) / count($dias), 1),
            'avisos' => $avisos,
            'conComentario' => $comentarios,
        ];
    }

    /**
     * Indicadores por lider o por area, de mas a menos pendientes. $campoDetalle: dato que se lista junto al nombre
     * (las areas del lider o la empresa del area).
     */
    private function agrupar(array $filas, $campoId, $campoNombre, $sinNombre, $campoDetalle)
    {
        $grupos = [];
        foreach ($filas as $c) {
            $id = (int) $c[$campoId];
            if (!isset($grupos[$id])) {
                $grupos[$id] = ['id' => $id, 'nombre' => $id ? $this->nombre($c[$campoNombre]) : $sinNombre, 'detalle' => [], 'filas' => []];
            }
            $grupos[$id]['filas'][] = $c;
            if (trim((string) $c[$campoDetalle]) !== '') {
                $grupos[$id]['detalle'][trim($c[$campoDetalle])] = true;
            }
        }
        $resultado = array_map(function ($g) {
            return array_merge(['id' => $g['id'], 'nombre' => $g['nombre'], 'detalle' => implode(', ', array_keys($g['detalle']))],
                $this->indicadores($g['filas']));
        }, array_values($grupos));
        usort($resultado, function ($a, $b) {
            return $b['pendientesJefe'] - $a['pendientesJefe'] ?: strcmp($a['nombre'], $b['nombre']);
        });
        return $resultado;
    }

    /**
     * Resultados de cada pregunta en los feedback entregados: escala (promedio y distribucion de 1 a 5), opciones
     * (cuantos marcaron cada opcion y las respuestas "Otras") y abiertas (cuantos respondieron; el texto va en el Excel).
     */
    private function resultadosPreguntas(array $respuestas)
    {
        $preguntas = [];
        foreach ($respuestas as $r) {
            $id = (int) $r['feedback_pregunta_id'];
            if (!isset($preguntas[$id])) {
                $preguntas[$id] = ['id' => $id, 'orden' => (int) $r['orden'], 'texto' => $r['texto_pregunta'], 'tipo' => $r['tipo'],
                    'etiquetaMinima' => $r['etiqueta_minima'], 'etiquetaMaxima' => $r['etiqueta_maxima'], 'feedbacks' => 0, 'respondidas' => 0,
                    'suma' => 0, 'distribucion' => array_fill(1, 5, 0), 'opciones' => [], 'otras' => []];
                foreach (preg_split('/\r?\n/', (string) $r['opciones']) as $opcion) {
                    if (trim($opcion) !== '') {
                        $preguntas[$id]['opciones'][trim($opcion)] = 0;
                    }
                }
            }
            $this->sumarRespuesta($preguntas[$id], $r);
        }
        $resultado = array_map(function ($p) {
            $opciones = [];
            foreach ($p['opciones'] as $texto => $cantidad) {
                $opciones[] = ['texto' => $texto, 'cantidad' => $cantidad, 'porcentaje' => $this->porcentaje($cantidad, $p['respondidas'])];
            }
            usort($opciones, function ($a, $b) {
                return $b['cantidad'] - $a['cantidad'];
            });
            $p['promedio'] = $p['tipo'] === 'ESCALA' && $p['respondidas'] > 0 ? round($p['suma'] / $p['respondidas'], 2) : null;
            $p['distribucion'] = array_values($p['distribucion']);
            $p['opciones'] = $opciones;
            unset($p['suma']);
            return $p;
        }, array_values($preguntas));
        usort($resultado, function ($a, $b) {
            return $a['orden'] - $b['orden'];
        });
        return $resultado;
    }

    private function sumarRespuesta(array &$pregunta, array $r)
    {
        $pregunta['feedbacks']++;
        if ($pregunta['tipo'] === 'ESCALA') {
            $valor = $r['respuesta_valor'] === null ? 0 : (int) $r['respuesta_valor'];
            if ($valor >= 1 && $valor <= 5) {
                $pregunta['respondidas']++;
                $pregunta['suma'] += $valor;
                $pregunta['distribucion'][$valor]++;
            }
            return;
        }
        $texto = trim((string) $r['respuesta_texto']);
        if ($texto === '') {
            return;
        }
        $pregunta['respondidas']++;
        if ($pregunta['tipo'] !== 'OPCIONES') {
            return;
        }
        foreach (preg_split('/\r?\n/', $texto) as $linea) {
            $linea = trim($linea);
            if (preg_match('/^otras\s*:\s*(.+)$/iu', $linea, $m)) {
                $pregunta['otras'][] = trim($m[1]);
            } elseif ($linea !== '') {
                $pregunta['opciones'][$linea] = (isset($pregunta['opciones'][$linea]) ? $pregunta['opciones'][$linea] : 0) + 1;
            }
        }
    }

    /* Excel ------------------------------------------------------------------------------------------- */

    private function filasResumen(array $r)
    {
        $s = $r['resumen'];
        $filtros = $this->textoFiltros($r);
        $filas = [['Período', $r['periodo'], ''], ['Filtros', $filtros === '' ? 'Todos los colaboradores' : $filtros, ''],
            ['Colaboradores', $s['total'], 'Registro de participantes del período y quienes ya tienen feedback (mismo universo del Proceso de feedback).'],
            ['Feedback entregados', $s['entregados'] . ' (' . $s['pctEntregados'] . '%)', 'Enviados al colaborador (enviado, visto o con lectura confirmada), sobre el total de colaboradores.'],
            ['Lectura confirmada', $s['confirmados'] . ' (' . $s['pctConfirmados'] . '%)', 'Feedback cuya lectura confirmó el colaborador, sobre los entregados.'],
            ['Pendientes por jefe', $s['pendientesJefe'] . ' (' . $s['pctPendientes'] . '%)', 'Sin iniciar (ya pueden recibir feedback) y en borrador, sobre los colaboradores que ya pueden recibirlo.'],
            ['Días promedio hasta confirmar', $s['diasConfirmacion'] === null ? '-' : $s['diasConfirmacion'], 'Días entre el envío del feedback y la lectura confirmada.'],
            ['Avisos por correo', $s['avisos'], 'Correos al colaborador: el aviso al enviar el feedback y los recordatorios para confirmar la lectura.'],
            ['Con comentario del colaborador', $s['conComentario'], 'Feedback en que el colaborador dejó un comentario al confirmar la lectura.']];
        foreach (self::ESTADOS_REPORTE as $clave => $nombre) {
            $filas[] = ['Estado: ' . $nombre, $s['conteo'][$clave], $this->definicionEstado($clave)];
        }
        return $filas;
    }

    private function filasGrupo(array $grupos)
    {
        return array_map(function ($g) {
            return [$g['nombre'], $g['detalle'], $g['total'], $g['conteo']['EVALUACION_PENDIENTE'], $g['conteo']['SIN_INICIAR'],
                $g['conteo']['BORRADOR'], $g['entregados'], $g['pctEntregados'], $g['confirmados'], $g['pctConfirmados'],
                $g['diasConfirmacion'] === null ? '' : $g['diasConfirmacion'], $g['avisos']];
        }, $grupos);
    }

    private function filasPreguntas(array $preguntas)
    {
        $tipos = ['ESCALA' => 'Escala 1-5', 'OPCIONES' => 'Opciones', 'ABIERTA' => 'Abierta'];
        return array_map(function ($p) use ($tipos) {
            if ($p['tipo'] === 'ESCALA') {
                $resultado = $p['promedio'] === null ? '-' : 'Promedio ' . $p['promedio'];
                $detalle = implode(' · ', array_map(function ($cantidad, $i) {
                    return ($i + 1) . ': ' . $cantidad;
                }, $p['distribucion'], array_keys($p['distribucion'])));
            } elseif ($p['tipo'] === 'OPCIONES') {
                $resultado = empty($p['opciones']) ? '-' : 'Más marcada: ' . $p['opciones'][0]['texto'];
                $detalle = implode(' · ', array_map(function ($o) {
                    return $o['texto'] . ': ' . $o['cantidad'] . ' (' . $o['porcentaje'] . '%)';
                }, $p['opciones'])) . (empty($p['otras']) ? '' : ' · Otras: ' . implode('; ', $p['otras']));
            } else {
                $resultado = 'Texto libre';
                $detalle = 'Las respuestas están en la hoja Detalle.';
            }
            return [$p['orden'], $p['texto'], isset($tipos[$p['tipo']]) ? $tipos[$p['tipo']] : $p['tipo'],
                $p['respondidas'] . ' de ' . $p['feedbacks'], $resultado, $detalle];
        }, $preguntas);
    }

    /** Hoja de detalle: un colaborador por fila con su feedback y una columna por pregunta. */
    private function hojaDetalle(array $r)
    {
        $porFeedback = [];
        foreach ($r['respuestas'] as $respuesta) {
            $porFeedback[(int) $respuesta['feedback_id']][(int) $respuesta['feedback_pregunta_id']] = $respuesta['tipo'] === 'ESCALA'
                ? ($respuesta['respuesta_valor'] === null ? '' : (int) $respuesta['respuesta_valor'])
                : str_replace("\n", '; ', (string) $respuesta['respuesta_texto']);
        }
        $cabeceras = ['Documento', 'Colaborador', 'Puesto', 'Nivel', 'Empresa', 'Área', 'Sub-área', 'Líder directo', 'Estado',
            'Fecha de reunión', 'Fecha de seguimiento', 'Enviado', 'Visto', 'Lectura confirmada', 'Días hasta confirmar',
            'Avisos por correo', 'Comentario del colaborador'];
        $anchos = [12, 36, 30, 24, 22, 26, 26, 32, 22, 13, 13, 16, 16, 16, 12, 11, 40];
        foreach ($r['preguntas'] as $p) {
            $cabeceras[] = $p['texto'];
            $anchos[] = $p['tipo'] === 'ESCALA' ? 16 : 45;
        }
        $filas = [];
        foreach ($r['colaboradores'] as $c) {
            $fila = [$c['documento_numero'], $this->nombre($c['nombres']), (string) $c['puesto'], (string) $c['nivel'], (string) $c['empresa'],
                (string) $c['area'], (string) $c['sub_area'], $c['lider_id'] ? $this->nombre($c['lider']) : '',
                self::ESTADOS_REPORTE[$c['estado_reporte']], (string) $c['fecha_reunion'], (string) $c['fecha_seguimiento'],
                (string) $c['fecha_envio'], (string) $c['fecha_visto'], (string) $c['fecha_confirmacion'],
                $c['dias_confirmacion'] === null ? '' : (int) $c['dias_confirmacion'], (int) $c['notificaciones'], (string) $c['comentario_colaborador']];
            $respuestas = isset($porFeedback[(int) $c['feedback_id']]) ? $porFeedback[(int) $c['feedback_id']] : [];
            foreach ($r['preguntas'] as $p) {
                $fila[] = isset($respuestas[$p['id']]) ? $respuestas[$p['id']] : '';
            }
            $filas[] = $fila;
        }
        return [$cabeceras, $filas, $anchos];
    }

    /** "Empresa: X · Área: Y · Líder: Z · Estado: W" con los filtros aplicados (vacio sin filtros). */
    private function textoFiltros(array $r)
    {
        $nombres = function ($lista, $id) {
            foreach ($lista as $item) {
                if ($item['id'] === $id) {
                    return $item['nombre'];
                }
            }
            return (string) $id;
        };
        $f = $r['filtros'];
        $partes = [];
        if ($f['empresaId'] !== null) {
            $partes[] = 'Empresa: ' . $nombres($r['opciones']['empresas'], $f['empresaId']);
        }
        if ($f['areaId'] !== null) {
            $partes[] = 'Área: ' . $nombres($r['opciones']['areas'], $f['areaId']);
        }
        if ($f['liderId'] !== null) {
            $partes[] = 'Líder: ' . $nombres($r['opciones']['lideres'], $f['liderId']);
        }
        if ($f['estado'] !== null) {
            $partes[] = 'Estado: ' . self::ESTADOS_REPORTE[$f['estado']];
        }
        return implode(' · ', $partes);
    }

    private function definicionEstado($estado)
    {
        $definiciones = [
            'EVALUACION_PENDIENTE' => 'Sin feedback y con la evaluación del período incompleta (regla del período: el feedback se registra con la evaluación completa).',
            'SIN_INICIAR' => 'Sin feedback y ya puede recibirlo: su líder aún no lo registra.',
            'BORRADOR' => 'Registrado por el líder y aún no enviado al colaborador.',
            'ENVIADO' => 'Enviado al colaborador, que aún no lo abre.',
            'VISTO' => 'El colaborador lo abrió y aún no confirma la lectura.',
            'CONFIRMADO' => 'El colaborador confirmó la lectura.',
        ];
        return $definiciones[$estado];
    }

    /* Apoyo ------------------------------------------------------------------------------------------- */

    private function porcentaje($parte, $total)
    {
        return $total > 0 ? (int) round($parte * 100 / $total) : 0;
    }

    private function nombrePeriodo(array $periodo)
    {
        return $periodo['anio'] . ((int) $periodo['numero'] > 1 ? '-' . $periodo['numero'] : '');
    }

    /** Los nombres que llegan de SAP traen espacios repetidos o al final. */
    private function nombre($texto)
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $texto));
    }

    private function ordenarPorNombre(array $lista)
    {
        $lista = array_values($lista);
        usort($lista, function ($a, $b) {
            return strcmp($a['nombre'], $b['nombre']);
        });
        return $lista;
    }
}
