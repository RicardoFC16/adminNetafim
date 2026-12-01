<?php
require_once __DIR__."/../core/ModeloBase.php";
require_once __DIR__."/../enumeraciones/EstadoGenerico.php";

/*
 * @author Christopher Heredia <cheredia@imaginatecperu.com>
 * @version 1.0
 * @copyright (c) 2015, IMAGINA TECHNOLOGIES S.A.C.
 * @abstract Clase donde se implementará la pregunta
 */
class Educacion extends ModeloBase {
    /**
     * 
     * @return Educacion
     */
    static function create() {
        return parent::create();
    }
    
    /**
     * @todo obtiene todas las educacion
     * @return array
     */
    public function saveEducacion($educacionId, $usuarioId, $usuarioCreacion){
        $this->commandPrepare("sp_educacion_usuario_save");
        $this->commandAddParameter(":vin_educacion_id", $educacionId);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        $this->commandAddParameter(":vin_usuario_creacion", $usuarioCreacion);
        return $this->commandGetData();
    }
    
    public function getAll(){
        $this->commandPrepare("sp_educacion_getAll");
        return $this->commandGetData();
    } 
    
    public function getAllActivas(){
        $this->commandPrepare("sp_educacion_getAllActivas");
        return $this->commandGetData();
    } 
    
    public function guardarEducacion($id, $descripcion, $orden, $estado, $usuarioCreacion){
        $this->commandPrepare("sp_educacion_save");
        $this->commandAddParameter(":vin_id", $id);
        $this->commandAddParameter(":vin_orden", $orden);
        $this->commandAddParameter(":vin_descripcion", $descripcion);
        $this->commandAddParameter(":vin_estado", $estado);
        $this->commandAddParameter(":vin_usuario_creacion", $usuarioCreacion);
        return $this->commandGetData();
    }
    
    public function delete($id){
        $this->commandPrepare("sp_educacion_delete");
        $this->commandAddParameter(":vin_id", $id);
        return $this->commandGetData();
    }
}
