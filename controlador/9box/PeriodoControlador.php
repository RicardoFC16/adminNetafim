<?php

require_once __DIR__ . '/../../modeloNegocio/9box/PeriodoNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/PeriodoConfiguracionNegocio.php';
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
/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */

/**
 * Description of PeriodoControlador
 *
 * @author imagina014
 */
class PeriodoControlador extends ControladorBase {

    //put your code here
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

    public function guardarPeriodo() {
        $this->setTransaction();
        $usuarioId = $this->getUsuarioId();
        $fecha_inicio = $this->getParametro("fecha_inicio");
        $fecha_fin = $this->getParametro("fecha_fin");
        $id = $this->getParametro("idEditar");
        $modeloEvaluacionId = $this->getParametro("modeloEvaluacionId");
        $abrir = $this->getParametro("abrir") !== '0';
        return PeriodoNegocio::create()->guardarPeriodo($fecha_inicio, $fecha_fin, $usuarioId, $id, $modeloEvaluacionId, $abrir);
    }

    public function obtenerModelosEvaluacion() {
        return PeriodoNegocio::create()->obtenerModelosEvaluacion();
    }

    public function obtenerPeriodoXAnio() {
        $anioId = $this->getParametro("anioId");
        return PeriodoNegocio::create()->obtenerPeriodoXAnio($anioId);
    }

    public function obtenerConfiguracionesPeriodo() {
        $idPeriodo = $this->getParametro("id");
        return PeriodoNegocio::create()->obtenerConfiguracionesPeriodo($idPeriodo);
    }

    public function eliminarPeriodo() {
        $idPeriodo = $this->getParametro("id");
        return PeriodoNegocio::create()->eliminarPeriodo($idPeriodo);
    }

    public function activarPeriodo(){
        $this->setTransaction();
        $idPeriodo = $this->getParametro("id");
        return PeriodoNegocio::create()->activarPeriodo($idPeriodo);
    }
    public function desactivarPeriodo(){
        $this->setTransaction();
        $idPeriodo = $this->getParametro("id");
        return PeriodoNegocio::create()->desactivarPeriodo($idPeriodo);
    }
    public function obtenerPeriodos(){        
        return PeriodoNegocio::create()->obtenerPeriodos();
    }

    /* Configuracion por periodo y matriz 9Box */

    public function obtenerPanelConfiguracion() {
        return PeriodoConfiguracionNegocio::create()->obtenerPanel();
    }

    public function obtenerConfiguracionPeriodo() {
        return PeriodoConfiguracionNegocio::create()->obtenerConfiguracion($this->getParametro("periodoId"));
    }

    /** Misma respuesta que obtenerConfiguracionPeriodo; la pantalla la usa para el comparativo. */
    public function obtenerConfiguracionComparar() {
        return PeriodoConfiguracionNegocio::create()->obtenerConfiguracion($this->getParametro("periodoId"));
    }

    public function guardarEjesPeriodo() {
        $this->setTransaction();
        return PeriodoConfiguracionNegocio::create()->guardarEjes(
            $this->getParametro("periodoId"),
            $this->getParametro("ejes"),
            $this->getUsuarioId()
        );
    }

    public function guardarComponentesPeriodo() {
        $this->setTransaction();
        return PeriodoConfiguracionNegocio::create()->guardarComponentes(
            $this->getParametro("periodoId"),
            $this->getParametro("componentes"),
            $this->getUsuarioId()
        );
    }

    public function guardarCuadrantePeriodo() {
        $this->setTransaction();
        return PeriodoConfiguracionNegocio::create()->guardarCuadrante(
            $this->getParametro("periodoId"),
            $this->getParametro("codigo"),
            $this->getParametro("titulo"),
            $this->getParametro("recomendacion"),
            $this->getParametro("color"),
            $this->getUsuarioId()
        );
    }

    public function guardarReglaPeriodo() {
        $this->setTransaction();
        return PeriodoConfiguracionNegocio::create()->guardarRegla(
            $this->getParametro("periodoId"),
            $this->getParametro("reglaId"),
            $this->getParametro("activo"),
            $this->getUsuarioId()
        );
    }

    /** Eje de la matriz 9Box que va en vertical en el periodo ('X' desempeño o 'Y' potencial). */
    public function guardarOrientacionMatriz() {
        $this->setTransaction();
        return PeriodoConfiguracionNegocio::create()->guardarOrientacion(
            $this->getParametro("periodoId"),
            $this->getParametro("ejeVertical"),
            $this->getUsuarioId()
        );
    }

    public function publicarConfiguracion() {
        $this->setTransaction();
        return PeriodoConfiguracionNegocio::create()->publicar($this->getParametro("periodoId"), $this->getUsuarioId());
    }

    public function duplicarPeriodo() {
        $this->setTransaction();
        return PeriodoConfiguracionNegocio::create()->duplicar($this->getParametro("periodoId"), $this->getUsuarioId());
    }

    public function actualizarConteoMatriz() {
        $this->setTransaction();
        return PeriodoConfiguracionNegocio::create()->actualizarConteo($this->getParametro("periodoId"), $this->getUsuarioId());
    }

    public function listarHistorialConfiguracion() {
        return PeriodoConfiguracionNegocio::create()->listarHistorial();
    }
}
