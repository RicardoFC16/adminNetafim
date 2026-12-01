<?php

require_once __DIR__ . '/../../modeloNegocio/9box/CompetenciaNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/PosicionEstrategicaNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../core/ControladorBase.php';
/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */

/**
 * Description of CompetenciaControlador
 *
 * @author imagina014
 */
class CompetenciaControlador extends ControladorBase
{

    public function guardarCompetencia()
    {
        $this->setTransaction();

        $usuarioId = $this->getUsuarioId();
        $descripcion = $this->getParametro("descripcion");
        $puntos = $this->getParametro("puntos");
        $id = $this->getParametro("idEditar");

        $definicion = $this->getParametro("definicion");
        $valor1 = $this->getParametro("valor1");
        $valor2 = $this->getParametro("valor2");
        $valor3 = $this->getParametro("valor3");
        $valor4 = $this->getParametro("valor4");
        $valor5 = $this->getParametro("valor5");


        return CompetenciaNegocio::create()->guardarCompetencia($descripcion, $puntos, $usuarioId, $id,$definicion,$valor1,$valor2,$valor3,$valor4,$valor5);
    }

    public function obtenerConfiguracionesCompetencia()
    {
        $idCompetencia = $this->getParametro("id");
        return CompetenciaNegocio::create()->obtenerConfiguracionesCompetencia($idCompetencia);
    }

    public function eliminarCompetencia()
    {
        $this->setTransaction();
        $idCompetencia = $this->getParametro("id");
        return CompetenciaNegocio::create()->eliminarCompetencia($idCompetencia, $this->getUsuarioId());
    }

    public function activarCompetencia()
    {
        $this->setTransaction();
        $idCompetencia = $this->getParametro("id");
        return CompetenciaNegocio::create()->activarCompetencia($idCompetencia, $this->getUsuarioId());
    }
    public function desactivarCompetencia()
    {
        $this->setTransaction();
        $idCompetencia = $this->getParametro("id");
        return CompetenciaNegocio::create()->desactivarCompetencia($idCompetencia, $this->getUsuarioId());
    }
    public function obtenerCompetencias()
    {
        return CompetenciaNegocio::create()->obtenerCompetencias();
    }

    /* Pantalla moderna: diccionario, niveles y nivel por puesto */

    public function obtenerResumen()
    {
        return CompetenciaNegocio::create()->obtenerResumen();
    }

    public function listarDiccionario()
    {
        return CompetenciaNegocio::create()->listarDiccionario();
    }

    public function guardarDiccionario()
    {
        $this->setTransaction();
        return CompetenciaNegocio::create()->guardarDiccionario(
            $this->getParametro("idEditar"),
            $this->getParametro("descripcion"),
            $this->getParametro("categoria"),
            $this->getParametro("definicion"),
            $this->getParametro("puntos"),
            $this->getParametro("valores"),
            $this->getUsuarioId()
        );
    }

    public function guardarNivel()
    {
        $this->setTransaction();
        return CompetenciaNegocio::create()->guardarNivel(
            $this->getParametro("id"),
            $this->getParametro("nombre"),
            $this->getParametro("grado"),
            $this->getParametro("verbo"),
            $this->getParametro("descripcion"),
            $this->getParametro("color"),
            $this->getUsuarioId()
        );
    }

    public function listarPuestosNivel()
    {
        return CompetenciaNegocio::create()->listarPuestosNivel($this->getUsuarioId());
    }

    /* Posiciones estratégicas de los puestos (solo POSICIONES_ESTRATEGICAS_PERFILES; lo valida el negocio) */

    public function marcarPosicionEstrategica()
    {
        $this->setTransaction();
        return PosicionEstrategicaNegocio::create()->marcar(
            $this->getParametro("cargos"),
            $this->getParametro("valor"),
            $this->getUsuarioId()
        );
    }

    public function exportarPosicionesEstrategicas()
    {
        return PosicionEstrategicaNegocio::create()->exportar($this->getUsuarioId());
    }

    public function importarPosicionesEstrategicas()
    {
        $this->setTransaction();
        return PosicionEstrategicaNegocio::create()->importar($this->getParametro("fileData"), $this->getUsuarioId());
    }

    /* Categorías de puesto: definen el nivel de competencias de sus puestos */

    public function guardarCategoria()
    {
        $this->setTransaction();
        return CompetenciaNegocio::create()->guardarCategoria(
            $this->getParametro("idEditar"),
            $this->getParametro("descripcion"),
            $this->getParametro("nivelId"),
            $this->getParametro("jerarquia"),
            $this->getUsuarioId()
        );
    }

    public function cambiarEstadoCategoria()
    {
        $this->setTransaction();
        return CompetenciaNegocio::create()->cambiarEstadoCategoria($this->getParametro("id"), $this->getParametro("estado"), $this->getUsuarioId());
    }

    /** Categoría del puesto (antes Configuración > Asignar categoría, CargoControlador::guardarCategoria). */
    public function asignarCategoriaPuestos()
    {
        $this->setTransaction();
        return CompetenciaNegocio::create()->asignarCategoriaPuestos(
            $this->getParametro("cargos"),
            $this->getParametro("categoriaId"),
            $this->getUsuarioId()
        );
    }

    public function exportarDiccionario()
    {
        return CompetenciaNegocio::create()->exportarDiccionario();
    }

    /* Historial de cambios del módulo: pestaña general (listarHistorial) y de un elemento (listarHistorialElemento) */

    public function listarHistorial()
    {
        return CompetenciaNegocio::create()->listarHistorial($this->filtrosHistorial());
    }

    public function listarHistorialElemento()
    {
        return CompetenciaNegocio::create()->listarHistorial($this->filtrosHistorial());
    }

    public function listarUsuariosHistorial()
    {
        return CompetenciaNegocio::create()->listarUsuariosHistorial();
    }

    private function filtrosHistorial()
    {
        $filtros = [];
        foreach (['entidad', 'entidadId', 'usuarioId', 'desde', 'hasta', 'texto', 'pagina', 'tamanio'] as $clave) {
            $filtros[$clave] = $this->getParametro($clave);
        }
        return $filtros;
    }
}
