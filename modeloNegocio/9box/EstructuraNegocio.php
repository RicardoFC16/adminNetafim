<?php

require_once __DIR__ . '/../../modelo/9box/Estructura.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';

class EstructuraNegocio extends ModeloNegocioBase {

    public function getAll() {
        return Estructura::create()->getAll();
    }

    public function guardarEstructura($id, $descripcion, $estado, $usuarioCreacion) {
        $response = Estructura::create()->guardarEstructura($id, $descripcion, $estado, $usuarioCreacion);
        if ($response[0]["vout_estado"] == 0) {
            throw new WarningException($response[0]["vout_mensaje"]);
        }
        $this->setMensajeEmergente($response[0]["vout_mensaje"]);
        return $response;
    }

    public function delete($id) {
        $response = Estructura::create()->delete($id);
//        $this->setMensajeEmergente($response[0]["vout_mensaje"]);
        $this->validateResponse($response);
        return $this->getAll();
    }
}
