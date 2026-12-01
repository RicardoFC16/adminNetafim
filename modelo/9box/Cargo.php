<?php
require_once __DIR__."/../core/ModeloBase.php";
require_once __DIR__."/../enumeraciones/EstadoGenerico.php";

/*
 * @author Christopher Heredia <cheredia@imaginatecperu.com>
 * @version 1.0
 * @copyright (c) 2015, IMAGINA TECHNOLOGIES S.A.C.
 * @abstract Clase donde se implementará la pregunta
 */
class Cargo extends ModeloBase {
    /**
     * 
     * @return Cargo
     */
    static function create() {
        return parent::create();
    }
    
    /**
     * @todo obtiene todas los cargos
     * @return array
     */
    public function guardarCargoNegocio($id, $descripcion, $codigo, $nivel, $estructura_id, $trayectoria_id, $familia_id , $usuarioCreacion){
        $this->commandPrepare("sp_cargo_save");
        $this->commandAddParameter(":vin_id", $id);
        $this->commandAddParameter(":vin_nombre", $descripcion);
        $this->commandAddParameter(":vin_codigo", $codigo);
        $this->commandAddParameter(":vin_nivel", $nivel);
        $this->commandAddParameter(":vin_estructura_id", $estructura_id);
        $this->commandAddParameter(":vin_trayectoria_id", $trayectoria_id);
        $this->commandAddParameter(":vin_familia_id", $familia_id);
        $this->commandAddParameter(":vin_usuario_creacion", $usuarioCreacion);
        return $this->commandGetData();
    }
    
    public function delete($id){
        $this->commandPrepare("sp_cargo_delete");
        $this->commandAddParameter(":vin_id", $id);
        return $this->commandGetData();
    }
    
    public function getAll(){
        $this->commandPrepare("sp_cargo_getAll");
        return $this->commandGetData();
    }
    //nuevas funciones
    
    public function obtenerCargoXEmpresa($empresaId){
        $this->commandPrepare('sp_cargo_obtenerXEmpresaId');
        $this->commandAddParameter(':vin_empresa_id', $empresaId);
        return $this->commandGetData();
    }
    
    public function obenerCategoriaActivos(){
        $this->commandPrepare('sp_categoria_obtenerActivos');
        return $this->commandGetData();       
    }
    
    public function obtenerConfiguracionesXCargo($cargoId){
        $this->commandPrepare('sp_cargo_obtenerXId');
        $this->commandAddParameter(':vin_cargo_id', $cargoId);
        return $this->commandGetData();
    }
    
    public function guardarCategoria($cargoId,$categoriaId){
        $this->commandPrepare('sp_cargo_guardarCategoria');
        $this->commandAddParameter('vin_cargo_id', $cargoId);
        $this->commandAddParameter('vin_categoria_id', $categoriaId);
        return $this->commandGetData();
    }
    
    public function obtenerCargosActivos(){
        $this->commandPrepare('sp_cargo_obtenerActivos');
        return $this->commandGetData();
    }

    /**
     * Asigna a los puestos sin categoria la del nivel de SAP de sus colaboradores (parte 37 del script 2026).
     * Devuelve vout_cargos: cuantos puestos completo.
     */
    public function completarCategoriaDesdeSap(){
        $this->commandPrepare('sp_cargo_categoria_completar_sap');
        return $this->commandGetData();
    }
}
