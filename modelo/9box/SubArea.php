<?php

require_once __DIR__ . "/../core/ModeloBase.php";
require_once __DIR__ . "/../enumeraciones/EstadoGenerico.php";
/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */

/**
 * Description of Empresa
 *
 * @author imagina014
 */
class SubArea extends ModeloBase
{

    /**
     * 
     * @return SubArea
     */
    static function create()
    {
        return parent::create();
    }

    /**
     * @todo obtiene todas las evaluaciones
     * @return array
     */

    public function obtenerSubAreaXArea($areaId)
    {
        $this->commandPrepare('sp_sub_area_obtenerXArea');
        $this->commandAddParameter(':vin_area_id', $areaId);
        return $this->commandGetData();
    }
    public function obtenerActivos()
    {
        $this->commandPrepare('sp_subArea_obtener_activos');
        return $this->commandGetData();
    }


    public function obtenerSubAreaXAreaXPeriodoId($areaId, $periodoId)
    {
        $this->commandPrepare('sp_sub_area_obtenerXAreaXPeriodoId');
        $this->commandAddParameter(':vin_area_id', $areaId);
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        return $this->commandGetData();
    }
}
