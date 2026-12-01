<?php

require_once __DIR__ . "/../core/ModeloBase.php";
require_once __DIR__ . "/../enumeraciones/EstadoGenerico.php";
/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */

/**
 * Description of AsignarEvaluacion
 *
 * @author imagina014
 */
class AsignarEvaluacion extends ModeloBase
{

    // estados de la evaluacion 1:Pendiente de auto evaluación, 2:  Pendiente de confirmación, 3:Cerrado
    const CONST_PENDIENTE_AUTOEVALUACION = 1;
    const CONST_PENDIENTE_CONFIRMACION = 9;
    //    CONST CONST_PENDIENTE_PERIODO_PRUEBA= 3;
    const CONST_CERRADO = 3;

    //put your code here
    /**
     * 
     * @return AsignarEvaluacion
     */
    static function create()
    {
        return parent::create();
    }

    public function obtenerConfiguracionesIniciales($usuarioId, $tipoEvaluacionId)
    {
        $this->commandPrepare('sp_asignar_evaluacion_obtenerXTipo');
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        $this->commandAddParameter(':vin_evaluacion_tipo_id', $tipoEvaluacionId);
        return $this->commandGetData();
    }

    public function obtenerConfiguracionesInicialesPeriodoPrueba($usuarioId, $tipoEvaluacionId)
    {
        $this->commandPrepare('sp_asignar_evaluacion_periodo_prueba_obtenerXTipo');
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        $this->commandAddParameter(':vin_evaluacion_tipo_id', $tipoEvaluacionId);
        return $this->commandGetData();
    }

    public function RegistrarPersonaPeriodoPrueba($nro_documento, $fecha_ingreso = null)
    {
        $this->commandPrepare('sp_registrar_persona_periodo_prueba');
        $this->commandAddParameter(':vin_nro_documento', $nro_documento);
        $this->commandAddParameter(':vin_fecha_training', $fecha_ingreso);

        return $this->commandGetData();
    }

    public function obtenerPreguntasXTipoEstado()
    {
        $this->commandPrepare("sp_evaluacion_periodo_prueba_obtener_preguntasXestado");
        return $this->commandGetData();
    }

    public function obtenerNoRegistradosXPeriodo()
    {
        $this->commandPrepare("sp_obtener_participantes_periodo_prueba");
        return $this->commandGetData();
    }
    public function obtenerEvaluacionesEnPeriodoPruebaXPeriodo($periodoId, $tipoEvaluacion, $usuarioId)
    {
        $this->commandPrepare('sp_asignar_evaluacion_Periodo_pruebaObtenerXPeriodo');
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        $this->commandAddParameter(':vin_tipo_evaluacion_id', $tipoEvaluacion);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }

    public function guardarEvaluacionCabecera($estadoEvaluacion, $participanteId, $usuarioId, $evaluacionPotencialId)
    {
        $this->commandPrepare('sp_asignar_evaluacion_guardarCabecera');
        $this->commandAddParameter(':vin_estado_evaluacion_id', $estadoEvaluacion);
        $this->commandAddParameter(':vin_usuario_id', $participanteId);
        $this->commandAddParameter(':vin_usuario_creacion', $usuarioId);
        $this->commandAddParameter(':vin_evaluacion_id', $evaluacionPotencialId);
        return $this->commandGetData();
    }

    public function guardarEvaluacionPeriodoPruebaCabecera($estadoEvaluacion, $participanteId, $usuarioId, $evaluacionPeriodoPruebaPruebaId)
    {
        $this->commandPrepare('sp_asignar_evaluacion_periodo_prueba_guardarCabecera');
        $this->commandAddParameter(':vin_estado_evaluacion_id', $estadoEvaluacion);
        $this->commandAddParameter(':vin_evaluacion_periodo_id', $evaluacionPeriodoPruebaPruebaId);
        $this->commandAddParameter(':vin_persona_id', $participanteId);
        $this->commandAddParameter(':vin_usuario_creacion', $usuarioId);
        return $this->commandGetData();
    }

    public function guardarEvaluacion($estadoEvaluacion, $participanteId, $evaluacionId, $preguntaId, $valor, $usuarioId, $evaluacionAsignadaDetalle)
    {
        $this->commandPrepare('sp_asignar_evaluacion_guardar');
        $this->commandAddParameter(':vin_estado_evaluacion_id', $estadoEvaluacion);
        $this->commandAddParameter(':vin_usuario_id', $participanteId);
        $this->commandAddParameter(':vin_evaluacion_id', $evaluacionId);
        //        $this->commandAddParameter(':vin_evaluacion_cabecera_id', $evaluacionCabeceraId);
        $this->commandAddParameter(':vin_pregunta_id', $preguntaId);
        $this->commandAddParameter(':vin_valor', $valor);
        $this->commandAddParameter(':vin_usuario_creacion_id', $usuarioId);
        $this->commandAddParameter(':vin_evaluacion_asignada_detalle_id', $evaluacionAsignadaDetalle);
        return $this->commandGetData();
    }

    /** Evaluación asignada del colaborador con todas las preguntas de la plantilla y su estado inicial (una llamada). */
    public function generarEvaluacion($participanteId, $evaluacionPeriodoId, $estadoEvaluacion, $usuarioId)
    {
        $this->commandPrepare('sp_evaluacion_asignada_generar');
        $this->commandAddParameter(':vin_usuario_id', $participanteId);
        $this->commandAddParameter(':vin_evaluacion_periodo_id', $evaluacionPeriodoId);
        $this->commandAddParameter(':vin_estado_evaluacion_id', $estadoEvaluacion);
        $this->commandAddParameter(':vin_usuario_creacion', $usuarioId);
        return $this->commandGetData();
    }

    public function guardarEvaluacionPeriodoPrueba($evaluacionCabeceraId, $preguntaId, $valor, $usuarioId, $evaluacionAsignadaDetalle)
    {
        $this->commandPrepare('sp_asignar_evaluacion_periodo_prueba_guardar');
        $this->commandAddParameter(':vin_evaluacion_cabecera_id', $evaluacionCabeceraId);
        $this->commandAddParameter(':vin_pregunta_id', $preguntaId);
        $this->commandAddParameter(':vin_valor', $valor);
        $this->commandAddParameter(':vin_usuario_creacion_id', $usuarioId);
        $this->commandAddParameter(':vin_evaluacion_asignada_detalle_id', $evaluacionAsignadaDetalle);
        return $this->commandGetData();
    }

    public function eliminarEvaluacionesAsignadasXParticipante($evaluacionId)
    {
        $this->commandPrepare('sp_evaluacion_asignada_periodo_prueba_eliminarXParticipante');
        $this->commandAddParameter(':vin_evaluacion_id', $evaluacionId);
        return $this->commandGetData();
    }

    public function eliminarEvaluacionesAsignadasDetalleXParticipante($evaluacionCabeceraId, $preguntaId)
    {
        $this->commandPrepare('sp_evaluacion_asignada_periodo_prueba_detalle_eliminar');
        $this->commandAddParameter(':vin_evaluacion_id', $evaluacionCabeceraId);
        $this->commandAddParameter(':vin_pregunta_id', $preguntaId);
        return $this->commandGetData();
    }

    public function obtenerEvaluacionesXCategoria($categoriaId, $tipoEvaluacion, $usuarioId)
    {
        $this->commandPrepare('sp_asignar_evaluacion_obtenerXCategoriaXTipo');
        $this->commandAddParameter(':vin_categoria_id', $categoriaId);
        $this->commandAddParameter(':vin_tipo_evaluacion_id', $tipoEvaluacion);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }

    public function obtenerEvaluacionesXPeriodo($periodoId, $tipoEvaluacion, $usuarioId)
    {
        $this->commandPrepare('sp_asignar_evaluacion_obtenerXPeriodoXTipo');
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        $this->commandAddParameter(':vin_tipo_evaluacion_id', $tipoEvaluacion);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }

    public function listarEvaluacionesParaCalibrar($periodoId)
    {
        $this->commandPrepare('sp_competencia_calibracion_listar');
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        return $this->commandGetData();
    }

    public function obtenerCabeceraCalibracion($evaluacionId)
    {
        $this->commandPrepare('sp_competencia_calibracion_cabecera');
        $this->commandAddParameter(':vin_evaluacion_asignada_id', $evaluacionId);
        return $this->commandGetData();
    }

    public function listarDetalleCalibracion($evaluacionId)
    {
        $this->commandPrepare('sp_competencia_calibracion_detalle');
        $this->commandAddParameter(':vin_evaluacion_asignada_id', $evaluacionId);
        return $this->commandGetData();
    }

    public function guardarDetalleCalibracion($evaluacionId, $detalleId, $valor, $comentario, $usuarioId)
    {
        $this->commandPrepare('sp_competencia_calibracion_detalle_guardar');
        $this->commandAddParameter(':vin_evaluacion_asignada_id', $evaluacionId);
        $this->commandAddParameter(':vin_detalle_id', $detalleId);
        $this->commandAddParameter(':vin_valor', $valor);
        $this->commandAddParameter(':vin_comentario', $comentario);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }

    /** $evaluador: JEFE, ASIGNADO o AMBOS (COMPETENCIAS_CALIBRACION_EVALUADOR). */
    public function guardarCalibracion($evaluacionId, $evaluador, $comentario, $usuarioId)
    {
        $this->commandPrepare('sp_competencia_calibracion_guardar');
        $this->commandAddParameter(':vin_evaluacion_asignada_id', $evaluacionId);
        $this->commandAddParameter(':vin_evaluador', $evaluador);
        $this->commandAddParameter(':vin_comentario', $comentario);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }

    public function quitarCalibracion($evaluacionId)
    {
        $this->commandPrepare('sp_competencia_calibracion_quitar');
        $this->commandAddParameter(':vin_evaluacion_asignada_id', $evaluacionId);
        return $this->commandGetData();
    }

    public function obtenerAsignarEvaluacionCabeceraXId($evaluacionId)
    {
        $this->commandPrepare('sp_asignar_evaluacion_obtenerCabeceraXId');
        $this->commandAddParameter(':vin_asignar_evaluacion_id', $evaluacionId);
        return $this->commandGetData();
    }

    public function obtenerAsignarEvaluacionPeriodoPruebaCabeceraXId($evaluacionId)
    {
        $this->commandPrepare('sp_asignar_evaluacion_periodo_prueba_obtenerCabeceraXId');
        $this->commandAddParameter(':vin_asignar_evaluacion_id', $evaluacionId);
        return $this->commandGetData();
    }

    public function obtenerAsignarEvaluacionXId($evaluacionId)
    {
        $this->commandPrepare('sp_asignar_evaluacion_obtenerXId');
        $this->commandAddParameter(':vin_asignar_evaluacion_id', $evaluacionId);
        return $this->commandGetData();
    }

    public function obtenerAsignarEvaluacionPeriodoPruebaXId($evaluacionId)
    {
        $this->commandPrepare('sp_asignar_evaluacion_periodo_prueba_obtenerXId');
        $this->commandAddParameter(':vin_asignar_evaluacion_id', $evaluacionId);
        return $this->commandGetData();
    }

    public function obtenerAsignarEvaluacion($evaluacionId)
    {
        $this->commandPrepare('sp_asignar_evaluacion_obtenerXId');
        $this->commandAddParameter(':vin_asignar_evaluacion_id', $evaluacionId);
        return $this->commandGetData();
    }

    public function guardarPreguntas($valor, $idPregunta, $tipoEvaluacion = null, $usuario, $categoriaIdUsuario, $categoriaIdEvaluacion, $comentario = null)
    {
        $this->commandPrepare('sp_evaluacion_asignada_guardar');
        $this->commandAddParameter(':vin_valor', $valor);
        $this->commandAddParameter(':vin_pregunta_id', $idPregunta);
        $this->commandAddParameter(':vin_evaluacion_tipo_id', $tipoEvaluacion);
        $this->commandAddParameter(':vin_usuario_id', $usuario);
        $this->commandAddParameter(':vin_categoria_id_usuario', $categoriaIdUsuario);
        $this->commandAddParameter(':vin_categoria_id_evaluacion', $categoriaIdEvaluacion);
        $this->commandAddParameter(':vin_comentario', $comentario);
        return $this->commandGetData();
    }

    public function actualizarCierreContrato($valor, $evaluacionId)
    {
        $this->commandPrepare('sp_evaluacion_periodo_prueba_actualizar_cierre_contrato');
        $this->commandAddParameter(':vin_valor', $valor);
        $this->commandAddParameter(':vin_evaluacion_id', $evaluacionId);
        return $this->commandGetData();
    }

    public function consultaResultados($evaluacionId, $idPregunta)
    {
        $this->commandPrepare('sp_evaluacion_asignada_obtenerResultados');
        $this->commandAddParameter(':vin_pregunta_id', $idPregunta);
        $this->commandAddParameter(':vin_asignar_evaluacion_id', $evaluacionId);
        return $this->commandGetData();
    }

    public function actualizarEstadoEvaluacion($estadoEvaluacion, $evaluacionId, $tipoEvaluacion, $usuario)
    {
        $this->commandPrepare('sp_evaluacion_asignada_actualizar_estado');
        $this->commandAddParameter(':vin_estado_evaluacion_id', $estadoEvaluacion);
        $this->commandAddParameter(':vin_evaluacion_id', $evaluacionId);
        $this->commandAddParameter(':vin_tipo_evaluacion', $tipoEvaluacion);
        $this->commandAddParameter(':vin_usuario_id', $usuario);
        return $this->commandGetData();
    }

    public function obtenerDatosPersona($idPregunta)
    {
        $this->commandPrepare('sp_evaluacion_asignada_obtener_persona');
        $this->commandAddParameter(':vin_evaluacion_asignada_id', $idPregunta);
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

    public function actualizarIntentos($emailId)
    {
        $this->commandPrepare('sp_email_envio_actualizarIntentos');
        $this->commandAddParameter(':vin_email_envio_id', $emailId);
        return $this->commandGetData();
    }

    public function logActividad($emailId, $contenido)
    {
        $this->commandPrepare('sp_email_envio_logActividad');
        $this->commandAddParameter(':vin_email_envio_id', $emailId);
        $this->commandAddParameter(':vin_contenido', $contenido);
        return $this->commandGetData();
    }

    public function actualizarEstadoEnviado($emailId)
    {
        $this->commandPrepare('sp_email_envio_actualizarEstado');
        $this->commandAddParameter(':vin_email_envio_id', $emailId);
        return $this->commandGetData();
    }

    public function ObtenerRevisor($usuario)
    {
        $this->commandPrepare('sp_evaluacion_asignada_obtenerRevisor');
        $this->commandAddParameter(':vin_usuario_id', $usuario);
        return $this->commandGetData();
    }

    public function obtenerEvaluacionAsignadaXEvaluacion($idEvaluacion)
    {
        $this->commandPrepare('sp_evaluacion_asignada_obtenerXEvaluacion');
        $this->commandAddParameter(':vin_evaluacion_id', $idEvaluacion);
        return $this->commandGetData();
    }

    public function obtenerEvaluacionAsignadaCerradaXEvaluacion($idEvaluacion)
    {
        $this->commandPrepare('sp_evaluacion_asignada_cerrada_obtenerXEvaluacion');
        $this->commandAddParameter(':vin_evaluacion_id', $idEvaluacion);
        return $this->commandGetData();
    }

    public function obtenerEvaluacionAsignadaXEvaluacionPeriodo($id)
    {
        $this->commandPrepare('sp_evaluacion_asignada_obtenerXEvaluacionPeriodo');
        $this->commandAddParameter(':vin_evaluacion_periodo_id', $id);
        return $this->commandGetData();
    }
    public function obtenerEvaluacionAsignadaNoFinalizadaXEvaluacionPeriodo($id)
    {
        $this->commandPrepare('sp_evaluacion_asignada_obtenerNoFinalizadaXEvaluacionPeriodo');
        $this->commandAddParameter(':vin_evaluacion_periodo_id', $id);
        return $this->commandGetData();
    }

    public function obtenerEvaluacionesXCriterios($usuario, $estadoId = null, $fecha_inicio = null, $fecha_fin = null, $nombres = null)
    {
        $this->commandPrepare('sp_evaluacion_periodo_prueba_obtenerXCriterios');
        $this->commandAddParameter(':vin_usuario', $usuario);
        $this->commandAddParameter(':vin_estado_id', $estadoId);
        $this->commandAddParameter(':vin_fecha_inicio', $fecha_inicio);
        $this->commandAddParameter(':vin_fecha_fin', $fecha_fin);
        $this->commandAddParameter(':vin_nombres', $nombres);

        return $this->commandGetData();
    }

    public function obtenerEstados()
    {
        $this->commandPrepare('sp_evaluacion_periodo_prueba_obtenerEstados');
        return $this->commandGetData();
    }

    public function obtenerUsuarios($usuario)
    {
        $this->commandPrepare('sp_evaluacion_periodo_prueba_usuariosXSubordinados');
        $this->commandAddParameter(':vin_usuario_id', $usuario);
        return $this->commandGetData();
    }

    public function obtenerEvaluacionesPeriodoPrueba($usuarioId, $estadoId = null, $fecha_inicio = null, $fecha_fin = null, $nombres = null)
    {
        $this->commandPrepare('sp_evaluacion_periodo_prueba_obtenerEvaluaciones');
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        $this->commandAddParameter(':vin_estado_id', $estadoId);
        $this->commandAddParameter(':vin_fecha_inicio', $fecha_inicio);
        $this->commandAddParameter(':vin_fecha_fin', $fecha_fin);
        $this->commandAddParameter(':vin_nombres', $nombres);
        return $this->commandGetData();
    }

    public function guardarComentario($evaluacionId, $fortaleza, $oportunidadMejora)
    {
        $this->commandPrepare('sp_evaluacion_asignada_actualizarFortalezaOportunidad');
        $this->commandAddParameter(':vin_evaluacion_id', $evaluacionId);
        $this->commandAddParameter(':vin_fortaleza', $fortaleza);
        $this->commandAddParameter(':vin_oportunidad_mejora', $oportunidadMejora);
        return $this->commandGetData();
    }

    public function guardarEvaluadorAsignado($evaluacionId, $idUsuarioAsignado){
        $this->commandPrepare('sp_guardar_evaluador_asignado');
        $this->commandAddParameter(':vin_asignado_usuario_id', $idUsuarioAsignado);
        $this->commandAddParameter(':vin_evaluacion_id', $evaluacionId);
        return $this->commandGetData();
    }
    public function guardarPreguntasAsignado($valor, $idPregunta, $tipoEvaluacion = null, $usuario, $categoriaIdUsuario, $categoriaIdEvaluacion, $comentario = null)
    {
        $this->commandPrepare('sp_evaluacion_asignada_guardar_asignado');
        $this->commandAddParameter(':vin_valor', $valor);
        $this->commandAddParameter(':vin_pregunta_id', $idPregunta);
        $this->commandAddParameter(':vin_evaluacion_tipo_id', $tipoEvaluacion);
        $this->commandAddParameter(':vin_usuario_id', $usuario);
        $this->commandAddParameter(':vin_categoria_id_usuario', $categoriaIdUsuario);
        $this->commandAddParameter(':vin_categoria_id_evaluacion', $categoriaIdEvaluacion);
        $this->commandAddParameter(':vin_comentario', $comentario);
        return $this->commandGetData();
    }
    public function obtenerInformacionEvaluacion($id)
    {
        $this->commandPrepare('sp_evaluacion_asignada_obtener_informacionXid');
        $this->commandAddParameter(':vin_evaluacionId', $id);

        return $this->commandGetData();
    }
    public function guardarEvaluacionEstado($evaluacionId, $estadoEvaluacion  , $usuarioId )
    {
        $this->commandPrepare('sp_asignar_evaluacion_estado_guardar');
        $this->commandAddParameter(':vin_evaluacion_id', $evaluacionId);
        $this->commandAddParameter(':vin_estado_evaluacion_id', $estadoEvaluacion);
        $this->commandAddParameter(':vin_usuario_creacion_id', $usuarioId);
        return $this->commandGetData();
    }

    public function actualizarEvaluacionAsignadaEstado($evaluacionId  , $usuarioId){
        $this->commandPrepare('sp_evaluacion_asignada_estado_update');
        $this->commandAddParameter(':vin_evaluacion_asignadaId', $evaluacionId);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }
    
    public function actualizarEvaluacionEstadoFinalizado($evaluacionId  , $usuarioId){
        $this->commandPrepare('sp_evaluacion_estado_update');
        $this->commandAddParameter(':vin_evaluacion_asignadaId', $evaluacionId);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }

    public function actualizarEvaluacionCabeceraComentario($evaluacionId, $comentario, $tipoComentario) {
        $this->commandPrepare('sp_evaluacion_updateComentarioCabecera');
        $this->commandAddParameter(':vin_evaluacionId', $evaluacionId);
        $this->commandAddParameter(':vin_comentario', $comentario);
        $this->commandAddParameter(':vin_tipoComentario', $tipoComentario); // Parámetro adicional
        return $this->commandGetData();
    }
    public function guardarCapacitacion($nombre,$descripcion,$justificacion,$evaluacionId,$periodoId , $evaluadorTipo,$usuarioCreacion){
        $this->commandPrepare('sp_capacitacion_insert');
        $this->commandAddParameter(':vin_nombre', $nombre);
        $this->commandAddParameter(':vin_descripcion', $descripcion);
        $this->commandAddParameter(':vin_justificacion', $justificacion);
        $this->commandAddParameter(':vin_evaluacionId', $evaluacionId);
        $this->commandAddParameter(':vin_periodoId', $periodoId); // Parámetro adicional
        $this->commandAddParameter(':vin_evaluadorTipo', $evaluadorTipo); // Parámetro adicional
        $this->commandAddParameter(':vin_usuarioCreacion', $usuarioCreacion); // Parámetro adicional
        return $this->commandGetData();
    }

    public function obtenerCapacitacionesXEvaluacionId($evaluacionId)
    {
        $this->commandPrepare('sp_obtener_capacitacionesXEvaluacionId');
        $this->commandAddParameter(':vin_evaluacionId', $evaluacionId);
        return $this->commandGetData();
    }

    /* Archivos de sustento de la evaluación (evaluacion_asignada_archivo) */

    public function guardarArchivo($evaluacionId, $nombre, $archivo, $tamano, $usuarioId)
    {
        $this->commandPrepare('sp_evaluacion_asignada_archivo_guardar');
        $this->commandAddParameter(':vin_evaluacion_asignada_id', $evaluacionId);
        $this->commandAddParameter(':vin_nombre', $nombre);
        $this->commandAddParameter(':vin_archivo', $archivo);
        $this->commandAddParameter(':vin_tamano', $tamano);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }

    /** Archivos de la evaluación; $usuarioId null = de todos los evaluadores. */
    /** Quién registró la evaluación de jefe (usuario_id, nombres, fecha) y si $usuarioId es hoy el líder directo (es_lider). */
    public function obtenerJefeRegistrado($evaluacionId, $usuarioId)
    {
        $this->commandPrepare('sp_evaluacion_jefe_registrado');
        $this->commandAddParameter(':vin_evaluacion_asignada_id', $evaluacionId);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }

    public function listarArchivos($evaluacionId, $usuarioId = null)
    {
        $this->commandPrepare('sp_evaluacion_asignada_archivos');
        $this->commandAddParameter(':vin_evaluacion_asignada_id', $evaluacionId);
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }

    public function obtenerArchivo($archivoId)
    {
        $this->commandPrepare('sp_evaluacion_asignada_archivo_obtener');
        $this->commandAddParameter(':vin_id', $archivoId);
        return $this->commandGetData();
    }
}
