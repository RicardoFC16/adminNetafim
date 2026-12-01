<?php

require_once __DIR__ . '/../../modelo/9box/Rendimiento.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';

class RendimientoNegocio extends ModeloNegocioBase {

    public function getAll() {
        return Rendimiento::create()->getAll();
    }

}
