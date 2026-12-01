<?php

require_once __DIR__ . "/../core/ModeloBase.php";

/**
 * Mi evaluación (Ev. Desempeño > Mi evaluación): consultas de solo lectura del propio colaborador. Los procedimientos
 * devuelven solo la calificación vigente (la calibrada por Talento Humano si la hay), sin el sustento ni el comentario
 * de la calibración.
 */
class MiEvaluacion extends ModeloBase
{

    /**
     * @return MiEvaluacion
     */
    static function create()
    {
        return parent::create();
    }

    /** Períodos en que participa o tiene evaluación de competencias o de funciones, con el estado de su feedback. */
    public function listarPeriodos($usuarioId)
    {
        $this->commandPrepare("sp_mi_evaluacion_periodos");
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    /** Puesto, nivel, participación, líder y evaluación de funciones del colaborador en el período. */
    public function obtenerResumen($usuarioId, $periodoId)
    {
        $this->commandPrepare("sp_mi_evaluacion_resumen");
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        return $this->commandGetData();
    }

    /** Funciones de la evaluación con la calificación vigente. */
    public function listarFunciones($evaluacionFuncionId)
    {
        $this->commandPrepare("sp_mi_evaluacion_funciones");
        $this->commandAddParameter(":vin_evaluacion_funcion_id", $evaluacionFuncionId);
        return $this->commandGetData();
    }

    /** Evaluación de competencias del colaborador en el período. */
    public function obtenerCompetencias($usuarioId, $periodoId)
    {
        $this->commandPrepare("sp_mi_evaluacion_competencias");
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        return $this->commandGetData();
    }

    /** Competencias de la evaluación con lo que significa cada nivel y las calificaciones vigentes. */
    public function listarCompetencias($evaluacionAsignadaId)
    {
        $this->commandPrepare("sp_mi_evaluacion_competencias_detalle");
        $this->commandAddParameter(":vin_evaluacion_asignada_id", $evaluacionAsignadaId);
        return $this->commandGetData();
    }
}
