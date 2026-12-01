<?php

require_once __DIR__ . '/../../modelo/9box/Accion.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';

class AccionNegocio extends ModeloNegocioBase{
    
    public function guardarAccionOrganizacional($id, $anioId, $organizacionId, $objetivo, $necesidad, $participantes, $accionEstadoId, $propietarioId, $exito, $comentario, $usuarioCreacion) {
        $id +=0;
        if (ObjectUtil::isEmpty($id) || $id <= 0){
            $response = Accion::create()->guardarAccionOrganizacional(  $anioId,         $organizacionId,       $objetivo,      $necesidad,
                                                                        $participantes,  $accionEstadoId,      $propietarioId,  $exito,
                                                                        $comentario,     $usuarioCreacion);
        }else{
            $response = Accion::create()->actualizarAccionOrganizacional($id,  $anioId,         $organizacionId,       $objetivo,      $necesidad,
                                                                        $participantes,  $accionEstadoId,      $propietarioId,  $exito,
                                                                        $comentario,     $usuarioCreacion);
        }
        if ($response[0]["vout_estado"] == 0) {
            throw new WarningException($response[0]["vout_mensaje"]);
        }
        $this->setMensajeEmergente($response[0]["vout_mensaje"]);
        return $response;
    }
    public function eliminarAccionOrganizacional($id) {
        $response = Accion::create()->eliminarAccionOrganizacional($id);
        if ($response[0]["vout_estado"] == 0) {
            throw new WarningException($response[0]["vout_mensaje"]);
        }
        $this->setMensajeEmergente($response[0]["vout_mensaje"]);
        return $response;
    }
    public function eliminarAccionIndividual($id) {
        $response = Accion::create()->eliminarAccionIndividual($id);
        if ($response[0]["vout_estado"] == 0) {
            throw new WarningException($response[0]["vout_mensaje"]);
        }
        $this->setMensajeEmergente($response[0]["vout_mensaje"]);
        return $response;
    }
//    public function guardarAccionOrganizacional($anioId, $main, $individual, $usu_creacion) {
//        //objetivo,necesidad,participantes,accion_estado,propietario,exito,comentario,
//        parse_str(urldecode($individual), $individual);
//        foreach($main as $i => $organizacion){
//            
//            $objetivo        = $individual["objetivo"][$i];
//            $necesidad       = $individual["necesidad"][$i];
//            $participantes   = $individual["participantes"][$i];
//            $accion_estado   = $individual["accion_estado"][$i];
//            $propietario     = $individual["propietario"][$i];
//            $exito           = $individual["exito"][$i];
//            $comentario      = $individual["comentario"][$i];
//            
//            $response = Accion::create()->guardarAccionOrganizacional(  $anioId,         $organizacion,       $objetivo,      $necesidad,
//                                                                        $participantes,  $accion_estado,      $propietario,   $exito,
//                                                                        $comentario,     $usu_creacion);
//            if ($response[0]["vout_estado"] == 0) {
//                throw new WarningException($response[0]["vout_mensaje"]);
//            }
//        }
//        $this->setMensajeEmergente($response[0]["vout_mensaje"]);
//        return $response;
//    }
    
//    public function guardarAccionIndividual($anioId, $main, $individual, $usu_creacion) {
//        //objetivo,necesidad,participantes,accion_estado,propietario,exito,comentario,
//        parse_str(urldecode($individual), $individual);
//        foreach($main as $i => $usuario){
//            
//            $objetivo        = $individual["objetivo"][$i];
//            $necesidad       = $individual["necesidad"][$i];
//            $participantes   = $individual["participantes"][$i];
//            $accion_estado   = $individual["accion_estado"][$i];
//            $propietario     = $individual["propietario"][$i];
//            $exito           = $individual["exito"][$i];
//            $comentario      = $individual["comentario"][$i];
//            
//            $response = Accion::create()->guardarAccionIndividual( $anioId,         $usuario,       $objetivo,      $necesidad,
//                                                                   $participantes,  $accion_estado, $propietario,   $exito,
//                                                                   $comentario,    $usu_creacion);
//            if ($response[0]["vout_estado"] == 0) {
//                throw new WarningException($response[0]["vout_mensaje"]);
//            }
//        }
//        $this->setMensajeEmergente($response[0]["vout_mensaje"]);
//        return $response;
//    }
//    
    public function guardarAccionIndividual($id, $anioId, $posicionId, $objetivo, $necesidad, $participantes, $accionEstadoId, $propietarioId, $exito, $comentario, $usuarioCreacion) {
        //objetivo,necesidad,participantes,accion_estado,propietario,exito,comentario,
        $id +=0;
        if (ObjectUtil::isEmpty($id) || $id <= 0){
            $response = Accion::create()->guardarAccionIndividual( $anioId,         $posicionId,       $objetivo,      $necesidad,
                                                                   $participantes,  $accionEstadoId, $propietarioId,   $exito,
                                                                   $comentario,    $usuarioCreacion);
//            
        }else{
            $response = Accion::create()->actualizarAccionIndividual($id,  $anioId,         $posicionId,       $objetivo,      $necesidad,
                                                                        $participantes,  $accionEstadoId,      $propietarioId,  $exito,
                                                                        $comentario,     $usuarioCreacion);
        }
        if ($response[0]["vout_estado"] == 0) {
            throw new WarningException($response[0]["vout_mensaje"]);
        }
        $this->setMensajeEmergente($response[0]["vout_mensaje"]);
        return $response;
    }
    
    public function getAllParticipantesOrganizacional($anioId, $usuarioCreacion){
        $response = array();
        $acciones = Accion::create()->getAllParticipantesOrganizacional($anioId, $usuarioCreacion);
        foreach($acciones as $k => $accion){
            $cod_ad = $accion["cod_ad"];
            $fullname= explode(".", $cod_ad);
            $acciones[$k]["first_name"] = ucfirst(strtolower($fullname[0]));
            $acciones[$k]["last_name"]  = ucfirst(strtolower($fullname[1]));
            $response[] = $acciones[$k];
        }
        return $response;
    }
    public function getAllOrganizacional($anioId, $usuarioCreacion){
        return Accion::create()->getAllOrganizacional($anioId, $usuarioCreacion);
    }
    // ACA ME QUEDE
    public function getAllIndividual($anioId, $usuarioCreacion){
        $acciones = Accion::create()->getAllindividual($anioId, $usuarioCreacion);
        foreach($acciones as $k => $accion){
            $cod_ad = $accion["cod_ad"];
            $fullname= explode(".", $cod_ad);
            $acciones[$k]["descripcion"] = (ObjectUtil::isEmpty($accion["job_name"])?"": $accion["job_name"])."/".ucfirst(strtolower($fullname[0]))." ".ucfirst(strtolower($fullname[1]));
        }
        return $acciones;
    }
    public function getAllParticipantesIndividual($anioId, $usuarioCreacion){
        $response = array();
        $acciones = Accion::create()->getAllParticipantesIndividual($anioId, $usuarioCreacion);
        foreach($acciones as $k => $accion){
            $cod_ad = $accion["cod_ad"];
            $fullname= explode(".", $cod_ad);
            $acciones[$k]["first_name"] = ucfirst(strtolower($fullname[0]));
            $acciones[$k]["last_name"]  = ucfirst(strtolower($fullname[1]));
            $response[] = $acciones[$k];
        }
        return $response;
    }
    
    public function getAllEstados(){
        return Accion::create()->getAllEstados();
    }
    
    public function getAllOwners($anioId, $usuarioCreacion){
        $response = array();
        $owners = Accion::create()->getAllOwners($anioId, $usuarioCreacion);
        foreach($owners as $k => $owner){
            $cod_ad = $owner["cod_ad"];
            $fullname= explode(".", $cod_ad);
            $owners[$k]["descripcion"] = ucfirst(strtolower($fullname[0])). " " . ucfirst(strtolower($fullname[1])); 
            $response[] = $owners[$k];
        }
        return $response;
    }
}
