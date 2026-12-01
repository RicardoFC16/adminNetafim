<?php
require_once __DIR__ . "/../core/ModeloBase.php";
require_once __DIR__ . "/../enumeraciones/EstadoGenerico.php";
/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */

/**
 * Description of Oficina
 *
 * @author imagina014
 */
class Oficina extends ModeloBase{
    //put your code here
    public function  obtenerConfiguracionesIniciales(){
        $this->commandPrepare("sp_oficina_obtener_todo");
        return $this->commandGetData();
    }
    
    public function obtenerConfiguracionesOficina($id){
        $this->commandPrepare("sp_oficina_obtenerXId");
        $this->commandAddParameter(":vin_oficina_id", $id);
        return $this->commandGetData();
    }
    
    public function guardarOficina($descripcion,$id){
        $this->commandPrepare("sp_oficina_guardar");
        $this->commandAddParameter(":vin_oficina_descripcion", $descripcion);
        $this->commandAddParameter(":vin_oficina_id", $id);
        return $this->commandGetData();
    }
    
    public function obtenerOficinaXDescripcion($descripcion){
        $this->commandPrepare("sp_oficina_obtenerXDescripcion");
        $this->commandAddParameter(":vin_oficina_descripcion", $descripcion);
        return $this->commandGetData();
    }
    
    public function eliminarOficina($id){
        $this->commandPrepare("sp_oficina_eliminar");
        $this->commandAddParameter(":vin_oficina_id", $id);
        return $this->commandGetData();
    }
    
    public function activarOficina($id){
        $this->commandPrepare("sp_oficina_activar");
        $this->commandAddParameter(":vin_oficina_id", $id);
        return $this->commandGetData();
    }
}
