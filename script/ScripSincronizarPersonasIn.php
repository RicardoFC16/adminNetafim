<?php
require_once __DIR__ . '/../modeloNegocio/9box/ColaboradorNegocio.php';

// Sincroniza colaboradores, áreas, sub-áreas y puestos con data_sap.empleado_ssff (sincronizarPersonas)
// y registra el resultado en sincronizacion_sap_log. SAP actualiza su tabla hacia las 06:00.
$resultado = ColaboradorNegocio::create()->sincronizarSap('PROGRAMADA', 1);
echo date('Y-m-d H:i:s') . ' ' . $resultado['mensaje'] . PHP_EOL;

?>