<?php
require_once __DIR__ . '/../modeloNegocio/9box/ObjetivoNegocio.php';

ObjetivoNegocio::create()->obtenerEmailVencidosObjetivos();
ObjetivoNegocio::create()->obtenerEmailObjetivosPorVencer15Dias();

?>