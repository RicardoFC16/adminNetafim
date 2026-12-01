<?php

require_once __DIR__ . '/../../modelo/9box/Notificacion.php';
require_once __DIR__ . '/../../modelo/9box/ParametroSistema.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';
require_once __DIR__ . '/../../util/PlantillaCorreoUtil.php';
require_once __DIR__ . '/ResultadoEvaluacionNegocio.php';
require_once __DIR__ . '/FeedbackNegocio.php';

/**
 * Avisos por correo antes del vencimiento (tarea diaria script/ScriptAvisosVencimiento):
 *   - Evaluaciones pendientes: dias antes del fin del periodo (NOTIFICACION_EVALUACION_DIAS) se avisa a cada evaluador,
 *     en un solo correo, lo que le falta de sus colaboradores: al lider directo, los componentes de la composicion del
 *     periodo y el feedback; al evaluador asignado, las competencias que debe responder. Lo pendiente sale de
 *     ResultadoEvaluacionNegocio (mismas reglas que el resultado).
 *   - PDI: antes de la fecha de cumplimiento de cada accion de un plan vigente (NOTIFICACION_PDI_DIAS; acta del
 *     16/10/2026: "1M,7,1" = un mes, una semana y un dia antes), al colaborador con copia a su lider. Si el colaborador
 *     no tiene correo, le llega a su lider. Los plazos aceptan dias (7), semanas (1S) o meses calendario (1M).
 * Cada aviso se registra (notificacion_aviso) y no se repite: si la tarea no corre un dia, al siguiente se envia el
 * aviso del plazo que corresponde (faltan 6 dias -> aviso de 7), sin enviar los anteriores. Los correos se encolan en
 * email_envio y los envia la tarea ScripEmailEnvio.
 */
class NotificacionNegocio extends ModeloNegocioBase
{
    const TIPO_EVALUACION = 'EVALUACION_PENDIENTE';
    const TIPO_PDI = 'PDI_ACTIVIDAD';

    const PARAMETRO_EVALUACION_DIAS = 'NOTIFICACION_EVALUACION_DIAS';
    const PARAMETRO_EVALUACION_CC = 'NOTIFICACION_EVALUACION_CC';
    const PARAMETRO_PDI_DIAS = 'NOTIFICACION_PDI_DIAS';
    const PARAMETRO_PDI_CC = 'NOTIFICACION_PDI_CC';
    const PARAMETRO_URL_SISTEMA = 'NOTIFICACION_URL_SISTEMA';

    /** Regla del periodo que habilita el feedback (Configuración por período > Reglas). */
    const REGLA_FEEDBACK = 'FEEDBACK';
    /** Componente que responde el evaluador asignado; los demas los evalua el lider directo. */
    const COMPONENTE_ASIGNADO = 'COMPETENCIAS_ASIGNADO';
    /** Estados de un componente (ResultadoEvaluacionNegocio::calcular) que aun requieren al evaluador. */
    const ESTADOS_PENDIENTES = ['PENDIENTE', 'EN_PROCESO'];
    /** Feedback que el lider aun no envia al colaborador. */
    const FEEDBACK_PENDIENTE = ['SIN_REGISTRAR', 'BORRADOR'];

    /**
     * @return NotificacionNegocio
     */
    static function create()
    {
        return parent::create();
    }

    /**
     * Encola los avisos del dia. $fecha (Y-m-d) es la fecha de referencia; sin indicar, hoy.
     *
     * @return array ['evaluaciones' => resumen, 'pdi' => resumen] (ver resumenVacio)
     */
    public function enviarAvisos($fecha = null)
    {
        $fecha = $this->fechaReferencia($fecha);
        return [
            'evaluaciones' => $this->avisarEvaluacionesPendientes($fecha),
            'pdi' => $this->avisarPdiPorVencer($fecha),
        ];
    }

    /* Evaluaciones pendientes ------------------------------------------------------------------------ */

    public function avisarEvaluacionesPendientes($fecha = null)
    {
        $fecha = $this->fechaReferencia($fecha);
        $resumen = $this->resumenVacio();
        $plazos = $this->plazosConfigurados(self::PARAMETRO_EVALUACION_DIAS);
        foreach ($plazos ? (array) Notificacion::create()->listarPeriodosAbiertos($fecha) : [] as $periodo) {
            $plazo = $this->plazoAplicable((int) $periodo['dias_restantes'], $this->diasDePlazos($plazos, $periodo['fecha_fin']));
            if ($plazo === null) {
                continue;
            }
            $evaluadores = $this->pendientesPorEvaluador($periodo['id'], $resumen);
            foreach ($evaluadores as $evaluador) {
                // Un aviso que falla no detiene a los demas; se informa en el resumen y se reintenta al dia siguiente
                try {
                    $this->avisarEvaluador($periodo, $plazo, $evaluador, $resumen);
                } catch (Exception $e) {
                    $resumen['errores'][] = $evaluador['nombres'] . ': ' . $e->getMessage();
                }
            }
        }
        return $resumen;
    }

    /**
     * Evaluadores del periodo con lo que les falta: persona_id => ['persona_id', 'nombres', 'correo', 'empresa_id',
     * 'colaboradores' => [['nombres', 'puesto', 'pendientes' => [...]], ...]]. Los colaboradores sin lider directo se
     * informan en el resumen (sinEvaluador).
     */
    private function pendientesPorEvaluador($periodoId, array &$resumen)
    {
        $resultados = ResultadoEvaluacionNegocio::create();
        $nombres = $this->nombresComponentes($resultados->obtenerComposicion($periodoId));
        $feedbackActivo = $resultados->reglaActiva($periodoId, self::REGLA_FEEDBACK);
        $feedbackConEvaluacion = $resultados->reglaActiva($periodoId, FeedbackNegocio::REGLA_EVALUACION);

        $evaluadores = [];
        foreach ((array) Notificacion::create()->listarParticipantes($periodoId) as $p) {
            $resultado = $resultados->obtenerResultado($p['usuario_id'], $periodoId);
            if ($resultado === null) {
                $resultado = $resultados->resultadoSinEvaluaciones($p['categoria_id'], $periodoId);
            }
            $paraLider = [];
            $paraAsignado = [];
            foreach ($resultado['componentes_estado'] as $codigo => $estado) {
                if (!in_array($estado, self::ESTADOS_PENDIENTES, true)) {
                    continue;
                }
                $texto = $nombres[$codigo] . ($estado === 'EN_PROCESO' ? ' (en proceso)' : '');
                if ($codigo !== self::COMPONENTE_ASIGNADO) {
                    $paraLider[] = $texto;
                } elseif (!empty($p['asignado_id'])) {
                    $paraAsignado[] = $texto;
                } else {
                    // Sin evaluador asignado: lo asigna el lider en la evaluacion de competencias
                    $paraLider[] = $texto . ': asignar evaluador';
                }
            }
            if ($feedbackActivo && in_array($p['feedback_estado'], self::FEEDBACK_PENDIENTE, true)) {
                $paraLider[] = 'Feedback' . ($feedbackConEvaluacion && !$resultado['resultado_completo'] ? ' (al completar la evaluación)'
                        : ($p['feedback_estado'] === 'BORRADOR' ? ' (en borrador)' : ''));
            }

            if (!empty($paraLider) && empty($p['lider_id'])) {
                $resumen['sinEvaluador'][] = $this->nombre($p['nombres']);
            } elseif (!empty($paraLider)) {
                $this->agregarPendiente($evaluadores, $p['lider_id'], $p['lider'], $p['lider_correo'], $p['lider_empresa_id'], $p, $paraLider);
            }
            if (!empty($paraAsignado)) {
                $this->agregarPendiente($evaluadores, $p['asignado_id'], $p['asignado'], $p['asignado_correo'], $p['asignado_empresa_id'], $p, $paraAsignado);
            }
        }
        return $evaluadores;
    }

    private function agregarPendiente(array &$evaluadores, $personaId, $nombres, $correo, $empresaId, array $colaborador, array $pendientes)
    {
        $personaId = (int) $personaId;
        if (!isset($evaluadores[$personaId])) {
            $evaluadores[$personaId] = ['persona_id' => $personaId, 'nombres' => $this->nombre($nombres),
                'correo' => trim((string) $correo), 'empresa_id' => $empresaId ?: 1, 'colaboradores' => []];
        }
        $evaluadores[$personaId]['colaboradores'][] = ['nombres' => $this->nombre($colaborador['nombres']),
            'puesto' => (string) $colaborador['puesto'], 'pendientes' => $pendientes];
    }

    private function avisarEvaluador(array $periodo, $plazo, array $evaluador, array &$resumen)
    {
        $notificacion = Notificacion::create();
        if ($notificacion->avisoEnviado(self::TIPO_EVALUACION, $periodo['id'], $evaluador['persona_id'], $plazo, $periodo['fecha_fin'])) {
            $resumen['repetidos']++;
            return;
        }
        if (!$this->correoValido($evaluador['correo'])) {
            $resumen['sinCorreo'][] = $evaluador['nombres'];
            return;
        }
        $restantes = (int) $periodo['dias_restantes'];
        $copia = $this->listaCopia($this->parametro(self::PARAMETRO_EVALUACION_CC), [], $evaluador['correo']);
        $asunto = 'Evaluaciones pendientes: ' . mb_strtolower($this->textoCierre($restantes), 'UTF-8') . ' ' . $periodo['periodo'];
        $emailId = $notificacion->encolarCorreo($evaluador['correo'], $copia, $asunto, $this->cuerpoEvaluaciones($periodo, $evaluador));
        $detalle = count($evaluador['colaboradores']) . ' colaborador(es): ' . implode(', ', array_column($evaluador['colaboradores'], 'nombres'));
        $notificacion->registrarAviso(self::TIPO_EVALUACION, $periodo['id'], $evaluador['persona_id'], $plazo, $periodo['fecha_fin'],
            $restantes, $evaluador['correo'], $copia, $detalle, $emailId);
        $resumen['avisos']++;
        $resumen['detalle'][] = $evaluador['nombres'] . ' (' . $evaluador['correo'] . '): ' . $detalle;
    }

    private function cuerpoEvaluaciones(array $periodo, array $evaluador)
    {
        $e = 'PlantillaCorreoUtil::e';
        $filas = [];
        foreach ($evaluador['colaboradores'] as $c) {
            $filas[] = [$c['nombres'], 'Pendiente: ' . implode(', ', $c['pendientes']), $c['puesto']];
        }
        $total = count($evaluador['colaboradores']);
        $contenido = PlantillaCorreoUtil::parrafo('<b>Estimado(a) ' . $e($evaluador['nombres']) . ':</b>')
            . PlantillaCorreoUtil::parrafo('El período <b>' . $e($periodo['periodo']) . '</b> cierra el <b>' . $this->fechaTexto($periodo['fecha_fin'])
                . '</b>. Aún tiene evaluaciones pendientes de <b>' . $total . ($total === 1 ? ' colaborador' : ' colaboradores') . '</b>:')
            . PlantillaCorreoUtil::tarjeta('Evaluaciones pendientes', $filas)
            . PlantillaCorreoUtil::parrafo('Ingrese al módulo ' . Configuraciones::NOMBRE_PLATAFORMA . ' para completarlas antes del cierre. Si ya las completó, no considere este aviso.', true);
        return PlantillaCorreoUtil::armar($evaluador['empresa_id'], 'EVALUACIÓN DE DESEMPEÑO · PERÍODO ' . $periodo['periodo'],
            $this->textoCierre((int) $periodo['dias_restantes']), $contenido, 'Ingresar al módulo ' . Configuraciones::NOMBRE_PLATAFORMA, $this->urlSistema());
    }

    /* PDI: acciones por vencer ------------------------------------------------------------------------ */

    public function avisarPdiPorVencer($fecha = null)
    {
        $fecha = $this->fechaReferencia($fecha);
        $resumen = $this->resumenVacio();
        $plazos = $this->plazosConfigurados(self::PARAMETRO_PDI_DIAS);
        if (empty($plazos)) {
            return $resumen;
        }
        $notificacion = Notificacion::create();
        $planes = [];
        foreach ((array) $notificacion->listarActividadesPdi($fecha, $this->diasMaximos($plazos)) as $a) {
            // "1M" es un mes calendario antes de la fecha de cumplimiento de cada accion (28 a 31 dias)
            $plazo = $this->plazoAplicable((int) $a['dias_restantes'], $this->diasDePlazos($plazos, $a['fecha_cumplimiento']));
            if ($plazo === null) {
                continue;
            }
            if ($notificacion->avisoEnviado(self::TIPO_PDI, $a['actividad_id'], $a['persona_id'], $plazo, $a['fecha_cumplimiento'])) {
                $resumen['repetidos']++;
                continue;
            }
            $a['plazo'] = $plazo;
            $planes[(int) $a['pdi_id']][] = $a;
        }
        foreach ($planes as $actividades) {
            try {
                $this->avisarPlan($actividades, $resumen);
            } catch (Exception $e) {
                $resumen['errores'][] = $this->nombre($actividades[0]['nombres']) . ': ' . $e->getMessage();
            }
        }
        return $resumen;
    }

    /**
     * Un correo por plan con sus acciones por vencer, al colaborador con copia a su lider; cada accion queda registrada
     * con su plazo. Si el colaborador no tiene un correo valido, el aviso le llega igual a su lider.
     */
    private function avisarPlan(array $actividades, array &$resumen)
    {
        $plan = $actividades[0];
        $nombre = $this->nombre($plan['nombres']);
        $correo = trim((string) $plan['correo_electronico']);
        $paraLider = !$this->correoValido($correo);
        if ($paraLider) {
            $resumen['sinCorreo'][] = $nombre;
            $correo = trim((string) $plan['lider_correo']);
            if (!$this->correoValido($correo)) {
                return;
            }
        }
        $copia = $this->listaCopia($this->parametro(self::PARAMETRO_PDI_CC), [$plan['lider_correo']], $correo);
        $total = count($actividades);
        $asunto = 'Recordatorio PDI: ' . ($total === 1 ? 'una acción vence en ' . $this->textoDias((int) $plan['dias_restantes'])
                : $total . ' acciones por vencer') . ' - Período ' . $plan['periodo'] . ($paraLider ? ' - ' . $nombre : '');
        $emailId = Notificacion::create()->encolarCorreo($correo, $copia, $asunto, $this->cuerpoPdi($actividades, $paraLider));
        foreach ($actividades as $a) {
            Notificacion::create()->registrarAviso(self::TIPO_PDI, $a['actividad_id'], $a['persona_id'], $a['plazo'], $a['fecha_cumplimiento'],
                (int) $a['dias_restantes'], $correo, $copia, $this->recortar($a['actividad'], 200), $emailId);
        }
        $resumen['avisos']++;
        $resumen['detalle'][] = $nombre . ' (' . $correo . ($copia === '' ? '' : '; CC ' . $copia) . '): ' . $total . ' acción(es)';
    }

    /** $paraLider: el colaborador no tiene correo y el aviso se envia solo a su lider, para que se lo haga llegar. */
    private function cuerpoPdi(array $actividades, $paraLider = false)
    {
        $e = 'PlantillaCorreoUtil::e';
        $plan = $actividades[0];
        $filas = [];
        foreach ($actividades as $a) {
            $filas[] = [$this->recortar($a['actividad'], 180),
                ($a['competencia'] ? 'Competencia: ' . $a['competencia'] . ' · ' : '') . ($a['dimension'] ? $a['dimension'] . ' · ' : '')
                . 'Avance ' . (int) $a['avance'] . '%',
                (int) $a['dias_restantes'] === 0 ? 'vence hoy'
                    : 'vence el ' . $this->fechaTexto($a['fecha_cumplimiento']) . ' (en ' . $this->textoDias((int) $a['dias_restantes']) . ')'];
        }
        $lider = $this->nombre($plan['lider']);
        $contenido = ($paraLider ? PlantillaCorreoUtil::parrafo('<b>Estimado(a) ' . $e($lider) . ':</b> ' . $e($this->nombre($plan['nombres']))
                . ' no tiene un correo válido registrado; le enviamos a usted este aviso para que se lo haga llegar.', true) : '')
            . PlantillaCorreoUtil::parrafo('<b>Estimado(a) ' . $e($this->nombre($plan['nombres'])) . ':</b>')
            . PlantillaCorreoUtil::parrafo('Se acerca la fecha de cumplimiento de ' . (count($actividades) === 1 ? 'una acción' : 'las siguientes acciones')
                . ' de su Plan de Desarrollo Individual del período <b>' . $e($plan['periodo']) . '</b>:')
            . PlantillaCorreoUtil::tarjeta('Acciones por vencer', $filas)
            . PlantillaCorreoUtil::parrafo('Registre el avance de cada acción y sus evidencias en PDI > PDI 70-20-10.'
                . ($lider === '' ? '' : ' Su líder <b>' . $e($lider) . '</b> recibe copia de este aviso para acompañarlo.'), true);
        return PlantillaCorreoUtil::armar($plan['empresa_id'] ?: 1, 'PDI 70-20-10 · PERÍODO ' . $plan['periodo'],
            count($actividades) === 1 ? 'Una acción de su PDI vence pronto' : 'Acciones de su PDI por vencer', $contenido, 'Ver mi plan', $this->urlSistema());
    }

    /* Apoyo ------------------------------------------------------------------------------------------- */

    /**
     * Plazo configurado al que corresponde el aviso: el menor plazo que aun no se supera (faltan 6 con plazos 15,7,3,1
     * -> 7). null si aun falta mas que el mayor plazo o si ya vencio.
     */
    private function plazoAplicable($restantes, array $dias)
    {
        if ($restantes < 0) {
            return null;
        }
        foreach ($dias as $plazo) {
            if ($plazo >= $restantes) {
                return $plazo;
            }
        }
        return null;
    }

    /**
     * Plazos del parametro separados por coma: "7" o "7D" = dias, "1S" = semanas, "1M" = meses calendario
     * (p. ej. "1M,7,1": un mes, una semana y un dia antes). Vacio = sin avisos.
     *
     * @return array [['cantidad' => n, 'unidad' => 'D'|'S'|'M'], ...]
     */
    private function plazosConfigurados($codigo)
    {
        $plazos = [];
        foreach (explode(',', $this->parametro($codigo)) as $valor) {
            if (preg_match('/^\s*(\d+)\s*([DSM]?)\s*$/i', $valor, $m)) {
                $plazos[] = ['cantidad' => (int) $m[1], 'unidad' => strtoupper($m[2]) ?: 'D'];
            }
        }
        return $plazos;
    }

    /** Dias de cada plazo antes de $fechaLimite (Y-m-d), sin repetir y de menor a mayor. */
    private function diasDePlazos(array $plazos, $fechaLimite)
    {
        $dias = [];
        foreach ($plazos as $p) {
            if ($p['unidad'] === 'M') {
                $limite = new DateTime($fechaLimite);
                $dias[] = (int) $this->restarMeses($limite, $p['cantidad'])->diff($limite)->days;
            } else {
                $dias[] = $p['cantidad'] * ($p['unidad'] === 'S' ? 7 : 1);
            }
        }
        $dias = array_values(array_unique($dias));
        sort($dias);
        return $dias;
    }

    /** Mayor anticipacion posible de los plazos (un mes = hasta 31 dias): ventana de busqueda de las acciones. */
    private function diasMaximos(array $plazos)
    {
        return max(array_map(function ($p) {
            return $p['cantidad'] * ($p['unidad'] === 'M' ? 31 : ($p['unidad'] === 'S' ? 7 : 1));
        }, $plazos));
    }

    /** $fecha menos $meses meses calendario; si el dia no existe en ese mes, su ultimo dia (31/03 - 1 mes = 28/02). */
    private function restarMeses(DateTime $fecha, $meses)
    {
        $total = (int) $fecha->format('Y') * 12 + (int) $fecha->format('n') - 1 - $meses;
        $anio = intdiv($total, 12);
        $mes = $total % 12 + 1;
        $dia = min((int) $fecha->format('j'), (int) (new DateTime(sprintf('%04d-%02d-01', $anio, $mes)))->format('t'));
        return new DateTime(sprintf('%04d-%02d-%02d', $anio, $mes, $dia));
    }

    /** Correos validos del parametro y de $otros, sin repetir ni incluir al destinatario principal ("a;b"). */
    private function listaCopia($parametro, array $otros, $destinatario)
    {
        $correos = [];
        foreach (array_merge(explode(';', str_replace(',', ';', (string) $parametro)), $otros) as $correo) {
            $correo = trim((string) $correo);
            if ($this->correoValido($correo) && strcasecmp($correo, $destinatario) !== 0) {
                $correos[strtolower($correo)] = $correo;
            }
        }
        return implode(';', $correos);
    }

    private function resumenVacio()
    {
        return ['avisos' => 0, 'repetidos' => 0, 'sinCorreo' => [], 'sinEvaluador' => [], 'errores' => [], 'detalle' => []];
    }

    /** Codigo del componente => nombre (composicion del periodo). */
    private function nombresComponentes(array $composicion)
    {
        $nombres = [];
        foreach ($composicion as $eje) {
            foreach ($eje['componentes'] as $componente) {
                $nombres[$componente['codigo']] = $componente['nombre'];
            }
        }
        return $nombres;
    }

    private function fechaReferencia($fecha)
    {
        if (ObjectUtil::isEmpty($fecha)) {
            return date('Y-m-d');
        }
        $valida = DateTime::createFromFormat('Y-m-d', $fecha);
        if (!$valida || $valida->format('Y-m-d') !== $fecha) {
            throw new WarningException('La fecha de referencia debe tener el formato AAAA-MM-DD.');
        }
        return $fecha;
    }

    /** Boton de los correos: la URL de la peticion web o, en la tarea programada, la del parametro. */
    private function urlSistema()
    {
        $url = PlantillaCorreoUtil::urlSistema();
        return $url !== '' ? $url : $this->parametro(self::PARAMETRO_URL_SISTEMA);
    }

    private function parametro($codigo)
    {
        return trim((string) ParametroSistema::create()->obtenerValor($codigo, ''));
    }

    private function correoValido($correo)
    {
        return filter_var(trim((string) $correo), FILTER_VALIDATE_EMAIL) !== false;
    }

    /** Los nombres que llegan de SAP traen espacios repetidos o al final. */
    private function nombre($texto)
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $texto));
    }

    private function recortar($texto, $largo)
    {
        $texto = trim((string) $texto);
        return mb_strlen($texto, 'UTF-8') > $largo ? mb_substr($texto, 0, $largo - 1, 'UTF-8') . '…' : $texto;
    }

    private function fechaTexto($fecha)
    {
        return date('d/m/Y', strtotime($fecha));
    }

    /** "Faltan 7 días para el cierre del período", "Falta 1 día..." o "Hoy cierra el período". */
    private function textoCierre($dias)
    {
        return $dias === 0 ? 'Hoy cierra el período'
            : ($dias === 1 ? 'Falta 1 día' : 'Faltan ' . $dias . ' días') . ' para el cierre del período';
    }

    private function textoDias($dias)
    {
        return $dias === 0 ? 'hoy' : ($dias === 1 ? '1 día' : $dias . ' días');
    }
}
