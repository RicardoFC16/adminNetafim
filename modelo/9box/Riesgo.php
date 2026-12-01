<?php
require_once __DIR__."/../core/ModeloBase.php";
require_once __DIR__."/../enumeraciones/EstadoGenerico.php";

/*
 * @author Christopher Heredia <cheredia@imaginatecperu.com>
 * @version 1.0
 * @copyright (c) 2015, IMAGINA TECHNOLOGIES S.A.C.
 * @abstract Clase donde se implementará la pregunta
 */
class Riesgo extends ModeloBase {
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
    public function getAllRiesgoRetiro(){
        $this->commandPrepare("sp_riesgo_retiro_getAll");
        return $this->commandGetData();
    }
    public function getAllRiesgoPosicionCritica(){
        $this->commandPrepare("sp_riesgo_posicion_critica_getAll");
        return $this->commandGetData();
    }
}
