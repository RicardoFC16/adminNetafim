<?php

require_once __DIR__ . '/../../modeloNegocio/9box/FeedbackReporteNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../core/ControladorBase.php';

/**
 * Reporte de feedback (Feedback > Reporte de feedback), para Talento Humano. El acceso se valida en
 * FeedbackReporteNegocio (perfiles de FEEDBACK_PERFILES_ADMINISTRACION).
 */
class FeedbackReporteControlador extends ControladorBase
{

    public function obtenerReporte()
    {
        return FeedbackReporteNegocio::create()->obtenerReporte($this->getUsuarioId(), $this->getParametro("periodoId"), $this->getParametro("filtros"));
    }

    public function exportarExcel()
    {
        return FeedbackReporteNegocio::create()->exportarReporte($this->getUsuarioId(), $this->getParametro("periodoId"), $this->getParametro("filtros"));
    }

    public function verFeedback()
    {
        return FeedbackReporteNegocio::create()->verFeedback($this->getUsuarioId(), $this->getParametro("feedbackId"));
    }
}
