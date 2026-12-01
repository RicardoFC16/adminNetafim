<?php
require_once __DIR__."/../core/ModeloBase.php";
require_once __DIR__."/../enumeraciones/EstadoGenerico.php";

/*
 * @author Christopher Heredia <cheredia@imaginatecperu.com>
 * @version 1.0
 * @copyright (c) 2015, IMAGINA TECHNOLOGIES S.A.C.
 * @abstract Clase donde se implementará la pregunta
 */
class Preparacion extends ModeloBase {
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
    public function getAll(){
        $this->commandPrepare("sp_preparacion_getAll");
        return $this->commandGetData();
    }
}
