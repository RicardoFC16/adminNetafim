<?php
require_once __DIR__.'/../util/Seguridad.php';
include_once __DIR__.'/../../../util/Configuraciones.php';     
require_once __DIR__.'/../../../controlador/9box/PDFNineBoxGraficoControlador.php';
include_once __DIR__.'/../../../util/ObjectUtil.php';

$id = $_POST['id'];
$codAd = $_POST['codAd'];
$periodo = $_POST['periodo'];


header("Content-type:application/pdf");
//echo(getPDFGraficoInmediato($id, $codAd, $anio));
echo(obtenerGraficoInmediato($id, $codAd, $periodo));