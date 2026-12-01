<?php
require_once __DIR__ . '/../modeloNegocio/9box/EmailEnvioRrhhNegocio.php';

EmailEnvioRrhhNegocio::create()->obtenerPendientesEvaluacionDesempenioPotencial();
?>