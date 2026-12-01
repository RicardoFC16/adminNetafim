<?php

require_once __DIR__ . '/../../modelo/9box/Riesgo.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';

class RiesgoNegocio extends ModeloNegocioBase {

    public function getAllRiesgoRetiro() {
        return Riesgo::create()->getAllRiesgoRetiro();
    }
    
    public function getAllRiesgoPosicionCritica() {
        return Riesgo::create()->getAllRiesgoPosicionCritica();
    }
}
