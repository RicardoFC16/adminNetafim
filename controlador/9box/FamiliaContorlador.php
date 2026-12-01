<?php
require_once __DIR__ . '/../../modeloNegocio/9box/FamiliaNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../core/ControladorBase.php';

/**
 * Description of FamiliaContorlador
 */

class FamiliaContorlador extends ControladorBase{
    
    public function getAll(){
        return FamiliaNegocio::create()->getAll();
    }
    
    public function getAllCombos(){
        $response["familias"] = FamiliaNegocio::create()->getAll();
        return $response;
    }
    
    public function save(){
        $id = $this->getParametro("id");
        $descripcion = $this->getParametro("descripcion");
        $codigo = $this->getParametro("codigo");
        $padre_id = $this->getParametro("padre_id");
        $estado = $this->getParametro("estado");
        $usuarioCreacion = $this->getUsuarioId();
        return FamiliaNegocio::create()->guardarFamilia($id, $descripcion, $codigo, $estado, $usuarioCreacion, $padre_id);
    }
    
    public function delete(){
        $id = $this->getParametro("id");
        FamiliaNegocio::create()->delete($id);
        return $this->getAll();
    }
   
}
