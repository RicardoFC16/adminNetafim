<?php

require_once __DIR__ . '/../../modelo/9box/Potencial.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';

class PotencialNegocio extends ModeloNegocioBase {

    public function getAll() {
        return Potencial::create()->getAll();
    }

}
