<?php

require_once __DIR__ . "/../core/ModeloBase.php";
require_once __DIR__ . "/../../util/PlantillaCorreoUtil.php";

/**
 * Avisos antes del vencimiento (evaluaciones pendientes y acciones del PDI) y registro de los avisos enviados.
 */
class Notificacion extends ModeloBase
{

    /**
     * @return Notificacion
     */
    static function create()
    {
        return parent::create();
    }

    /* Datos de los avisos ------------------------------------------------------------------- */

    public function listarPeriodosAbiertos($fecha)
    {
        $this->commandPrepare("sp_notificacion_periodos_abiertos");
        $this->commandAddParameter(":vin_fecha", $fecha);
        return $this->commandGetData();
    }

    public function listarParticipantes($periodoId)
    {
        $this->commandPrepare("sp_notificacion_evaluacion_participantes");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        return $this->commandGetData();
    }

    public function listarActividadesPdi($fecha, $diasMaximo)
    {
        $this->commandPrepare("sp_notificacion_pdi_actividades");
        $this->commandAddParameter(":vin_fecha", $fecha);
        $this->commandAddParameter(":vin_dias_maximo", $diasMaximo);
        return $this->commandGetData();
    }

    /* Registro de avisos ------------------------------------------------------------------------- */

    public function avisoEnviado($tipo, $referenciaId, $personaId, $diasPlazo, $fechaLimite)
    {
        $this->commandPrepare("sp_notificacion_aviso_existe");
        $this->commandAddParameter(":vin_tipo", $tipo);
        $this->commandAddParameter(":vin_referencia_id", $referenciaId);
        $this->commandAddParameter(":vin_persona_id", $personaId);
        $this->commandAddParameter(":vin_dias_plazo", $diasPlazo);
        $this->commandAddParameter(":vin_fecha_limite", $fechaLimite);
        $respuesta = $this->commandGetData();
        return !empty($respuesta) && (int) $respuesta[0]['existe'] > 0;
    }

    public function registrarAviso($tipo, $referenciaId, $personaId, $diasPlazo, $fechaLimite, $diasRestantes, $destinatario, $copia, $detalle, $emailEnvioId)
    {
        $this->commandPrepare("sp_notificacion_aviso_registrar");
        $this->commandAddParameter(":vin_tipo", $tipo);
        $this->commandAddParameter(":vin_referencia_id", $referenciaId);
        $this->commandAddParameter(":vin_persona_id", $personaId);
        $this->commandAddParameter(":vin_dias_plazo", $diasPlazo);
        $this->commandAddParameter(":vin_fecha_limite", $fechaLimite);
        $this->commandAddParameter(":vin_dias_restantes", $diasRestantes);
        $this->commandAddParameter(":vin_destinatario", $destinatario);
        $this->commandAddParameter(":vin_copia", $copia);
        $this->commandAddParameter(":vin_detalle", $detalle);
        $this->commandAddParameter(":vin_email_envio_id", $emailEnvioId);
        return $this->commandGetData();
    }

    /** Encola un correo con copia en email_envio (lo envia la tarea programada ScripEmailEnvio). Devuelve su id. */
    public function encolarCorreo($destinatario, $copia, $asunto, $cuerpo)
    {
        $this->commandPrepare('sp_email_envio_guardar');
        $this->commandAddParameter(':vin_destinatario', $destinatario);
        $this->commandAddParameter(':vin_asunto', PlantillaCorreoUtil::paraCola($asunto, false));
        $this->commandAddParameter(':vin_cuerpo', PlantillaCorreoUtil::paraCola($cuerpo, true));
        $this->commandAddParameter(':vin_intentos', null);
        $this->commandAddParameter(':vin_log', null);
        $this->commandAddParameter(':vin_cc', $copia === '' ? null : $copia);
        $this->commandAddParameter(':vin_bcc', null);
        $this->commandAddParameter(':vin_usuario_creacion', null);
        $respuesta = $this->commandGetData();
        return empty($respuesta) ? null : (int) $respuesta[0]['id'];
    }
}
