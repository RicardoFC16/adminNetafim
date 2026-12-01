<?php

require_once __DIR__ . "/../core/ModeloBase.php";
require_once __DIR__ . "/../../util/PlantillaCorreoUtil.php";

/**
 * Feedback: catalogo de preguntas, preguntas por periodo y registro del feedback de cada colaborador.
 */
class Feedback extends ModeloBase
{

    /**
     * @return Feedback
     */
    static function create()
    {
        return parent::create();
    }

    /* Contexto del usuario -------------------------------------------------------- */

    public function obtenerContextoUsuario($usuarioId)
    {
        $this->commandPrepare("sp_feedback_contextoUsuario");
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    /* Catalogo de preguntas --------------------------------------------------------- */

    public function listarPreguntas()
    {
        $this->commandPrepare("sp_feedback_pregunta_listar");
        return $this->commandGetData();
    }

    /** $opciones: solo OPCIONES, una por linea; $permiteOtra: agrega "Otras" con texto libre. */
    public function guardarPregunta($id, $texto, $tipo, $ayuda, $etiquetaMinima, $etiquetaMaxima, $opciones, $permiteOtra, $usuarioId)
    {
        $this->commandPrepare("sp_feedback_pregunta_guardar");
        $this->commandAddParameter(":vin_id", $id);
        $this->commandAddParameter(":vin_texto", $texto);
        $this->commandAddParameter(":vin_tipo", $tipo);
        $this->commandAddParameter(":vin_ayuda", $ayuda);
        $this->commandAddParameter(":vin_etiqueta_minima", $etiquetaMinima);
        $this->commandAddParameter(":vin_etiqueta_maxima", $etiquetaMaxima);
        $this->commandAddParameter(":vin_opciones", $opciones);
        $this->commandAddParameter(":vin_permite_otra", $permiteOtra);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    public function cambiarEstadoPregunta($id, $estado, $usuarioId)
    {
        $this->commandPrepare("sp_feedback_pregunta_cambiarEstado");
        $this->commandAddParameter(":vin_id", $id);
        $this->commandAddParameter(":vin_estado", $estado);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    /* Preguntas del periodo ------------------------------------------------------------- */

    public function listarPeriodos()
    {
        $this->commandPrepare("sp_feedback_periodos");
        return $this->commandGetData();
    }

    public function listarPreguntasPeriodo($periodoId)
    {
        $this->commandPrepare("sp_feedback_periodo_preguntas");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        return $this->commandGetData();
    }

    public function agregarPreguntaPeriodo($periodoId, $preguntaId)
    {
        $this->commandPrepare("sp_feedback_periodo_agregar");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        $this->commandAddParameter(":vin_pregunta_id", $preguntaId);
        return $this->commandGetData();
    }

    public function quitarPreguntaPeriodo($periodoId, $preguntaId)
    {
        $this->commandPrepare("sp_feedback_periodo_quitar");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        $this->commandAddParameter(":vin_pregunta_id", $preguntaId);
        return $this->commandGetData();
    }

    public function ordenarPreguntasPeriodo($periodoId, $preguntas)
    {
        $this->commandPrepare("sp_feedback_periodo_ordenar");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        $this->commandAddParameter(":vin_preguntas", $preguntas);
        return $this->commandGetData();
    }

    public function marcarObligatoria($periodoId, $preguntaId, $obligatoria)
    {
        $this->commandPrepare("sp_feedback_periodo_obligatoria");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        $this->commandAddParameter(":vin_pregunta_id", $preguntaId);
        $this->commandAddParameter(":vin_obligatoria", $obligatoria);
        return $this->commandGetData();
    }

    /* Feedback ----------------------------------------------------------------------------- */

    public function listarColaboradores($periodoId, $liderId)
    {
        $this->commandPrepare("sp_feedback_colaboradores");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        $this->commandAddParameter(":vin_lider_id", $liderId);
        return $this->commandGetData();
    }

    /** Respuestas de los feedback ya entregados del periodo (enviado, visto o confirmado): Reporte de feedback. */
    public function listarRespuestasPeriodo($periodoId)
    {
        $this->commandPrepare("sp_feedback_reporte_respuestas");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        return $this->commandGetData();
    }

    public function obtener($feedbackId)
    {
        $this->commandPrepare("sp_feedback_obtener");
        $this->commandAddParameter(":vin_feedback_id", $feedbackId);
        return $this->commandGetData();
    }

    public function obtenerRespuestas($feedbackId)
    {
        $this->commandPrepare("sp_feedback_respuestas");
        $this->commandAddParameter(":vin_feedback_id", $feedbackId);
        return $this->commandGetData();
    }

    public function crear($periodoId, $personaId, $usuarioId)
    {
        $this->commandPrepare("sp_feedback_crear");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        $this->commandAddParameter(":vin_persona_id", $personaId);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    public function guardar($id, $fechaReunion, $fechaSeguimiento, $acuerdos, $compromisos, $acciones, $usuarioId)
    {
        $this->commandPrepare("sp_feedback_guardar");
        $this->commandAddParameter(":vin_id", $id);
        $this->commandAddParameter(":vin_fecha_reunion", $fechaReunion);
        $this->commandAddParameter(":vin_fecha_seguimiento", $fechaSeguimiento);
        $this->commandAddParameter(":vin_acuerdos", $acuerdos);
        $this->commandAddParameter(":vin_compromisos", $compromisos);
        $this->commandAddParameter(":vin_acciones", $acciones);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    public function guardarRespuesta($feedbackId, $respuestaId, $texto, $valor)
    {
        $this->commandPrepare("sp_feedback_guardarRespuesta");
        $this->commandAddParameter(":vin_feedback_id", $feedbackId);
        $this->commandAddParameter(":vin_respuesta_id", $respuestaId);
        $this->commandAddParameter(":vin_texto", $texto);
        $this->commandAddParameter(":vin_valor", $valor);
        return $this->commandGetData();
    }

    public function cambiarEstado($id, $estado, $comentario)
    {
        $this->commandPrepare("sp_feedback_cambiarEstado");
        $this->commandAddParameter(":vin_id", $id);
        $this->commandAddParameter(":vin_estado", $estado);
        $this->commandAddParameter(":vin_comentario", $comentario);
        return $this->commandGetData();
    }

    public function eliminar($id)
    {
        $this->commandPrepare("sp_feedback_eliminar");
        $this->commandAddParameter(":vin_id", $id);
        return $this->commandGetData();
    }

    public function historialPersona($personaId, $incluirBorradores)
    {
        $this->commandPrepare("sp_feedback_historialPersona");
        $this->commandAddParameter(":vin_persona_id", $personaId);
        $this->commandAddParameter(":vin_incluir_borradores", $incluirBorradores ? 1 : 0);
        return $this->commandGetData();
    }

    /** Registra un aviso por correo al colaborador (fecha y cantidad). */
    public function registrarNotificacion($id)
    {
        $this->commandPrepare("sp_feedback_registrarNotificacion");
        $this->commandAddParameter(":vin_id", $id);
        return $this->commandGetData();
    }

    /** Opcion del menu "Preguntas de feedback" si el usuario tiene acceso (vacio si no). */
    public function obtenerOpcionPreguntas($usuarioId)
    {
        $this->commandPrepare("sp_feedback_opcionPreguntas");
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    /** Encola un correo en email_envio (lo envia la tarea programada ScripEmailEnvio); $copia: correos en copia ("a;b"). */
    public function encolarCorreo($destinatario, $asunto, $cuerpo, $usuarioId, $copia = null)
    {
        $this->commandPrepare('sp_email_envio_guardar');
        $this->commandAddParameter(':vin_destinatario', $destinatario);
        $this->commandAddParameter(':vin_asunto', PlantillaCorreoUtil::paraCola($asunto, false));
        $this->commandAddParameter(':vin_cuerpo', PlantillaCorreoUtil::paraCola($cuerpo, true));
        $this->commandAddParameter(':vin_intentos', null);
        $this->commandAddParameter(':vin_log', null);
        $this->commandAddParameter(':vin_cc', $copia === '' ? null : $copia);
        $this->commandAddParameter(':vin_bcc', null);
        $this->commandAddParameter(':vin_usuario_creacion', $usuarioId);
        return $this->commandGetData();
    }
}
