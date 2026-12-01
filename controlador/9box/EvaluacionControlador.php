<?php

require_once __DIR__ . '/../../modeloNegocio/9box/EvaluacionNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/UsuarioNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/AnioNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/PeriodoNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../core/ControladorBase.php';

/**
 * Description of PRPControlador
 *
 * @author CHL007
 */
class EvaluacionControlador extends ControladorBase {

    public function getAllUsuarios() {
        $usuarioId = $this->getUsuarioId();
        return UsuarioNegocio::create()->getAllHijos($usuarioId);
    }

    public function getAllAnios() {
        return AnioNegocio::create()->getAll();
    }

    public function getAll() {
        $usuarioId = $this->getUsuarioId();
        return EvaluacionNegocio::create()->getAll(0, $usuarioId);
    }

    public function save() {
        $anioId = $this->getParametro("anioId");
        $usuarioId = $this->getParametro("usuarioId");
        $estado = $this->getParametro("estado");
        $usuarioCreacion = $this->getUsuarioId();

        $this->setCommitTransaction();
        return $this->validateResponse(EvaluacionNegocio::create()->guardarEvaluacionNegocio($anioId, $usuarioId, $estado, $usuarioCreacion));
    }

    public function delete() {
        $id = $this->getParametro("id");
        $this->validateResponse(EvaluacionNegocio::create()->delete($id));
    }

    public function getAllPreguntas() {
        $evaluacionId = $this->getParametro("evaluacionId");
        return EvaluacionNegocio::create()->getAllPreguntas($evaluacionId);
    }

    public function savePreguntas() {
        $preguntas = $this->getParametro("preguntas");
        $evaluacionId = $this->getParametro("evaluacionId");
        $enviar = $this->getParametro("enviar");
        $usuarioCreacion = $this->getUsuarioId();
        // return EvaluacionNegocio::savePreguntas($evaluacionId, $preguntas, $enviar, $usuarioCreacion);
        return EvaluacionNegocio::create()->savePreguntas($evaluacionId, $preguntas, $enviar, $usuarioCreacion);

    }

    //nuevo evaluaciones

    public function obtenerConfiguracionesIniciales() {
        $tipoEvaluacionId = $this->getParametro('tipoEvaluacion');
        $respuesta = EvaluacionNegocio::create()->obtenerConfiguracionesIniciales($tipoEvaluacionId);
        return $respuesta;
    }

    public function obtenerEvaluacionesXCategoria() {
        $categoriaId = $this->getParametro('categoriaId');
        $tipoEvaluacionId = $this->getParametro('tipoEvaluacion');
        return EvaluacionNegocio::create()->obtenerEvaluacionesXCategoria($categoriaId, $tipoEvaluacionId);
    }

    public function obtenerConfiguracionesEvaluacion() {
        $id = $this->getParametro("id");
        $respuesta = EvaluacionNegocio::create()->obtenerConfiguracionesEvaluacion($id);
        return $respuesta;
    }

    public function obtenerPeriodo() {
        $id = $this->getParametro("id");
        $respuesta = PeriodoNegocio::create()->obtenerPeriodoXAnio($id);
        return $respuesta;
    }

    public function guardarEvaluacion() {
        $this->setTransaction();
        $usuarioId = $this->getUsuarioId();
        $evaluacionId = $this->getParametro('idEvaluacion');
        $descripcion = $this->getParametro('descripcion');
        $listaPeriodo = $this->getParametro('listaPeriodo');
        $listaPregunta = $this->getParametro('listaPregunta');
        $listaPreguntaEliminada = $this->getParametro('listaPreguntaEliminada');
        $listaPeriodoEliminado = $this->getParametro('listaPeriodoEliminado');
        $categoriaId = $this->getParametro('categoriaId');
        $tipoEvaluacionId = $this->getParametro('tipoEvaluacion');
        $cargoId = $this->getParametro('cargoId');

        $respuesta = EvaluacionNegocio::create()->guardarEvaluacion($usuarioId, $evaluacionId, $descripcion, $listaPeriodo, $listaPregunta, $listaPreguntaEliminada, $listaPeriodoEliminado, $categoriaId, $tipoEvaluacionId,$cargoId);
        return $respuesta;
    }

    public function eliminarEvaluacion() {
        $this->setTransaction();
        $evaluacionId = $this->getParametro('id');
        $respuesta = EvaluacionNegocio::create()->eliminarEvaluacion($evaluacionId);
        return $respuesta;
    }

    public function obtenerEvaluacionXPeriodoXCategoria() {
        $periodoId = $this->getParametro('periodoId');
        $categoriaId = $this->getParametro('categoriaId');
        $tipoEvaluacionId = $this->getParametro('tipoEvaluacion');
        $respuesta = EvaluacionNegocio::create()->obtenerEvaluacionXPeriodoXCategoria($periodoId, $categoriaId, $tipoEvaluacionId);
        return $respuesta;
    }

    public function obtenerEvaluacionXPeriodo() {
        $periodoId = $this->getParametro('periodoId');
//        $categoriaId = $this->getParametro('categoriaId');
        $tipoEvaluacionId = $this->getParametro('tipoEvaluacion');
        $respuesta = EvaluacionNegocio::create()->obtenerEvaluacionXPeriodo($periodoId, $tipoEvaluacionId);
        return $respuesta;
    }

    public function activarEvaluacionPeriodo() {
        $id = $this->getParametro('id');
        $periodoId = $this->getParametro('periodoId');
        $categoriaId = $this->getParametro('categoriaId');
        $tipoEvaluacionId = $this->getParametro('tipoEvaluacion');
        $cargo = $this->getParametro('cargo');
        $respuesta = EvaluacionNegocio::create()->activarEvaluacionPeriodo($id, $periodoId, $categoriaId, $tipoEvaluacionId,$cargo);
        return $respuesta;
    }

    public function desactivarEvaluacionPeriodo() {
        $id = $this->getParametro('id');
        $tipoEvaluacionId = $this->getParametro('tipoEvaluacion');
        $respuesta = EvaluacionNegocio::create()->desactivarEvaluacionPeriodo($id,$tipoEvaluacionId);
        return $respuesta;
    }

    public function copiarEvaluacionesPeriodo() {
        $this->setTransaction();
        return EvaluacionNegocio::create()->copiarEvaluacionesPeriodo($this->getParametro('origenId'), $this->getParametro('destinoId'),
            $this->getParametro('tipoEvaluacion'), $this->getUsuarioId());
    }

    public function cerrarEvaluacionPeriodo() {
        $id = $this->getParametro('id');
        $respuesta = EvaluacionNegocio::create()->cerrarEvaluacionPeriodo($id);
        return $respuesta;
    }

    /** Matriz 9Box del periodo para dibujarla con su orientacion (vistas/com/util/nine_box.js; la heredan los reportes). */
    public function obtenerMatrizNineBox() {
        return NineBoxNegocio::create()->matriz($this->getParametro('periodoId'));
    }

}
