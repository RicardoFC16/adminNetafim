<?php

require_once __DIR__ . "/../core/ModeloBase.php";
require_once __DIR__ . "/../enumeraciones/EstadoGenerico.php";

/*
 * @author Christopher Heredia <cheredia@imaginatecperu.com>
 * @version 1.0
 * @copyright (c) 2015, IMAGINA TECHNOLOGIES S.A.C.
 * @abstract Clase donde se implementará la pregunta
 */

class SuccessPlaning extends ModeloBase {

    /**
     * 
     * @return SuccessPlaning
     */
    static function create() {
        return parent::create();
    }

    public function getAllExcluidos($anioId, $usuarioId) {
        $this->commandPrepare("sp_succession_planing_getExcluidos");
        $this->commandAddParameter(":vin_anio_id", $anioId);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    public function getAllParticipantes($anioId, $usuarioId) {
        $this->commandPrepare("sp_succession_planing_getAllParticipantes");
        $this->commandAddParameter(":vin_anio_id", $anioId);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    public function insert($anioId, $usuario, $rendimiento, $potencial, $key_talent, $key_employe, $nominacion1, $preparacion1, $nominacion2, $preparacion2, $riesgo_retiro, $posicion_critica, $sucesor1, $prepsucesor1, $sucesor2, $prepsucesor2, $comentario, $usu_creacion, $prp, $razon_retiro, $educacion, $cargo, $tenencia) {
        $this->commandPrepare("sp_succession_planing_insert");
        $this->commandAddParameter("vin_anio_id", $anioId);
        $this->commandAddParameter("vin_usuario_id", $usuario);
        $this->commandAddParameter("vin_educacion_id", $educacion);
        $this->commandAddParameter("vin_cargo_id", $cargo);
        $this->commandAddParameter("vin_tenencia", $tenencia);
        $this->commandAddParameter("vin_prp_anterior", $prp);
        $this->commandAddParameter("vin_redimiento_id", $rendimiento);
        $this->commandAddParameter("vin_potencial_id", $potencial);
        $this->commandAddParameter("vin_key_talent", $key_talent);
        $this->commandAddParameter("vin_key_employe", $key_employe);
        $this->commandAddParameter("vin_nominacion1_id", $nominacion1);
        $this->commandAddParameter("vin_preparacion1_id", $preparacion1);
        $this->commandAddParameter("vin_nominacion2_id", $nominacion2);
        $this->commandAddParameter("vin_preparacion2_id", $preparacion2);
        $this->commandAddParameter("vin_riesgo_retiro_id", $riesgo_retiro);
        $this->commandAddParameter("vin_razor_retiro_id", $razon_retiro);
        $this->commandAddParameter("vin_posicion_critica_id", $posicion_critica);
        $this->commandAddParameter("vin_sucesor1_id", $sucesor1);
        $this->commandAddParameter("vin_preparacion_sucesor1_id", $prepsucesor1);
        $this->commandAddParameter("vin_sucesor2_id", $sucesor2);
        $this->commandAddParameter("vin_preparacion_sucesor2_id", $prepsucesor2);
        $this->commandAddParameter("vin_comentario", $comentario);
        $this->commandAddParameter("vin_usuario_creacion", $usu_creacion);
        return $this->commandGetData();
        /* echo "call sp_succession_planing_insert ($anioId,$usuario,$educacion,$cargo,$performance,$rendimiento,$potencial,$key_talent,"
          . "$key_employe,$nominacion1,$preparacion1,$nominacion2,$preparacion2,$riesgo_retiro,$razon_retiro,$posicion_critica,"
          . "$sucesor1,$prepsucesor1,$sucesor2,$prepsucesor2,'$comentario',$usu_creacion\n\n"; */
    }

    //nuevas funciones

    public function obtenerParticipantesXPeriodo($periodoId) {
        $this->commandPrepare('sp_proceso_participante_obtenerXPeriodo');
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        return $this->commandGetData();
    }

    public function obtenerUuariosXEmpresa($empresaId) {
        $this->commandPrepare('sp_usuario_participante_obtenerXEmpresaId');
        $this->commandAddParameter(':vin_empresa_id', $empresaId);
        return $this->commandGetData();
    }

    public function obtenerParticipantesPlanSucesionXPeriodo($periodo) {
        $this->commandPrepare('sp_plan_sucesion_obtenerParticipanteXPeriodo');
        $this->commandAddParameter(':vin_periodo_id', $periodo);
        return $this->commandGetData();
    }

    public function obtenerValorPotencialXUsuario($periodoId, $usuarioId) {
        $this->commandPrepare('sp_reporte_potencial_obtenerXUsuario');
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }

    public function obtenerValorDesempenioXUsuario($periodoId, $usuarioId) {
        $this->commandPrepare('sp_reporte_desempenio_obtenerXUsuario');
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }

    public function obtenerPotencialAnteriorXUsuario($periodo, $usuarioId) {
        $this->commandPrepare('sp_reporte_potencial_anterior_obtenerXUsuario');
        $this->commandAddParameter(':vin_periodo_id', $periodo);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }

    public function insertarParticipante($periodoId, $usuario, $rendimiento, $potencial, $key_talent, $key_employe, $nominacion1, $preparacion1, $nominacion2, $preparacion2, $riesgo_retiro, $posicion_critica, $sucesor1, $prepsucesor1, $sucesor2, $prepsucesor2, $comentario, $usu_creacion, $prp, $razon_retiro, $educacion, $cargo, $tenencia) {
        $this->commandPrepare("sp_plan_sucesion_insertarParticipante");
        $this->commandAddParameter("vin_periodo_id", $periodoId);
        $this->commandAddParameter("vin_usuario_id", $usuario);
        $this->commandAddParameter("vin_educacion_id", $educacion);
        $this->commandAddParameter("vin_cargo_id", $cargo);
        $this->commandAddParameter("vin_tenencia", $tenencia);
        $this->commandAddParameter("vin_prp_anterior", $prp);
        $this->commandAddParameter("vin_redimiento_id", $rendimiento);
        $this->commandAddParameter("vin_potencial_id", $potencial);
        $this->commandAddParameter("vin_key_talent", $key_talent);
        $this->commandAddParameter("vin_key_employe", $key_employe);
        $this->commandAddParameter("vin_nominacion1_id", $nominacion1);
        $this->commandAddParameter("vin_preparacion1_id", $preparacion1);
        $this->commandAddParameter("vin_nominacion2_id", $nominacion2);
        $this->commandAddParameter("vin_preparacion2_id", $preparacion2);
        $this->commandAddParameter("vin_riesgo_retiro_id", $riesgo_retiro);
        $this->commandAddParameter("vin_razor_retiro_id", $razon_retiro);
        $this->commandAddParameter("vin_posicion_critica_id", $posicion_critica);
        $this->commandAddParameter("vin_sucesor1_id", $sucesor1);
        $this->commandAddParameter("vin_preparacion_sucesor1_id", $prepsucesor1);
        $this->commandAddParameter("vin_sucesor2_id", $sucesor2);
        $this->commandAddParameter("vin_preparacion_sucesor2_id", $prepsucesor2);
        $this->commandAddParameter("vin_comentario", $comentario);
        $this->commandAddParameter("vin_usuario_creacion", $usu_creacion);
        return $this->commandGetData();
        /* echo "call sp_succession_planing_insert ($anioId,$usuario,$educacion,$cargo,$performance,$rendimiento,$potencial,$key_talent,"
          . "$key_employe,$nominacion1,$preparacion1,$nominacion2,$preparacion2,$riesgo_retiro,$razon_retiro,$posicion_critica,"
          . "$sucesor1,$prepsucesor1,$sucesor2,$prepsucesor2,'$comentario',$usu_creacion\n\n"; */
    }

    public function obtenerMatrizPotencialXPeriodo($anioId, $periodoId) {
        $this->commandPrepare("sp_plan_sucesion_obtenerPotencialXPeriodo");
        $this->commandAddParameter(":vin_anio_id", $anioId);
        $this->commandAddParameter(":vin_perido_id", $periodoId);
        return $this->commandGetData();
    }

}
