<?php
require_once __DIR__."/../core/ModeloBase.php";
require_once __DIR__."/../enumeraciones/EstadoGenerico.php";

/*
 * @author Christopher Heredia <cheredia@imaginatecperu.com>
 * @version 1.0
 * @copyright (c) 2015, IMAGINA TECHNOLOGIES S.A.C.
 */
class Organizacion extends ModeloBase {
    /**
     * 
     * @return Organizacion
     */
    static function create() {
        return parent::create();
    }
    
    public function obtenerPrioridad($usuarioId){
        $this->commandPrepare("sp_organizacion_obtenerPrioridad");
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }
    public function obtenerXPadre($orgPadreId){
        $this->commandPrepare("sp_organizacion_obtenerXPadre");
        $this->commandAddParameter(":vin_org_padre_id", $orgPadreId);
        return $this->commandGetData();
    }
}
