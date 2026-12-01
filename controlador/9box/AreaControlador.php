<?php
require_once __DIR__ . '/../../modeloNegocio/9box/AreaNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/SuccessPlaningNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/RendimientoNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/PerformanceNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/PreparacionNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/RazonRetiroNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/EducacionNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/PotencialNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/PotencialNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/UsuarioNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/RiesgoNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/CargoNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/AnioNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../core/ControladorBase.php';
/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */

/**
 * Description of AreaControlador
 *
 * @author imagina014
 */
class AreaControlador extends ControladorBase {
    //put your code here
    public function obtenerConfiguracionesIniciales(){
        $respuesta = AreaNegocio::create()->obtenerConfiguracionesIniciales();
        return $respuesta;
    }
    
    public function obtenerConfiguracionesArea(){
        $id = $this->getParametro("id");
        return AreaNegocio::create()->obtenerConfiguracionesArea($id);
    }
    public function guardarArea(){
        $descripcion = $this->getParametro("descripcion");
        $id = $this->getParametro("id");
        $respuesta = AreaNegocio::create()->guardarArea($descripcion,$id);
        return $respuesta;
    }
    public function eliminarArea(){
        $id = $this->getParametro('id');
        return AreaNegocio::create()->eliminarArea($id);
    }
    public function activarArea(){
        $id = $this->getParametro('id');
        return AreaNegocio::create()->activarArea($id);
    }
}
