<?php

require_once __DIR__ . '/../../modelo/9box/Trayectoria.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';

class TrayectoriaNegocio extends ModeloNegocioBase {

    public function getAll() {
        return Trayectoria::create()->getAll();
    }
    
    public function guardarTrayectoriaNegocio($id, $descripcion, $estado, $usuarioCreacion) {
        $response = Trayectoria::create()->save($id, $descripcion, $estado, $usuarioCreacion);
        if ($response[0]["vout_estado"] == 0) {
            throw new WarningException($response[0]["vout_mensaje"]);
        }
        $this->setMensajeEmergente($response[0]["vout_mensaje"]);
        return $response;
    }

    public function delete($id) {
        $response = Trayectoria::create()->delete($id);
//        $this->setMensajeEmergente($response[0]["vout_mensaje"]);
        $this->validateResponse($response);
        return $response;
    }

}
