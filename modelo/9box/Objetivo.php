<?php

require_once __DIR__ . "/../core/ModeloBase.php";
require_once __DIR__ . "/../enumeraciones/EstadoGenerico.php";
/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */

/**
 * Description of Objetivo
 *
 * @author imagina014
 */
class Objetivo extends ModeloBase
{

    /**
     * 
     * @return Objetivo
     */
    static function create()
    {
        return parent::create();
    }

    //put your code here    

    public function obtenerObjetivosAnioXPeriodo($periodoId)
    {
        $this->commandPrepare("sp_objetivo_anio_obtenerXPeriodo");
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        return $this->commandGetData();
    }

    public function obtenerObjetivosIndividuales($usuario_id)
    {
        $this->commandPrepare("sp_objetivo_individual_obtener");
        $this->commandAddParameter(':vin_usuario_id', $usuario_id);
        return $this->commandGetData();
    }

    public function obtenerObjetivosAreaXArea($areaId, $periodo_id)
    {
        $this->commandPrepare('sp_objetivo_area_obtenerXArea');
        $this->commandAddParameter(':vin_area_id', $areaId);
        $this->commandAddParameter(':vin_periodo_id', $periodo_id);

        return $this->commandGetData();
    }

    public function obtenerObjetivoAnioXPropietario($propietario)
    {
        $this->commandPrepare('sp_objetivo_anio_obtenerXPropietario');
        $this->commandAddParameter(':vin_propietario_id', $propietario);
        return $this->commandGetData();
    }

    public function obtenerEstadosActivo()
    {
        $this->commandPrepare("sp_accion_estado_getAll");
        return $this->commandGetData();
    }

    public function guardar($id, $usuarioId, $propietarioId, $estadoId, $objetivo, $accion, $comentario, $periodoId, $exito, $peso, $meta, $logro)
    {
        $this->commandPrepare('sp_objetivo_anio_guardar');
        $this->commandAddParameter(':vin_objetivo_anio_id', $id);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        //        $this->commandAddParameter(':vin_empresa_id', $empresaId);
        $this->commandAddParameter(':vin_propietario_id', $propietarioId);
        $this->commandAddParameter(':vin_estado_id', $estadoId);
        $this->commandAddParameter(':vin_objetivo', $objetivo);
        $this->commandAddParameter(':vin_accion', $accion);
        $this->commandAddParameter(':vin_comentario', $comentario);
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        $this->commandAddParameter(':vin_exito', $exito);
        $this->commandAddParameter(':vin_peso', $peso);
        $this->commandAddParameter(':vin_meta', $meta);
        $this->commandAddParameter(':vin_logro', $logro);
        return $this->commandGetData();
    }

    public function guardarObjetivoArea($id, $usuarioId, $areaId, $periodoId, $propietarioId, $estadoId, $objetivo, $accion, $comentario, $exito, $peso, $meta, $logro, $objetivoAnioId)
    {
        $this->commandPrepare('sp_objetivo_area_guardar');
        $this->commandAddParameter(':vin_objetivo_individual_id', $id);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        $this->commandAddParameter(':vin_area_id', $areaId);
        $this->commandAddParameter(':vin_propietario_id', $propietarioId);
        $this->commandAddParameter(':vin_estado_id', $estadoId);
        $this->commandAddParameter(':vin_objetivo', $objetivo);
        $this->commandAddParameter(':vin_accion', $accion);
        $this->commandAddParameter(':vin_comentario', $comentario);
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        $this->commandAddParameter(':vin_exito', $exito);
        $this->commandAddParameter(':vin_peso', $peso);
        $this->commandAddParameter(':vin_meta', $meta);
        $this->commandAddParameter(':vi_logro', $logro);
        $this->commandAddParameter(':vin_objetivo_anio_id', $objetivoAnioId);
        return $this->commandGetData();
    }

    public function guardarObjetivoIndividual($id, $usuarioId, $colaboradorId, $estadoId, $objetivo, $accion, $comentario, $periodoId, $logro = null, $peso, $meta, $exito = null)
    {
        $this->commandPrepare('sp_objetivo_individual_guardar');
        $this->commandAddParameter(':vin_objetivo_individual_id', $id);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        $this->commandAddParameter(':vin_propietario_id', $colaboradorId);
        $this->commandAddParameter(':vin_estado_id', $estadoId);
        $this->commandAddParameter(':vin_objetivo', $objetivo);
        $this->commandAddParameter(':vin_accion', $accion);
        $this->commandAddParameter(':vin_comentario', $comentario);
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        $this->commandAddParameter(':vin_logro', $logro);
        $this->commandAddParameter(':vin_peso', $peso);
        $this->commandAddParameter(':vin_meta', $meta);
        $this->commandAddParameter(':vin_exito', $exito);

        return $this->commandGetData();
    }

    public function obtenerObjetivosXCriterios($periodo, $colaborador, $usuario_id)
    {
        $this->commandPrepare('sp_objetivo_individual_obtenerXCriterios');
        $this->commandAddParameter(':vin_periodo_id', $periodo);
        $this->commandAddParameter(':vin_colaborador_id', $colaborador);
        $this->commandAddParameter(':vin_usuario_id', $usuario_id);

        return $this->commandGetData();
    }

    public function obtenerObjetivoAnioXId($id)
    {
        $this->commandPrepare('sp_objetivo_anio_obtenerXId');
        $this->commandAddParameter(':vin_objetivo_id', $id);
        return $this->commandGetData();
    }

    public function obtenerObjetivoIndividualXId($id)
    {
        $this->commandPrepare('sp_objetivo_individual_obtenerXId');
        $this->commandAddParameter(':vin_objetivo_id', $id);
        return $this->commandGetData();
    }

    public function obtenerObjetivoIndividualXIdXEstado($id)
    {
        $this->commandPrepare('sp_objetivo_individual_obtenerXIdXestado');
        $this->commandAddParameter(':vin_objetivo_id', $id);
        return $this->commandGetData();
    }

    public function obtenersSumatorias()
    {
        $this->commandPrepare('sp_objetivo_individual_obtener_sumas');
        return $this->commandGetData();
    }

    public function obtenerObjetivoAreaXId($id)
    {
        $this->commandPrepare('sp_objetivo_area_obtenerXId');
        $this->commandAddParameter(':vin_objetivo_id', $id);
        return $this->commandGetData();
    }

    public function eliminarObjetivo($id, $tipo)
    {
        $this->commandPrepare('sp_objetivo_eliminarXId');
        $this->commandAddParameter(':vin_objetivo_id', $id);
        $this->commandAddParameter(':vin_tipo', $tipo);
        return $this->commandGetData();
    }

    public function eliminarObjetivoIndividual($id)
    {
        $this->commandPrepare('sp_objetivo_individual_eliminarXId');
        $this->commandAddParameter(':vin_objetivo_id', $id);
        return $this->commandGetData();
    }

    public function obtenerObjetivosXEstado()
    {
        $this->commandPrepare('sp_objetivo_individual_obtenerEstados');
        return $this->commandGetData();
    }

    public function agregarPesoAcumulado($colaboradorId, $periodo, $id)
    {
        $this->commandPrepare('sp_objetivo_indiividual_obtener_pesoAcumulado');
        $this->commandAddParameter(':vin_colaborador_id', $colaboradorId);
        $this->commandAddParameter(':vin_periodo', $periodo);
        $this->commandAddParameter(':vin_id', $id);

        return $this->commandGetData();
    }

    public function agregarPesoAcumuladoPorAnio($colaboradorId, $periodo)
    {
        $this->commandPrepare('sp_objetivo_anio_obtener_pesoAcumulado');
        $this->commandAddParameter(':vin_colaborador_id', $colaboradorId);
        $this->commandAddParameter(':vin_periodo', $periodo);
        return $this->commandGetData();
    }

    public function agregarPesoAcumuladoPorArea($colaboradorId, $periodo)
    {
        $this->commandPrepare('sp_objetivo_area_obtener_pesoAcumulado');
        $this->commandAddParameter(':vin_colaborador_id', $colaboradorId);
        $this->commandAddParameter(':vin_periodo', $periodo);
        return $this->commandGetData();
    }

    public function obtenerIndicadorFinalXId($id)
    {
        $this->commandPrepare('sp_objetivo_individual_indicadorFinalXId');
        $this->commandAddParameter(':vi_objetivo_id', $id);
        return $this->commandGetData();
    }

    public function obtenerIndicadorFinalXIdXAnio($id, $periodo_id)
    {
        $this->commandPrepare('sp_objetivo_anio_indicadorFinalXIdXAnio');
        $this->commandAddParameter(':vi_objetivo_id', $id);
        $this->commandAddParameter(':vin_periodo_id', $periodo_id);

        return $this->commandGetData();
    }

    public function obtenerIndicadorFinalXIdXArea($id)
    {
        $this->commandPrepare('sp_objetivo_area_indicadorFinalXIdXArea');
        $this->commandAddParameter(':vi_objetivo_id', $id);

        return $this->commandGetData();
    }


    public function guardarEvaluacionObjetivo($id, $usuarioId,$cargoId, $periodoId, $nombreUsuario,$cargoDesc)
    {
        $this->commandPrepare('sp_evaluacion_objetivo_guardar');
        $this->commandAddParameter(':vin_objetivo_individual_id', $id);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        $this->commandAddParameter(':vin_cargoId', $cargoId);
        $this->commandAddParameter(':vin_nombreUsuario', $nombreUsuario);
        $this->commandAddParameter(':vin_cargoDesc', $cargoDesc);

        return $this->commandGetData();
    }

    
    public function guardarEvaluacionObjetivoEstado($id, $estado, $usuarioId)
    {
        $this->commandPrepare('sp_evaluacion_objetivo_estado_guardar');
        $this->commandAddParameter(':vin_objetivo_individual_id', $id);
        $this->commandAddParameter(':vin_estado', $estado);
        $this->commandAddParameter(':vin_usuarioId', $usuarioId);

        return $this->commandGetData();
    }

    public function guardarEvaluacionObjetivoDetalleEstado($id, $estado, $usuarioId)
    {
        $this->commandPrepare('sp_evaluacion_objetivo_detalle_estado_guardar');
        $this->commandAddParameter(':vin_objetivo_detalle_id', $id);
        $this->commandAddParameter(':vin_estado', $estado);
        $this->commandAddParameter(':vin_usuarioId', $usuarioId);

        return $this->commandGetData();
    }


    
    public function obtenerEvaluacionObjetivosXCriterios($periodo,  $usuarioIds)
    {
        $this->commandPrepare('sp_obtener_evaluacion_objetivoXUsuarios');
        $this->commandAddParameter(':vin_periodo_id', $periodo);
        // $this->commandAddParameter(':vin_usuario_id', $usuario_id);
        $this->commandAddParameter(':vin_usuario_id', $usuarioIds);

        return $this->commandGetData();
    }

    public function obtenerEvaluacionObjetivosXCriteriosEstado2($periodo,  $usuarioIds)
    {
        $this->commandPrepare('sp_obtener_evaluacion_objetivoXUsuariosEstado2');
        $this->commandAddParameter(':vin_periodo_id', $periodo);
        // $this->commandAddParameter(':vin_usuario_id', $usuario_id);
        $this->commandAddParameter(':vin_usuario_id', $usuarioIds);

        return $this->commandGetData();
    }

    public function obtenerEvaluacionObjetivoCabecera($idEvaluacionObjetivo)
    {
        $this->commandPrepare('sp_obtener_evaluacionXid');
        $this->commandAddParameter(':vin_evaluacion_objetivo_id', $idEvaluacionObjetivo);
        return $this->commandGetData();
    }

    public function obtenerEvaluacionObjetivoDetalle($idEvaluacionObjetivo)
    {
        $this->commandPrepare('sp_obtenerEvaluacion_detalle_XidEvaluacionObjetivoCabecera');
        $this->commandAddParameter(':vin_evaluacion_objetivo_id', $idEvaluacionObjetivo);
        return $this->commandGetData();
    }

    public function guardarEvaluacionObjetivoIndividualDetalle($id,$txtObjetivo,$txtPeso,$txtIndicador, $txtIndicadorFormula,$txtMeta,$txtFechaVencimiento, $usuarioId ,$cbo_progreso,$id_evaluacion_objetivo_detalle,$orden,$txtPuntaje,$txtMetaLograda,$txtComentarioRevision)
    {
        $this->commandPrepare('sp_evaluacion_objetivo_detalle_guardar');
        $this->commandAddParameter(':vin_evaluacion_objetivo_id', $id);
        $this->commandAddParameter(':vin_descripcion_objetivo', $txtObjetivo);
        $this->commandAddParameter(':vin_peso', $txtPeso);
        $this->commandAddParameter(':vin_indicador', $txtIndicador);
        $this->commandAddParameter(':vin_indicador_formula', $txtIndicadorFormula);
        $this->commandAddParameter(':vin_meta_esperada', $txtMeta);
        $this->commandAddParameter(':vin_meta_fecha_cumplimiento', $txtFechaVencimiento);
        $this->commandAddParameter(':vin_usuario_creacion', $usuarioId);
        $this->commandAddParameter(':vin_estado', $cbo_progreso);
        $this->commandAddParameter(':vin_id_evaluacion_objetivo_detalle', $id_evaluacion_objetivo_detalle);
        $this->commandAddParameter(':vin_orden', $orden);
        $this->commandAddParameter(':vin_puntaje', $txtPuntaje);
        $this->commandAddParameter(':vin_meta_lograda', $txtMetaLograda);
        $this->commandAddParameter(':vin_comentario_revision', $txtComentarioRevision);
        
        return $this->commandGetData();
    }

    public function obtenerDetalleEvaluacionDetalleXid($idEvaluacionObjetivoDetalle)
    {
        $this->commandPrepare('sp_obtener_detalle_evaluacionDetalleXid');
        $this->commandAddParameter(':vin_objetivo_detalle_id', $idEvaluacionObjetivoDetalle);
        return $this->commandGetData();
    }

    
    public function eliminarEvaluacionObjetivoIndividual($id)
    {
        $this->commandPrepare('sp_evaluacion_objetivo_individual_eliminarXId');
        $this->commandAddParameter(':vin_evaluacion_objetivo_id', $id);
        return $this->commandGetData();
    }

      
    public function actualizarOrdenObjetivoDetalle($id, $orden)
    {
        $this->commandPrepare('sp_actualizar_evaluacion_objetivo_detalle_orden');
        $this->commandAddParameter(':vin_id', $id);
        $this->commandAddParameter(':vin_nueva_orden', $orden);
        return $this->commandGetData();
    }
    public function eliminarEvaluacionObjetivoIndividualDetalle($id)
    {
        $this->commandPrepare('sp_evaluacion_objetivo_individual_detalle_eliminarXId');
        $this->commandAddParameter(':vin_evaluacion_objetivo_detalle_id', $id);
        return $this->commandGetData();
    }
    public function guardarEmailEnvio($destinatario, $asunto, $cuerpo, $intentos = null, $log = null, $cc = null, $bcc = null, $usuario = null)
    {
        $this->commandPrepare('sp_email_envio_guardar');
        $this->commandAddParameter(':vin_destinatario', $destinatario);
        $this->commandAddParameter(':vin_asunto', $asunto);
        $this->commandAddParameter(':vin_cuerpo', $cuerpo);
        $this->commandAddParameter(':vin_intentos', $intentos);
        $this->commandAddParameter(':vin_log', $log);
        $this->commandAddParameter(':vin_cc', $cc);
        $this->commandAddParameter(':vin_bcc', $bcc);
        $this->commandAddParameter(':vin_usuario_creacion', $usuario);
        return $this->commandGetData();
    }
    public function obtenerJefeACargo($id)
    {
        $this->commandPrepare('sp_obtenerJefeACargo');
        $this->commandAddParameter(':empleado_id', $id);
        return $this->commandGetData();
    }

  
    public function obtenerIdPersonaXUsuarioId($id){

        $this->commandPrepare('sp_obtener_IdPersonaXUsuarioId');
        $this->commandAddParameter(':vin_usuario_id', $id);
        return $this->commandGetData();
    }
    public function obtenerUsuarioIdXIdPersona($id){

        $this->commandPrepare('sp_obtener_usuarioIdXIdPersona');
        $this->commandAddParameter(':vin_personaId', $id);
        return $this->commandGetData();
    }

    public function obtenerColaboradoresACargo($id,$empresa_id){

        $this->commandPrepare('sp_obtenerColaboradoresACargo');
        $this->commandAddParameter(':vin_jefe_persona_id', $id);
        $this->commandAddParameter(':vin_empresa_id', $empresa_id);
        return $this->commandGetData();
    }
    public function obtenerXIdPersonaInformacionCargo($id){

        $this->commandPrepare('sp_obtenerXIdPersona_informacionCargo');
        $this->commandAddParameter(':vin_persona_id', $id);
        return $this->commandGetData();
    }
    public function obtenerXIdUsuarioInformacionCargo($id){

        $this->commandPrepare('sp_obtenerXIdUsuario_informacionCargo');
        $this->commandAddParameter(':vin_usuario_id', $id);
        return $this->commandGetData();
    }

    public function obtenerXIdUsuarioInformacionPersona($id){

        $this->commandPrepare('sp_obtenerXIdUsuario_informacionPersona');
        $this->commandAddParameter(':vin_usuario_id', $id);
        return $this->commandGetData();
    }


    public function actualizarEstado3EvaluacionObjetivo($id,$usuarioIdModificador,$motivo)
    {
        $this->commandPrepare('sp_evaluacion_objetivo_actualizar_estado3XId');
        $this->commandAddParameter(':vin_evaluacion_objetivo_id', $id);
        $this->commandAddParameter(':vin_usuarioId', $usuarioIdModificador);
        $this->commandAddParameter(':vin_motivo', $motivo);

        return $this->commandGetData();
    }
   

    public function actualizarEstado2EvaluacionObjetivo($id,$usuarioId)
    {
        $this->commandPrepare('sp_evaluacion_objetivo_actualizar_estado2XId');
        $this->commandAddParameter(':vin_evaluacion_objetivo_detalle_id', $id);
        $this->commandAddParameter(':vin_usuarioId', $usuarioId);
        return $this->commandGetData();
    }

    public function actualizarEstado5EvaluacionObjetivo($id,$usuarioId)
    {
        $this->commandPrepare('sp_evaluacion_objetivo_actualizar_estado5XId');
        $this->commandAddParameter(':vin_evaluacion_objetivo_id', $id);
        $this->commandAddParameter(':vin_usuarioId', $usuarioId);

        return $this->commandGetData();
    }
    public function actualizarEstado6EvaluacionObjetivo($id,$usuarioId)
    {
        $this->commandPrepare('sp_evaluacion_objetivo_actualizar_estado6XId');
        $this->commandAddParameter(':vin_evaluacion_objetivo_id', $id);
        $this->commandAddParameter(':vin_usuarioId', $usuarioId);

        return $this->commandGetData();
    }
    
    public function actualizarEstado7EvaluacionObjetivo($id,$usuarioId)
    {
        $this->commandPrepare('sp_evaluacion_objetivo_actualizar_estado7XId');
        $this->commandAddParameter(':vin_evaluacion_objetivo_id', $id);
        $this->commandAddParameter(':vin_usuarioId', $usuarioId);

        return $this->commandGetData();
    }
    public function actualizarEstado8EvaluacionObjetivo($id,$usuarioId)
    {
        $this->commandPrepare('sp_evaluacion_objetivo_actualizar_estado8XId');
        $this->commandAddParameter(':vin_evaluacion_objetivo_id', $id);
        $this->commandAddParameter(':vin_usuarioId', $usuarioId);

        return $this->commandGetData();
    }
   


    public function obtenerEvaluacionObjetivosXCriteriosEstado5($periodo,$area,$usuarioIds)
    {
        $this->commandPrepare('sp_obtener_evaluacion_objetivoXUsuariosEstado5');
        $this->commandAddParameter(':vin_periodo_id', $periodo);
        $this->commandAddParameter(':vin_area', $area);
        $this->commandAddParameter(':vin_usuario_id', $usuarioIds);

        return $this->commandGetData();
    }
    public function actualizarEstado2EvaluacionObjetivo_detalle($id)
    {
        $this->commandPrepare('sp_evaluacion_objetivo_detalle_actualizar_estado2XId');
        $this->commandAddParameter(':vin_evaluacion_objetivo_id', $id);
        return $this->commandGetData();
    }

    public function actualizarEstadoEvaluacionObjetivoDetalle($idDetalle,$posicionTablero){
        $this->commandPrepare('sp_actualizar_estado_evaluacion_objetivoDetalleXPosicionTablero');
        $this->commandAddParameter(':vin_evaluacion_objetivo_detalle_id', $idDetalle);
        $this->commandAddParameter(':vin_tableroId', $posicionTablero);

        return $this->commandGetData();
    }
  

    public function obtenerEstadosEvaluacionObjetivoDetalle()
    {
        $this->commandPrepare('sp_obtener_accion_estados_evaluacion_objetivo_detalle');
        return $this->commandGetData();
    }
    public function guardarComentario($idEvaluacionObjetivoDetalle,$comentario,$isChecked, $usuarioId)
    {
        $this->commandPrepare('sp_guardar_evaluacion_objetivo_detalle_comentario');
        $this->commandAddParameter(':vin_evaluacion_objetivo_detalle_id', $idEvaluacionObjetivoDetalle);
        $this->commandAddParameter(':vin_comentario', $comentario);
        $this->commandAddParameter(':vin_bandera_estatus_final', $isChecked);
        $this->commandAddParameter(':vin_usuarioId', $usuarioId);

        return $this->commandGetData();
    }
    public function guardarComentarioEvidencia($idComentario,$fileName,$newFileName, $usuarioId)
    {
        $this->commandPrepare('sp_guardar_evaluacion_objetivo_detalle_comentario_evidencia');
        $this->commandAddParameter(':vin_comentario_id', $idComentario);
        $this->commandAddParameter(':vin_fileName', $fileName);
        $this->commandAddParameter(':vin_newFileName', $newFileName);
        $this->commandAddParameter(':vin_usuarioId', $usuarioId);

        return $this->commandGetData();
    }

    public function obtenerComentariosDetalle($id){
        $this->commandPrepare('sp_obtenerComentariosXidEvaluacionObjetivoDetalle_id');
        $this->commandAddParameter(':vin_id', $id);

        return $this->commandGetData();
    }
    public function obtenerEvidenciasPorIdComentario($id){
        $this->commandPrepare('sp_obtenerEvidenciasXComentariosId');
        $this->commandAddParameter(':vin_id', $id);

        return $this->commandGetData();
    }

    public function obtenerXEvaluacionObjetivoDetalleIdComentarioEvidencias($idEvaluacionObjetivo)
    {
        $this->commandPrepare('sp_obtenerEvaluacion_detalle_XidEvaluacionObjetivoCabecera');
        $this->commandAddParameter(':vin_evaluacion_objetivo_id', $idEvaluacionObjetivo);
        return $this->commandGetData();
    }

    public function eliminarEvidenciaXId($id){
        $this->commandPrepare('sp_eliminarEvidenciaXIdComentario');
        $this->commandAddParameter(':vin_id', $id);

        return $this->commandGetData();
    }


    public function obtenerEmailObjetivosVencidos(){
        $this->commandPrepare('sp_obtenerEmailObjetivosVencidos1Dia');
        return $this->commandGetData();
    }
    public function obtenerEmailObjetivosPorVencer15Dias(){
        $this->commandPrepare('sp_obtenerEmailObjetivosPorVencer15dias');
        return $this->commandGetData();
    }

    public function obtenerEstadosLogXIdEvaluacionObjetivo($idEvaluacionObjetivo)
    {
        $this->commandPrepare('sp_obtener_estadosLog_XId_evaluacion_objetivo');

        $this->commandAddParameter(':vin_idEvaluacionObjetivo', $idEvaluacionObjetivo);

        return $this->commandGetData();
    }


    public function obtenerXUsuarioIdPeriodoId_evaluacionAsignada($periodoId, $usuarioId)
    {
        $this->commandPrepare('sp_obtenerXUsuarioIdPeriodoId_evaluacionAsignada');

        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);

        return $this->commandGetData();
    }




}
