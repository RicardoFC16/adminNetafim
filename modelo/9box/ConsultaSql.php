<?php

require_once __DIR__ . "/../core/ModeloBase.php";
require_once __DIR__ . '/../core/ConnectionSQL.php';

class ConsultaSql extends ModeloBase {

    /**
     * 
     * @return ConsultaSql
     */
    static function create() {
        return parent::create();
    }

    public function obtenerEmpleadosNisiraPorPeriodo() {
        $objetoConeccion = new ConnectionSql();
        $objetoConeccion->commandPrepare("sp_per_obtener_empleados_por_periodo_prueba");
        return $objetoConeccion->commandGetData();
    }

    public function obtenerEmpleadosNisiraPorPromocionPersonal() {
        $objetoConeccion = new ConnectionSql();
        $objetoConeccion->commandPrepare("sp_per_obtener_empleados_por_promocion_personal");
        return $objetoConeccion->commandGetData();
    }

    public function obtenerDatosNisira($documentoNisira) {
        $objetoConeccion = new ConnectionSql();
        $objetoConeccion->commandPrepare("sp_per_obtener_datos_nisira");
        $objetoConeccion->commandAddParameter(":nrodocumento", $documentoNisira);
        return $objetoConeccion->commandGetData();
    }

}
