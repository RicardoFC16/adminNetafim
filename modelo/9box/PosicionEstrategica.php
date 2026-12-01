<?php

require_once __DIR__ . "/../core/ModeloBase.php";

/**
 * Posiciones estrategicas: puestos (tabla cargo) que Talento Humano marca como estrategicos (cargo.posicion_estrategica).
 */
class PosicionEstrategica extends ModeloBase
{

    /**
     * @return PosicionEstrategica
     */
    static function create()
    {
        return parent::create();
    }

    /** Puestos activos con empresa, nivel, colaboradores, funciones y su marca. */
    public function listar()
    {
        $this->commandPrepare("sp_cargo_posicion_estrategica_listar");
        return $this->commandGetData();
    }

    /** Usuarios que hoy ocupan un puesto estrategico (usuario_id). */
    public function listarUsuarios()
    {
        $this->commandPrepare("sp_cargo_posicion_estrategica_usuarios");
        return $this->commandGetData();
    }

    /** Marca (1) o desmarca (0) el puesto: vout_exito, vout_cambio (0 si ya tenia ese valor) y vout_mensaje. */
    public function guardar($cargoId, $valor, $usuarioId)
    {
        $this->commandPrepare("sp_cargo_posicion_estrategica_guardar");
        $this->commandAddParameter(":vin_cargo_id", $cargoId);
        $this->commandAddParameter(":vin_valor", $valor);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }
}
