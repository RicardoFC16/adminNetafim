<?php

require_once __DIR__ . '/../../modeloNegocio/9box/ReportesNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/EvaluacionNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/EvaluacionFuncionNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/AnioNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/AsignarEvaluacionNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../core/ControladorBase.php';

/**
 * Description of PRPControlador
 *
 * @author CHL007
 */
class ReporteEstructuraControlador extends ControladorBase
{

    //put your code here
    public function obtenerEstructuraOrganizacional()
    {
        $usuarioId = $this->getUsuarioId();
        $periodoId = $this->getParametro("periodoId");
        return ReportesNegocio::create()->obtenerEstructuraOrganizacional($usuarioId, $periodoId);
    }

    public function reporteGetInmediatoEO()
    {
        $organizacionId = $this->getParametro("organizacionId");
        return ReportesNegocio::create()->reporteGetInmediatoEO($organizacionId);
    }

    public function reporteGetTotalEO()
    {
        $organizacionId = $this->getParametro("organizacionId");
        return ReportesNegocio::create()->reporteGetTotalEO($organizacionId);
    }

    public function reporteGetNineBox()
    {
        $evaluacionValor = $this->getParametro("evaluacionValor");
        $prpValor = $this->getParametro("prpValor");
        return EvaluacionNegocio::create()->reporteGetNineBox($evaluacionValor, $prpValor);
    }

    public function graficoGetInmediatoEO()
    {
        $organizacionId = $this->getParametro("organizacionId");
        return ReportesNegocio::create()->graficoGetInmediatoEO($organizacionId, $this->getParametro("anioId"));
    }

    public function getAllAnios()
    {
        return AnioNegocio::create()->getAll();
    }

    public function graficoGetTotalEO()
    {
        $organizacionId = $this->getParametro("organizacionId");
        return ReportesNegocio::create()->graficoGetTotalEO($organizacionId, $this->getParametro("anioId"));
    }

    public function obtenerConfiguracionesInicialArbol()
    {
        $respuesta = ReportesNegocio::create()->obtenerConfiguracionesInicialArbol();
        return $respuesta;
    }

    public function obtenerConfiguracionesReporteInmediato()
    {
        $usuarioId = $this->getUsuarioId();

        $respuesta = ReportesNegocio::create()->obtenerConfiguracionesIniciales($usuarioId);
        return $respuesta;
    }
    public function obtenerConfiguracionesReporteTotal()
    {
        $usuarioId = $this->getUsuarioId();

        $respuesta = ReportesNegocio::create()->obtenerConfiguracionesIniciales($usuarioId);
        return $respuesta;
    }
    public function obtenerConfiguracionesGraficoInmediato()
    {
        $usuarioId = $this->getUsuarioId();
        
        $respuesta = ReportesNegocio::create()->obtenerConfiguracionesIniciales($usuarioId);
        return $respuesta;
    }
    public function obtenerConfiguracionesGraficoTotal()
    {
        $usuarioId = $this->getUsuarioId();

        $respuesta = ReportesNegocio::create()->obtenerConfiguracionesIniciales($usuarioId);
        return $respuesta;
    }

    public function obtenerReporteInmediatoXPeriodo()
    {
        $periodoId = $this->getParametro('periodoId');
        $usuario = $this->params;
        $usuarioId = $usuario['usuario_id'];
        $tipo = $this->getParametro('tipo');
        $id = $this->getParametro('id');
        return EvaluacionNegocio::create()->obtenerReporteInmediato($periodoId, $tipo, $id, $usuarioId);
    }
    public function obtenerReporteTotalXPeriodo()
    {
        $periodoId = $this->getParametro('periodoId');
        $tipo = $this->getParametro('tipo');
        $id = $this->getParametro('id');
        return EvaluacionNegocio::create()->obtenerReporteTotalXPeriodo($periodoId, $tipo, $id);
    }

    public function obtenerGraficoInmediatoXPeriodo()
    {
        $periodoId = $this->getParametro('periodoId');
        $tipo = $this->getParametro('tipo');
        $id = $this->getParametro('id');
        $usuario = $this->params;
        $usuarioId = $usuario['usuario_id'];
        return EvaluacionNegocio::create()->obtenerGraficoInmediatoXPeriodo($periodoId, $tipo, $id, $usuarioId);
    }
    public function obtenerGraficoTotalXPeriodo()
    {
        $periodoId = $this->getParametro('periodoId');
        $tipo = $this->getParametro('tipo');
        $id = $this->getParametro('id');
        return EvaluacionNegocio::create()->obtenerGraficoTotalXPeriodo($periodoId, $tipo, $id);
    }

    public function obtenerConfiguracionesVisualizar()
    {
        $evaluacionId = $this->getParametro('id');
        $respuesta = AsignarEvaluacionNegocio::create()->obtenerConfiguracionesAutoevaluacionEvaluadoPorJefe($evaluacionId);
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
    public function reporteObtenerNineBox()
    {
        $evaluacionDesempenio = $this->getParametro("evaluacionDesempenio");
        $evaluacionPotencial = $this->getParametro("evaluacionPotencial");
        // Período del reporte: el 9Box se clasifica con la configuración de ese período (vacío = período abierto)
        $periodoId = $this->getParametro("periodoId");
        return EvaluacionNegocio::create()->reporteObtenerNineBox($evaluacionDesempenio, $evaluacionPotencial, $periodoId);
    }
    /** Matriz 9Box del periodo para dibujarla con su orientacion (vistas/com/util/nine_box.js). */
    public function obtenerMatrizNineBox()
    {
        return NineBoxNegocio::create()->matriz($this->getParametro('periodoId'));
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

    /** Archivo de sustento de una evaluación de competencias (visor de los reportes). */
    public function descargarArchivoEvaluacion()
    {
        return AsignarEvaluacionNegocio::create()->descargarArchivo($this->getUsuarioId(), $this->getParametro('archivoId'), false);
    }
}
