<?php

require_once __DIR__ . "/../core/ModeloBase.php";

/**
 * Datos de los componentes de la evaluacion (objetivos, funciones y competencias) por colaborador y periodo.
 */
class ResultadoEvaluacion extends ModeloBase
{

    /**
     * @return ResultadoEvaluacion
     */
    static function create()
    {
        return parent::create();
    }

    /** Una fila por colaborador evaluado en el periodo, con los datos de cada componente. */
    public function obtenerXPeriodo($periodoId)
    {
        $this->commandPrepare("sp_resultado_evaluacion_periodo");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        return $this->commandGetData();
    }

    /** Colaborador (usuario_id) de cada evaluacion asignada; $ids separados por coma. */
    public function obtenerUsuariosXEvaluacionAsignada($ids)
    {
        $this->commandPrepare("sp_evaluacion_asignada_usuarios");
        $this->commandAddParameter(":vin_ids", $ids);
        return $this->commandGetData();
    }
}
