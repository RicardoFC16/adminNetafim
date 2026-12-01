<?php

require_once __DIR__ . '/../../modelo/9box/Educacion.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';

class EducacionNegocio extends ModeloNegocioBase {

    public function getAll() {
        return Educacion::create()->getAll();
    }
    
    public function getAllActivas() {
        return Educacion::create()->getAllActivas();
    }
    
    public function guardarEdu($id, $descripcion, $orden, $estado, $usuarioCreacion) {
        $response = Educacion::create()->guardarEducacion($id, $descripcion, $orden, $estado, $usuarioCreacion);
        if ($response[0]["vout_estado"] == 0) {
            throw new WarningException($response[0]["vout_mensaje"]);
        }
        $this->setMensajeEmergente($response[0]["vout_mensaje"]);
        return $response;
    }

    public function delete($id) {
        $response = Educacion::create()->delete($id);
        $this->setMensajeEmergente($response[0]["vout_mensaje"]);
        return $response;
    }

}
