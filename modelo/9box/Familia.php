<?php
require_once __DIR__."/../core/ModeloBase.php";
require_once __DIR__."/../enumeraciones/EstadoGenerico.php";

/*
 * @author Christopher Heredia <cheredia@imaginatecperu.com>
 * @version 1.0
 * @copyright (c) 2015, IMAGINA TECHNOLOGIES S.A.C.
 * @abstract Clase donde se implementará la pregunta
 */
class Familia extends ModeloBase {
    /**
     * 
     * @return Educacion
     */
    static function create() {
        return parent::create();
    }
    
    public function getAll(){
        $this->commandPrepare("sp_familia_getAll");
        return $this->commandGetData();
    }
        
    public function guardarFamilia($id, $descripcion, $codigo, $padre_id, $estado, $usuarioCreacion){
        $this->commandPrepare("sp_familia_save");
        $this->commandAddParameter(":vin_id", $id);
        $this->commandAddParameter(":vin_padre_id", $padre_id);
        $this->commandAddParameter(":vin_codigo", $codigo);
        $this->commandAddParameter(":vin_nombre", $descripcion);
        $this->commandAddParameter(":vin_estado", $estado);
        $this->commandAddParameter(":vin_usuario_creacion", $usuarioCreacion);
        return $this->commandGetData();
    }
    
    public function delete($id){
        $this->commandPrepare("sp_familia_delete");
        $this->commandAddParameter(":vin_id", $id);
        return $this->commandGetData();
    }

}
