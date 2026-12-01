<?php

require_once __DIR__ . '/../../modelo/9box/Oficina.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../../modelo/9box/Educacion.php';
require_once __DIR__ . '/../../modelo/9box/Proceso.php';
require_once __DIR__ . '/../../modelo/itec/Usuario.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';
/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */

/**
 * Description of OficinaNegocio
 *
 * @author imagina014
 */
class OficinaNegocio extends ModeloNegocioBase {

    //put your code here
    public function obtenerConfiguracionesIniciales() {
        $respuesta = Oficina::create()->obtenerConfiguracionesIniciales();
        return $respuesta;
    }

    public function obtenerConfiguracionesOficina($id) {
        $respuesta = Oficina::create()->obtenerConfiguracionesOficina($id);
        return $respuesta;
    }

    public function guardarOficina($descripcion, $id) {
        //validar que no existan oficinas con el mismo nombre
        $respuestaExiste = Oficina::create()->obtenerOficinaXDescripcion($descripcion);
        if ($respuestaExiste[0]['existe'] > 0) {
            throw new WarningException('Existe una oficina con la misma descripción');
        }
        $respuesta = Oficina::create()->guardarOficina($descripcion, $id);
        return $respuesta;
    }

    public function eliminarOficina($id) {
        $respuesta = Oficina::create()->eliminarOficina($id);
        return $respuesta;
    }
    
    public function activarOficina($id){
        $respuesta = Oficina::create()->activarOficina($id);
        return $respuesta;
    }

}
