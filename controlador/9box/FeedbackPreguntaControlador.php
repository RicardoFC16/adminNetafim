<?php

require_once __DIR__ . '/../../modeloNegocio/9box/FeedbackPreguntaNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../core/ControladorBase.php';

/**
 * Preguntas de feedback (Configuración > Preguntas de feedback).
 */
class FeedbackPreguntaControlador extends ControladorBase
{

    public function obtenerPanel()
    {
        return FeedbackPreguntaNegocio::create()->obtenerPanel();
    }

    public function guardarPregunta()
    {
        $this->setTransaction();
        return FeedbackPreguntaNegocio::create()->guardarPregunta(
            $this->getParametro("idEditar"),
            $this->getParametro("texto"),
            $this->getParametro("tipo"),
            $this->getParametro("ayuda"),
            $this->getParametro("etiquetaMinima"),
            $this->getParametro("etiquetaMaxima"),
            $this->getParametro("opciones"),
            $this->getParametro("permiteOtra") == 1,
            $this->getUsuarioId()
        );
    }

    public function cambiarEstadoPregunta()
    {
        $this->setTransaction();
        return FeedbackPreguntaNegocio::create()->cambiarEstadoPregunta(
            $this->getParametro("id"),
            $this->getParametro("estado"),
            $this->getUsuarioId()
        );
    }

    public function listarPreguntasPeriodo()
    {
        return FeedbackPreguntaNegocio::create()->listarPreguntasPeriodo($this->getParametro("periodoId"));
    }

    public function agregarPreguntaPeriodo()
    {
        $this->setTransaction();
        return FeedbackPreguntaNegocio::create()->agregarPreguntaPeriodo($this->getParametro("periodoId"), $this->getParametro("preguntaId"));
    }

    public function quitarPreguntaPeriodo()
    {
        $this->setTransaction();
        return FeedbackPreguntaNegocio::create()->quitarPreguntaPeriodo($this->getParametro("periodoId"), $this->getParametro("preguntaId"));
    }

    public function ordenarPreguntasPeriodo()
    {
        $this->setTransaction();
        return FeedbackPreguntaNegocio::create()->ordenarPreguntasPeriodo($this->getParametro("periodoId"), $this->getParametro("preguntas"));
    }

    public function marcarObligatoria()
    {
        $this->setTransaction();
        return FeedbackPreguntaNegocio::create()->marcarObligatoria(
            $this->getParametro("periodoId"),
            $this->getParametro("preguntaId"),
            $this->getParametro("obligatoria")
        );
    }
}
