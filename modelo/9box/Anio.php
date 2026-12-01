<?php

require_once __DIR__."/../core/ModeloBase.php";
require_once __DIR__."/../enumeraciones/EstadoGenerico.php";
/**
 * Description of Anio
 *
 * @author Imagina03
 */
class Anio extends ModeloBase{
    //put your code here
    public function getAll(){
        $this->commandPrepare("sp_anio_getAll");
        return $this->commandGetData();
    }
    
    public function obtenerAnioXDescripcion($descripcion){
        $this->commandPrepare('sp_anio_obtenerXDescripcion');
        $this->commandAddParameter(':vin_descripcion', $descripcion);
        return $this->commandGetData();
    }
    
    public function agregarAnio($descrcipcion){
        $this->commandPrepare('sp_anio_agregar');
        $this->commandAddParameter(':vin_descripcion', $descrcipcion);
        return $this->commandGetData();                
    }
}
