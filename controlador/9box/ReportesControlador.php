<?php

require_once __DIR__ . '/EvaluacionControlador.php';
require_once __DIR__ . '/../../modeloNegocio/9box/EvaluacionNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/EvaluacionFuncionNegocio.php';
require_once __DIR__ . '/../../modelo/9box/Objetivo.php';
require_once __DIR__ . '/../../modeloNegocio/9box/AnioNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/UsuarioNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/AsignarEvaluacionNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/ReportesNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';

/**
 * Description of PRPControlador
 *
 * @author CHL007
 */
class ReportesControlador extends EvaluacionControlador
{

    //put your code here
    public function reporteGetInmediato()
    {
        $usuarioId = $this->getParametro("usuarioId");
        if (ObjectUtil::isEmpty($usuarioId)) {
            $usuarioId = $this->getUsuarioId();
        }
        return EvaluacionNegocio::create()->reporteGetInmediato($usuarioId);
    }

    public function reporteGetTotal()
    {
        $usuarioId = $this->getParametro("usuarioId");
        if (ObjectUtil::isEmpty($usuarioId)) {
            $usuarioId = $this->getUsuarioId();
        }
        return EvaluacionNegocio::create()->reporteGetTotal($usuarioId);
    }

    public function reporteGetRRHH()
    {
        $usuarioId = $this->getUsuarioId();
        return EvaluacionNegocio::create()->reporteGetRRHH($usuarioId);
    }

    public function reporteGetNineBox()
    {
        $evaluacionValor = $this->getParametro("evaluacionValor");
        $prpValor = $this->getParametro("prpValor");
        return EvaluacionNegocio::create()->reporteGetNineBox($evaluacionValor, $prpValor);
    }

    public function updateComentario()
    {
        $evaluacionId = $this->getParametro("evaluacionId");
        $comentario = $this->getParametro("comentario");
        return EvaluacionNegocio::create()->updateComentario($evaluacionId, $comentario);
    }

    public function getAllAnios()
    {
        return AnioNegocio::create()->getAll();
    }

    public function graficoGetInmediato()
    {
        $usuarioId = $this->getParametro("usuarioId");
        if (ObjectUtil::isEmpty($usuarioId) || $usuarioId == 0) {
            $usuarioId = $this->getUsuarioId();
        }
        return EvaluacionNegocio::create()->graficoGetInmediato($usuarioId, $this->getParametro("anioId"));
    }

    public function graficoGetTotal()
    {
        $usuarioId = $this->getParametro("usuarioId");
        if (ObjectUtil::isEmpty($usuarioId) || $usuarioId == 0) {
            $usuarioId = $this->getUsuarioId();
        }
        return EvaluacionNegocio::create()->graficoGetTotal($usuarioId, $this->getParametro("anioId"));
    }

    public function getAllUsuarios()
    {
        $usuarioId = $this->getUsuarioId();
        return UsuarioNegocio::create()->getAllRegistrador($usuarioId);
    }

    // nuevas funciones

    public function obtenerConfiguracionesIniciales()
    {
        $usuarioId = $this->getUsuarioId();
        $respuesta = ReportesNegocio::create()->obtenerConfiguracionesIniciales($usuarioId);
        return $respuesta;
    }

    public function obtenerReporteXPeriodo()
    {
        $usuarioId = $this->getUsuarioId();
        $periodoId = $this->getParametro('periodoId');
        return $respuesta = ReportesNegocio::create()->obtenerReporteXPeriodo($periodoId, $usuarioId);
    }

    public function obtenerReporteXPeriodoInmediato()
    {
        $usuarioId = $this->getUsuarioId();
        $periodoId = $this->getParametro('periodoId');
        return $respuesta = ReportesNegocio::create()->obtenerReporteXPeriodoInmediato($periodoId, $usuarioId);
    }

    public function obtenerReporteXPeriodoEvaluacionPeriodoPrueba()
    {
        $usuarioId = $this->getUsuarioId();
        $periodoId = $this->getParametro('periodoId');
        return $respuesta = ReportesNegocio::create()->obtenerReporteXPeriodoEvaluacionPeriodoPrueba($periodoId, $usuarioId);
    }

    public function obtenerReporteXPeriodoInmediatoRRHH()
    {
        $usuarioId = $this->getParametro('usuarioId');
        $periodoId = $this->getParametro('periodoId');
        return $respuesta = ReportesNegocio::create()->obtenerReporteXPeriodoInmediato($periodoId, $usuarioId);
    }

    public function obtenerReporteXPeriodoTotal()
    {
        $usuarioId = $this->getUsuarioId();
        $periodoId = $this->getParametro('periodoId');
        return $respuesta = ReportesNegocio::create()->obtenerReporteXPeriodoTotal($periodoId, $usuarioId);
    }

    public function obtenerReporteXPeriodoTotalRRHH()
    {
        $usuarioId = $this->getParametro('usuarioId');
        $periodoId = $this->getParametro('periodoId');
        return $respuesta = ReportesNegocio::create()->obtenerReporteXPeriodoTotal($periodoId, $usuarioId);
    }

    public function obtenerConfiguracionesVisualizar()
    {
        $usuarioId = $this->getUsuarioId();
        $evaluacionId = $this->getParametro('id');
        /* $respuesta = AsignarEvaluacionNegocio::create()->obtenerConfiguracionesAutoevaluacion($evaluacionId, $usuarioId); */
        $respuesta = AsignarEvaluacionNegocio::create()->obtenerConfiguracionesAutoevaluacionEvaluadoPorJefe($evaluacionId, $usuarioId);
        return $respuesta;
    }

    public function obtenerConfiguracionesVisualizarPotencialOperarios()
    {
        $usuarioId = $this->getUsuarioId();
        $evaluacionId = $this->getParametro('id');
        /* $respuesta = AsignarEvaluacionNegocio::create()->obtenerConfiguracionesAutoevaluacion($evaluacionId, $usuarioId); */
        $respuesta = AsignarEvaluacionNegocio::create()->obtenerConfiguracionesAutoevaluacionEvaluadoPorJefe($evaluacionId, $usuarioId);
        return $respuesta;
    }


    public function obtenerConfiguracionesVisualizarPeriodoPrueba()
    {
        $evaluacionId = $this->getParametro('id');
        $respuesta = AsignarEvaluacionNegocio::create()->obtenerConfiguracionesPeriodoPrueba($evaluacionId);
        return $respuesta;
    }

    public function reporteObtenerNineBox()
    {
        $evaluacionDesempenio = $this->getParametro("evaluacionDesempenio");
        $evaluacionPotencial = $this->getParametro("evaluacionPotencial");
        // Período del reporte: el 9Box se clasifica con la configuración de ese período (vacío = período abierto)
        $periodoId = $this->getParametro("periodoId");
        return EvaluacionNegocio::create()->reporteObtenerNineBox($evaluacionDesempenio, $evaluacionPotencial, $periodoId);
    }

    public function reporteObtenerNineBoxDetallado()
    {
        $evaluacionDesempenio = $this->getParametro("evaluacionDesempenio");
        $evaluacionPotencial = $this->getParametro("evaluacionPotencial");
        $usuarioId = $this->getParametro("usuarioId");
        $evaluacionDesempenioId = $this->getParametro("evaluacionDesempenioId");
        $evaluacionPotencialId = $this->getParametro("evaluacionPotencialId");
        $periodoId = $this->getParametro("periodoId");

        return EvaluacionNegocio::create()->reporteObtenerNineBoxDetallado($evaluacionDesempenio, $evaluacionPotencial, $usuarioId,  $evaluacionDesempenioId, $evaluacionPotencialId, $periodoId);
    }

    public function obtenerReporteXPeriodoRRHH()
    {
        $usuarioId = $this->getUsuarioId();
        $periodoId = $this->getParametro('periodoId');
        $areaId = $this->getParametro('areaId');
        $subAreaId = $this->getParametro('subAreaId');
        $colaboradorId = $this->getParametro('colaboradorId');
        $estadoDesempeñoId = $this->getParametro('estadoDesempeñoId');
        $estadoPotencialId = $this->getParametro('estadoPotencialId');
        return $respuesta = ReportesNegocio::create()->obtenerReporteXPeriodoRRHH($periodoId, $usuarioId,$areaId,$subAreaId,$colaboradorId,$estadoDesempeñoId,$estadoPotencialId,
            $this->getParametro('estrategica'), $this->getParametro('estadoFuncion'));
    }

    public function obtenerReporteXPeriodoDesempenio()
    {
        $usuarioId = $this->getUsuarioId();
        $periodoId = $this->getParametro('periodoId');
        return $respuesta = ReportesNegocio::create()->obtenerReporteXPeriodoDesempenio($periodoId, $usuarioId);
    }

    public function guardarComentario()
    {
        $evaluacionId = $this->getParametro('idEvaluacion');
        $comentario = $this->getParametro('comentario');
        return $respuesta = ReportesNegocio::create()->guardarComentario($evaluacionId, $comentario);
    }

    public function obtenerGraficoInmediato()
    {
        $usuarioId = $this->getUsuarioId();
        $periodo = $this->getParametro('periodoId');
        return EvaluacionNegocio::create()->obtenerGraficoInmediato($usuarioId, $periodo);
    }

    public function obtenerGraficoTotal()
    {
        $usuarioId = $this->getUsuarioId();
        $periodo = $this->getParametro('periodoId');
        return EvaluacionNegocio::create()->obtenerGraficoTotal($usuarioId, $periodo);
    }

    public function obtenerGraficoRRHH()
    {
        $usuarioId = $this->getUsuarioId();
        $periodo = $this->getParametro('periodoId');
        return EvaluacionNegocio::create()->obtenerGraficoRRHH($usuarioId, $periodo, $this->getParametro('estrategica'));
    }

    /** Evaluacion de funciones en solo lectura (visor compartido con Ev. Funciones). */
    public function obtenerEvaluacionFuncion()
    {
        return EvaluacionFuncionNegocio::create()->consultar($this->getUsuarioId(), $this->getParametro('evaluacionId'));
    }

    public function visualizarEvaluacionObjetivoDetalles(){
        $id = $this->getParametro('idEvaluacionObjetivoCabecera');
        $respuesta = Objetivo::create()->obtenerEvaluacionObjetivoDetalle( $id);
        return $respuesta ;
    }

    public function obtenerConfiguracionesInicialesGrafico()
    {
        $usuarioId = $this->getUsuarioId();
        $respuesta = ReportesNegocio::create()->obtenerConfiguracionesInicialesGrafico($usuarioId);
        return $respuesta;
    }

    public function obtenerGraficoPorColaborador(){
        $usuarioId = $this->getUsuarioId();
        $colaboradorId = $this->getParametro('colaboradorId');
        $respuesta = ReportesNegocio::create()->obtenerGraficoPorColaborador($colaboradorId);
        return $respuesta;
    }

    public function obtenerConfiguracionesInicialesCapacitacion()
    {
        $respuesta = ReportesNegocio::create()->obtenerConfiguracionesInicialesCapacitacion();
        return $respuesta;
    }
    public function obtenerCapacitacionesXFiltros()  {
        $usuarioId = $this->getUsuarioId();
        $colaboradorId = $this->getParametro('colaboradorId');
        $periodoId = $this->getParametro('periodoId');
        $respuesta = ReportesNegocio::create()->obtenerCapacitacionesXFiltros($colaboradorId,$periodoId);
        return $respuesta;
    }
    public function obtenerCapacitacionesXId(){
        $id = $this->getParametro('id');
        $respuesta = ReportesNegocio::create()->obtenerCapacitacionesXId($id);
        return $respuesta;
    }

    public function exportarExcelCapacitaciones()
    {
        $this->setTransaction();
        $usuarioId = $this->getUsuarioId();

        $usuarioId = $this->getUsuarioId();
        $colaboradorId = $this->getParametro('colaboradorId');
        $periodoId = $this->getParametro('periodoId');
        $respuesta = ReportesNegocio::create()->obtenerCapacitacionesXFiltros($colaboradorId,$periodoId);

        return ReportesNegocio::create()->exportarExcelCapacitaciones($respuesta);
    }


    public function exportarExcelTalentoHumano()
    {
        $usuarioId = $this->getUsuarioId();
        $periodoId = $this->getParametro('periodoId');
        $areaId = $this->getParametro('areaId');
        $subAreaId = $this->getParametro('subAreaId');
        $colaboradorId = $this->getParametro('colaboradorId');
        $estadoDesempeñoId = $this->getParametro('estadoDesempeñoId');
        $estadoPotencialId = $this->getParametro('estadoPotencialId');
        $tipo = $this->getParametro('tipo');
        $respuesta = ReportesNegocio::create()->exportarExcelTalentoHumano($periodoId, $usuarioId,$areaId,$subAreaId,$colaboradorId,$estadoDesempeñoId,$estadoPotencialId,$tipo,
            $this->getParametro('estrategica'), $this->getParametro('estadoFuncion'));
        return $respuesta ;
    }

    /** Archivo de sustento de una evaluación de competencias (visor de los reportes). */
    public function descargarArchivoEvaluacion()
    {
        return AsignarEvaluacionNegocio::create()->descargarArchivo($this->getUsuarioId(), $this->getParametro('archivoId'), false);
    }

}
