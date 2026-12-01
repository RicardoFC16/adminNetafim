<?php

require_once __DIR__ . "/../core/ModeloBase.php";

/**
 * Evaluacion de funciones: el lider directo califica las funciones del puesto del colaborador
 * (copia de cargo_funcion al iniciar) con la escala funcion_escala.
 */
class EvaluacionFuncion extends ModeloBase
{

    /**
     * @return EvaluacionFuncion
     */
    static function create()
    {
        return parent::create();
    }

    public function obtenerContextoUsuario($usuarioId)
    {
        $this->commandPrepare("sp_evaluacion_funcion_contextoUsuario");
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    public function listarPeriodos()
    {
        $this->commandPrepare("sp_evaluacion_funcion_periodos");
        return $this->commandGetData();
    }

    /** Participantes del periodo con su evaluacion; $liderId null = todos. */
    public function listarColaboradores($periodoId, $liderId)
    {
        $this->commandPrepare("sp_evaluacion_funcion_colaboradores");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        $this->commandAddParameter(":vin_lider_id", $liderId);
        return $this->commandGetData();
    }

    public function crear($periodoId, $usuarioEvaluadoId, $usuarioId)
    {
        $this->commandPrepare("sp_evaluacion_funcion_crear");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        $this->commandAddParameter(":vin_usuario_id", $usuarioEvaluadoId);
        $this->commandAddParameter(":vin_usuario_creacion", $usuarioId);
        return $this->commandGetData();
    }

    public function sincronizar($id)
    {
        $this->commandPrepare("sp_evaluacion_funcion_sincronizar");
        $this->commandAddParameter(":vin_id", $id);
        return $this->commandGetData();
    }

    public function obtener($id)
    {
        $this->commandPrepare("sp_evaluacion_funcion_obtener");
        $this->commandAddParameter(":vin_id", $id);
        return $this->commandGetData();
    }

    public function obtenerDetalle($id)
    {
        $this->commandPrepare("sp_evaluacion_funcion_detalle");
        $this->commandAddParameter(":vin_id", $id);
        return $this->commandGetData();
    }

    public function guardarDetalle($id, $detalleId, $valor, $comentario)
    {
        $this->commandPrepare("sp_evaluacion_funcion_guardarDetalle");
        $this->commandAddParameter(":vin_id", $id);
        $this->commandAddParameter(":vin_detalle_id", $detalleId);
        $this->commandAddParameter(":vin_valor", $valor);
        $this->commandAddParameter(":vin_comentario", $comentario);
        return $this->commandGetData();
    }

    /** Recalcula porcentaje y estado; $finalizar cierra la evaluacion. */
    public function guardar($id, $comentario, $finalizar, $usuarioId)
    {
        $this->commandPrepare("sp_evaluacion_funcion_guardar");
        $this->commandAddParameter(":vin_id", $id);
        $this->commandAddParameter(":vin_comentario", $comentario);
        $this->commandAddParameter(":vin_finalizar", $finalizar ? 1 : 0);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    public function reabrir($id, $usuarioId)
    {
        $this->commandPrepare("sp_evaluacion_funcion_reabrir");
        $this->commandAddParameter(":vin_id", $id);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    /* Calibracion de Talento Humano ---------------------------------------------------------- */

    public function calibrarDetalle($id, $detalleId, $valor, $comentario, $usuarioId)
    {
        $this->commandPrepare("sp_evaluacion_funcion_calibrarDetalle");
        $this->commandAddParameter(":vin_id", $id);
        $this->commandAddParameter(":vin_detalle_id", $detalleId);
        $this->commandAddParameter(":vin_valor", $valor);
        $this->commandAddParameter(":vin_comentario", $comentario);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    /** Cierra la calibracion: el porcentaje vigente pasa a ser el promedio calibrado. */
    public function calibrar($id, $comentario, $usuarioId)
    {
        $this->commandPrepare("sp_evaluacion_funcion_calibrar");
        $this->commandAddParameter(":vin_id", $id);
        $this->commandAddParameter(":vin_comentario", $comentario);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    public function quitarCalibracion($id, $usuarioId)
    {
        $this->commandPrepare("sp_evaluacion_funcion_quitarCalibracion");
        $this->commandAddParameter(":vin_id", $id);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    /** $usuarioAccionId: quien quita al participante (queda en la auditoria). */
    public function eliminarXUsuarioXPeriodo($usuarioEvaluadoId, $periodoId, $usuarioAccionId)
    {
        $this->commandPrepare("sp_evaluacion_funcion_eliminarXUsuarioXPeriodo");
        $this->commandAddParameter(":vin_usuario_id", $usuarioEvaluadoId);
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        $this->commandAddParameter(":vin_usuario_accion", $usuarioAccionId);
        return $this->commandGetData();
    }

    /* Auditoria ------------------------------------------------------------------------------ */

    public function registrarAuditoria($id, $accion, $detalle, $estadoAnterior, $porcentajeAnterior, $rol, $origen, $ip, $usuarioId)
    {
        $this->commandPrepare("sp_evaluacion_funcion_auditoria_registrar");
        $this->commandAddParameter(":vin_evaluacion_id", $id);
        $this->commandAddParameter(":vin_accion", $accion);
        $this->commandAddParameter(":vin_detalle", $detalle);
        $this->commandAddParameter(":vin_estado_anterior", $estadoAnterior);
        $this->commandAddParameter(":vin_porcentaje_anterior", $porcentajeAnterior);
        $this->commandAddParameter(":vin_rol", $rol);
        $this->commandAddParameter(":vin_origen", $origen);
        $this->commandAddParameter(":vin_ip", $ip);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    public function registrarAuditoriaDetalle($auditoriaId, $funcion, $campo, $valorAnterior, $valorNuevo)
    {
        $this->commandPrepare("sp_evaluacion_funcion_auditoria_detalle_registrar");
        $this->commandAddParameter(":vin_auditoria_id", $auditoriaId);
        $this->commandAddParameter(":vin_funcion", $funcion);
        $this->commandAddParameter(":vin_campo", $campo);
        $this->commandAddParameter(":vin_valor_anterior", $valorAnterior);
        $this->commandAddParameter(":vin_valor_nuevo", $valorNuevo);
        return $this->commandGetData();
    }

    public function listarAuditoria($id)
    {
        $this->commandPrepare("sp_evaluacion_funcion_auditoria_listar");
        $this->commandAddParameter(":vin_evaluacion_id", $id);
        return $this->commandGetData();
    }

    public function listarAuditoriaDetalle($id)
    {
        $this->commandPrepare("sp_evaluacion_funcion_auditoria_detalle_listar");
        $this->commandAddParameter(":vin_evaluacion_id", $id);
        return $this->commandGetData();
    }

    /** $liderId NULL = todo el periodo (administracion). */
    public function auditoriaPeriodo($periodoId, $liderId)
    {
        $this->commandPrepare("sp_evaluacion_funcion_auditoria_periodo");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        $this->commandAddParameter(":vin_lider_id", $liderId);
        return $this->commandGetData();
    }

    public function historialUsuario($usuarioEvaluadoId)
    {
        $this->commandPrepare("sp_evaluacion_funcion_historialUsuario");
        $this->commandAddParameter(":vin_usuario_id", $usuarioEvaluadoId);
        return $this->commandGetData();
    }

    /* Escala de calificacion -------------------------------------------------------------- */

    public function listarEscala()
    {
        $this->commandPrepare("sp_funcion_escala_listar");
        return $this->commandGetData();
    }

    public function guardarEscala($valor, $nombre, $descripcion, $porcentaje, $rangoMinimo, $rangoMaximo, $letra, $color, $usuarioId)
    {
        $this->commandPrepare("sp_funcion_escala_guardar");
        $this->commandAddParameter(":vin_valor", $valor);
        $this->commandAddParameter(":vin_nombre", $nombre);
        $this->commandAddParameter(":vin_descripcion", $descripcion);
        $this->commandAddParameter(":vin_porcentaje", $porcentaje);
        $this->commandAddParameter(":vin_rango_minimo", $rangoMinimo);
        $this->commandAddParameter(":vin_rango_maximo", $rangoMaximo);
        $this->commandAddParameter(":vin_letra", $letra);
        $this->commandAddParameter(":vin_color", $color);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }
}
