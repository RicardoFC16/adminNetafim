<?php
require_once __DIR__ . "/../core/ModeloBase.php";
require_once __DIR__ . "/../enumeraciones/EstadoGenerico.php";
/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */

/**
 * Description of Reporte
 *
 * @author imagina014
 */
class Reporte extends ModeloBase {
        /**
     * 
     * @return Reporte
     */
    static function create() {
        return parent::create();
    }
    
    public function obtenerReporteXPeriodoInmediato($periodoId,$usuarioId){
        $this->commandPrepare('sp_reporte_inmediato_obtenerXUsuario');
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }
     public function obtenerReporteXPeriodoEvaluacionPeriodoPrueba($periodoId,$usuarioId){
        $this->commandPrepare('sp_reporte_pendientes_periodo_prueba_XPersona');
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }
    public function obtenerReporteXPeriodoTotal($periodoId,$usuarioId){
        $this->commandPrepare('sp_reporte_total_obtenerXUsuario');
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }
    // modificado
    public function obtenerReporteXPeriodoRRHH($periodoId,$usuarioId,$areaId = null,$subAreaId = null,$colaboradorId = null,$estadoDesempeñoId = null,$estadoPotencialId = null){
        $this->commandPrepare('sp_reporte_rrhh_obtenerXUsuario');
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        $this->commandAddParameter(':vin_area_id', $areaId);
        $this->commandAddParameter(':vin_sub_area_id', $subAreaId);
        $this->commandAddParameter(':vin_colaborador_id', $colaboradorId);
        $this->commandAddParameter(':vin_estado_DesempeñoId', $estadoDesempeñoId);
        $this->commandAddParameter(':vin_estado_PotencialId', $estadoPotencialId);
        return $this->commandGetData();
    }
    public function obtenerReporteXPeriodoDesempenio($periodoId,$usuarioId){
        $this->commandPrepare('sp_reporte_desempenio_obtenerXPeriodoXUsuario');
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }
    public function guardarComentario($evaluacionId,$comentario){
        $this->commandPrepare('sp_comentario_actualizar');
        $this->commandAddParameter(':vin_evaluacion_id', $evaluacionId);
        $this->commandAddParameter(':vin_comentario', $comentario);
        return $this->commandGetData();
    }
    
    public function validarEsGerenteGeneral($usuarioId){
        $this->commandPrepare('sp_validar_gerente_general');
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }

    public function obtenerEvaluacionEstadoXTipo($tipo){
        $this->commandPrepare('sp_obtener_evaluacion_estados');
        $this->commandAddParameter(':vin_tipo', $tipo);
        return $this->commandGetData();
    }

    public function obtenerEvaluacionGraficos($colaboradorId){
        $this->commandPrepare('sp_obtenerEvaluacionGraficos');
        $this->commandAddParameter(':vin_usuario_id', $colaboradorId);
        return $this->commandGetData();
    }
    public function obtenerCapacitacionesXFiltros($colaboradorId,$periodoId){
        $this->commandPrepare('sp_obtener_capacitacionesXFiltros');
        $this->commandAddParameter(':vin_usuario_id', $colaboradorId);
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        return $this->commandGetData();
    }
    public  function  obtenerCapacitacionesXId($id) {
        $this->commandPrepare('sp_obtener_capacitacionesXEvaId');
        $this->commandAddParameter(':vin_id', $id);
        return $this->commandGetData();
    }
}
