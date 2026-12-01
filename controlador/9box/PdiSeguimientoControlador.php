<?php

require_once __DIR__ . '/../../modeloNegocio/9box/PdiNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../core/ControladorBase.php';

/**
 * Seguimiento PDI (informativo): colaboradores elegibles con el estado de su plan. Talento Humano ve a todos;
 * el lider, a su equipo.
 */
class PdiSeguimientoControlador extends ControladorBase
{

    public function obtenerSeguimiento()
    {
        return PdiNegocio::create()->obtenerSeguimiento($this->getUsuarioId(), $this->getParametro("periodoId"));
    }

    public function exportarExcel()
    {
        return PdiNegocio::create()->exportarSeguimiento($this->getUsuarioId(), $this->getParametro("periodoId"));
    }

    /** Seguimientos registrados de un plan con el avance de cada actividad y sus evidencias. */
    public function obtenerSeguimientosPlan()
    {
        return PdiNegocio::create()->obtenerSeguimientosPlan($this->getUsuarioId(), $this->getParametro("pdiId"));
    }

    public function descargarEvidencia()
    {
        return PdiNegocio::create()->descargarEvidencia($this->getUsuarioId(), $this->getParametro("evidenciaId"));
    }
}
