<?php


require_once __DIR__ . '/../../modeloNegocio/9box/AsignarRevisorNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../core/ControladorBase.php';
/**
 * Description of AsignarRevisorControlador
 *
 * @author imagina014
 */
class AsignarRevisorControlador extends ControladorBase{
    //put your code here
    public function obtenerConfiguracionesIniciales(){
        $respuesta = AsignarRevisorNegocio::create()->obtenerConfiguracionesIniciales();
        return $respuesta;
    }
    
    public function obtenerUsuarios(){
        $respuesta = AsignarRevisorNegocio::create()->obtenerUsuarios();
        return $respuesta;
    }
    
    public function obtenerConfiguracionXUsuario(){
        $usuarioId = $this->getParametro('usuarioId');
        $respuesta = AsignarRevisorNegocio::create()->obtenerConfiguracionXUsuario($usuarioId);
        return $respuesta;
    }
    
    public function guardarUsuario(){
        $usuarioCreacion = $this->getUsuarioId();
        $usuarioId = $this->getParametro('usuarioId');
        $jefeId = $this->getParametro('jefeId');
        $gerenteId = $this->getParametro('gerenteId');
        $id = $this->getParametro('id');
        $respuesta = AsignarRevisorNegocio::create()->guardarUsuario($usuarioId,$jefeId,$gerenteId,$usuarioCreacion,$id);
        return $respuesta;
    }
    
    public function eliminarUsuario(){
        $id = $this->getParametro('asignadoId');
        $respuesta = AsignarRevisorNegocio::create()->eliminarUsuario($id);
        return $respuesta;
    }
}
