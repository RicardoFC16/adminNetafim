<?php

require_once __DIR__ . '/../../modeloNegocio/9box/OficinaNegocio.php';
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
 * Description of OficinaControlador
 *
 * @author imagina014
 */
class OficinaControlador extends ControladorBase {

    //put your code here
    public function obtenerConfiguracionesIniciales() {
        $respuesta = OficinaNegocio::create()->obtenerConfiguracionesIniciales();
        return $respuesta;
    }
    
    public function obtenerConfiguracionesOficina(){
        $id = $this->getParametro("id");
        $respuesta = OficinaNegocio::create()->obtenerConfiguracionesOficina($id);
        return $respuesta;
    }
    
    public function guardarOficina(){
        $descripcion = $this->getParametro("descripcion");
        $id = $this->getParametro("id");
        $respuesta = OficinaNegocio::create()->guardarOficina($descripcion,$id);
        return $respuesta;
    }
    
    public function eliminarOficina(){
        $id = $this->getParametro("id");
        $respuesta = OficinaNegocio::create()->eliminarOficina($id);
        return $respuesta;
    }
    
    public function activarOficina(){
        $id = $this->getParametro("id");
        $respuesta = OficinaNegocio::create()->activarOficina($id);
        return $respuesta;
    }

}
