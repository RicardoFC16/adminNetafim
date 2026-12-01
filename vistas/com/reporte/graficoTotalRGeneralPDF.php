<?php
require_once __DIR__.'/../util/Seguridad.php';
include_once __DIR__.'/../../../util/Configuraciones.php';     
require_once __DIR__.'/../../../controlador/9box/PDFNineBoxGraficoControlador.php';
include_once __DIR__.'/../../../util/ObjectUtil.php';

$periodoId = $_POST['periodoIdGT'];
$tipo = $_POST['tipoGT'];
$id = $_POST['idGT'];

header("Content-type:application/pdf");
echo(obtenerGraficoTotalRGeneralPDF($id, $tipo, $periodoId));