<?php

require_once __DIR__ . "/../core/ModeloBase.php";

/**
 * Datos del tablero de indicadores (Indicadores > Tablero de seguimiento). Procedimientos de las partes 27 y 37 del
 * script 20261013_olympic_9box_2026.sql.
 */
class Indicadores extends ModeloBase
{

    /**
     * @return Indicadores
     */
    static function create()
    {
        return parent::create();
    }

    /** Participantes del periodo con su empresa, gerencia, area, puesto, nivel, feedback y PDI. */
    public function listarParticipantes($periodoId)
    {
        $this->commandPrepare("sp_indicadores_participantes");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        return $this->commandGetData();
    }

    /** Datos del periodo para el tablero: orientacion de la matriz 9Box (parte 37). */
    public function obtenerPeriodo($periodoId)
    {
        $this->commandPrepare("sp_indicadores_periodo");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        return $this->commandGetData();
    }

    /** Niveles de la escala de funciones con su rango y clase (A..E) de la campana de Gauss (parte 37). */
    public function listarEscalaDesempenio()
    {
        $this->commandPrepare("sp_indicadores_escala_desempenio");
        return $this->commandGetData();
    }

    /** Opciones del menu a las que enlaza el tablero, solo las que tiene el usuario (id y url). */
    public function listarOpciones($usuarioId)
    {
        $this->commandPrepare("sp_indicadores_opciones");
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }
}
