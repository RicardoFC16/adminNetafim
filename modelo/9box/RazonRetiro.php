<?php
require_once __DIR__."/../core/ModeloBase.php";
require_once __DIR__."/../enumeraciones/EstadoGenerico.php";

/*
 * @author Christopher Heredia <cheredia@imaginatecperu.com>
 * @version 1.0
 * @copyright (c) 2015, IMAGINA TECHNOLOGIES S.A.C.
 * @abstract Clase donde se implementará la pregunta
 */
class RazonRetiro extends ModeloBase {
    /**
     * 
     * @return RazonRetiro
     */
    static function create() {
        return parent::create();
    }
    
    public function getAll(){
        $this->commandPrepare("sp_razon_retiro_getAll");
        return $this->commandGetData();
    }
    
    public function getAllActivos(){
        $this->commandPrepare("sp_razon_retiro_getAllActivos");
        return $this->commandGetData();
    }
    
    public function guardarRazonRetiro($id, $descripcion, $orden, $estado, $usuarioCreacion){
        $this->commandPrepare("sp_razon_retiro_save");
        $this->commandAddParameter(":vin_id", $id);
        $this->commandAddParameter(":vin_orden", $orden);
        $this->commandAddParameter(":vin_descripcion", $descripcion);
        $this->commandAddParameter(":vin_estado", $estado);
        $this->commandAddParameter(":vin_usuario_creacion", $usuarioCreacion);
        return $this->commandGetData();
    }
    
    public function delete($id){
        $this->commandPrepare("sp_razon_retiro_delete");
        $this->commandAddParameter(":vin_id", $id);
        return $this->commandGetData();
    }
}
