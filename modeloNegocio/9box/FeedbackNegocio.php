<?php

require_once __DIR__ . '/../../modelo/9box/Feedback.php';
require_once __DIR__ . '/../../modelo/9box/ParametroSistema.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';
require_once __DIR__ . '/../../modeloNegocio/core/ValidacionesNegocio.php';
require_once __DIR__ . '/../../util/ExcelArchivoUtil.php';
require_once __DIR__ . '/../../util/PlantillaCorreoUtil.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/ResultadoEvaluacionNegocio.php';
require_once __DIR__ . '/NineBoxNegocio.php';

/**
 * Proceso de feedback (lider o administracion) y Mi feedback (colaborador).
 *
 * Alcance: los perfiles del parametro FEEDBACK_PERFILES_ADMINISTRACION ven a todos los colaboradores;
 * los demas solo a las personas de las que son lider directo (fn_persona_lider_directo).
 * Flujo: BORRADOR -> ENVIADO -> VISTO -> CONFIRMADO. Al enviar se avisa por correo al colaborador; mientras no
 * confirme la lectura se le pueden enviar recordatorios (fecha y cantidad en feedback.fecha_notificacion / notificaciones).
 * Al confirmar la lectura se avisa por correo a su jefe con el comentario del colaborador (FEEDBACK_AVISO_LECTURA_LIDER).
 */
class FeedbackNegocio extends ModeloNegocioBase
{
    use ValidacionesNegocio;

    const LARGO_TEXTO = 1000;
    /** Regla del periodo: el feedback se registra cuando la evaluacion del colaborador esta completa. */
    const REGLA_EVALUACION = 'FEEDBACK_EVALUACION';
    const ESTADOS = ['SIN_REGISTRAR', 'BORRADOR', 'ENVIADO', 'VISTO', 'CONFIRMADO'];
    /** Estados en los que el colaborador ya recibio el feedback y aun no confirma la lectura (se le puede recordar). */
    const ESTADOS_POR_CONFIRMAR = ['ENVIADO', 'VISTO'];

    /**
     * @return FeedbackNegocio
     */
    static function create()
    {
        return parent::create();
    }

    /* Proceso de feedback --------------------------------------------------------------------- */

    /**
     * Periodos con feedback, colaboradores a cargo del usuario con el estado de su feedback e indicadores.
     */
    public function obtenerPanel($usuarioId, $periodoId)
    {
        $contexto = $this->obtenerContexto($usuarioId);
        $periodos = (array) Feedback::create()->listarPeriodos();
        $periodo = $this->elegirPeriodo($periodos, $periodoId);

        $liderId = $contexto['administracion'] ? null : $contexto['personaId'];
        $colaboradores = $periodo === null ? [] : $this->marcarEvaluacion((array) Feedback::create()->listarColaboradores($periodo['id'], $liderId), $periodo['id']);
        $anterior = $periodo === null ? null : $this->periodoAnterior($periodos, $periodo['id']);
        $opcionPreguntas = Feedback::create()->obtenerOpcionPreguntas($usuarioId);

        return [
            'administracion' => $contexto['administracion'],
            'periodos' => $periodos,
            'periodoId' => $periodo === null ? null : (int) $periodo['id'],
            // Regla del periodo: el feedback se registra con la evaluacion completa
            'requiereEvaluacion' => $periodo !== null && ResultadoEvaluacionNegocio::create()->reglaActiva($periodo['id'], self::REGLA_EVALUACION),
            'colaboradores' => $colaboradores,
            'resumen' => $this->resumir($colaboradores),
            // Resumen del periodo anterior (mismo alcance) para la tendencia de los indicadores
            'resumenAnterior' => $anterior === null ? null : $this->resumir((array) Feedback::create()->listarColaboradores($anterior['id'], $liderId)),
            'preguntas' => $periodo === null ? [] : (array) Feedback::create()->listarPreguntasPeriodo($periodo['id']),
            'opcionPreguntas' => ObjectUtil::isEmpty($opcionPreguntas) ? null : $opcionPreguntas[0],
        ];
    }

    /** Feedback con sus respuestas e historial del colaborador. */
    public function obtenerDetalle($usuarioId, $feedbackId)
    {
        $feedback = $this->obtenerConAcceso($usuarioId, $feedbackId);
        $historial = (array) Feedback::create()->historialPersona($feedback['persona_id'], true);
        foreach ($historial as $i => $fila) {
            $historial[$i]['resultado'] = $this->resultadoNineBox($feedback['usuario_id'], $fila['periodo_id']);
        }
        return [
            'feedback' => $feedback,
            'resultado' => $this->resultadoNineBox($feedback['usuario_id'], $feedback['periodo_id']),
            'respuestas' => (array) Feedback::create()->obtenerRespuestas($feedback['id']),
            'historial' => $historial,
        ];
    }

    /** Crea el borrador (copiando las preguntas del periodo) o devuelve el que ya existe. */
    public function iniciar($usuarioId, $periodoId, $personaId)
    {
        $contexto = $this->obtenerContexto($usuarioId);
        $periodo = $this->elegirPeriodo((array) Feedback::create()->listarPeriodos(), $periodoId);
        if ($periodo === null || (int) $periodo['id'] !== (int) $periodoId) {
            throw new WarningException('Seleccione un período válido.');
        }
        if ((int) $periodo['feedback_habilitado'] !== 1) {
            throw new WarningException('El feedback no está habilitado en el período ' . $periodo['anio'] . '. Actívelo en Configuración por período.');
        }
        if ((int) $periodo['estado'] !== 1) {
            throw new WarningException('Solo se registra feedback en el período abierto.');
        }

        $colaborador = $this->buscarColaborador($contexto, $periodo['id'], $personaId);
        if (!empty($colaborador['feedback_id'])) {
            return $this->obtenerDetalle($usuarioId, $colaborador['feedback_id']);
        }
        $colaborador = $this->marcarEvaluacion([$colaborador], $periodo['id'])[0];
        if (!$colaborador['evaluacion_completa']) {
            throw new WarningException('Aún no se puede registrar el feedback de ' . $colaborador['nombres'] . ': falta completar su evaluación del período ('
                . $colaborador['evaluacion_pendiente'] . ').');
        }
        $respuesta = $this->validarRespuesta(Feedback::create()->crear($periodo['id'], (int) $personaId, $usuarioId));
        return $this->obtenerDetalle($usuarioId, $respuesta[0]['vout_id']);
    }

    /**
     * Guarda el borrador y, si $enviar, valida lo obligatorio y lo envia al colaborador.
     *
     * @param array $datos fechaReunion, fechaSeguimiento (dd/mm/aaaa). Los acuerdos y las acciones de desarrollo son preguntas
     *                     configurables del periodo; los textos fijos de feedback antiguos (acuerdos, compromisos y
     *                     acciones) se conservan tal como estan.
     * @param array $respuestas [['id' => respuesta_id, 'texto' => ..., 'valor' => 1..5], ...]
     */
    public function guardar($usuarioId, $feedbackId, $datos, $respuestas, $enviar)
    {
        $feedback = $this->obtenerConAcceso($usuarioId, $feedbackId);
        if ($feedback['estado'] !== 'BORRADOR') {
            throw new WarningException('El feedback ya fue enviado y no se puede modificar.');
        }

        $datos = (array) $datos;
        $fechaReunion = $this->fechaIso(isset($datos['fechaReunion']) ? $datos['fechaReunion'] : '', 'la fecha de reunión');
        $fechaSeguimiento = $this->fechaIso(isset($datos['fechaSeguimiento']) ? $datos['fechaSeguimiento'] : '', 'la fecha de seguimiento');
        if ($fechaReunion !== null && $fechaSeguimiento !== null && $fechaSeguimiento < $fechaReunion) {
            throw new WarningException('La fecha de seguimiento no puede ser anterior a la fecha de reunión.');
        }

        $preguntas = $this->indexarPorId((array) Feedback::create()->obtenerRespuestas($feedback['id']));
        $valores = $this->validarRespuestas($preguntas, (array) $respuestas);

        if ($enviar) {
            $this->validarRequerido($fechaReunion, 'Ingrese la fecha de reunión de feedback.');
            $this->validarRequerido($fechaSeguimiento, 'Ingrese la fecha de seguimiento.');
            $this->validarObligatorias($preguntas, $valores);
        }

        Feedback::create()->guardar($feedback['id'], $fechaReunion, $fechaSeguimiento, $feedback['acuerdos'], $feedback['compromisos'],
            $feedback['acciones_desarrollo'], $usuarioId);
        foreach ($valores as $respuestaId => $valor) {
            Feedback::create()->guardarRespuesta($feedback['id'], $respuestaId, $valor['texto'], $valor['valor']);
        }
        $avisado = null;
        if ($enviar) {
            $this->validarRespuesta(Feedback::create()->cambiarEstado($feedback['id'], 'ENVIADO', null));
            $avisado = $this->avisarColaborador(Feedback::create()->obtener($feedback['id'])[0], $usuarioId, false);
        }
        return array_merge($this->obtenerDetalle($usuarioId, $feedback['id']), ['avisado' => $avisado]);
    }

    /** Recordatorio por correo al colaborador de un feedback enviado que aun no confirma. */
    public function notificar($usuarioId, $feedbackId)
    {
        $feedback = $this->obtenerConAcceso($usuarioId, $feedbackId);
        if (!in_array($feedback['estado'], self::ESTADOS_POR_CONFIRMAR, true)) {
            throw new WarningException('Solo se notifica un feedback enviado cuya lectura aún no se confirma.');
        }
        if (!$this->avisarColaborador($feedback, $usuarioId, true)) {
            throw new WarningException($feedback['nombres'] . ' no tiene un correo válido registrado.');
        }
        return $this->obtenerDetalle($usuarioId, $feedback['id']);
    }

    /**
     * Recordatorio a todos los colaboradores del periodo (a cargo del usuario) con feedback enviado sin confirmar.
     *
     * @return array ['enviados' => n, 'sinCorreo' => [nombres...]]
     */
    public function notificarPendientes($usuarioId, $periodoId)
    {
        $panel = $this->obtenerPanel($usuarioId, $periodoId);
        $pendientes = array_filter($panel['colaboradores'], function ($c) {
            return in_array($c['estado_feedback'], self::ESTADOS_POR_CONFIRMAR, true);
        });
        if (empty($pendientes)) {
            throw new WarningException('No hay feedback enviados pendientes de confirmar en el período.');
        }
        $resultado = ['enviados' => 0, 'sinCorreo' => []];
        foreach ($pendientes as $c) {
            if ($this->avisarColaborador(Feedback::create()->obtener($c['feedback_id'])[0], $usuarioId, true)) {
                $resultado['enviados']++;
            } else {
                $resultado['sinCorreo'][] = $c['nombres'];
            }
        }
        return $resultado;
    }

    public function eliminarBorrador($usuarioId, $feedbackId)
    {
        $feedback = $this->obtenerConAcceso($usuarioId, $feedbackId);
        return $this->validarRespuesta(Feedback::create()->eliminar($feedback['id']));
    }

    public function exportar($usuarioId, $periodoId)
    {
        $panel = $this->obtenerPanel($usuarioId, $periodoId);
        $preguntas = $panel['preguntas'];
        $cabeceras = ['Documento', 'Colaborador', 'Puesto', 'Área', 'Líder directo', 'Estado', 'Fecha de reunión',
            'Fecha de seguimiento', 'Comentario del colaborador'];
        foreach ($preguntas as $pregunta) {
            $cabeceras[] = $pregunta['texto'];
        }

        $filas = [];
        foreach ($panel['colaboradores'] as $c) {
            $detalle = empty($c['feedback_id']) ? null : $this->obtenerDetalle($usuarioId, $c['feedback_id']);
            $f = $detalle === null ? [] : $detalle['feedback'];
            $fila = [$c['documento_numero'], $c['nombres'], (string) $c['puesto'], (string) $c['area'], (string) $c['lider'],
                $this->nombreEstado($c['estado_feedback']), (string) $c['fecha_reunion'], (string) $c['fecha_seguimiento'],
                (string) ($f['comentario_colaborador'] ?? '')];
            $porPregunta = [];
            foreach ($detalle === null ? [] : $detalle['respuestas'] as $r) {
                $porPregunta[$r['feedback_pregunta_id']] = $r['tipo'] === 'ESCALA' ? (string) $r['respuesta_valor'] : (string) $r['respuesta_texto'];
            }
            foreach ($preguntas as $pregunta) {
                $fila[] = isset($porPregunta[$pregunta['id']]) ? $porPregunta[$pregunta['id']] : '';
            }
            $filas[] = $fila;
        }
        $anchos = array_merge([12, 36, 30, 26, 32, 14, 14, 14, 40], array_fill(0, count($preguntas), 50));
        $libro = ExcelArchivoUtil::crearLibro('Feedback', $cabeceras, $filas, $anchos);
        return ExcelArchivoUtil::libroABase64($libro, 'feedback_' . date('Ymd_His') . '.xlsx');
    }

    /* Mi feedback ------------------------------------------------------------------------------- */

    /** Feedback recibidos por el usuario (sin borradores). */
    public function listarMisFeedback($usuarioId)
    {
        $contexto = $this->obtenerContexto($usuarioId);
        return (array) Feedback::create()->historialPersona($contexto['personaId'], false);
    }

    /** Detalle de un feedback propio; al abrirlo por primera vez queda como VISTO. */
    public function verMiFeedback($usuarioId, $feedbackId)
    {
        $feedback = $this->obtenerPropio($usuarioId, $feedbackId);
        if ($feedback['estado'] === 'ENVIADO') {
            Feedback::create()->cambiarEstado($feedback['id'], 'VISTO', null);
            $feedback = Feedback::create()->obtener($feedback['id'])[0];
        }
        return ['feedback' => $feedback, 'respuestas' => (array) Feedback::create()->obtenerRespuestas($feedback['id'])];
    }

    public function confirmarLectura($usuarioId, $feedbackId, $comentario)
    {
        $feedback = $this->obtenerPropio($usuarioId, $feedbackId);
        $comentario = $this->textoLargo($comentario);
        $this->validarLargo($comentario, self::LARGO_TEXTO, 'El comentario');
        $this->validarRespuesta(Feedback::create()->cambiarEstado($feedback['id'], 'CONFIRMADO', $this->nuloSiVacio($comentario)));
        $aviso = $this->avisarLiderLectura(Feedback::create()->obtener($feedback['id'])[0], $usuarioId);
        return array_merge($this->verMiFeedback($usuarioId, $feedback['id']), ['avisoLider' => $aviso]);
    }

    /* Apoyo ---------------------------------------------------------------------------------------- */

    /**
     * Aviso por correo al jefe de que el colaborador confirmó la lectura, con su comentario. Devuelve el nombre del jefe
     * avisado o null (aviso desactivado, sin jefe o sin correo valido). Si no se puede encolar, la confirmacion sigue.
     */
    private function avisarLiderLectura(array $feedback, $usuarioId)
    {
        $correo = trim((string) $feedback['aviso_lider_correo']);
        if (trim((string) ParametroSistema::create()->obtenerValor(ParametroSistema::FEEDBACK_AVISO_LECTURA_LIDER, '1')) === '0'
            || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return null;
        }
        try {
            Feedback::create()->encolarCorreo($correo, 'Lectura confirmada: feedback de ' . $this->nombre($feedback['nombres']) . ' - Período '
                . $feedback['periodo'], $this->cuerpoAvisoLectura($feedback), $usuarioId);
        } catch (Exception $e) {
            return null;
        }
        return $this->nombre($feedback['aviso_lider']);
    }

    private function cuerpoAvisoLectura(array $feedback)
    {
        $e = 'PlantillaCorreoUtil::e';
        $colaborador = $this->nombre($feedback['nombres']);
        $comentario = trim((string) $feedback['comentario_colaborador']);
        $filas = [['Lectura confirmada', 'El ' . $feedback['fecha_confirmacion'] . '.']];
        if (!empty($feedback['fecha_reunion'])) {
            $filas[] = ['Reunión de feedback', 'Realizada el ' . $feedback['fecha_reunion'] . '.'];
        }
        if (!empty($feedback['fecha_seguimiento'])) {
            $filas[] = ['Reunión de seguimiento', 'Programada para el ' . $feedback['fecha_seguimiento'] . '.'];
        }
        $filas[] = ['Comentario del colaborador', $comentario === '' ? 'No dejó comentarios.' : $comentario];
        $contenido = PlantillaCorreoUtil::parrafo('<b>Estimado(a) ' . $e($this->nombre($feedback['aviso_lider'])) . ':</b>')
            . PlantillaCorreoUtil::parrafo('<b>' . $e($colaborador) . '</b> revisó y confirmó la lectura del feedback del período <b>'
                . $e($feedback['periodo']) . '</b>.')
            . PlantillaCorreoUtil::tarjeta('Feedback de ' . $colaborador, $filas)
            . PlantillaCorreoUtil::parrafo('Puede revisar el feedback y el comentario del colaborador en Feedback > Proceso de feedback.', true);
        return PlantillaCorreoUtil::armar(isset($feedback['empresa_id']) ? $feedback['empresa_id'] : 1, 'FEEDBACK · PERÍODO ' . $feedback['periodo'],
            'Lectura confirmada', $contenido, 'Ver el feedback', PlantillaCorreoUtil::urlSistema());
    }

    /** Los nombres que llegan de SAP traen espacios repetidos o al final. */
    private function nombre($texto)
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $texto));
    }

    /** Encola el aviso por correo al colaborador y lo registra. false si no tiene un correo valido. */
    private function avisarColaborador(array $feedback, $usuarioId, $recordatorio)
    {
        $correo = trim((string) $feedback['correo_electronico']);
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $asunto = ($recordatorio ? 'Recordatorio: confirme la lectura de su feedback' : 'Tiene un feedback disponible') . ' - Período ' . $feedback['periodo'];
        Feedback::create()->encolarCorreo($correo, $asunto, $this->cuerpoAviso($feedback, $recordatorio), $usuarioId);
        Feedback::create()->registrarNotificacion($feedback['id']);
        return true;
    }

    /** Correo al colaborador con la plantilla comun de los correos del 9Box (PlantillaCorreoUtil). */
    private function cuerpoAviso(array $feedback, $recordatorio)
    {
        $e = 'PlantillaCorreoUtil::e';
        $mensaje = $recordatorio
            ? 'Le recordamos que su feedback del período <b>' . $e($feedback['periodo']) . '</b> está disponible y aún no confirma su lectura.'
            : 'Su líder <b>' . $e($feedback['lider'] ?: '') . '</b> registró la reunión de feedback del período <b>' . $e($feedback['periodo']) . '</b>.';
        $filas = [];
        if (!empty($feedback['fecha_reunion'])) {
            $filas[] = ['Reunión de feedback', 'Realizada el ' . $feedback['fecha_reunion'] . ($feedback['lider'] ? ' con ' . $feedback['lider'] : '') . '.'];
        }
        if (!empty($feedback['fecha_seguimiento'])) {
            $filas[] = ['Reunión de seguimiento', 'Programada para el ' . $feedback['fecha_seguimiento'] . '.'];
        }
        $filas[] = ['Confirme la lectura', 'Revise los acuerdos y las acciones de desarrollo y confirme la lectura en Feedback > Mi feedback.'];
        $contenido = PlantillaCorreoUtil::parrafo('<b>Estimado(a) ' . $e($feedback['nombres']) . ':</b>')
            . PlantillaCorreoUtil::parrafo($mensaje)
            . PlantillaCorreoUtil::tarjeta('Su feedback', $filas)
            . PlantillaCorreoUtil::parrafo('Puede dejar un comentario al confirmar la lectura; su líder lo verá en el registro del feedback.', true);
        return PlantillaCorreoUtil::armar(isset($feedback['empresa_id']) ? $feedback['empresa_id'] : 1, 'FEEDBACK · PERÍODO ' . $feedback['periodo'],
            $recordatorio ? 'Recordatorio: confirme la lectura de su feedback' : 'Tiene un feedback disponible', $contenido,
            'Ver mi feedback', PlantillaCorreoUtil::urlSistema());
    }

    /** Cuadrante del 9Box del colaborador en el periodo (codigo, titulo, color) o null si su resultado no esta completo. */
    private function resultadoNineBox($usuarioId, $periodoId)
    {
        if (empty($usuarioId) || empty($periodoId)) {
            return null;
        }
        try {
            $resultado = ResultadoEvaluacionNegocio::create()->obtenerResultado($usuarioId, $periodoId);
            if ($resultado === null || !$resultado['resultado_completo']) {
                return null;
            }
            if (!$resultado['en_matriz']) {
                // Operario sin evaluacion de competencias en el periodo: resultado solo de desempeno, sin cuadrante
                return ['codigo' => null, 'titulo' => 'No aplica', 'color' => null, 'no_aplica' => true];
            }
            $cuadrante = NineBoxNegocio::create()->clasificar($resultado['valor_desempenio'], $resultado['valor_potencial'], $periodoId);
            return ['codigo' => $cuadrante->codigo, 'titulo' => $cuadrante->titulo, 'color' => $cuadrante->color];
        } catch (Exception $e) {
            // Periodo sin configuracion del 9Box: el feedback se muestra sin resultado
            return null;
        }
    }

    /** Periodo inmediatamente anterior en la lista (ordenada del mas reciente al mas antiguo). */
    private function periodoAnterior(array $periodos, $periodoId)
    {
        foreach ($periodos as $i => $periodo) {
            if ((int) $periodo['id'] === (int) $periodoId) {
                return isset($periodos[$i + 1]) ? $periodos[$i + 1] : null;
            }
        }
        return null;
    }

    /** Persona del usuario y si pertenece a un perfil de administracion del feedback. */
    protected function obtenerContexto($usuarioId)
    {
        $fila = Feedback::create()->obtenerContextoUsuario($usuarioId);
        if (ObjectUtil::isEmpty($fila) || empty($fila[0]['persona_id'])) {
            throw new WarningException('Su usuario no está asociado a un colaborador.');
        }
        $perfilesUsuario = array_filter(explode(',', (string) $fila[0]['perfiles']));
        $perfilesAdministracion = array_map('trim', explode(',',
            (string) ParametroSistema::create()->obtenerValor(ParametroSistema::FEEDBACK_PERFILES_ADMINISTRACION, '')));
        return [
            'personaId' => (int) $fila[0]['persona_id'],
            'administracion' => count(array_intersect($perfilesUsuario, $perfilesAdministracion)) > 0,
        ];
    }

    /** Periodo pedido o, si no se indica, el abierto (o el mas reciente). */
    protected function elegirPeriodo(array $periodos, $periodoId)
    {
        foreach ($periodos as $periodo) {
            if (!ObjectUtil::isEmpty($periodoId) && (int) $periodo['id'] === (int) $periodoId) {
                return $periodo;
            }
        }
        foreach ($periodos as $periodo) {
            if ((int) $periodo['estado'] === 1) {
                return $periodo;
            }
        }
        return empty($periodos) ? null : $periodos[0];
    }

    /**
     * Con la regla FEEDBACK_EVALUACION activa, marca a cada colaborador sin feedback si su evaluacion del periodo esta
     * completa (evaluacion_completa) y que le falta (evaluacion_pendiente). Sin la regla, todos quedan completos.
     */
    protected function marcarEvaluacion(array $colaboradores, $periodoId)
    {
        $resultados = ResultadoEvaluacionNegocio::create();
        $requiere = $resultados->reglaActiva($periodoId, self::REGLA_EVALUACION);
        foreach ($colaboradores as $i => $c) {
            $pendientes = $requiere && empty($c['feedback_id']) ? $resultados->componentesPendientes($c['usuario_id'], $periodoId) : [];
            $colaboradores[$i]['evaluacion_completa'] = empty($pendientes);
            $colaboradores[$i]['evaluacion_pendiente'] = implode(', ', $pendientes);
        }
        return $colaboradores;
    }

    private function buscarColaborador(array $contexto, $periodoId, $personaId)
    {
        foreach ((array) Feedback::create()->listarColaboradores($periodoId, $contexto['administracion'] ? null : $contexto['personaId']) as $c) {
            if ((int) $c['persona_id'] === (int) $personaId) {
                return $c;
            }
        }
        throw new WarningException('El colaborador no está en el registro de participantes del período o no está a su cargo.');
    }

    private function obtenerConAcceso($usuarioId, $feedbackId)
    {
        $contexto = $this->obtenerContexto($usuarioId);
        $feedback = ObjectUtil::isEmpty($feedbackId) ? null : Feedback::create()->obtener((int) $feedbackId);
        if (ObjectUtil::isEmpty($feedback)) {
            throw new WarningException('El feedback no existe.');
        }
        if (!$contexto['administracion'] && (int) $feedback[0]['lider_persona_id'] !== $contexto['personaId']) {
            throw new WarningException('El feedback no corresponde a un colaborador a su cargo.');
        }
        return $feedback[0];
    }

    private function obtenerPropio($usuarioId, $feedbackId)
    {
        $contexto = $this->obtenerContexto($usuarioId);
        $feedback = ObjectUtil::isEmpty($feedbackId) ? null : Feedback::create()->obtener((int) $feedbackId);
        if (ObjectUtil::isEmpty($feedback) || (int) $feedback[0]['persona_id'] !== $contexto['personaId']
            || $feedback[0]['estado'] === 'BORRADOR') {
            throw new WarningException('El feedback no existe.');
        }
        return $feedback[0];
    }

    /** Valida y normaliza las respuestas enviadas: solo preguntas del feedback; escala de 1 a 5. */
    private function validarRespuestas(array $preguntas, array $respuestas)
    {
        $valores = [];
        foreach ($respuestas as $respuesta) {
            $id = isset($respuesta['id']) ? (int) $respuesta['id'] : 0;
            if (!isset($preguntas[$id])) {
                continue;
            }
            if ($preguntas[$id]['tipo'] === 'OPCIONES') {
                $valores[$id] = ['texto' => $this->validarSeleccion($preguntas[$id], isset($respuesta['texto']) ? $respuesta['texto'] : ''), 'valor' => null];
            } elseif ($preguntas[$id]['tipo'] === 'ESCALA') {
                $valor = isset($respuesta['valor']) && $respuesta['valor'] !== '' ? (int) $respuesta['valor'] : null;
                if ($valor !== null && ($valor < 1 || $valor > 5)) {
                    throw new WarningException('La calificación debe estar entre 1 y 5.');
                }
                $valores[$id] = ['texto' => null, 'valor' => $valor];
            } else {
                $texto = $this->textoLargo(isset($respuesta['texto']) ? $respuesta['texto'] : '');
                $this->validarLargo($texto, self::LARGO_TEXTO, 'La respuesta ' . $preguntas[$id]['orden']);
                $valores[$id] = ['texto' => $this->nuloSiVacio($texto), 'valor' => null];
            }
        }
        return $valores;
    }

    /**
     * Respuesta de una pregunta de opciones: una opcion por linea; solo opciones de la pregunta y, si la permite,
     * "Otras: texto". Devuelve las lineas validas unidas por salto de linea, o null si no se marco nada.
     */
    private function validarSeleccion(array $pregunta, $texto)
    {
        $opciones = [];
        foreach (preg_split('/\r?\n/', (string) $pregunta['opciones']) as $opcion) {
            if (trim($opcion) !== '') {
                $opciones[mb_strtolower(trim($opcion))] = trim($opcion);
            }
        }
        $lineas = [];
        foreach (preg_split('/\r?\n/', (string) $texto) as $linea) {
            $linea = $this->texto($linea);
            if ($linea === '') {
                continue;
            }
            if (isset($opciones[mb_strtolower($linea)])) {
                $lineas[] = $opciones[mb_strtolower($linea)];
            } elseif ((int) $pregunta['permite_otra'] === 1 && preg_match('/^otras\s*:\s*(.+)$/iu', $linea, $m)) {
                $lineas[] = 'Otras: ' . trim($m[1]);
            } else {
                throw new WarningException('La opción "' . $linea . '" no corresponde a la pregunta ' . $pregunta['orden'] . '.');
            }
        }
        $resultado = implode("\n", array_unique($lineas));
        $this->validarLargo($resultado, self::LARGO_TEXTO, 'La respuesta ' . $pregunta['orden']);
        return $resultado === '' ? null : $resultado;
    }

    private function validarObligatorias(array $preguntas, array $valores)
    {
        foreach ($preguntas as $id => $pregunta) {
            if ((int) $pregunta['obligatoria'] !== 1) {
                continue;
            }
            $valor = isset($valores[$id]) ? $valores[$id] : ['texto' => $pregunta['respuesta_texto'], 'valor' => $pregunta['respuesta_valor']];
            if (($pregunta['tipo'] === 'ESCALA' && $valor['valor'] === null) || ($pregunta['tipo'] !== 'ESCALA' && $valor['texto'] === null)) {
                throw new WarningException('Responda la pregunta ' . $pregunta['orden'] . ': ' . $pregunta['texto_pregunta']);
            }
        }
    }

    private function resumir(array $colaboradores)
    {
        $resumen = array_fill_keys(self::ESTADOS, 0);
        foreach ($colaboradores as $c) {
            $resumen[$c['estado_feedback']] = isset($resumen[$c['estado_feedback']]) ? $resumen[$c['estado_feedback']] + 1 : 1;
        }
        $resumen['total'] = count($colaboradores);
        $resumen['evaluacionPendiente'] = count(array_filter($colaboradores, function ($c) {
            return isset($c['evaluacion_completa']) && !$c['evaluacion_completa'];
        }));
        // Pendientes por jefe: sin registrar que ya pueden recibir el feedback (evaluacion completa) + borradores
        $resumen['sinIniciar'] = count(array_filter($colaboradores, function ($c) {
            return $c['estado_feedback'] === 'SIN_REGISTRAR' && (!isset($c['evaluacion_completa']) || $c['evaluacion_completa']);
        }));
        $resumen['pendientesJefe'] = $resumen['sinIniciar'] + $resumen['BORRADOR'];
        $resumen['habilitados'] = $resumen['total'] - $resumen['evaluacionPendiente'];
        return $resumen;
    }

    private function indexarPorId(array $filas)
    {
        $indice = [];
        foreach ($filas as $fila) {
            $indice[(int) $fila['id']] = $fila;
        }
        return $indice;
    }

    protected function nombreEstado($estado)
    {
        $nombres = ['SIN_REGISTRAR' => 'Sin registrar', 'BORRADOR' => 'Borrador', 'ENVIADO' => 'Enviado',
            'VISTO' => 'Visto por el colaborador', 'CONFIRMADO' => 'Lectura confirmada'];
        return isset($nombres[$estado]) ? $nombres[$estado] : $estado;
    }

    private function nuloSiVacio($valor)
    {
        return $valor === '' ? null : $valor;
    }
}
