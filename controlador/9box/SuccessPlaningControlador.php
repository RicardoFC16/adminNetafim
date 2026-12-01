<?php

require_once __DIR__ . '/../../modeloNegocio/9box/SuccessPlaningNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/RendimientoNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/PerformanceNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/PreparacionNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/RazonRetiroNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/EducacionNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/PotencialNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/PotencialNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/UsuarioNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/RiesgoNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/CargoNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/AnioNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../core/ControladorBase.php';

/**
 * Description of SuccessPlaningControlador
 */
class SuccessPlaningControlador extends ControladorBase {

    public function getAllParticipantes() {
        $anioId = $this->getParametro("anioId");
        $usuarioId = $this->getUsuarioId();
        return SuccessPlaningNegocio::create()->getAllParticipantes($anioId, $usuarioId);
    }

    public function getAdminParticipantes() {
        $anioId = $this->getParametro("anioId");
        $usuarioId = $this->getUsuarioId();
        return SuccessPlaningNegocio::create()->getAdminParticipantes($anioId, $usuarioId);
    }

    public function getAllAnios() {
        return AnioNegocio::create()->getAll();
    }

    public function getAllEducaciones() {
        return EducacionNegocio::create()->getAllActivas();
    }

    public function getAllRendimientos() {
        return RendimientoNegocio::create()->getAll();
    }

    public function getAllPotenciales() {
        return PotencialNegocio::create()->getAll();
    }

    public function getAllPerformances() {
        return PerformanceNegocio::create()->getAll();
    }

    public function getAllCargos() {
        return CargoNegocio::create()->getAll();
    }

    public function getAllRazonesRetiro() {
        return RazonRetiro::create()->getAllActivos();
    }

    public function getAllRiegosRetiro() {
        return RiesgoNegocio::create()->getAllRiesgoRetiro();
    }

    public function getAllRiesgoPosicionCritica() {
        return RiesgoNegocio::create()->getAllRiesgoPosicionCritica();
    }

    public function getAllPreparaciones() {
        return PreparacionNegocio::create()->getAll();
    }

    public function getAllUsuariosInfo() {
        return UsuarioNegocio::create()->getAllUsuariosInfo();
    }

    public function getAllCombos() {
        $response["preparaciones"] = $this->getAllPreparaciones();
        $response["rendimientos"] = $this->getAllRendimientos();
        $response["performances"] = $this->getAllPerformances();
        $response["educaciones"] = $this->getAllEducaciones();
        $response["potenciales"] = $this->getAllPotenciales();
        $response["pcriticas"] = $this->getAllRiesgoPosicionCritica();
        $response["sucesores"] = $this->getAllUsuariosInfo();
        $response["razones"] = $this->getAllRazonesRetiro();
        $response["riesgos"] = $this->getAllRiegosRetiro();
        $response["razones"] = $this->getAllRazonesRetiro();
        $response["cargos"] = $this->getAllCargos();
        return $response;
    }

    public function guardar() {
        $main = $this->getParametro("main");
        $cargos = $this->getParametro("cargos");
        $personal = $this->getParametro("personal");
        $potencial = $this->getParametro("potencial");
        $nomination = $this->getParametro("nomination");
        $risk = $this->getParametro("risk");
        $successors = $this->getParametro("successors");
        $comments = $this->getParametro("comments");
        $anioId = $this->getParametro("anioId");
        $usuarioCreacion = $this->getUsuarioId();
        return SuccessPlaningNegocio::guardar($anioId, $main, $cargos, $potencial, $personal, $nomination, $risk, $successors, $comments, $usuarioCreacion);
    }

    public function guardarParticipantes() {
        $main = $this->getParametro("main");
        $cargos = $this->getParametro("cargos");
        $personal = $this->getParametro("personal");
        $potencial = $this->getParametro("potencial");
        $nomination = $this->getParametro("nomination");
        $risk = $this->getParametro("risk");
        $successors = $this->getParametro("successors");
        $comments = $this->getParametro("comments");
        $periodoId = $this->getParametro("periodoId");
        $usuarioCreacion = $this->getUsuarioId();
        return SuccessPlaningNegocio::guardarParticipantes($periodoId, $main, $cargos, $potencial, $personal, $nomination, $risk, $successors, $comments, $usuarioCreacion);
    }

    public function agregarParticipantes() {
        $anioId = $this->getParametro("anioId");
        $participantes = $this->getParametro("participantes");
        $usuarioCreacion = $this->getUsuarioId();
        return SuccessPlaningNegocio::agregarParticipantes($anioId, $participantes, $usuarioCreacion);
    }

    // nuevas funciones
    public function obtenerCombos() {
        $response["preparaciones"] = $this->getAllPreparaciones();
        $response["rendimientos"] = $this->getAllRendimientos();
        $response["performances"] = $this->getAllPerformances();
        $response["educaciones"] = $this->getAllEducaciones();
        $response["potenciales"] = $this->getAllPotenciales();
        $response["pcriticas"] = $this->getAllRiesgoPosicionCritica();
        $response["sucesores"] = $this->getSucesores();
        $response["razones"] = $this->getAllRazonesRetiro();
        $response["riesgos"] = $this->getAllRiegosRetiro();
        $response["razones"] = $this->getAllRazonesRetiro();
        $response["cargos"] = $this->obtenerCargos();
        return $response;
    }

    public function getSucesores() {
        $response = UsuarioNegocio::create()->getSucesores();
        return $response;
    }

    public function obtenerConfiguracionesIniciales() {
        $respuesta->combos = $this->obtenerCombos();
        $respuesta->periodo = SuccessPlaningNegocio::create()->obtenerConfiguracionesIniciales();
        return $respuesta;
    }

    public function obtenerParticipantesPlanSucesionXPeriodo() {
        $periodo = $this->getParametro('periodoId');
        $respuesta = SuccessPlaningNegocio::create()->obtenerParticipantesPlanSucesionXPeriodo($periodo);
        return $respuesta;
    }

    public function obtenerConfiguracionesMatrizPotencial() {
        $respuesta = SuccessPlaningNegocio::create()->obtenerConfiguracionesIniciales();
        return $respuesta;
    }

    public function obtenerConfiguracionesMatrizRiesgo() {
        $respuesta = SuccessPlaningNegocio::create()->obtenerConfiguracionesIniciales();
        return $respuesta;
    }

    public function obtenerConfiguracionesGerencial() {
        $respuesta->combos = $this->obtenerCombos();
        $respuesta->periodo = SuccessPlaningNegocio::create()->obtenerConfiguracionesIniciales();
        return $respuesta;
    }

    public function obtenerMatrizPotencialXPeriodo() {
        $periodoId = $this->getParametro("periodoId");
        return SuccessPlaningNegocio::create()->obtenerParticipantesPlanSucesionXPeriodo($periodoId);
    }

    public function obtenerMatrizRiesgoXPeriodo() {
        $periodoId = $this->getParametro("periodoId");
        return SuccessPlaningNegocio::create()->obtenerParticipantesPlanSucesionXPeriodo($periodoId);
    }

    public function obtenerMatrizGerencialXPeriodo() {
        $periodoId = $this->getParametro("periodoId");
        return SuccessPlaningNegocio::create()->obtenerParticipantesPlanSucesionXPeriodo($periodoId);
    }
    
    public function obtenerCargos(){
        return CargoNegocio::create()->obtenerCargosActivos();       
    }

}
