<?php
require_once __DIR__ . '/../modeloNegocio/9box/NotificacionNegocio.php';

// Avisos antes del vencimiento (tarea diaria): evaluaciones pendientes antes del fin del periodo y acciones del PDI
// antes de su fecha de cumplimiento (parametros NOTIFICACION_*). Solo encola los correos en email_envio: los envia la
// tarea ScripEmailEnvio. Opcional: fecha de referencia AAAA-MM-DD como primer argumento (pruebas).
try {
    $resultado = NotificacionNegocio::create()->enviarAvisos(isset($argv[1]) ? $argv[1] : null);
} catch (Exception $e) {
    echo date('Y-m-d H:i:s') . ' No se generaron los avisos: ' . $e->getMessage() . PHP_EOL;
    exit(1);
}

foreach (['evaluaciones' => 'Evaluaciones pendientes', 'pdi' => 'PDI por vencer'] as $clave => $titulo) {
    $r = $resultado[$clave];
    echo date('Y-m-d H:i:s') . ' ' . $titulo . ': ' . $r['avisos'] . ' aviso(s) encolado(s), ' . $r['repetidos'] . ' ya enviado(s) antes.' . PHP_EOL;
    foreach ($r['detalle'] as $linea) {
        echo '  - ' . $linea . PHP_EOL;
    }
    if (!empty($r['sinCorreo'])) {
        echo '  Sin correo válido: ' . implode(', ', array_unique($r['sinCorreo'])) . PHP_EOL;
    }
    foreach ($r['errores'] as $error) {
        echo '  Error: ' . $error . PHP_EOL;
    }
    if (!empty($r['sinEvaluador'])) {
        echo '  Sin líder directo (revisar estructura organizacional): ' . implode(', ', array_unique($r['sinEvaluador'])) . PHP_EOL;
    }
}

?>
