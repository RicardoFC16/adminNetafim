<?php

require_once __DIR__ . "/../core/ModeloBase.php";

/**
 * Estructura organizacional: areas (empresa y gerente) y sub-areas (area y jefe).
 */
class EstructuraOrganizacional extends ModeloBase
{

    /**
     * @return EstructuraOrganizacional
     */
    static function create()
    {
        return parent::create();
    }

    /* Catalogos de apoyo -------------------------------------------------------------- */

    public function listarEmpresas()
    {
        $this->commandPrepare("sp_colaborador_obtenerEmpresas");
        return $this->commandGetData();
    }

    public function listarPersonas()
    {
        $this->commandPrepare("sp_estructura_personas");
        return $this->commandGetData();
    }

    /* Areas ---------------------------------------------------------------------------- */

    public function listarAreas()
    {
        $this->commandPrepare("sp_estructura_areas");
        return $this->commandGetData();
    }

    /** $gerenteManual: 1 = lo define Talento Humano (la sincronización con SAP no lo cambia), 0 = según SAP, null = no cambia. */
    public function guardarArea($id, $descripcion, $empresaId, $gerenteId, $usuarioId, $gerenteManual = null)
    {
        $this->commandPrepare("sp_estructura_area_guardar");
        $this->commandAddParameter(":vin_id", $id);
        $this->commandAddParameter(":vin_descripcion", $descripcion);
        $this->commandAddParameter(":vin_empresa_id", $empresaId);
        $this->commandAddParameter(":vin_gerente_id", $gerenteId);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        $this->commandAddParameter(":vin_gerente_manual", $gerenteManual);
        return $this->commandGetData();
    }

    public function cambiarEstadoArea($id, $estado)
    {
        $this->commandPrepare("sp_estructura_area_cambiarEstado");
        $this->commandAddParameter(":vin_id", $id);
        $this->commandAddParameter(":vin_estado", $estado);
        return $this->commandGetData();
    }

    /* Sub-areas ------------------------------------------------------------------------- */

    public function listarSubAreas()
    {
        $this->commandPrepare("sp_estructura_subareas");
        return $this->commandGetData();
    }

    /** $jefeManual: 1 = lo define Talento Humano (la sincronización con SAP no lo cambia), 0 = según SAP, null = no cambia. */
    public function guardarSubArea($id, $descripcion, $areaId, $jefeId, $usuarioId, $jefeManual = null)
    {
        $this->commandPrepare("sp_estructura_subarea_guardar");
        $this->commandAddParameter(":vin_id", $id);
        $this->commandAddParameter(":vin_descripcion", $descripcion);
        $this->commandAddParameter(":vin_area_id", $areaId);
        $this->commandAddParameter(":vin_jefe_id", $jefeId);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        $this->commandAddParameter(":vin_jefe_manual", $jefeManual);
        return $this->commandGetData();
    }

    public function cambiarEstadoSubArea($id, $estado)
    {
        $this->commandPrepare("sp_estructura_subarea_cambiarEstado");
        $this->commandAddParameter(":vin_id", $id);
        $this->commandAddParameter(":vin_estado", $estado);
        return $this->commandGetData();
    }
}
