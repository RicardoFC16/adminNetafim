<?php

require_once __DIR__ . '/../../modeloNegocio/9box/AsignarEvaluacionNegocio.php';
//require_once __DIR__ . '/../../modeloNegocio/9box/UsuarioNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/AnioNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/PeriodoNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../core/ControladorBase.php';
/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */

/**
 * Description of AsignarEvaluacionControlador
 *
 * @author imagina014
 */
class AsignarEvaluacionControlador extends ControladorBase
{

    //put your code here
    public function obtenerConfiguracionesIniciales()
    {
        $usuarioId = $this->getUsuarioId();
        $tipoEvaluacionId = $this->getParametro('tipoEvaluacion');
        $respuesta = AsignarEvaluacionNegocio::create()->obtenerConfiguracionesIniciales($usuarioId, $tipoEvaluacionId);
        return $respuesta;
    }

    public function obtenerParticipantes()
    {
        $usuarioid = $this->getUsuarioId();
        $categoriaId = $this->getParametro('categoriaId');
        $respuesta = AsignarEvaluacionNegocio::create()->obtenerParticipantes($usuarioid, $categoriaId);
        return $respuesta;
    }

    public function guardarEvaluacion()
    {
        $this->setTransaction();
        $usuarioId = $this->getUsuarioId();
        $participanteId = $this->getParametro('participanteId');
        $categoriaId = $this->getParametro('categoriaId');
        $tipoEvaluacion = $this->getParametro('tipoEvaluacion');
        $respuesta = AsignarEvaluacionNegocio::create()->guardarEvaluacion($usuarioId, $participanteId, $categoriaId, $tipoEvaluacion);
        return $respuesta;
    }
    public function guardarEvaluacionIndividual()
    {
        $this->setTransaction();
        $usuarioId = $this->getUsuarioId();
        $participanteId = $this->getParametro('participanteId');
        $categoriaId = $this->getParametro('categoriaId');
        $tipoEvaluacion = $this->getParametro('tipoEvaluacion');
        $respuesta = AsignarEvaluacionNegocio::create()->guardarEvaluacionIndividual($usuarioId, $participanteId, $categoriaId, $tipoEvaluacion);
        return $respuesta;
    }

    public function eliminarEvaluacion()
    {
        $this->setTransaction();
        $evaluacionId = $this->getParametro('evaluacion_asignada');
        $respuesta = AsignarEvaluacionNegocio::create()->eliminarEvaluacionPeriodoPrueba($evaluacionId);
        return $respuesta;
    }

    public function obtenerEvaluacionesXPeriodo()
    {
        $usuarioId = $this->getUsuarioId();
        $periodoId = $this->getParametro('periodoId');
        $tipoEvaluacion = $this->getParametro('tipoEvaluacion');
        $respuesta = AsignarEvaluacionNegocio::create()->obtenerEvaluacionesXPeriodo($periodoId, $tipoEvaluacion, $usuarioId);
        return $respuesta;
    }
    public function obtenerEvaluacionesEnPeriodoPruebaXPeriodo()
    {
        $usuarioId = $this->getUsuarioId();
        $periodoId = $this->getParametro('periodoId');
        $tipoEvaluacion = $this->getParametro('tipoEvaluacion');
        $respuesta = AsignarEvaluacionNegocio::create()->obtenerEvaluacionesEnPeriodoPruebaXPeriodo($periodoId, $tipoEvaluacion, $usuarioId);
        return $respuesta;
    }

    public function obtenerConfiguracionesAutoevaluacion()
    {
        $usuarioId = $this->getUsuarioId();
        $evaluacionId = $this->getParametro('id');
        $respuesta = AsignarEvaluacionNegocio::create()->obtenerConfiguracionesAutoevaluacion($evaluacionId, $usuarioId);
        return $respuesta;
    }

    public function obtenerConfiguracionesPeriodoPrueba()
    {
        $evaluacionId = $this->getParametro('id');
        $tipoEvaluacion = $this->getParametro('tipoEvaluacion');
        $respuesta = AsignarEvaluacionNegocio::create()->obtenerConfiguracionesPeriodoPrueba($evaluacionId, $tipoEvaluacion);
        return $respuesta;
    }

    public function obtenerConfiguracionesVisualizar()
    {
        $usuarioId = $this->getUsuarioId();
        $evaluacionId = $this->getParametro('id');
        $respuesta = AsignarEvaluacionNegocio::create()->obtenerConfiguracionesVisualizar($evaluacionId, $usuarioId);
        return $respuesta;
    }

    public function obtenerConfiguracionesCalibracion()
    {
        $usuarioId = $this->getUsuarioId();
        $evaluacionId = $this->getParametro('id');
        return AsignarEvaluacionNegocio::create()->obtenerConfiguracionesCalibracion($evaluacionId, $usuarioId);
    }

    public function calibrarCompetencias()
    {
        $this->setTransaction();
        return AsignarEvaluacionNegocio::create()->calibrarCompetencias(
            $this->getParametro('idEvaluacion'),
            $this->getParametro('calibraciones'),
            $this->getParametro('comentario'),
            $this->getUsuarioId());
    }

    public function quitarCalibracionCompetencias()
    {
        $this->setTransaction();
        return AsignarEvaluacionNegocio::create()->quitarCalibracionCompetencias(
            $this->getParametro('idEvaluacion'), $this->getUsuarioId());
    }

    public function verEvaluacionDesempenioGeneral()
    {
        $usuarioId = $this->getUsuarioId();
        $evaluacionId = $this->getParametro('autoEvaluacionId');
        $respuesta = AsignarEvaluacionNegocio::create()->verEvaluacionDesempenioGeneral($evaluacionId, $usuarioId);
        return $respuesta;
    }

    public function obtenerConfiguracionesVisualizarPeriodoPrueba()
    {
        $evaluacionId = $this->getParametro('id');
        $respuesta = AsignarEvaluacionNegocio::create()->obtenerConfiguracionesPeriodoPrueba($evaluacionId);
        return $respuesta;
    }

    public function guardarPreguntas()
    {
        $this->setTransaction();
        $usuario = $this->getUsuarioId();
        $listaPregunta = $this->getParametro('listaPregunta');
        $evaluacionId = $this->getParametro('idEvaluacion');
        $estadoEvaluacion = $this->getParametro('estadoEvaluacion');
        $categoriaIdUsuario = $this->getParametro('categoriaIdUsuario');
        $categoriaIdEvaluacion = $this->getParametro('categoriaIdEvaluacion');
        // si viene  "Null" es cuando la evaluacion es jefe a subordinado pero si veien con el usuarioId es que es el usuario asginado evlauador
        $usuarioIdAsignado = $this->getParametro('usuarioIdAsignado');
        $txtComentario = $this->getParametro('txtComentario');
        $tipoEvaluacion = $this->getParametro('tipoEvaluacion');
        $arrayCapacitaciones = $this->getParametro('arrayCapacitaciones');
        $periodoId = $this->getParametro('periodoId');
        // Archivos de sustento (evaluación de competencias)
        $archivos = $this->getParametro('archivos');

        $respuesta = AsignarEvaluacionNegocio::create()->guardarPreguntas($listaPregunta, $evaluacionId, $estadoEvaluacion, $tipoEvaluacion, $usuario, $categoriaIdUsuario, $categoriaIdEvaluacion,$usuarioIdAsignado,$txtComentario,$archivos);
        if($arrayCapacitaciones){
            $respuesta = AsignarEvaluacionNegocio::create()->guardarCapacitaciones($arrayCapacitaciones, $evaluacionId,$periodoId,$usuarioIdAsignado,$usuario);
        }
        return $respuesta;
    }

    public function obtenerNoRegistradosXPeriodo()
    {
        return AsignarEvaluacionNegocio::create()->obtenerNoRegistradosXPeriodo();
    }

    public function obtenerEvaluacionesXCriterios()
    {
        $usuario = $this->getParametro('usuario_id');
        $nombres = $this->getParametro('usuario');
        $estadoId = $this->getParametro('estado');
        $fecha_inicio = $this->getParametro('fecha_inicio');
        $fecha_fin = $this->getParametro('fecha_fin');
        $respuesta = AsignarEvaluacionNegocio::create()->obtenerEvaluacionesXCriterios($usuario, $estadoId, $fecha_inicio, $fecha_fin, $nombres);
        return $respuesta;
    }

    public function obtenerEstados()
    {
        $respuesta = new stdClass();
        $usuario = $this->getParametro('usuario_id');
        $respuesta->estados = AsignarEvaluacionNegocio::create()->obtenerEstados();
        $respuesta->usuarios = AsignarEvaluacionNegocio::create()->obtenerUsuarios($usuario);

        return $respuesta;
    }

    public function obtenerEvaluacionesPeriodoPrueba()
    {
        $usuarioId = $this->getUsuarioId();
        $estadoId = $this->getParametro('estadoId');
        $fechaInicio = $this->getParametro('fechaInicio');
        $fechaFin = $this->getParametro('fechaFin');
        $nombres = $this->getParametro('persona');
        $respuesta = AsignarEvaluacionNegocio::create()->obtenerEvaluacionesPeriodoPrueba($usuarioId, $estadoId, $fechaInicio, $fechaFin, $nombres);
        return $respuesta;
    }

    public function guardarComentario()
    {
        $evaluacionId = $this->getParametro('idEvaluacion');
        $fortaleza = $this->getParametro('fortaleza');
        $oportunidadMejora = $this->getParametro('oportunidadMejora');

        return $respuesta = AsignarEvaluacionNegocio::create()->guardarComentario($evaluacionId, $fortaleza, $oportunidadMejora);
    }

    public function guardarEvaluadorAsignado(){
        $this->setTransaction();
        $usuarioId = $this->getUsuarioId();
        $idUsuarioAsignado = $this->getParametro('idUsuarioAsignado');
        $evaluacionId = $this->getParametro('idEvaluacionCabecera');
        return $respuesta = AsignarEvaluacionNegocio::create()->guardarEvaluadorAsignado($evaluacionId, $idUsuarioAsignado, $usuarioId);

    }

    /** Archivo de sustento que adjuntó el usuario en su evaluación de competencias. */
    public function descargarArchivoEvaluacion()
    {
        return AsignarEvaluacionNegocio::create()->descargarArchivo($this->getUsuarioId(), $this->getParametro('archivoId'));
    }
}
