<?php

require_once __DIR__ . '/../../modelo/9box/RazonRetiro.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';

class RazonRetiroNegocio extends ModeloNegocioBase {

    public function getAll() {
        return RazonRetiro::create()->getAll();
    }
    
    public function getAllActivos() {
        return RazonRetiro::create()->getAllActivos();
    }
    
    public function guardarRazonRetiro($id, $descripcion, $orden, $estado, $usuarioCreacion) {
        $response = RazonRetiro::create()->guardarRazonRetiro($id, $descripcion, $orden, $estado, $usuarioCreacion);
        if ($response[0]["vout_estado"] == 0) {
            throw new WarningException($response[0]["vout_mensaje"]);
        }
        $this->setMensajeEmergente($response[0]["vout_mensaje"]);
        return $response;
    }

    public function delete($id) {
        $response = RazonRetiro::create()->delete($id);
        $this->setMensajeEmergente($response[0]["vout_mensaje"]);
        return $response;
    }
}
