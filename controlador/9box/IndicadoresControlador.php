<?php

require_once __DIR__ . '/../../modeloNegocio/9box/IndicadoresNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../core/ControladorBase.php';
require_once __DIR__ . '/PDFIndicadoresControlador.php';

/**
 * Indicadores y tablero de seguimiento: estado del proceso de evaluacion, feedback y PDI del periodo, con descargas
 * del reporte ejecutivo y la matriz 9Box (PDF), los datos consolidados y los PDI (Excel).
 * El acceso y los calculos se validan en IndicadoresNegocio.
 */
class IndicadoresControlador extends ControladorBase
{

    public function obtenerTablero()
    {
        return IndicadoresNegocio::create()->obtenerTablero($this->getUsuarioId(), $this->getParametro("periodoId"), $this->filtros());
    }

    public function exportarConsolidado()
    {
        return IndicadoresNegocio::create()->exportarConsolidado($this->getUsuarioId(), $this->getParametro("periodoId"), $this->filtros());
    }

    public function exportarPdi()
    {
        return IndicadoresNegocio::create()->exportarPdi($this->getUsuarioId(), $this->getParametro("periodoId"), $this->filtros());
    }

    /** Reporte ejecutivo (tipo EJECUTIVO) o matriz 9Box (tipo MATRIZ) en PDF, con los filtros del tablero. */
    public function exportarPdf()
    {
        $tablero = IndicadoresNegocio::create()->obtenerTablero($this->getUsuarioId(), $this->getParametro("periodoId"), $this->filtros());
        if (empty($tablero['periodoId'])) {
            throw new WarningException('No hay períodos para exportar.');
        }
        return PDFIndicadoresControlador::generar($tablero, $this->getParametro("tipo") === 'MATRIZ' ? 'MATRIZ' : 'EJECUTIVO');
    }

    private function filtros()
    {
        return ['empresa' => $this->getParametro("empresa"), 'gerencia' => $this->getParametro("gerencia"),
            'area' => $this->getParametro("area"), 'puesto' => $this->getParametro("puesto"),
            'nivel' => $this->getParametro("nivel"), 'estado' => $this->getParametro("estado"),
            'estrategica' => $this->getParametro("estrategica")];
    }
}
