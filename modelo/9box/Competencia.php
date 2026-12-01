<?php

require_once __DIR__ . "/../core/ModeloBase.php";
require_once __DIR__ . "/../enumeraciones/EstadoGenerico.php";
/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */

/**
 * Description of Competencia
 *
 * @author imagina014
 */
class Competencia extends ModeloBase
{

    /**
     * 
     * @return Competencia
     */
    static function create()
    {
        return parent::create();
    }

    public function guardarCompetencia($descripcion, $puntos, $usuarioId, $id,$definicion,$valor1,$valor2,$valor3,$valor4,$valor5)
    {
        $this->commandPrepare("sp_competencia_guardar");
        $this->commandAddParameter(":vin_descripcion", $descripcion);
        $this->commandAddParameter(":vin_puntos", $puntos);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        $this->commandAddParameter(":vin_competencia_id", $id);

        $this->commandAddParameter(":vin_definicion", $definicion);
        $this->commandAddParameter(":vin_valor1", $valor1);
        $this->commandAddParameter(":vin_valor2", $valor2);
        $this->commandAddParameter(":vin_valor3", $valor3);
        $this->commandAddParameter(":vin_valor4", $valor4);
        $this->commandAddParameter(":vin_valor5", $valor5);

        return $this->commandGetData();
    }

    public function obtenerCompetenciaXId($idCompetencia)
    {
        $this->commandPrepare("sp_competencia_obtenerXId");
        $this->commandAddParameter(":vin_competencia_id", $idCompetencia);
        return $this->commandGetData();
    }

    public function eliminarCompetencia($idCompetencia, $usuarioId)
    {
        $this->commandPrepare("sp_competencia_eliminar");
        $this->commandAddParameter(":vin_competencia_id", $idCompetencia);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    public function activarCompetencia($idCompetencia, $usuarioId)
    {
        $this->commandPrepare("sp_competencia_activar");
        $this->commandAddParameter(":vin_competencia_id", $idCompetencia);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    public function desactivarCompetencia($idCompetencia, $usuarioId)
    {
        $this->commandPrepare("sp_competencia_desactivar");
        $this->commandAddParameter(":vin_competencia_id", $idCompetencia);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    public function obtenerCompetencias()
    {
        $this->commandPrepare('sp_competencia_obtener');
        return $this->commandGetData();
    }

    public function obtenerActivos()
    {
        $this->commandPrepare('sp_competencia_obtenerActivos');
        return $this->commandGetData();
    }

    /** Competencias activas de las evaluaciones del periodo abierto, con sus cinco niveles definidos. */
    public function listarParaPdi($periodoId)
    {
        $this->commandPrepare('sp_competencia_pdi_periodo');
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        return $this->commandGetData();
    }

    public function obtenerResumen()
    {
        $this->commandPrepare('sp_competencia_resumen');
        return $this->commandGetData();
    }

    public function listarDiccionario()
    {
        $this->commandPrepare('sp_competencia_diccionario_listar');
        return $this->commandGetData();
    }

    public function guardarDiccionario($id, $descripcion, $categoria, $definicion, $puntos, $valores, $usuarioId)
    {
        $this->commandPrepare('sp_competencia_guardarDiccionario');
        $this->commandAddParameter(':vin_id', $id);
        $this->commandAddParameter(':vin_descripcion', $descripcion);
        $this->commandAddParameter(':vin_categoria', $categoria);
        $this->commandAddParameter(':vin_definicion', $definicion);
        $this->commandAddParameter(':vin_puntos', $puntos);
        for ($i = 0; $i < 5; $i++) {
            $this->commandAddParameter(':vin_valor' . ($i + 1), $valores[$i]);
        }
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }

    public function listarNiveles()
    {
        $this->commandPrepare('sp_competencia_nivel_listar');
        return $this->commandGetData();
    }

    public function guardarNivel($id, $nombre, $grado, $verbo, $descripcion, $color, $usuarioId)
    {
        $this->commandPrepare('sp_competencia_nivel_guardar');
        $this->commandAddParameter(':vin_id', $id);
        $this->commandAddParameter(':vin_nombre', $nombre);
        $this->commandAddParameter(':vin_grado', $grado);
        $this->commandAddParameter(':vin_verbo', $verbo);
        $this->commandAddParameter(':vin_descripcion', $descripcion);
        $this->commandAddParameter(':vin_color', $color);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }

    public function listarPuestosNivel()
    {
        $this->commandPrepare('sp_cargo_nivel_listar');
        return $this->commandGetData();
    }

    /**
     * Escala con que se califican las competencias del periodo: [valor, nombre, descripcion, color, origen]. La fijada
     * al cerrarse el periodo o, si no tiene, los niveles activos del mantenedor de competencias.
     */
    public function listarEscalaPeriodo($periodoId)
    {
        $this->commandPrepare('sp_competencia_escala_periodo');
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        return $this->commandGetData();
    }

    /** Escala del periodo de una evaluacion asignada. */
    public function listarEscalaEvaluacion($evaluacionAsignadaId)
    {
        $this->commandPrepare('sp_competencia_escala_evaluacion');
        $this->commandAddParameter(':vin_evaluacion_asignada_id', $evaluacionAsignadaId);
        return $this->commandGetData();
    }

    /** Jerarquías de evaluación (catálogo jerarquia_evaluacion): quién evalúa a quién. */
    public function listarJerarquias()
    {
        $this->commandPrepare('sp_jerarquia_evaluacion_listar');
        return $this->commandGetData();
    }

    /** Categorías de puesto con su nivel de competencias y cantidad de puestos y colaboradores. */
    public function listarCategorias()
    {
        $this->commandPrepare('sp_categoria_listar');
        return $this->commandGetData();
    }

    public function guardarCategoria($id, $descripcion, $nivelId, $jerarquia, $usuarioId)
    {
        $this->commandPrepare('sp_categoria_guardar');
        $this->commandAddParameter(':vin_id', $id);
        $this->commandAddParameter(':vin_descripcion', $descripcion);
        $this->commandAddParameter(':vin_nivel_id', $nivelId);
        $this->commandAddParameter(':vin_jerarquia', $jerarquia);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }

    public function cambiarEstadoCategoria($id, $estado, $usuarioId)
    {
        $this->commandPrepare('sp_categoria_cambiarEstado');
        $this->commandAddParameter(':vin_id', $id);
        $this->commandAddParameter(':vin_estado', $estado);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }

    public function asignarCategoriaPuestos($cargos, $categoriaId, $usuarioId)
    {
        $this->commandPrepare('sp_cargo_categoria_asignar');
        $this->commandAddParameter(':vin_cargos', $cargos);
        $this->commandAddParameter(':vin_categoria_id', $categoriaId);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }

    /**
     * Página del historial de cambios del módulo (más reciente primero); cada fila trae el total que cumple los filtros.
     * Filtros en null = todos.
     */
    public function listarHistorial($entidad, $entidadId, $usuarioId, $desde, $hasta, $texto, $inicio, $cantidad)
    {
        $this->commandPrepare('sp_competencia_historial_listar');
        $this->commandAddParameter(':vin_entidad', $entidad);
        $this->commandAddParameter(':vin_entidad_id', $entidadId);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        $this->commandAddParameter(':vin_desde', $desde);
        $this->commandAddParameter(':vin_hasta', $hasta);
        $this->commandAddParameter(':vin_texto', $texto);
        $this->commandAddParameter(':vin_inicio', $inicio);
        $this->commandAddParameter(':vin_cantidad', $cantidad);
        return $this->commandGetData();
    }

    /** Campos que cambiaron en las acciones del historial indicadas ($ids separados por coma). */
    public function listarHistorialDetalle($ids)
    {
        $this->commandPrepare('sp_competencia_historial_detalle_listar');
        $this->commandAddParameter(':vin_ids', $ids);
        return $this->commandGetData();
    }

    public function listarUsuariosHistorial()
    {
        $this->commandPrepare('sp_competencia_historial_usuarios');
        return $this->commandGetData();
    }
}
