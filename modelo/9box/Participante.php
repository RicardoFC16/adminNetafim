<?php

require_once __DIR__ . "/../core/ModeloBase.php";
require_once __DIR__ . "/../enumeraciones/EstadoGenerico.php";
/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */

/**
 * Description of Participante
 *
 * @author imagina014
 */
class Participante extends ModeloBase {

    /**
     * 
     * @return Participante
     */
    static function create() {
        return parent::create();
    }

    /**
     * @todo obtiene todas las evaluaciones
     * @return array
     */
    //put your code here
    public function obtenerUsuarioXCategoriaXUsuario($usuarioid, $categoriaId) {
        $this->commandPrepare('sp_usuario_obtenerXCategoriaXUsuario');
        $this->commandAddParameter(':vin_usuario_id', $usuarioid);
        $this->commandAddParameter(':vin_categoria_id', $categoriaId);
        return $this->commandGetData();
    }

    public function obtenerCategoriaXParticipante($participanteId) {
        $this->commandPrepare('sp_usuario_obtenerCategoriaXId');
        $this->commandAddParameter(':vin_participante_id', $participanteId);
        return $this->commandGetData();
    }
    public function obtenerCargoXParticipante($participanteId) {
        $this->commandPrepare('sp_usuario_obtenerCargoXParticipanteId');
        $this->commandAddParameter(':vin_participante_id', $participanteId);
        return $this->commandGetData();
    }

    public function obtenerUsuarioXParticipantePRP($participanteId) {
        $this->commandPrepare('sp_usuario_obtenerXParticipantePRP');
        $this->commandAddParameter(':vin_participante_prp_id', $participanteId);
        return $this->commandGetData();
    }

    public function obtenerPropietarios() {
        $this->commandPrepare('sp_propietario_obtenerActivos');
        return $this->commandGetData();
    }

    public function obtenerColaboradoresXsubordinado($usuarioId) {
        $this->commandPrepare('sp_objetivo_individual_obtener_colaboradoresXsubordinado');
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }

    public function obtenerPerfilXUsuario($usuario_id) {
        $this->commandPrepare('sp_objetivo_individual_obtener_perfilXUsuario');
        $this->commandAddParameter(':vin_usuario_id', $usuario_id);
        return $this->commandGetData();
    }

}
