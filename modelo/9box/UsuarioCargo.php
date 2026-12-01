<?php
require_once __DIR__."/../core/ModeloBase.php";
require_once __DIR__."/../enumeraciones/EstadoGenerico.php";

/*
 * @author Christopher Heredia <cheredia@imaginatecperu.com>
 * @version 1.0
 * @copyright (c) 2015, IMAGINA TECHNOLOGIES S.A.C.
 * @abstract Clase donde se implementará la pregunta
 */
class UsuarioCargo extends ModeloBase {
    /**
     * 
     * @return UsuarioCargo
     */
    static function create() {
        return parent::create();
    }
    
    public function guardarUsuarioCargo($cargoId, $usuarioId, $usuarioCreacion){
        $this->commandPrepare("sp_usuario_cargo_save");
        $this->commandAddParameter(":vin_cargo_id", $cargoId);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        $this->commandAddParameter(":vin_usuario_creacion", $usuarioCreacion);
        return $this->commandGetData();
    }
    
}
