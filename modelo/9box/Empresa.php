<?php

require_once __DIR__ . "/../core/ModeloBase.php";
require_once __DIR__ . "/../enumeraciones/EstadoGenerico.php";
/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */

/**
 * Description of Empresa
 *
 * @author imagina014
 */
class Empresa extends ModeloBase {

    /**
     * 
     * @return Evaluacion
     */
    static function create() {
        return parent::create();
    }

    /**
     * @todo obtiene todas las evaluaciones
     * @return array
     */
    
    public function obtenerEmpresaActivos(){
        $this->commandPrepare('sp_empresa_obtenerActivos');
        return $this->commandGetData();
    }
    
    public function obtenerEmpresaActivosXPeriodo($periodoId){
        $this->commandPrepare('sp_empresa_obtenerActivosXPeriodoId');
        $this->commandAddParameter(':vin_periodo_id', $periodoId);
        return $this->commandGetData();
    }
    
    public function obtenerEmpresaXUsuario($usuarioId){
        $this->commandPrepare('sp_empresa_obtenerXUsuario');
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }
}
