<?php

require_once __DIR__ . '/../../modeloNegocio/9box/FuncionNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/EvaluacionFuncionNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../core/ControladorBase.php';

/**
 * Funciones por puesto (Configuración > Funciones por puesto).
 */
class FuncionControlador extends ControladorBase
{

    public function listarFunciones()
    {
        return FuncionNegocio::create()->listar();
    }

    public function obtenerResumen()
    {
        return FuncionNegocio::create()->obtenerResumen();
    }

    public function obtenerPuestos()
    {
        return FuncionNegocio::create()->obtenerPuestos();
    }

    public function obtenerFuncion()
    {
        return FuncionNegocio::create()->obtenerXId($this->getParametro("id"));
    }

    public function guardarFuncion()
    {
        $this->setTransaction();
        return FuncionNegocio::create()->guardar(
            $this->getParametro("idEditar"),
            $this->getParametro("cargoId"),
            $this->getParametro("descripcion"),
            $this->getParametro("detalle"),
            $this->getUsuarioId()
        );
    }

    public function cambiarEstadoFuncion()
    {
        $this->setTransaction();
        return FuncionNegocio::create()->cambiarEstado(
            $this->getParametro("id"),
            $this->getParametro("estado"),
            $this->getUsuarioId()
        );
    }

    public function guardarMaximo()
    {
        $this->setTransaction();
        return FuncionNegocio::create()->guardarMaximo($this->getParametro("maximo"), $this->getUsuarioId());
    }

    /* Escala para calificar funciones (Ev. Desempeño > Ev. Funciones) */

    public function listarEscala()
    {
        return EvaluacionFuncionNegocio::create()->listarEscala();
    }

    public function guardarEscala()
    {
        $this->setTransaction();
        return EvaluacionFuncionNegocio::create()->guardarEscala($this->getParametro("niveles"), $this->getUsuarioId());
    }

    public function exportarExcel()
    {
        return FuncionNegocio::create()->exportar();
    }

    public function descargarFormato()
    {
        return FuncionNegocio::create()->descargarFormato();
    }

    public function importarExcel()
    {
        $this->setTransaction();
        return FuncionNegocio::create()->importar(
            $this->getParametro("fileData"),
            $this->getParametro("crearPuestos") == 1,
            $this->getUsuarioId(),
            $this->getParametro("reemplazar") == 1
        );
    }

    public function listarImportaciones()
    {
        return FuncionNegocio::create()->listarImportaciones();
    }

    public function descargarErroresImportacion()
    {
        return FuncionNegocio::create()->descargarErroresImportacion($this->getParametro("id"));
    }
}
