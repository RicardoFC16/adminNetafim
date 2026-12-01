<?php

require_once __DIR__ . '/../../modeloNegocio/9box/PdiNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/PdiFormato.php';
require_once __DIR__ . '/../core/ControladorBase.php';

/**
 * PDI 70-20-10: el lider y el colaborador arman, registran y aprueban el plan; Talento Humano lo revisa y cierra.
 * El alcance y los permisos por usuario se validan en PdiNegocio.
 */
class PdiControlador extends ControladorBase
{

    public function obtenerPanel()
    {
        return PdiNegocio::create()->obtenerPanel($this->getUsuarioId(), $this->getParametro("periodoId"));
    }

    public function obtenerDetalle()
    {
        return PdiNegocio::create()->obtenerDetalle($this->getUsuarioId(), $this->getParametro("pdiId"));
    }

    public function iniciarPdi()
    {
        $this->setTransaction();
        return PdiNegocio::create()->iniciar($this->getUsuarioId(), $this->getParametro("periodoId"), $this->getParametro("personaId"));
    }

    public function guardarPdi()
    {
        $this->setTransaction();
        return PdiNegocio::create()->guardar($this->getUsuarioId(), $this->getParametro("pdiId"), $this->getParametro("actividades"),
            $this->getParametro("registrar") == 1);
    }

    public function aprobarPdi()
    {
        $this->setTransaction();
        return PdiNegocio::create()->aprobar($this->getUsuarioId(), $this->getParametro("pdiId"));
    }

    public function reabrirPdi()
    {
        $this->setTransaction();
        return PdiNegocio::create()->reabrir($this->getUsuarioId(), $this->getParametro("pdiId"));
    }

    public function revisarPdi()
    {
        $this->setTransaction();
        return PdiNegocio::create()->revisar($this->getUsuarioId(), $this->getParametro("pdiId"), $this->getParametro("aprobar") == 1,
            $this->getParametro("observacion"));
    }

    public function cerrarPdi()
    {
        $this->setTransaction();
        return PdiNegocio::create()->cerrar($this->getUsuarioId(), $this->getParametro("pdiId"), $this->getParametro("comentario"));
    }

    public function eliminarBorrador()
    {
        $this->setTransaction();
        return PdiNegocio::create()->eliminarBorrador($this->getUsuarioId(), $this->getParametro("pdiId"));
    }

    public function registrarSeguimiento()
    {
        $this->setTransaction();
        return PdiNegocio::create()->registrarSeguimiento($this->getUsuarioId(), $this->getParametro("pdiId"), $this->getParametro("fecha"), $this->getParametro("comentario"), $this->getParametro("detalles"), $this->getParametro("archivos"));
    }

    public function subirEvidencias()
    {
        $this->setTransaction();
        return PdiNegocio::create()->subirEvidencias($this->getUsuarioId(), $this->getParametro("pdiId"), $this->getParametro("archivos"));
    }

    public function descargarEvidencia()
    {
        return PdiNegocio::create()->descargarEvidencia($this->getUsuarioId(), $this->getParametro("evidenciaId"));
    }

    public function eliminarEvidencia()
    {
        $this->setTransaction();
        return PdiNegocio::create()->eliminarEvidencia($this->getUsuarioId(), $this->getParametro("evidenciaId"));
    }

    public function descargarDocumento()
    {
        return PdiNegocio::create()->descargarDocumento($this->getParametro("documentoId"));
    }

    public function exportarExcel()
    {
        return PdiNegocio::create()->exportarSeguimiento($this->getUsuarioId(), $this->getParametro("periodoId"));
    }

    /** Formato del plan para descargar: formato PDF o EXCEL. El acceso al plan lo valida obtenerDetalle. */
    public function descargarFormato()
    {
        return PdiFormato::generar(PdiNegocio::create()->obtenerDetalle($this->getUsuarioId(), $this->getParametro("pdiId")),
            $this->getParametro("formato"));
    }
}
