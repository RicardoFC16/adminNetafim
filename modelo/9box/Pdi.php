<?php

require_once __DIR__ . "/../core/ModeloBase.php";

/**
 * Plan de desarrollo individual (PDI 70-20-10): configuracion por periodo, plan, actividades, seguimiento,
 * evidencias y documentos. Procedimientos de la parte 19 del script 20261013_olympic_9box_2026.sql.
 */
class Pdi extends ModeloBase
{

    /**
     * @return Pdi
     */
    static function create()
    {
        return parent::create();
    }

    /** Ejecuta el procedimiento con sus parametros en orden (nombre del parametro => valor). */
    private function ejecutar($procedimiento, array $parametros = [])
    {
        $this->commandPrepare($procedimiento);
        foreach ($parametros as $nombre => $valor) {
            $this->commandAddParameter(':' . $nombre, $valor);
        }
        return $this->commandGetData();
    }

    /* Contexto y configuracion -------------------------------------------------------------- */

    public function obtenerContextoUsuario($usuarioId)
    {
        return $this->ejecutar('sp_pdi_contextoUsuario', ['vin_usuario_id' => $usuarioId]);
    }

    public function obtenerConfiguracion($periodoId)
    {
        return $this->ejecutar('sp_pdi_configuracion', ['vin_periodo_id' => $periodoId]);
    }

    /** $diasSeguimiento: dias maximos entre seguimientos de un plan vigente. */
    public function guardarConfiguracion($periodoId, $habilitado, $criterio, $diasSeguimiento, $usuarioId)
    {
        return $this->ejecutar('sp_pdi_configuracion_guardar', ['vin_periodo_id' => $periodoId, 'vin_habilitado' => $habilitado,
            'vin_criterio' => $criterio, 'vin_dias_seguimiento' => $diasSeguimiento, 'vin_usuario_id' => $usuarioId]);
    }

    public function listarElegibilidad($periodoId)
    {
        return $this->ejecutar('sp_pdi_elegibilidad_listar', ['vin_periodo_id' => $periodoId]);
    }

    public function reemplazarElegibilidad($periodoId, $criterio, $valores)
    {
        return $this->ejecutar('sp_pdi_elegibilidad_reemplazar', ['vin_periodo_id' => $periodoId, 'vin_criterio' => $criterio,
            'vin_valores' => $valores]);
    }

    public function listarDimensiones($periodoId)
    {
        return $this->ejecutar('sp_pdi_dimensiones', ['vin_periodo_id' => $periodoId]);
    }

    public function guardarDimension($periodoId, $dimensionId, $nombre, $descripcion, $peso)
    {
        return $this->ejecutar('sp_pdi_dimension_guardar', ['vin_periodo_id' => $periodoId, 'vin_dimension_id' => $dimensionId,
            'vin_nombre' => $nombre, 'vin_descripcion' => $descripcion, 'vin_peso' => $peso]);
    }

    public function listarDocumentos($periodoId)
    {
        return $this->ejecutar('sp_pdi_documentos', ['vin_periodo_id' => $periodoId]);
    }

    public function guardarDocumento($periodoId, $nombre, $archivo, $tamano, $usuarioId)
    {
        return $this->ejecutar('sp_pdi_documento_guardar', ['vin_periodo_id' => $periodoId, 'vin_nombre' => $nombre,
            'vin_archivo' => $archivo, 'vin_tamano' => $tamano, 'vin_usuario_id' => $usuarioId]);
    }

    public function obtenerDocumento($id)
    {
        return $this->ejecutar('sp_pdi_documento_obtener', ['vin_id' => $id]);
    }

    public function eliminarDocumento($id)
    {
        return $this->ejecutar('sp_pdi_documento_eliminar', ['vin_id' => $id]);
    }

    /* Participantes y plan ---------------------------------------------------------------------- */

    public function listarParticipantes($periodoId)
    {
        return $this->ejecutar('sp_pdi_participantes', ['vin_periodo_id' => $periodoId]);
    }

    public function obtener($id)
    {
        return $this->ejecutar('sp_pdi_obtener', ['vin_id' => $id]);
    }

    /** Colaboradores activos con un usuario activo en los perfiles indicados ("2,4"): Talento Humano, que revisa los planes. */
    public function listarRevisores($perfiles)
    {
        return $this->ejecutar('sp_pdi_revisores', ['vin_perfiles' => $perfiles]);
    }

    public function crear($periodoId, $personaId, $liderId, $usuarioId)
    {
        return $this->ejecutar('sp_pdi_crear', ['vin_periodo_id' => $periodoId, 'vin_persona_id' => $personaId,
            'vin_lider_id' => $liderId, 'vin_usuario_id' => $usuarioId]);
    }

    public function listarActividades($pdiId)
    {
        return $this->ejecutar('sp_pdi_actividades', ['vin_pdi_id' => $pdiId]);
    }

    public function guardarActividad($id, $pdiId, array $a)
    {
        return $this->ejecutar('sp_pdi_actividad_guardar', ['vin_id' => $id, 'vin_pdi_id' => $pdiId,
            'vin_dimension_id' => $a['dimension'], 'vin_competencia_id' => $a['competenciaId'], 'vin_competencia' => $a['competencia'],
            'vin_lineamiento' => $a['lineamiento'], 'vin_actividad' => $a['actividad'], 'vin_indicador' => $a['indicador'],
            'vin_peso' => $a['peso'], 'vin_fecha' => $a['fecha'], 'vin_orden' => $a['orden']]);
    }

    /** Quita las actividades que no estan en $ids (lista separada por comas). */
    public function depurarActividades($pdiId, $ids)
    {
        return $this->ejecutar('sp_pdi_actividad_depurar', ['vin_pdi_id' => $pdiId, 'vin_ids' => $ids]);
    }

    public function flujo($id, $accion, $texto, $usuarioId)
    {
        return $this->ejecutar('sp_pdi_flujo', ['vin_id' => $id, 'vin_accion' => $accion, 'vin_texto' => $texto,
            'vin_usuario_id' => $usuarioId]);
    }

    public function eliminar($id)
    {
        return $this->ejecutar('sp_pdi_eliminar', ['vin_id' => $id]);
    }

    /* Seguimiento y evidencias --------------------------------------------------------------------- */

    public function crearSeguimiento($pdiId, $fecha, $comentario, $usuarioId)
    {
        return $this->ejecutar('sp_pdi_seguimiento_crear', ['vin_pdi_id' => $pdiId, 'vin_fecha' => $fecha,
            'vin_comentario' => $comentario, 'vin_usuario_id' => $usuarioId]);
    }

    public function guardarSeguimientoDetalle($seguimientoId, $actividadId, $estado, $avance, $comentario)
    {
        return $this->ejecutar('sp_pdi_seguimiento_detalle_guardar', ['vin_seguimiento_id' => $seguimientoId,
            'vin_actividad_id' => $actividadId, 'vin_estado' => $estado, 'vin_avance' => $avance, 'vin_comentario' => $comentario]);
    }

    public function cerrarSeguimiento($seguimientoId)
    {
        return $this->ejecutar('sp_pdi_seguimiento_cerrar', ['vin_seguimiento_id' => $seguimientoId]);
    }

    public function listarSeguimientos($pdiId)
    {
        return $this->ejecutar('sp_pdi_seguimientos', ['vin_pdi_id' => $pdiId]);
    }

    /** Estado, avance y comentario de cada actividad en cada seguimiento del plan. */
    public function listarSeguimientoDetalles($pdiId)
    {
        return $this->ejecutar('sp_pdi_seguimiento_detalles', ['vin_pdi_id' => $pdiId]);
    }

    public function guardarEvidencia($pdiId, $actividadId, $seguimientoId, $nombre, $archivo, $tamano, $usuarioId)
    {
        return $this->ejecutar('sp_pdi_evidencia_guardar', ['vin_pdi_id' => $pdiId, 'vin_actividad_id' => $actividadId,
            'vin_seguimiento_id' => $seguimientoId, 'vin_nombre' => $nombre, 'vin_archivo' => $archivo,
            'vin_tamano' => $tamano, 'vin_usuario_id' => $usuarioId]);
    }

    public function listarEvidencias($pdiId)
    {
        return $this->ejecutar('sp_pdi_evidencias', ['vin_pdi_id' => $pdiId]);
    }

    public function obtenerEvidencia($id)
    {
        return $this->ejecutar('sp_pdi_evidencia_obtener', ['vin_id' => $id]);
    }

    public function eliminarEvidencia($id)
    {
        return $this->ejecutar('sp_pdi_evidencia_eliminar', ['vin_id' => $id]);
    }

    /* Historial del plan ------------------------------------------------------------------------- */

    /** Registra una accion del plan; el estado y el avance despues de la accion se toman del plan. */
    public function registrarHistorial($pdiId, $accion, $detalle, $estadoAnterior, $usuarioId)
    {
        return $this->ejecutar('sp_pdi_historial_registrar', ['vin_pdi_id' => $pdiId, 'vin_accion' => $accion, 'vin_detalle' => $detalle,
            'vin_estado_anterior' => $estadoAnterior, 'vin_usuario_id' => $usuarioId]);
    }

    public function listarHistorial($pdiId)
    {
        return $this->ejecutar('sp_pdi_historial', ['vin_pdi_id' => $pdiId]);
    }
}
