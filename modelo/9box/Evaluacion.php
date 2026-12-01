<?php

require_once __DIR__ . "/../core/ModeloBase.php";
require_once __DIR__ . "/../enumeraciones/EstadoGenerico.php";

/*
 * @author Christopher Heredia <cheredia@imaginatecperu.com>
 * @version 1.0
 * @copyright (c) 2015, IMAGINA TECHNOLOGIES S.A.C.
 * @abstract Clase donde se implementará la pregunta
 */

class Evaluacion extends ModeloBase {

    /**
     * 
     * @return Evaluacion
     */
    static function create() {
        return parent::create();
    }

    /**
     * @todo obtiene todas las evaluaciones
     * @return array
     */
    public function getAll($evaluacionId = 0, $usuarioId = 0) {
        $this->commandPrepare("sp_evaluacion_getAll");
        $this->commandAddParameter(":vin_id", $evaluacionId);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    public function guardarEvaluacionNegocio($anioId, $usuarioId, $estado, $usuarioCreacion) {
        $this->commandPrepare("sp_evaluacion_save");
        $this->commandAddParameter(":vin_anio_id", $anioId);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        $this->commandAddParameter(":vin_estado", $estado);
        $this->commandAddParameter(":vin_usuario_creacion", $usuarioCreacion);
        return $this->commandGetData();
    }

    public function delete($evaluacionId) {
        $this->commandPrepare("sp_evaluacion_delete");
        $this->commandAddParameter(":vin_evaluacion_id", $evaluacionId);
        return $this->commandGetData();
    }

    public function finaliza($evaluacionId) {
        $this->commandPrepare("sp_evaluacion_finaliza");
        $this->commandAddParameter(":vin_id", $evaluacionId);
        return $this->commandGetData();
    }

    public function valida($evaluacionId) {
        $this->commandPrepare("sp_evaluacion_valida");
        $this->commandAddParameter(":vin_evaluacion_id", $evaluacionId);
        return $this->commandGetData();
    }

    public function reporteGetInmediato($usuarioId) {
        $this->commandPrepare("sp_reporte_getInmediato");
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    public function reporteGetRRHH($usuarioId) {
        $this->commandPrepare("sp_reporte_getRRHH");
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    public function graficoGetInmediato($usuarioId, $anioId) {
        $this->commandPrepare("sp_reporte_getGraficoInmediato");
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        $this->commandAddParameter(":vin_anio_id", $anioId);
        return $this->commandGetData();
    }

    public function obtenerGraficoInmediato($usuarioId, $periodoId) {
        $this->commandPrepare('sp_reporte_grafico_inmediato_obtenerXUsuario');
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        return $this->commandGetData();
    }

    public function obtenerGraficoTotal($usuarioId, $periodoId) {
        $this->commandPrepare('sp_reporte_grafico_total_obtenerXUsuario');
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        return $this->commandGetData();
    }

    public function obtenerGraficoRRHH($usuarioId, $periodoId) {
        $this->commandPrepare('sp_reporte_grafico_rrhh_obtenerXUsuario');
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        return $this->commandGetData();
    }

    public function updateComentario($evaluacionId, $comentario) {
        $this->commandPrepare("sp_evaluacion_updateComentario");
        $this->commandAddParameter(":vin_id", $evaluacionId);
        $this->commandAddParameter(":vin_comentario", $comentario);
        return $this->commandGetData();
    }

    public function reporteGetInmediatoEO($organizacionId) {
        $this->commandPrepare("sp_reporte_getInmediatoEO");
        $this->commandAddParameter(":vin_organizacion_id", $organizacionId);
        return $this->commandGetData();
    }

    public function reporteGetTotalEO($organizacionId) {
        $this->commandPrepare("sp_reporte_getTotalEO");
        $this->commandAddParameter(":vin_organizacion_id", $organizacionId);
        return $this->commandGetData();
    }

    public function graficoGetInmediatoEO($organizacionId, $anioId) {
        $this->commandPrepare("sp_reporte_getGraficoInmediatoEO");
        $this->commandAddParameter(":vin_organizacion_id", $organizacionId);
        $this->commandAddParameter(":vin_anio_id", $anioId);
        return $this->commandGetData();
    }

    public function graficoGetTotalEO($organizacionId, $anioId) {
        $this->commandPrepare("sp_reporte_getGraficoTotalEO");
        $this->commandAddParameter(":vin_organizacion_id", $organizacionId);
        $this->commandAddParameter(":vin_anio_id", $anioId);
        return $this->commandGetData();
    }

    //nuevo evaluaciones

    public function obtenerConfiguracionesIniciales($tipoEvaluacionId) {
        $this->commandPrepare("sp_evaluaciones_listar");
        $this->commandAddParameter(':vin_tipo_evaluacion_id', $tipoEvaluacionId);
        return $this->commandGetData();
    }

    public function obtenerEvaluacionXId($id) {
        $this->commandPrepare("sp_evaluacion_cabecera_obtenerXId");
        $this->commandAddParameter(":vin_evaluacion_cabecera_id", $id);
        return $this->commandGetData();
    }

    public function guardarEvaluacionCabecera($descripcion, $usuarioId, $evaluacionId, $categoriaId, $tipoEvaluacionId,$cargoId) {
        $this->commandPrepare("sp_evaluacion_cabecera_guardar");
        $this->commandAddParameter(":vin_descripcion", $descripcion);
        $this->commandAddParameter(":vin_usuario_creacion", $usuarioId);
        $this->commandAddParameter(":vin_evaluacion_id", $evaluacionId);
        $this->commandAddParameter(":vin_categoria_id", $categoriaId);
        $this->commandAddParameter(":vin_tipo_evaluacion_id", $tipoEvaluacionId);
        $this->commandAddParameter(":vin_cargo_id", $cargoId);
        // $this->commandAddParameter(":vin_periodo_id",  $ids);
        return $this->commandGetData();
    }

    public function obtenerEvaluacionesXCategoria($categoriaId, $tipoEvaluacionId) {
        $this->commandPrepare("sp_evaluacion_obtenerXCategoria");
        $this->commandAddParameter(":vin_categoria_id", $categoriaId);
        $this->commandAddParameter(":vin_tipo_evaluacion_id", $tipoEvaluacionId);
        return $this->commandGetData();
    }

    public function eliminarEvaluacion($evaluacionId) {
        $this->commandPrepare("sp_evaluacion_eliminarXId");
        $this->commandAddParameter(":vin_evaluacion_id", $evaluacionId);
        return $this->commandGetData();
    }

    public function obtenerEvaluacionXPeriodoXCategoria($periodoId, $categoriaId, $tipoEvaluacionId) {
        $this->commandPrepare("sp_evaluacion_obtenerXPeriodoXCategoria");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        $this->commandAddParameter(":vin_categoria_id", $categoriaId);
        $this->commandAddParameter(":vin_tipo_evaluacion_id", $tipoEvaluacionId);
        return $this->commandGetData();
    }

    public function obtenerEvaluacionXPeriodo($periodoId, $tipoEvaluacionId) {
        $this->commandPrepare("sp_evaluacion_obtenerXPeriodo");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        $this->commandAddParameter(":vin_tipo_evaluacion_id", $tipoEvaluacionId);
        return $this->commandGetData();
    }

    /** Activa en el periodo destino las plantillas activas del origen (un tipo); devuelve origen, copiadas y omitidas. */
    public function copiarEvaluacionesPeriodo($origenId, $destinoId, $tipoEvaluacionId, $usuarioId) {
        $this->commandPrepare('sp_evaluacion_periodo_copiar');
        $this->commandAddParameter(':vin_origen_id', $origenId);
        $this->commandAddParameter(':vin_destino_id', $destinoId);
        $this->commandAddParameter(':vin_tipo_evaluacion_id', $tipoEvaluacionId);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }

    /** Evaluación del período con su destino y el estado de su período (sp_evaluacion_periodo_obtener). */
    public function obtenerEvaluacionPeriodo($id) {
        $this->commandPrepare('sp_evaluacion_periodo_obtener');
        $this->commandAddParameter(':vin_id', $id);
        return $this->commandGetData();
    }

    public function activarEvaluacionPeriodo($id, $periodoId, $categoriaId, $tipoEvaluacionId,$cargoId) {
        $this->commandPrepare('sp_evaluacion_activar_evaluacionPeriodo');
        $this->commandAddParameter(":vin_evaluacion_periodo_id", $id);
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        $this->commandAddParameter(":vin_categoria_id", $categoriaId);
        $this->commandAddParameter(":vin_tipo_evaluacion_id", $tipoEvaluacionId);
        $this->commandAddParameter(':vin_cargo_id', $cargoId);
        return $this->commandGetData();
    }

    public function desactivarEvaluacionPeriodo($id, $tipoEvaluacionId) {
        $this->commandPrepare("sp_evaluacion_desactivar_evaluacionPeriodo");
        $this->commandAddParameter(":vin_evaluacion_periodo_id", $id);
        $this->commandAddParameter(":vin_tipo_evaluacion_id", $tipoEvaluacionId);
        return $this->commandGetData();
    }

    public function cerrarEvaluacionPeriodo($id) {
        $this->commandPrepare("sp_evaluacion_cerrar_evaluacionPeriodo");
        $this->commandAddParameter(":vin_evaluacion_periodo_id", $id);
        return $this->commandGetData();
    }

    public function obtenerEvaluacionActivaXCategoriaXTipo($categoriaId, $tipoEvaluacion) {
        $this->commandPrepare('sp_evaluacion_obtener_activaXCategoriaXTipo');
        $this->commandAddParameter(':vin_categoria_id', $categoriaId);
        $this->commandAddParameter(':vin_evaluacion_tipo_id', $tipoEvaluacion);
        return $this->commandGetData();
    }

    public function obtenerEvaluacionActivaXCargoXTipo($categoriaId, $tipoEvaluacion) {
        $this->commandPrepare('sp_evaluacion_obtener_activaXCargoXTipo');
        $this->commandAddParameter(':vin_cargo_id', $categoriaId);
        $this->commandAddParameter(':vin_evaluacion_tipo_id', $tipoEvaluacion);
        return $this->commandGetData();
    }


    public function obtenerEvaluacionActivaXTipo($tipoEvaluacion) {
        $this->commandPrepare('sp_evaluacion_obtener_activaXTipo');
        $this->commandAddParameter(':vin_evaluacion_tipo_id', $tipoEvaluacion);
        return $this->commandGetData();
    }

    public function eliminarEvaluacionAsignadaXParticipanteXPeriodo($participanteId, $periodoId) {
        $this->commandPrepare('sp_evaluacion_asignada_eliminarXParticipanteXPeriodo');
        $this->commandAddParameter(':vin_participante_id', $participanteId);
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        return $this->commandGetData();
    }

    public function obtenerEvaluacionXEvaluacionPeriodo($id, $tipoEvaluacionId) {
        $this->commandPrepare('sp_evaluacion_obtenerXEvaluacionPeriodo');
        $this->commandAddParameter(':vin_evaluacion_periodo_id', $id);
        $this->commandAddParameter(':vin_evaluacion_tipo_id', $tipoEvaluacionId);

        return $this->commandGetData();
    }
    // modificado
    public function obtenerReporteInmediatoXEmpresa($id, $periodoId, $usuarioId) {
        $this->commandPrepare('sp_reporte_inmediato_obtenerXEmpresa');
        $this->commandAddParameter(':vin_empresa_id', $id);
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);

        return $this->commandGetData();
    }

    public function obtenerReporteInmediatoXArea($id, $periodoId, $usuarioId) {
        $this->commandPrepare('sp_reporte_inmediato_obtenerXArea');
        $this->commandAddParameter(':vin_area_id', $id);
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }
    // procedimiento diferente
    public function obtenerReporteInmediatoXSubArea($id, $periodoId, $usuarioId) {
        $this->commandPrepare('sp_reporte_inmediato_obtenerXSubArea');
        $this->commandAddParameter(':vin_sub_area_id', $id);
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }

    public function obtenerReporteTotalXEmpresa($id, $periodoId) {
        $this->commandPrepare('sp_reporte_total_obtenerXEmpresa');
        $this->commandAddParameter(':vin_empresa_id', $id);
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        return $this->commandGetData();
    }

    public function obtenerReporteTotalXArea($id, $periodoId) {
        $this->commandPrepare('sp_reporte_total_obtenerXArea');
        $this->commandAddParameter(':vin_area_id', $id);
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        return $this->commandGetData();
    }

    public function obtenerReporteTotalXSubArea($id, $periodoId) {
        $this->commandPrepare('sp_reporte_total_obtenerXSubArea');
        $this->commandAddParameter(':vin_sub_area_id', $id);
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        return $this->commandGetData();
    }
    // 

    public function obtenerGraficoInmediatoXArea($id, $periodoId, $usuarioId) {
        $this->commandPrepare('sp_reporte_grafico_inmediato_obtenerXArea');
        $this->commandAddParameter(':vin_area_id', $id);
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }

    public function obtenerGraficoInmediatoXEmpresa($id, $periodoId, $usuarioId) {
        $this->commandPrepare('sp_reporte_grafico_inmediato_obtenerXEmpresa');
        $this->commandAddParameter(':vin_empresa_id', $id);
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }
    // procedimiento diferente ( no se modificó - no se utiliza)
    public function obtenerGraficoInmediatoXSubArea($id, $periodoId, $usuarioId) {
        $this->commandPrepare('sp_reporte_grafico_inmediato_obtenerXSubArea');
        $this->commandAddParameter(':vin_sub_area_id', $id);
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }

    public function obtenerGraficoTotalXArea($id, $periodoId) {
        $this->commandPrepare('sp_reporte_grafico_total_obtenerXArea');
        $this->commandAddParameter(':vin_area_id', $id);
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        return $this->commandGetData();
    }

    public function obtenerGraficoTotalXEmpresa($id, $periodoId) {
        $this->commandPrepare('sp_reporte_grafico_total_obtenerXEmpresa');
        $this->commandAddParameter(':vin_empresa_id', $id);
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        return $this->commandGetData();
    }

    public function obtenerGraficoTotalXSubArea($id, $periodoId) {
        $this->commandPrepare('sp_reporte_grafico_total_obtenerXSubArea');
        $this->commandAddParameter(':vin_sub_area_id', $id);
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        return $this->commandGetData();
    }

    public function obtenerEvaluacionActivaXPeriodoId($periodoId, $tipoEvaluacionId, $id, $categoriaId,$cargoId) {
        $this->commandPrepare('sp_evaluacion_obtenerActivaXPeriodo');
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        $this->commandAddParameter(':vin_evaluacion_tipo_id', $tipoEvaluacionId);
        $this->commandAddParameter(':vin_id', $id);
        $this->commandAddParameter(':vin_categoria_id', $categoriaId);
        $this->commandAddParameter(':vin_cargo_id', $cargoId);
        return $this->commandGetData();
    }

}
