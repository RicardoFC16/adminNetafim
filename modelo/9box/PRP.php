<?php

require_once __DIR__ . "/../core/ModeloBase.php";
require_once __DIR__ . "/../enumeraciones/EstadoGenerico.php";

/*
 * @author Christopher Heredia <cheredia@imaginatecperu.com>
 * @version 1.0
 * @copyright (c) 2015, IMAGINA TECHNOLOGIES S.A.C.
 * @abstract Clase donde se implementará a la pregunta
 */

class PRP extends ModeloBase {

    /**
     * 
     * @return PRP
     */
    static function create() {
        return parent::create();
    }

    /**
     * @todo obtiene todas las evaluaciones
     * @return array
     */
    public function getAll($prpId, $usuarioId) {
        $this->commandPrepare("sp_prp_getAll");
        $this->commandAddParameter(":vin_id", $prpId);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    public function ObtenerParticipantesPeriodoPrueba() {
        $this->commandPrepare("sp_obtener_participantes_periodo_prueba");
        return $this->commandGetData();
    }

    public function guardarPRP($anioId, $usuarioId, $valor, $estado, $usuarioCreacion) {
        $this->commandPrepare("sp_prp_save");
        $this->commandAddParameter(":vin_anio_id", $anioId);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        $this->commandAddParameter(":vin_valor", $valor);
        $this->commandAddParameter(":vin_estado", $estado);
        $this->commandAddParameter(":vin_usuario_creacion", $usuarioCreacion);
        return $this->commandGetData();
    }

    public function delete($usuarioId) {
        $this->commandPrepare("sp_prp_delete");
        $this->commandAddParameter(":vin_id", $usuarioId);
        return $this->commandGetData();
    }

    public function importPRP($xml, $usuarioCreacion) {
        $this->commandPrepare("sp_prp_importa");
        $this->commandAddParameter(":vin_XML", $xml);
        $this->commandAddParameter(":vin_usuario_creacion", $usuarioCreacion);
        return $this->commandGetData();
    }

    public function saveImporta($anio, $usuario, $valor, $usuarioCreacion) {
        $this->commandPrepare("sp_prp_saveImporta");
        $this->commandAddParameter(":vin_anio", $anio);
        $this->commandAddParameter(":vin_usuario", $usuario);
        $this->commandAddParameter(":vin_valor", $valor);
        $this->commandAddParameter(":vin_usuario_creacion", $usuarioCreacion);
        return $this->commandGetData();
    }

    //nuevas funciones

    public function obtenerParticipantesXPeriodo($periodoId) {
        $this->commandPrepare("sp_prp_obtenerXPeriodo");
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        return $this->commandGetData();
    }

    public function obtenerParticipantesEnPeriodoPruebaXPeriodo($periodoId) {
        $this->commandPrepare("sp_ppp_obtenerXPeriodo");
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        return $this->commandGetData();
    }

    public function obtenerNoRegistradosXPeriodo($periodoId) {
        $this->commandPrepare("sp_prp_obtenerNoRegistradoXPeriodo");
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        return $this->commandGetData();
    }

    public function activarUsuario($usuarioId, $periodoId, $participanteId) {
        $this->commandPrepare("sp_prp_activarUsuario");
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        $this->commandAddParameter(":vin_participante_id", $participanteId);
        return $this->commandGetData();
    }
    /** Registra a los no registrados del período; $areaId / $subAreaId (null = todos) limitan el registro al filtro. */
    public function activarParticipanteTodos($periodoId, $usuarioId, $areaId = null, $subAreaId = null) {
        $this->commandPrepare("sp_prp_activarParticipanteTodos");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        $this->commandAddParameter(":vin_area_id", $areaId);
        $this->commandAddParameter(":vin_sub_area_id", $subAreaId);
        return $this->commandGetData();
    }

    /** Participantes del período que aún no tienen evaluaciones asignadas. */
    public function obtenerPendientesEvaluacion($periodoId) {
        $this->commandPrepare("sp_prp_pendientesEvaluacion");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        return $this->commandGetData();
    }

    public function eliminarUsuario($participanteId) {
        $this->commandPrepare('sp_prp_participante_eliminarXId');
        $this->commandAddParameter(':vin_prp_participante_id', $participanteId);
        return $this->commandGetData();
    }
    
    public function obtenerCorreoElectronico($usuarioId) {
        $this->commandPrepare('sp_prp_obtenerCorreoElectronico');
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }

}
