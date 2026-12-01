<?php
require_once __DIR__ . '/../../modeloNegocio/9box/SuccessPlaningNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/UsuarioNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/AccionNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/AnioNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../core/ControladorBase.php';

/**
 * Description of ActionControlador
 */

class ActionControlador extends ControladorBase{
    
    public function getAllParticipantesOrganizacional(){
        $anioId = $this->getParametro("anioId");
        $usuarioId = $this->getUsuarioId();
        return AccionNegocio::create()->getAllParticipantesOrganizacional($anioId, $usuarioId);
    }
    
    public function getAllOrganizacionalInicial(){
        $anioId = $this->getParametro("anioId");
        $usuarioId = $this->getUsuarioId();
        
        $response["acciones"] = AccionNegocio::create()->getAllEstados();
        $response["owners"]   = AccionNegocio::create()->getAllOwners($anioId, $usuarioId);
        $response["organizacion"] = AccionNegocio::create()->getAllOrganizacional($anioId, $usuarioId);
        return $response;
    }
    public function getAllIndividualInicial(){
        $anioId = $this->getParametro("anioId");
        $usuarioId = $this->getUsuarioId();
        
        $response["acciones"] = AccionNegocio::create()->getAllEstados();
        $response["owners"]   = AccionNegocio::create()->getAllOwners($anioId, $usuarioId);
        $response["posicion"] = AccionNegocio::create()->getAllIndividual($anioId, $usuarioId);
        return $response;
    }
    
    public function getAllParticipantesIndividual(){
        $anioId = $this->getParametro("anioId");
        $usuarioId = $this->getUsuarioId();
        return AccionNegocio::create()->getAllParticipantesIndividual($anioId, $usuarioId);
    }
    
    public function getAllAnios(){
        return AnioNegocio::create()->getAll();
    }
    
    public function getAllEstados(){
        return AccionNegocio::create()->getAllEstados();
    }
    
    public function getAllOwners(){
        $anioId = $this->getParametro("anioId");
        $usuarioCreacion = $this->getUsuarioId();
        return AccionNegocio::create()->getAllOwners($anioId, $usuarioCreacion);
    }
    
    public function getAllUsuariosInfo(){
        return UsuarioNegocio::create()->getAllUsuariosInfo();
    }
    
    public function getAllCombos(){
        $response["acciones"] = $this->getAllEstados();
        $response["owners"]   = $this->getAllOwners();
        return $response;
    }
    
    public function guardarAccionIndividual(){
//        $main = $this->getParametro("main");
//        $individual = $this->getParametro("individual");
        $id = $this->getParametro("id");
        $anioId = $this->getParametro("anioId");
        $posicionId = $this->getParametro("posicionId");
        $objetivo = $this->getParametro("objetivo");
        $necesidad = $this->getParametro("necesidad");
        $participantes = $this->getParametro("participantes");
        $accionEstadoId = $this->getParametro("accionEstadoId");
        $propietarioId = $this->getParametro("propietarioId");
        $exito = $this->getParametro("exito");
        $comentario = $this->getParametro("comentario");
        $usuarioCreacion = $this->getUsuarioId();

        AccionNegocio::create()->guardarAccionIndividual($id, $anioId, $posicionId, $objetivo, 
                                                        $necesidad, $participantes, $accionEstadoId, 
                                                        $propietarioId, $exito, $comentario, $usuarioCreacion);
        
        return $this->getAllParticipantesIndividual();
    }
    
    
    public function guardarAccionOrganizacional(){
//        $main = $this->getParametro("main");
//        $individual = $this->getParametro("individual");
        $id = $this->getParametro("id");
        $anioId = $this->getParametro("anioId");
        $organizacionId = $this->getParametro("organizacionId");
        $objetivo = $this->getParametro("objetivo");
        $necesidad = $this->getParametro("necesidad");
        $participantes = $this->getParametro("participantes");
        $accionEstadoId = $this->getParametro("accionEstadoId");
        $propietarioId = $this->getParametro("propietarioId");
        $exito = $this->getParametro("exito");
        $comentario = $this->getParametro("comentario");
        $usuarioCreacion = $this->getUsuarioId();
//        return AccionNegocio::guardarAccionOrganizacional($anioId, $main, $individual, $usuarioCreacion);
        AccionNegocio::create()->guardarAccionOrganizacional($id, $anioId, $organizacionId, $objetivo, 
                                                                    $necesidad, $participantes, $accionEstadoId, 
                                                                    $propietarioId, $exito, $comentario, $usuarioCreacion);
        
        return $this->getAllParticipantesOrganizacional();
    }
//    public function guardarAccionOrganizacional(){
//        $main = $this->getParametro("main");
//        $individual = $this->getParametro("individual");
//        $anioId = $this->getParametro("anioId");
//        $usuarioCreacion = $this->getUsuarioId();
//        return AccionNegocio::guardarAccionOrganizacional($anioId, $main, $individual, $usuarioCreacion);
//    }
    public function eliminarAccionOrganizacional(){
        $id = $this->getParametro("id");
        AccionNegocio::create()->eliminarAccionOrganizacional($id);
        return $this->getAllParticipantesOrganizacional();
    }
    public function eliminarAccionIndividual(){
        $id = $this->getParametro("id");
        AccionNegocio::create()->eliminarAccionIndividual($id);
        return $this->getAllParticipantesIndividual();
    }
    
    public function agregarParticipantes(){
        $anioId = $this->getParametro("anioId");
        $participantes = $this->getParametro("participantes");
        $usuarioCreacion = $this->getUsuarioId();
        return SuccessPlaningNegocio::agregarParticipantes($anioId, $participantes, $usuarioCreacion);
    }
}
