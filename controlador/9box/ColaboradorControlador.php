<?php

require_once __DIR__ . '/../../modeloNegocio/9box/ColaboradorNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../core/ControladorBase.php';

/**
 * Mantenedor de colaboradores (Configuración > Colaboradores).
 */
class ColaboradorControlador extends ControladorBase
{

    public function obtenerConfiguracionesIniciales()
    {
        return ColaboradorNegocio::create()->obtenerConfiguracionesIniciales();
    }

    public function listarColaboradores()
    {
        return ColaboradorNegocio::create()->listar();
    }

    public function obtenerColaborador()
    {
        return ColaboradorNegocio::create()->obtenerXId($this->getParametro("id"));
    }

    public function guardarColaborador()
    {
        $this->setTransaction();
        $datos = [
            'tipoDocumento' => $this->getParametro("tipoDocumento"),
            'documento' => $this->getParametro("documento"),
            'nombres' => $this->getParametro("nombres"),
            'codigoSap' => $this->getParametro("codigoSap"),
            'sexo' => $this->getParametro("sexo"),
            'fechaIngreso' => $this->getParametro("fechaIngreso"),
            'correo' => $this->getParametro("correo"),
            'celular' => $this->getParametro("celular"),
            'empresaId' => $this->getParametro("empresaId"),
            'areaId' => $this->getParametro("areaId"),
            'subAreaId' => $this->getParametro("subAreaId"),
            'cargoId' => $this->getParametro("cargoId"),
            'usuario' => $this->getParametro("usuario"),
        ];
        return ColaboradorNegocio::create()->guardar($this->getParametro("idEditar"), $datos, $this->getUsuarioId());
    }

    public function cambiarEstadoColaborador()
    {
        $this->setTransaction();
        return ColaboradorNegocio::create()->cambiarEstado(
            $this->getParametro("id"),
            $this->getParametro("estado"),
            $this->getUsuarioId()
        );
    }

    public function exportarExcel()
    {
        return ColaboradorNegocio::create()->exportar();
    }

    /** Segundo evaluador (N+1) de un colaborador; sin evaluadorId se quita. */
    public function guardarSegundoEvaluador()
    {
        $this->setTransaction();
        return ColaboradorNegocio::create()->guardarSegundoEvaluador(
            $this->getParametro("id"),
            $this->getParametro("evaluadorId"),
            $this->getUsuarioId()
        );
    }

    public function importarSegundoEvaluador()
    {
        $this->setTransaction();
        return ColaboradorNegocio::create()->importarSegundoEvaluador($this->getParametro("fileData"), $this->getUsuarioId());
    }
    public function obtenerResumen()
    {
        return ColaboradorNegocio::create()->obtenerResumen();
    }

    public function obtenerHistorialSincronizacion()
    {
        return ColaboradorNegocio::create()->obtenerHistorialSincronizacion();
    }

    public function listarHistorialSincronizacion()
    {
        $filtros = [];
        foreach (['desde', 'hasta', 'estado', 'origen', 'soloCambios', 'pagina', 'tamanio'] as $clave) {
            $filtros[$clave] = $this->getParametro($clave);
        }
        return ColaboradorNegocio::create()->listarHistorialSincronizacion($filtros);
    }

    public function sincronizarSap()
    {
        $this->setTransaction();
        return ColaboradorNegocio::create()->sincronizarSap('MANUAL', $this->getUsuarioId());
    }
}
