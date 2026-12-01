<?php

require_once __DIR__ . '/../../modelo/9box/Performance.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';

class PerformanceNegocio extends ModeloNegocioBase {

    public function getAll() {
        return Performance::create()->getAll();
    }

}
