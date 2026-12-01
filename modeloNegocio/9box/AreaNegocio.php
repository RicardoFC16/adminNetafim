<?php
require_once __DIR__ . '/../../modelo/9box/Area.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../../modelo/9box/Educacion.php';
require_once __DIR__ . '/../../modelo/9box/Proceso.php';
require_once __DIR__ . '/../../modelo/itec/Usuario.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';
require_once __DIR__ . '/../../modeloNegocio/core/ValidacionesNegocio.php';

/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */

/**
 * Description of AreaNegocio
 *
 * @author imagina014
 */
class AreaNegocio extends ModeloNegocioBase {
    use ValidacionesNegocio;

    public function obtenerConfiguracionesIniciales(){
        $respuesta = Area::create()->obtenerConfiguracionesIniciales();
        return $respuesta;
    }
    
    public function obtenerConfiguracionesArea($id){
        $respuesta = Area::create()->obtenerConfiguracionesArea($id);
        return $respuesta;
    }
    
    /** Áreas con empresa, gerente, sub-áreas y colaboradores (Configuración > Estructura organizacional). */
    public function listarDetalle(){
        return Area::create()->listarDetalle();
    }

    public function guardarArea($descripcion,$id){
        $descripcion = $this->texto($descripcion);
        $this->validarRequerido($descripcion, 'Ingrese el nombre del área.');
        $this->validarLargo($descripcion, 200, 'El nombre del área');
        //validar que el área no exista (al editar se puede conservar el mismo nombre)
        $respuestaExiste = Area::create()->obtenerAreaXDescripcion($descripcion);
        if($respuestaExiste[0]['existe'] > 0 && !$this->mismoNombre($id, $descripcion)){
            throw new WarningException('Existe un área con la misma descripción');
        }

        $respuesta = Area::create()->guardarArea($descripcion, ObjectUtil::isEmpty($id) ? null : $id);
        return $respuesta;
    }

    /** Indica si el área que se edita ya tiene ese nombre (sin distinguir mayúsculas). */
    private function mismoNombre($id, $descripcion){
        if (ObjectUtil::isEmpty($id)) {
            return false;
        }
        $actual = Area::create()->obtenerConfiguracionesArea($id);
        return !ObjectUtil::isEmpty($actual)
            && mb_strtolower($this->texto($actual[0]['descripcion']), 'UTF-8') === mb_strtolower($descripcion, 'UTF-8');
    }
    public function eliminarArea($id){
        $respuesta = Area::create()->eliminarArea($id);
        return $respuesta;
    }
    public function activarArea($id){
        $respuesta = Area::create()->activarArea($id);
        return $respuesta;
    }
}
