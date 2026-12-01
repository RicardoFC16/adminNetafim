<?php
require_once __DIR__ . '/../../modeloNegocio/9box/TrayectoriaNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/EstructuraNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/UsuarioNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/FamiliaNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/CargoNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/AnioNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../core/ControladorBase.php';

/**
 * Description of CargoControlador
 */

class CargoControlador extends ControladorBase{
    
    public function getAll(){
        return CargoNegocio::create()->getAll();
    }
    
    public function getAllCombos(){
        $response["familias"] = FamiliaNegocio::create()->getAll();
        $response["estructuras"]  = EstructuraNegocio::create()->getAll();
        $response["trayectorias"]  = TrayectoriaNegocio::create()->getAll();
        return $response;
    }
    
    public function save(){
        $id = $this->getParametro("id");
        $descripcion = $this->getParametro("descripcion");
        $codigo = $this->getParametro("codigo");
        $nivel = $this->getParametro("nivel");
        $estructura_id = $this->getParametro("estructura_id");
        $trayectoria_id = $this->getParametro("trayectoria_id");
        $familia_id = $this->getParametro("familia_id");
        $usuarioCreacion = $this->getUsuarioId();
        return CargoNegocio::create()->guardarCargoNegocio($id, $descripcion, $codigo, $nivel, $estructura_id, $trayectoria_id,
                                                     $familia_id , $usuarioCreacion);
    }
    
    public function delete(){
        $id = $this->getParametro("id");
        CargoNegocio::create()->delete($id);
        return $this->getAll();
    }

    //nuevas funciones
    
    public function obtenerConfiguracionesIniciales(){
        $respuesta = CargoNegocio::create()->obtenerEmpresaActivos();
        return $respuesta;
    }
    
    public function obtenerCargoXEmpresa(){
        $empresaId = $this->getParametro('empresaId');
        $respuesta = CargoNegocio::create()->obtenerCargoXEmpresa($empresaId);
        return $respuesta;
    }
    
    public function obtenerConfiguracionesXCargo(){
        $cargoId = $this->getParametro('cargoId');
        $respuesta = CargoNegocio::create()->obtenerConfiguracionesXCargo($cargoId);
        return $respuesta;
    }
    
    public function guardarCategoria(){
        $cargoId = $this->getParametro('cargoId');
        $categoriaId = $this->getParametro('categoriaId');
        $respuesta = CargoNegocio::create()->guardarCategoria($cargoId,$categoriaId);
        return $respuesta;
    }
}
