<?php

require_once __DIR__ . '/../../modeloNegocio/9box/PdiNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../core/ControladorBase.php';

/**
 * Configuración PDI (Configuración): por periodo, habilitacion, elegibilidad, pesos 70-20-10, plazo de seguimiento y documentos.
 */
class PdiConfiguracionControlador extends ControladorBase
{

    public function obtenerConfiguracion()
    {
        return PdiNegocio::create()->obtenerConfiguracionPeriodo($this->getParametro("periodoId"));
    }

    public function guardarConfiguracion()
    {
        $this->setTransaction();
        return PdiNegocio::create()->guardarConfiguracion($this->getUsuarioId(), $this->getParametro("periodoId"),
            $this->getParametro("habilitado") == 1, $this->getParametro("criterio"), $this->getParametro("valores"),
            $this->getParametro("dimensiones"), $this->getParametro("diasSeguimiento"));
    }

    public function subirDocumento()
    {
        $this->setTransaction();
        return PdiNegocio::create()->subirDocumento($this->getUsuarioId(), $this->getParametro("periodoId"), $this->getParametro("archivo"),
            $this->getParametro("todos") == 1);
    }

    public function eliminarDocumento()
    {
        $this->setTransaction();
        return PdiNegocio::create()->eliminarDocumento($this->getParametro("periodoId"), $this->getParametro("documentoId"));
    }

    public function descargarDocumento()
    {
        return PdiNegocio::create()->descargarDocumento($this->getParametro("documentoId"));
    }
}
