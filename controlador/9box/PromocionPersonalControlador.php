<?php
//require_once __DIR__ . '/../../modeloNegocio/9box/SuccessPlaningNegocio.php';
//require_once __DIR__ . '/../../modeloNegocio/9box/RendimientoNegocio.php';
//require_once __DIR__ . '/../../modeloNegocio/9box/PerformanceNegocio.php';
//require_once __DIR__ . '/../../modeloNegocio/9box/PreparacionNegocio.php';
//require_once __DIR__ . '/../../modeloNegocio/9box/RazonRetiroNegocio.php';
//require_once __DIR__ . '/../../modeloNegocio/9box/EducacionNegocio.php';
//require_once __DIR__ . '/../../modeloNegocio/9box/PotencialNegocio.php';
//require_once __DIR__ . '/../../modeloNegocio/9box/PotencialNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/UsuarioNegocio.php';
//require_once __DIR__ . '/../../modeloNegocio/9box/RiesgoNegocio.php';
//require_once __DIR__ . '/../../modeloNegocio/9box/CargoNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/AnioNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/PeriodoNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../core/ControladorBase.php';
/**
 * Description of ParticipanteControlador
 */
class ParticipanteControlador extends ControladorBase{
    public function getAllByAnio(){
        $anioId = $this->getParametro("anioId");
        $usuarioId = $this->getUsuarioId();
        return SuccessPlaningNegocio::create()->getAdminParticipantesPorAnio($anioId, $usuarioId);
    }
    
    public function getAdminParticipantes(){
        $anioId = $this->getParametro("anioId");
        $usuarioId = $this->getUsuarioId();
        return SuccessPlaningNegocio::create()->getAdminParticipantes($anioId, $usuarioId);
    }
    
    public function getAll(){
        $usuarioId = $this->getUsuarioId();
        return SuccessPlaningNegocio::create()->getAdminUsuariosParticipantes($usuarioId);
    }
    
    public function getAllAnios(){
        return AnioNegocio::create()->getAll();
    }
    
    public function getAllEducaciones(){
        return EducacionNegocio::create()->getAllActivas();
    }
    
    public function getAllRendimientos(){
        return RendimientoNegocio::create()->getAll();
    }
    
    public function getAllPotenciales(){
        return PotencialNegocio::create()->getAll();
    }
    
    public function getAllPerformances(){
        return PerformanceNegocio::create()->getAll();
    }
    
    public function getAllCargos(){
        return CargoNegocio::create()->getAll();
    }
    
    public function getAllRazonesRetiro(){
        return RazonRetiro::create()->getAllActivos();
    }
    
    public function getAllRiegosRetiro(){
        return RiesgoNegocio::create()->getAllRiesgoRetiro();
    }
    
    public function getAllRiesgoPosicionCritica(){
        return RiesgoNegocio::create()->getAllRiesgoPosicionCritica();
    }
    
    public function getAllPreparaciones(){
        return PreparacionNegocio::create()->getAll();
    }
    
    public function getAllUsuariosInfo(){
        return UsuarioNegocio::create()->getAllUsuariosInfo();
    }
    
    public function getAllCombos(){
        $response["preparaciones"] = $this->getAllPreparaciones();
        $response["rendimientos"]  = $this->getAllRendimientos();
        $response["performances"]  = $this->getAllPerformances();
        $response["educaciones"]   = $this->getAllEducaciones();
        $response["potenciales"]   = $this->getAllPotenciales();
        $response["pcriticas"]     = $this->getAllRiesgoPosicionCritica();
        $response["sucesores"]     = $this->getAllUsuariosInfo();
        $response["razones"]       = $this->getAllRazonesRetiro();
        $response["riesgos"]       = $this->getAllRiegosRetiro();
        $response["razones"]       = $this->getAllRazonesRetiro();
        $response["cargos"]        = $this->getAllCargos();
        return $response;
    }
    
    public function guardar(){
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
    
    public function agregarParticipantes(){
        $anioId = $this->getParametro("anioId");
        $participantes = $this->getParametro("participantes");
        $usuarioCreacion = $this->getUsuarioId();
        return SuccessPlaningNegocio::agregarParticipantes($anioId, $participantes, $usuarioCreacion);
    }
    public function agregarParticipante(){
        $periodoId = $this->getParametro("periodoId");
        $usuarioId = $this->getParametro("usuarioId");
        $usuarioCreacion = $this->getUsuarioId();
        return SuccessPlaningNegocio::create()->agregarParticipante($periodoId, $usuarioId, $usuarioCreacion);
    }
    
    public function delete(){
        $id = $this->getParametro("id");
        return SuccessPlaningNegocio::create()->delete($id);
    }
    
    //nuevas funciones
    
    public function obtenerConfiguracionesIniciales(){
        return PeriodoNegocio::create()->obtenerPeriodosActivos();
    }
    
    public function obtenerPersonalXPeriodo(){
        $periodoId = $this->getParametro('periodoId');
        $respuesta = PromocionPersonalNegocio::create()->obtenerPersonalXPeriodo($periodoId);
        return $respuesta;
    }
    
    public function obtenerUuariosXEmpresa(){
        $empresaId = $this->getParametro('empresaId');
        $respuesta = SuccessPlaningNegocio::create()->obtenerUuariosXEmpresa($empresaId);
        return $respuesta;
    }
    
    public function obtenerConfiguracionesParticipante(){
        $respuesta = SuccessPlaningNegocio::create()->obtenerConfiguracionesParticipante();
        return $respuesta;
    }
    
    public function guardarParticipante(){
        $usuarioId = $this->getUsuarioId();
        $participanteId = $this->getParametro('participanteId');
        $periodoId = $this->getParametro('periodoId');
        return SuccessPlaningNegocio::create()->agregarParticipante($usuarioId,$participanteId,$periodoId);
    }
}
