<?php
require_once __DIR__.'/../util/Seguridad.php';
include_once __DIR__.'/../../../util/Configuraciones.php';     
require_once __DIR__.'/../../../controlador/9box/PDFNineBoxGraficoControlador.php';
include_once __DIR__.'/../../../util/ObjectUtil.php';

$periodoId = $_POST['periodoIdGI'];
$tipo = $_POST['tipoGI'];
$id = $_POST['idGI'];

header("Content-type:application/pdf");
echo(obtenerGraficoInmediatoRGeneralPDF($id, $tipo, $periodoId));