<?php
require_once __DIR__ . '/../../modeloNegocio/9box/EducacionNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../core/ControladorBase.php';

/**
 * Description of RazonRetiroControlador
 */

class EducacionControlador extends ControladorBase{
    
    public function getAll(){
        return EducacionNegocio::create()->getAll();
    }
    
    public function save(){
        $id = $this->getParametro("id");
        $descripcion = $this->getParametro("descripcion");
        $orden = $this->getParametro("orden");
        $estado = $this->getParametro("estado");
        $usuarioCreacion = $this->getUsuarioId();
        return EducacionNegocio::create()->guardarEdu($id, $descripcion, $orden, $estado, $usuarioCreacion);
    }
    
    public function delete(){
        $id = $this->getParametro("id");
        return EducacionNegocio::create()->delete($id);
    }
   
}
