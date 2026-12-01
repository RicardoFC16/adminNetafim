<?php

require_once __DIR__ . '/../../modelo/9box/Cargo.php';
require_once __DIR__ . '/../../modelo/9box/Empresa.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';

class CargoNegocio extends ModeloNegocioBase {

    public function getAll() {
        return Cargo::create()->getAll();
    }

    public function guardarCargoNegocio($id, $descripcion, $codigo, $nivel, $estructura_id, $trayectoria_id, $familia_id , $usuarioCreacion) {
        $response = Cargo::create()->guardarCargoNegocio($id, $descripcion, $codigo, $nivel, $estructura_id, $trayectoria_id, $familia_id , $usuarioCreacion);
        if ($response[0]["vout_estado"] == 0) {
            throw new WarningException($response[0]["vout_mensaje"]);
        }
        $this->setMensajeEmergente($response[0]["vout_mensaje"]);
        return $response;
    }

    public function delete($id) {
        $response = Cargo::create()->delete($id);
        $this->setMensajeEmergente($response[0]["vout_mensaje"]);
        return $response;
    }
    
    public function getAllFamilias() {
        return Cargo::create()->getAllFamilias();
    }

    public function getAllTrayectorias() {
        
        return Cargo::create()->getAllTrayectorias();
    }

    public function getAllEstructuras() {
        return Cargo::create()->getAllEstructuras();
    }

    //public function
    
    public function obtenerEmpresaActivos(){
        $respuesta = Empresa::create()->obtenerEmpresaActivos();
        return $respuesta;
    }
    
    public function obtenerCargoXEmpresa($empresaId){
        $respuesta = new stdClass(); // Inicializamos $respuesta como un objeto vacío
        $respuesta ->cargo = Cargo::create()->obtenerCargoXEmpresa($empresaId);
        $respuesta ->categoria = Cargo::create()->obenerCategoriaActivos();
        return $respuesta;
    }
    
    public function obtenerConfiguracionesXCargo($cargoId){
        $respuesta = Cargo::create()->obtenerConfiguracionesXCargo($cargoId);
        return $respuesta;
    }
    
    public function guardarCategoria($cargoId,$categoriaId){
        $respuesta = Cargo::create()->guardarCategoria($cargoId,$categoriaId);
        return $respuesta;
    }
    
    public function obtenerCargosActivos(){
        $respuesta = Cargo::create()->obtenerCargosActivos();
        return $respuesta;
    }
}
