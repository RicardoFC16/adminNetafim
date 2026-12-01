<?php

require_once __DIR__ . '/../../modeloNegocio/9box/FeedbackNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../core/ControladorBase.php';

/**
 * Mi feedback (Feedback > Mi feedback): el colaborador ve sus feedback y confirma la lectura.
 */
class MiFeedbackControlador extends ControladorBase
{

    public function listarMisFeedback()
    {
        return FeedbackNegocio::create()->listarMisFeedback($this->getUsuarioId());
    }

    public function verMiFeedback()
    {
        $this->setTransaction();
        return FeedbackNegocio::create()->verMiFeedback($this->getUsuarioId(), $this->getParametro("feedbackId"));
    }

    public function confirmarLectura()
    {
        $this->setTransaction();
        return FeedbackNegocio::create()->confirmarLectura(
            $this->getUsuarioId(),
            $this->getParametro("feedbackId"),
            $this->getParametro("comentario")
        );
    }
}
