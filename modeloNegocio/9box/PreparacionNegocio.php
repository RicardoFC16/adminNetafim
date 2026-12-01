<?php

require_once __DIR__ . '/../../modelo/9box/Preparacion.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';

class PreparacionNegocio extends ModeloNegocioBase {

    public function getAll() {
        return Preparacion::create()->getAll();
    }

}
