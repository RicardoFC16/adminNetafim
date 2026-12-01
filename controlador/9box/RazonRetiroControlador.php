<?php
require_once __DIR__ . '/../../modeloNegocio/9box/RazonRetiroNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../core/ControladorBase.php';

/**
 * Description of RazonRetiroControlador
 */

class RazonRetiroControlador extends ControladorBase{
    
    public function getAll(){
        return RazonRetiroNegocio::create()->getAll();
    }
    
    public function save(){
        $id = $this->getParametro("id");
        $descripcion = $this->getParametro("descripcion");
        $orden = $this->getParametro("orden");
        $estado = $this->getParametro("estado");
        $usuarioCreacion = $this->getUsuarioId();
        return RazonRetiroNegocio::create()->guardarRazonRetiro($id, $descripcion, $orden, $estado, $usuarioCreacion);
    }
    
    public function delete(){
        $id = $this->getParametro("id");
        return RazonRetiroNegocio::create()->delete($id);
    }
   
}
