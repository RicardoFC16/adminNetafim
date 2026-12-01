<?php

require_once __DIR__ . '/../../modeloNegocio/9box/EvaluacionFuncionNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../core/ControladorBase.php';

/**
 * Evaluacion de funciones (Ev. Desempeño > Ev. Funciones). El alcance por usuario se valida en EvaluacionFuncionNegocio.
 */
class EvaluacionFuncionControlador extends ControladorBase
{

    public function obtenerPanel()
    {
        return EvaluacionFuncionNegocio::create()->obtenerPanel($this->getUsuarioId(), $this->getParametro("periodoId"));
    }

    public function obtenerDetalle()
    {
        $this->setTransaction();
        return EvaluacionFuncionNegocio::create()->obtenerDetalle($this->getUsuarioId(), $this->getParametro("evaluacionId"));
    }

    public function iniciarEvaluacion()
    {
        $this->setTransaction();
        return EvaluacionFuncionNegocio::create()->iniciar($this->getUsuarioId(), $this->getParametro("periodoId"),
            $this->getParametro("usuarioEvaluadoId"));
    }

    public function guardarEvaluacion()
    {
        $this->setTransaction();
        return EvaluacionFuncionNegocio::create()->guardar(
            $this->getUsuarioId(),
            $this->getParametro("evaluacionId"),
            $this->getParametro("calificaciones"),
            $this->getParametro("comentario"),
            $this->getParametro("finalizar") == 1
        );
    }

    public function reabrirEvaluacion()
    {
        $this->setTransaction();
        return EvaluacionFuncionNegocio::create()->reabrir($this->getUsuarioId(), $this->getParametro("evaluacionId"));
    }

    /** Calibracion de Talento Humano sobre la evaluacion finalizada. */
    public function calibrarEvaluacion()
    {
        $this->setTransaction();
        return EvaluacionFuncionNegocio::create()->calibrar(
            $this->getUsuarioId(),
            $this->getParametro("evaluacionId"),
            $this->getParametro("calibraciones"),
            $this->getParametro("comentario")
        );
    }

    public function quitarCalibracion()
    {
        $this->setTransaction();
        return EvaluacionFuncionNegocio::create()->quitarCalibracion($this->getUsuarioId(), $this->getParametro("evaluacionId"));
    }

    public function exportarExcel()
    {
        return EvaluacionFuncionNegocio::create()->exportar($this->getUsuarioId(), $this->getParametro("periodoId"));
    }

    public function exportarAuditoria()
    {
        return EvaluacionFuncionNegocio::create()->exportarAuditoria($this->getUsuarioId(), $this->getParametro("periodoId"));
    }
}
