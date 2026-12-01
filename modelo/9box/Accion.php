<?php

require_once __DIR__."/../core/ModeloBase.php";
require_once __DIR__."/../enumeraciones/EstadoGenerico.php";
/**
 * Description of Accion
 *
 * @author Imagina03
 */
class Accion extends ModeloBase{
    
    public function getAllEstados(){
        $this->commandPrepare("sp_accion_estado_getAll");
        return $this->commandGetData();
    }
    
    public function guardarAccionIndividual( $anioId,         $usuario,       $objetivo,      $necesidad,
                                             $participantes,  $accion_estado, $propietario,   $exito,
                                             $comentario,    $usu_creacion){
        $this->commandPrepare("sp_accion_individual_save");
        $this->commandAddParameter(":vin_anio_id", $anioId);
        $this->commandAddParameter(":vin_usuario_id", $usuario);
        $this->commandAddParameter(":vin_objetivo_id", $objetivo);
        $this->commandAddParameter(":vin_necesidad_id", $necesidad);
        $this->commandAddParameter(":vin_participantes_id", $participantes);
        $this->commandAddParameter(":vin_estado_id", $accion_estado);
        $this->commandAddParameter(":vin_propietario_id", $propietario);
        $this->commandAddParameter(":vin_exito_id", $exito);
        $this->commandAddParameter(":vin_comentario_id", $comentario);
        $this->commandAddParameter(":vin_usuario_creacion", $usu_creacion);
        return $this->commandGetData();
    }
    
    public function actualizarAccionOrganizacional( $id,  $anioId,           $organizacion,      $objetivo,      $necesidad,
                                                 $participantes,    $accion_estado,     $propietario,   $exito,
                                                 $comentario,       $usu_creacion){
        $this->commandPrepare("sp_accion_organizacional_update");
        $this->commandAddParameter(":vin_id", $id);
        $this->commandAddParameter(":vin_anio_id", $anioId);
        $this->commandAddParameter(":vin_organizacion_id", $organizacion);
        $this->commandAddParameter(":vin_objetivo_id", $objetivo);
        $this->commandAddParameter(":vin_necesidad_id", $necesidad);
        $this->commandAddParameter(":vin_participantes_id", $participantes);
        $this->commandAddParameter(":vin_estado_id", $accion_estado);
        $this->commandAddParameter(":vin_propietario_id", $propietario);
        $this->commandAddParameter(":vin_exito_id", $exito);
        $this->commandAddParameter(":vin_comentario_id", $comentario);
        $this->commandAddParameter(":vin_usuario_creacion", $usu_creacion);
        return $this->commandGetData();
    }
    public function actualizarAccionIndividual( $id,  $anioId,         $posicionId,        $objetivo,   $necesidad,
                                                 $participantes,    $accion_estado,     $propietario,   $exito,
                                                 $comentario,       $usu_creacion){
        $this->commandPrepare("sp_accion_individual_update");
        $this->commandAddParameter(":vin_id", $id);
        $this->commandAddParameter(":vin_anio_id", $anioId);
        $this->commandAddParameter(":vin_usuario_id", $posicionId);
        $this->commandAddParameter(":vin_objetivo_id", $objetivo);
        $this->commandAddParameter(":vin_necesidad_id", $necesidad);
        $this->commandAddParameter(":vin_participantes_id", $participantes);
        $this->commandAddParameter(":vin_estado_id", $accion_estado);
        $this->commandAddParameter(":vin_propietario_id", $propietario);
        $this->commandAddParameter(":vin_exito_id", $exito);
        $this->commandAddParameter(":vin_comentario_id", $comentario);
        $this->commandAddParameter(":vin_usuario_creacion", $usu_creacion);
        return $this->commandGetData();
    }
    public function eliminarAccionOrganizacional($id){
        $this->commandPrepare("sp_accion_organizacional_delete");
        $this->commandAddParameter(":vin_id", $id);
        return $this->commandGetData();
    }
    
    public function eliminarAccionIndividual($id){
        $this->commandPrepare("sp_accion_individual_delete");
        $this->commandAddParameter(":vin_id", $id);
        return $this->commandGetData();
    }
    
    public function guardarAccionOrganizacional( $anioId,           $organizacion,      $objetivo,      $necesidad,
                                                 $participantes,    $accion_estado,     $propietario,   $exito,
                                                 $comentario,       $usu_creacion){
        $this->commandPrepare("sp_accion_organizacional_save");
        $this->commandAddParameter(":vin_anio_id", $anioId);
        $this->commandAddParameter(":vin_organizacion_id", $organizacion);
        $this->commandAddParameter(":vin_objetivo_id", $objetivo);
        $this->commandAddParameter(":vin_necesidad_id", $necesidad);
        $this->commandAddParameter(":vin_participantes_id", $participantes);
        $this->commandAddParameter(":vin_estado_id", $accion_estado);
        $this->commandAddParameter(":vin_propietario_id", $propietario);
        $this->commandAddParameter(":vin_exito_id", $exito);
        $this->commandAddParameter(":vin_comentario_id", $comentario);
        $this->commandAddParameter(":vin_usuario_creacion", $usu_creacion);
        return $this->commandGetData();
    }
    
    public function getAllParticipantesOrganizacional($anioId, $usuarioId){
        $this->commandPrepare("sp_accion_organizacional_getAll");
        $this->commandAddParameter(":vin_anio_id", $anioId);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }
    
    
    public function getAllParticipantesIndividual($anioId, $usuarioId){
        $this->commandPrepare("sp_accion_individual_getAll");
        $this->commandAddParameter(":vin_anio_id", $anioId);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }
    
    public function getAllOwners($anioId, $usuarioId){
        $this->commandPrepare("sp_accion_getAllOwners");
        $this->commandAddParameter(":vin_anio_id", $anioId);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }
    
    public function getAllOrganizacional($anioId, $usuarioId){
        $this->commandPrepare("sp_accion_organizacional_getOrganizacion");
        $this->commandAddParameter(":vin_anio_id", $anioId);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }
    
    public function getAllIndividual($anioId, $usuarioId){
        $this->commandPrepare("sp_accion_individual_getIndividual");
        $this->commandAddParameter(":vin_anio_id", $anioId);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }
}
