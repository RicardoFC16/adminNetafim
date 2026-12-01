<?php
require_once __DIR__ . '/../../modeloNegocio/9box/EstructuraNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../core/ControladorBase.php';

/**
 * Description of EstructuraControlador
 */

class EstructuraControlador extends ControladorBase{
    
    public function getAll(){
        return EstructuraNegocio::create()->getAll();
    }
    
    public function save(){
        $id = $this->getParametro("id");
        $descripcion = $this->getParametro("descripcion");
        $estado = $this->getParametro("estado");
        $usuarioCreacion = $this->getUsuarioId();
        return EstructuraNegocio::create()->guardarEstructura($id, $descripcion, $estado, $usuarioCreacion);
    }
    
    public function delete(){
        $id = $this->getParametro("id");
        return EstructuraNegocio::create()->delete($id);
    }
}
