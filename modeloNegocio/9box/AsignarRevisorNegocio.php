<?php

require_once __DIR__ . '/../../modelo/9box/AsignarRevisor.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';

/**
 * Description of AsignarRevisorNegocio
 *
 * @author imagina014
 */
class AsignarRevisorNegocio extends ModeloNegocioBase {

    //put your code here
    static function create() {
        return parent::create();
    }
    
    public function obtenerConfiguracionesIniciales(){
        $respuesta = AsignarRevisor::create()->obtenerConfiguracionesIniciales();
        return $respuesta;
    }
    
    public function obtenerUsuarios(){
        $respuesta = AsignarRevisor::create()->obtenerUsuarios();
        return $respuesta;
    }
    
    public function obtenerConfiguracionXUsuario($usuarioId){
        $respuesta -> usuarios = AsignarRevisor::create()->obtenerUsuarios();
        $respuesta -> asignado = AsignarRevisor::create()->obtenerUsuarioXId($usuarioId);
        return $respuesta;
    }

    public function guardarUsuario($usuarioId,$jefeId,$gerenteId,$usuarioCreacion,$id){
//        if($usuarioId == $jefeId || $usuarioId == $gerenteId){
//            throw new WarningException('El usuario no puede ser el mismo jefe o gerente');
//        }
        $resultadoExiste = AsignarRevisor::create()->obtenerUsuarioXId($usuarioId);
        $usuarioExiste = $resultadoExiste[0]['usuario_id'];
        if(!ObjectUtil::isEmpty($usuarioExiste) && ObjectUtil::isEmpty($id)){
            throw new WarningException('El usuario ya se encuentra registrado');
        }
        $respuesta = AsignarRevisor::create()->guardarUsuario($usuarioId,$jefeId,$gerenteId,$usuarioCreacion,$id);
        return $respuesta;
    }
    
    public function eliminarUsuario($id){
        $respuesta = AsignarRevisor::create()->eliminarUsuario($id);
        return $respuesta;
    }
}
