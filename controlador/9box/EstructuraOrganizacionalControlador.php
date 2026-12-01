<?php

require_once __DIR__ . '/../../modeloNegocio/9box/EstructuraOrganizacionalNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../core/ControladorBase.php';

/**
 * Estructura organizacional (Configuración > Estructura organizacional): pestañas Áreas y Sub-áreas.
 */
class EstructuraOrganizacionalControlador extends ControladorBase
{

    public function obtenerPanel()
    {
        return EstructuraOrganizacionalNegocio::create()->obtenerPanel();
    }

    /* Áreas ------------------------------------------------------------------------------- */

    public function guardarArea()
    {
        $this->setTransaction();
        return EstructuraOrganizacionalNegocio::create()->guardarArea(
            $this->getParametro("id"),
            $this->getParametro("descripcion"),
            $this->getParametro("empresaId"),
            $this->getParametro("gerenteId"),
            $this->getUsuarioId(),
            $this->getParametro("gerenteManual")
        );
    }

    public function cambiarEstadoArea()
    {
        $this->setTransaction();
        return EstructuraOrganizacionalNegocio::create()->cambiarEstadoArea($this->getParametro("id"), $this->getParametro("estado"));
    }

    /* Sub-áreas ---------------------------------------------------------------------------- */

    public function guardarSubArea()
    {
        $this->setTransaction();
        return EstructuraOrganizacionalNegocio::create()->guardarSubArea(
            $this->getParametro("id"),
            $this->getParametro("descripcion"),
            $this->getParametro("areaId"),
            $this->getParametro("jefeId"),
            $this->getUsuarioId(),
            $this->getParametro("jefeManual")
        );
    }

    public function cambiarEstadoSubArea()
    {
        $this->setTransaction();
        return EstructuraOrganizacionalNegocio::create()->cambiarEstadoSubArea($this->getParametro("id"), $this->getParametro("estado"));
    }
}
