<?php

include_once __DIR__ . '/../../modelo/RegistroPersonaPeriodoPrueba.php';
include_once __DIR__ . '/../../modelo/9box/ConsultaSql.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';
require_once __DIR__ . '/../../modeloNegocio/9box/PeriodoNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/AsignarEvaluacionNegocio.php';
require_once __DIR__ . '/../../modelo/9box/AsignarEvaluacion.php';
require_once __DIR__ . '/../../util/DateUtil.php';

class RegistroPersonaPeriodoPrueba extends ModeloNegocioBase {

    /**
     * 
     * @return MainPersonaNegocio
     */
    static function create() {
        return parent::create();
    }

    public function registrarDatosPersonaNisira() {
       $obtenerDatosPersonasEnPeriodoPruebaNisira = ConsultaSql::create()->obtenerEmpleadosNisiraPorPeriodo(); //obtener todos los datos de las persaonas en perioo de prueba desde nisira
        $obtenerDatosPersonasEnPromocionPersonal = ConsultaSql::create()->obtenerEmpleadosNisiraPorPromocionPersonal(); //obtener todos los datos de las persaonas en perioo de prueba desde nisira
//        $tipoEvaluacionId = 3;
//        $periodo_Id = PeriodoNegocio::create()->obtenerPeriodosActivos();
//        $periodoId = $periodo_Id[0]['periodo_id'];
        if (!ObjectUtil::isEmpty($obtenerDatosPersonasEnPeriodoPruebaNisira)) {
            foreach ($obtenerDatosPersonasEnPeriodoPruebaNisira as $index => $datos) {//        if (!ObjectUtil::isEmpty($obtenerDatosPersonasEnPeriodoPruebaNisira)) {
                $nro_documento = $datos['NRODOCUMENTO'];
                $fecha_ingreso = DateUtil::formatearCadenaACadenaBD($datos['FECHA_TRAINING']);
                $respuesta = AsignarEvaluacion::create()->RegistrarPersonaPeriodoPrueba($nro_documento, $fecha_ingreso); //registrarlas en la base de datos con
                $estadoEvaluacionPeriodoPrueba = $respuesta[0]['estado_evaluacion_id'];
                $evaluacionPeriodoPruebaPruebaId = $respuesta[0]['id'];
                $usuario_sincronizacion = $respuesta[0]['usuario_sincronizacion'];
                if ($respuesta[0]['vout_exito'] == 1) {
                    $registrarEvaluacionDetalle = AsignarEvaluacionNegocio::create()->guardarEvaluacionPeriodoPrueba($evaluacionPeriodoPruebaPruebaId, $usuario_sincronizacion);
                }
            }
        }
        if (!ObjectUtil::isEmpty($obtenerDatosPersonasEnPromocionPersonal)) {
            foreach ($obtenerDatosPersonasEnPromocionPersonal as $index => $datos) {//        if (!ObjectUtil::isEmpty($obtenerDatosPersonasEnPeriodoPruebaNisira)) {
                $nro_documento = $datos['NRODOCUMENTO'];
                $fecha_ingreso = DateUtil::formatearCadenaACadenaBD($datos['FECHA_TRAINING']);
                $respuesta = AsignarEvaluacion::create()->RegistrarPersonaPeriodoPrueba($nro_documento, $fecha_ingreso); //registrarlas en la base de datos con
                $estadoEvaluacionPeriodoPrueba = $respuesta[0]['estado_evaluacion_id'];
                $evaluacionPeriodoPruebaPruebaId = $respuesta[0]['id'];
                $usuario_sincronizacion = $respuesta[0]['usuario_sincronizacion'];
                if ($respuesta[0]['vout_exito'] == 1) {
                    $registrarEvaluacionDetalle = AsignarEvaluacionNegocio::create()->guardarEvaluacionPeriodoPrueba($evaluacionPeriodoPruebaPruebaId, $usuario_sincronizacion);
                }
            }
        }
        return $respuesta;
    }

}

?>