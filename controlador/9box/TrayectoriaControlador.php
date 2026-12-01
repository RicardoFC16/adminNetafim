<?php
require_once __DIR__ . '/../../modeloNegocio/9box/TrayectoriaNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../core/ControladorBase.php';

/**
 * Description of CargoControlador
 */

class TrayectoriaControlador extends ControladorBase{
    
    public function getAll(){
        return TrayectoriaNegocio::create()->getAll();
    }
    
    public function save(){
        $id = $this->getParametro("id");
        $descripcion = $this->getParametro("descripcion");
        $estado = $this->getParametro("estado");
        $usuarioCreacion = $this->getUsuarioId();
        return TrayectoriaNegocio::create()->guardarTrayectoriaNegocio($id, $descripcion, $estado, $usuarioCreacion);
    }
    
    public function delete(){
        $id = $this->getParametro("id");
        TrayectoriaNegocio::create()->delete($id);
        return $this->getAll();
    }
   
}
