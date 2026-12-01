<?php

require_once __DIR__ . "/../core/ModeloBase.php";

/**
 * Funciones por puesto (tabla cargo_funcion). El mismo texto de funcion puede
 * repetirse en distintos puestos.
 */
class Funcion extends ModeloBase
{

    /**
     * @return Funcion
     */
    static function create()
    {
        return parent::create();
    }

    public function listar()
    {
        $this->commandPrepare("sp_cargo_funcion_listar");
        return $this->commandGetData();
    }

    public function obtenerResumen($maximo)
    {
        $this->commandPrepare("sp_cargo_funcion_resumen");
        $this->commandAddParameter(":vin_maximo", $maximo);
        return $this->commandGetData();
    }

    public function obtenerXId($id)
    {
        $this->commandPrepare("sp_cargo_funcion_obtenerXId");
        $this->commandAddParameter(":vin_id", $id);
        return $this->commandGetData();
    }

    public function obtenerXCargo($cargoId)
    {
        $this->commandPrepare("sp_cargo_funcion_obtenerXCargo");
        $this->commandAddParameter(":vin_cargo_id", $cargoId);
        return $this->commandGetData();
    }

    public function obtenerPuestos()
    {
        $this->commandPrepare("sp_cargo_funcion_obtenerPuestos");
        return $this->commandGetData();
    }

    public function obtenerEmpresas()
    {
        $this->commandPrepare("sp_colaborador_obtenerEmpresas");
        return $this->commandGetData();
    }

    public function crearPuesto($descripcion, $empresaId, $usuarioId)
    {
        $this->commandPrepare("sp_cargo_funcion_crearPuesto");
        $this->commandAddParameter(":vin_descripcion", $descripcion);
        $this->commandAddParameter(":vin_empresa_id", $empresaId);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    public function guardar($id, $cargoId, $descripcion, $detalle, $maximo, $usuarioId)
    {
        $this->commandPrepare("sp_cargo_funcion_guardar");
        $this->commandAddParameter(":vin_id", $id);
        $this->commandAddParameter(":vin_cargo_id", $cargoId);
        $this->commandAddParameter(":vin_descripcion", $descripcion);
        $this->commandAddParameter(":vin_detalle", $detalle);
        $this->commandAddParameter(":vin_maximo", $maximo);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    public function cambiarEstado($id, $estado, $maximo, $usuarioId)
    {
        $this->commandPrepare("sp_cargo_funcion_cambiarEstado");
        $this->commandAddParameter(":vin_id", $id);
        $this->commandAddParameter(":vin_estado", $estado);
        $this->commandAddParameter(":vin_maximo", $maximo);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    public function cambiarOrden($id, $orden, $usuarioId)
    {
        $this->commandPrepare("sp_cargo_funcion_cambiarOrden");
        $this->commandAddParameter(":vin_id", $id);
        $this->commandAddParameter(":vin_orden", $orden);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    public function registrarImportacion($archivo, $nuevas, $actualizadas, $sinCambios, $errores, $puestosCreados, $archivoErrores, $usuarioId)
    {
        $this->commandPrepare("sp_cargo_funcion_importacion_registrar");
        $this->commandAddParameter(":vin_archivo", $archivo);
        $this->commandAddParameter(":vin_nuevas", $nuevas);
        $this->commandAddParameter(":vin_actualizadas", $actualizadas);
        $this->commandAddParameter(":vin_sin_cambios", $sinCambios);
        $this->commandAddParameter(":vin_errores", $errores);
        $this->commandAddParameter(":vin_puestos_creados", $puestosCreados);
        $this->commandAddParameter(":vin_archivo_errores", $archivoErrores);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    public function listarImportaciones($limite)
    {
        $this->commandPrepare("sp_cargo_funcion_importacion_listar");
        $this->commandAddParameter(":vin_limite", $limite);
        return $this->commandGetData();
    }

    public function obtenerErroresImportacion($id)
    {
        $this->commandPrepare("sp_cargo_funcion_importacion_obtenerErrores");
        $this->commandAddParameter(":vin_id", $id);
        return $this->commandGetData();
    }
}
