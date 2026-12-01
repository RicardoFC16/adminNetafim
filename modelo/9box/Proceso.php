<?php

require_once __DIR__ . "/../core/ModeloBase.php";
require_once __DIR__ . "/../enumeraciones/EstadoGenerico.php";

/*
 * @author Christopher Heredia <cheredia@imaginatecperu.com>
 * @version 1.0
 * @copyright (c) 2015, IMAGINA TECHNOLOGIES S.A.C.
 */

class Proceso extends ModeloBase {

    /**
     * 
     * @return Proceso
     */
    static function create() {
        return parent::create();
    }

    public function insertParticipantes($anioId, $usuarioId, $procesoId, $usuarioCreacion) {
        $this->commandPrepare("sp_proceso_participante_insert");
        $this->commandAddParameter("vin_anio_id", $anioId);
        $this->commandAddParameter("vin_usuario_id", $usuarioId);
        $this->commandAddParameter("vin_proceso", $procesoId);
        $this->commandAddParameter("vin_usuario_creacion", $usuarioCreacion);
        return $this->commandGetData();
    }

    public function limpiarParticipantes($anioId, $procesoId) {
        $this->commandPrepare("sp_proceso_participante_limpiar");
        $this->commandAddParameter("vin_anio_id", $anioId);
        $this->commandAddParameter("vin_proceso", $procesoId);
        return $this->commandGetData();
    }

    public function getAllParticipantes($anioId, $procesoId) {
        $this->commandPrepare("sp_proceso_participante_getAllUsuarios");
        $this->commandAddParameter("vin_anio_id", $anioId);
        $this->commandAddParameter("vin_proceso_id", $procesoId);
        return $this->commandGetData();
    }

    public function getAll() {
        $this->commandPrepare("sp_cargo_getAll");
        return $this->commandGetData();
    }

    public function delete($id) {
        $this->commandPrepare("sp_proceso_participante_delete");
        $this->commandAddParameter("vin_succession_planing_id", $id);
        return $this->commandGetData();
        }

    //nuevas funciones
    
    public function agregarParticipante($usuarioId,$participanteId,$periodoId){
        $this->commandPrepare('sp_proceso_agregar_participante');
        $this->commandAddParameter('vin_periodo_id', $periodoId);
        $this->commandAddParameter('vin_usuario_id', $participanteId);
        $this->commandAddParameter('vin_usuario_creacion_id', $usuarioId);
        return $this->commandGetData();
    }
    
    public function obtenerParticipanteXId($participanteId){
        $this->commandPrepare('sp_proceso_participante_obtener_XId');
        $this->commandAddParameter(':vin_participante_id', $participanteId);
        return $this->commandGetData();
    }
}
