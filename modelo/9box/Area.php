<?php

require_once __DIR__ . "/../core/ModeloBase.php";
require_once __DIR__ . "/../enumeraciones/EstadoGenerico.php";
/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */

/**
 * Description of Area
 *
 * @author imagina014
 */
class Area extends ModeloBase
{

    /**
     * 
     * @return Area
     */
    static function create()
    {
        return parent::create();
    }

    public function obtenerConfiguracionesIniciales()
    {
        $this->commandPrepare("sp_area_obtener_todo");
        return $this->commandGetData();
    }

    /** Áreas con empresa, gerente, sub-áreas y colaboradores (Configuración > Estructura organizacional). */
    public function listarDetalle()
    {
        $this->commandPrepare("sp_area_listar_detalle");
        return $this->commandGetData();
    }

    public function obtenerActivos()
    {
        $this->commandPrepare('sp_area_obtener_activos');
        return $this->commandGetData();
    }

    public function obtenerConfiguracionesArea($id)
    {
        $this->commandPrepare("sp_area_obtenerXId");
        $this->commandAddParameter(":vin_area_id", $id);
        return $this->commandGetData();
    }

    public function guardarArea($descripcion, $id)
    {
        $this->commandPrepare("sp_area_guardar");
        $this->commandAddParameter(":vin_descripcion", $descripcion);
        $this->commandAddParameter(":vin_area_id", $id);
        return $this->commandGetData();
    }

    public function eliminarArea($id)
    {
        $this->commandPrepare("sp_area_eliminar");
        $this->commandAddParameter(":vin_area_id", $id);
        return $this->commandGetData();
    }

    public function activarArea($id)
    {
        $this->commandPrepare("sp_area_activar");
        $this->commandAddParameter(":vin_area_id", $id);
        return $this->commandGetData();
    }

    public function obtenerAreaXDescripcion($descripcion)
    {
        $this->commandPrepare("sp_area_obtenerXDescripcion");
        $this->commandAddParameter(":vin_area_descripcion", $descripcion);
        return $this->commandGetData();
    }

    public function obtenerAreaXEmpresa($empresaId)
    {
        $this->commandPrepare('sp_area_obtenerXEmpresa');
        $this->commandAddParameter(':vin_empresa_id', $empresaId);
        return $this->commandGetData();
    }

    public function obtenerAreaXEmpresaXPeriodoId($empresaId, $periodoId)
    {
        $this->commandPrepare('sp_area_obtenerXEmpresaXPeriodoId');
        $this->commandAddParameter(':vin_empresa_id', $empresaId);
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        return $this->commandGetData();
    }
}
