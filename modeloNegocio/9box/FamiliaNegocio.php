<?php

require_once __DIR__ . '/../../modelo/9box/Familia.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';

class FamiliaNegocio extends ModeloNegocioBase {

    public function getAll() {
        return Familia::create()->getAll();
    }
    
    public function guardarFamilia($id, $descripcion, $codigo, $estado, $usuarioCreacion, $padre_id = null) {
        $response = Familia::create()->guardarFamilia($id, $descripcion, $codigo, $padre_id, $estado, $usuarioCreacion);
        if ($response[0]["vout_estado"] == 0) {
            throw new WarningException($response[0]["vout_mensaje"]);
        }
        $this->setMensajeEmergente($response[0]["vout_mensaje"]);
        return $response;
    }

    public function delete($id) {
        $response = Familia::create()->delete($id);
        $this->validateResponse($response);
        //setMensajeEmergente($response[0]["vout_mensaje"]);
        return $response;
    }

}
