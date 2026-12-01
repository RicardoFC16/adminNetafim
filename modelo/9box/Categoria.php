<?php

require_once __DIR__ . "/../core/ModeloBase.php";
require_once __DIR__ . "/../enumeraciones/EstadoGenerico.php";
/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */

/**
 * Description of Categoria
 *
 * @author imagina014
 */
class Categoria extends ModeloBase {

    /**
     * 
     * @return Categoria
     */
    //put your code here
    static function create() {
        return parent::create();
    }

    public function obtenerActivos(){
        $this->commandPrepare("sp_categoria_obtenerActivos");
        return $this->commandGetData();
    }
}
