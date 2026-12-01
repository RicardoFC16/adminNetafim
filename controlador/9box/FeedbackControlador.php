<?php

require_once __DIR__ . '/../../modeloNegocio/9box/FeedbackNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../core/ControladorBase.php';

/**
 * Proceso de feedback (Feedback > Proceso de feedback). El alcance por usuario se valida en FeedbackNegocio.
 */
class FeedbackControlador extends ControladorBase
{

    public function obtenerPanel()
    {
        return FeedbackNegocio::create()->obtenerPanel($this->getUsuarioId(), $this->getParametro("periodoId"));
    }

    public function obtenerDetalle()
    {
        return FeedbackNegocio::create()->obtenerDetalle($this->getUsuarioId(), $this->getParametro("feedbackId"));
    }

    public function iniciarFeedback()
    {
        $this->setTransaction();
        return FeedbackNegocio::create()->iniciar($this->getUsuarioId(), $this->getParametro("periodoId"), $this->getParametro("personaId"));
    }

    public function guardarFeedback()
    {
        $this->setTransaction();
        return FeedbackNegocio::create()->guardar(
            $this->getUsuarioId(),
            $this->getParametro("feedbackId"),
            $this->getParametro("datos"),
            $this->getParametro("respuestas"),
            $this->getParametro("enviar") == 1
        );
    }

    public function eliminarBorrador()
    {
        $this->setTransaction();
        return FeedbackNegocio::create()->eliminarBorrador($this->getUsuarioId(), $this->getParametro("feedbackId"));
    }

    public function notificarFeedback()
    {
        $this->setTransaction();
        return FeedbackNegocio::create()->notificar($this->getUsuarioId(), $this->getParametro("feedbackId"));
    }

    public function notificarPendientes()
    {
        $this->setTransaction();
        return FeedbackNegocio::create()->notificarPendientes($this->getUsuarioId(), $this->getParametro("periodoId"));
    }

    public function exportarExcel()
    {
        return FeedbackNegocio::create()->exportar($this->getUsuarioId(), $this->getParametro("periodoId"));
    }
}
