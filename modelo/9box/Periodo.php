<?php

require_once __DIR__ . "/../core/ModeloBase.php";
require_once __DIR__ . "/../enumeraciones/EstadoGenerico.php";
/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */

/**
 * Description of Periodo
 *
 * @author imagina014
 */
class Periodo extends ModeloBase {

    /**
     * 
     * @return Periodo
     */
    static function create() {
        return parent::create();
    }

    /**
     * @param bool $abrir al crear: true = queda abierto y cierra el periodo abierto; false = queda programado
     */
    public function guardarPeriodo($anioId, $fecha_inicio, $fecha_fin, $usuarioId, $id, $modeloEvaluacionId, $abrir = true) {
        $this->commandPrepare("sp_periodo_guardar");
        $this->commandAddParameter(":vin_anio_id", $anioId);
        $this->commandAddParameter(":vin_fecha_inicio", $fecha_inicio);
        $this->commandAddParameter(":vin_fecha_fin", $fecha_fin);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        $this->commandAddParameter(":vin_periodo_id", $id);
        $this->commandAddParameter(":vin_modelo_evaluacion_id", $modeloEvaluacionId);
        $this->commandAddParameter(":vin_abrir", $abrir ? 1 : 0);
        return $this->commandGetData();
    }

    public function validarRangoFecha($anioId, $fecha_inicio, $fecha_fin, $periodoId = null) {
        $this->commandPrepare("sp_periodo_validar_rango");
        $this->commandAddParameter("vin_anio_id", $anioId);
        $this->commandAddParameter("vin_fecha_inicio", $fecha_inicio);
        $this->commandAddParameter("vin_fecha_fin", $fecha_fin);
        $this->commandAddParameter("vin_periodo_id", $periodoId);
        return $this->commandGetData();
    }

    public function obtenerDependencias($idPeriodo) {
        $this->commandPrepare("sp_periodo_obtenerDependencias");
        $this->commandAddParameter(":vin_periodo_id", $idPeriodo);
        return $this->commandGetData();
    }

    public function obtenerModelosEvaluacion() {
        $this->commandPrepare("sp_modelo_evaluacion_obtenerActivos");
        return $this->commandGetData();
    }

    public function obtenerModeloActivo() {
        $this->commandPrepare("sp_periodo_obtenerModeloActivo");
        return $this->commandGetData();
    }

    public function obtenerPeriodosXAnio($anioId) {
        $this->commandPrepare("sp_periodo_listarXAnio");
        $this->commandAddParameter(":vin_anio_id", $anioId);
        return $this->commandGetData();
    }

    public function obtenerPeriodoXId($idPeriodo) {
        $this->commandPrepare("sp_periodo_obtenerXId");
        $this->commandAddParameter(":vin_periodo_id", $idPeriodo);
        return $this->commandGetData();
    }

    public function eliminarPeriodo($idPeriodo) {
        $this->commandPrepare("sp_periodo_eliminar");
        $this->commandAddParameter(":vin_periodo_id", $idPeriodo);
        return $this->commandGetData();
    }

    public function obtenerRegistradosXPeriodo($idPeriodo) {
        $this->commandPrepare("sp_periodo_obtener_registradosXPeriodo");
        $this->commandAddParameter(":vin_periodo_id", $idPeriodo);
        return $this->commandGetData();
    }

    /** Fija la escala de competencias de los periodos cerrados que aun no la tienen (sp_periodo_competencia_escala_fijar). */
    public function fijarEscalaCompetencias() {
        $this->commandPrepare("sp_periodo_competencia_escala_fijar");
        return $this->commandGetData();
    }

    /** Las evaluaciones siguen el estado de su periodo: se cierran con él y vuelven si se reabre (sp_evaluacion_periodo_sincronizar). */
    public function sincronizarEvaluaciones() {
        $this->commandPrepare("sp_evaluacion_periodo_sincronizar");
        return $this->commandGetData();
    }

    public function activarPeriodo($idPeriodo) {
        $this->commandPrepare("sp_periodo_activar");
        $this->commandAddParameter(":vin_periodo_id", $idPeriodo);
        return $this->commandGetData();
    }

    public function desactivarPeriodo($idPeriodo) {
        $this->commandPrepare("sp_periodo_desactivar");
        $this->commandAddParameter(":vin_periodo_id", $idPeriodo);
        return $this->commandGetData();
    }

    public function getAll() {
        $this->commandPrepare("sp_periodo_getAll");
        return $this->commandGetData();
    }
      public function obtenerPeriodoActivo() {
        $this->commandPrepare("sp_periodo_obtenerAtivo");
        return $this->commandGetData();
    }

    public function guardarEvaluacionPeriodo($id, $evaluacionId, $usuarioId) {
        $this->commandPrepare("sp_evaluacion_periodo_guardar");
        $this->commandAddParameter(":vin_periodo_id", $id);
        $this->commandAddParameter(":vin_evaluacion_id", $evaluacionId);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    public function eliminarEvaluacionPeriodo($id, $evaluacionId) {
        $this->commandPrepare("sp_evaluacion_periodo_eliminar");
        $this->commandAddParameter(":vin_periodo_id", $id);
        $this->commandAddParameter(":vin_evaluacion_id", $evaluacionId);
        return $this->commandGetData();
    }

    public function obtenerXPeriodoXEvaluacion($id, $evaluacionId) {
        $this->commandPrepare("sp_evaluacion_periodo_obtenerXPeriodoXId");
        $this->commandAddParameter(":vin_periodo_id", $id);
        $this->commandAddParameter(":vin_evaluacion_id", $evaluacionId);
        return $this->commandGetData();
    }

    public function obtenerPeriodosActivos() {
        $this->commandPrepare("sp_periodo_obtenerActivos");
        return $this->commandGetData();
    }

    public function obtenerPeriodos() {
        $this->commandPrepare('sp_periodo_obtener');
        return $this->commandGetData();
    }

    public function obtenerEstadoEvaluacionPeriodo($id, $evaluacionId) {
        $this->commandPrepare('sp_evaluacion_periodo_obtenerXIdXEvaluacion');
        $this->commandAddParameter(':vin_evaluacion_id', $evaluacionId);
        $this->commandAddParameter(':vin_periodo_id', $id);
        return $this->commandGetData();
    }

}
