<?php

require_once __DIR__ . '/../../modeloNegocio/9box/MiEvaluacionNegocio.php';
require_once __DIR__ . '/../core/ControladorBase.php';

/**
 * Mi evaluación (Ev. Desempeño > Mi evaluación): el colaborador ve su evaluación de competencias y de funciones.
 * Solo lectura: no abre transacción y todo se busca con el usuario de la sesión.
 */
class MiEvaluacionControlador extends ControladorBase
{

    public function obtenerMiEvaluacion()
    {
        return MiEvaluacionNegocio::create()->obtener($this->getUsuarioId(), $this->getParametro("periodoId"));
    }
}
