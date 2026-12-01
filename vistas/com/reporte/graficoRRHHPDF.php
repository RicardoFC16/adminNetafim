<?php
/*
 * "Ver PDF" del Gráfico Talento Humano (Reportes/grafico_rrhh.php): el gráfico de la pantalla, con su período y el
 * filtro "Solo posiciones estratégicas" (estrategica = 1).
 */
require_once __DIR__.'/../util/Seguridad.php';
include_once __DIR__.'/../../../util/Configuraciones.php';
require_once __DIR__.'/../../../controlador/9box/PDFNineBoxGraficoControlador.php';
include_once __DIR__.'/../../../util/ObjectUtil.php';

$periodo = isset($_POST['cboPeriodo']) ? $_POST['cboPeriodo'] : null;
$estrategica = isset($_POST['estrategica']) ? $_POST['estrategica'] : 0;

try {
    getPDFGraficoRRHH($periodo, $estrategica);
} catch (Exception $e) {
    header('Content-Type: text/html; charset=utf-8');
    echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}
