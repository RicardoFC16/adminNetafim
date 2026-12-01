<?php
require_once __DIR__.'/../util/Seguridad.php';
include_once __DIR__.'/../../../util/Configuraciones.php';     
require_once __DIR__.'/../../../controlador/9box/PDFNineBoxGraficoControlador.php';
include_once __DIR__.'/../../../util/ObjectUtil.php';

//$id = $_POST['id'];
$codAd = $_POST['codAd'];
$anio = $_POST['anio'];
$orgId = $_POST['orgId'];
$orgNombre = $_POST['orgNombre'];

header("Content-type:application/pdf");
echo(getPDFGraficoInmediatoEO($codAd, $anio, $orgId, $orgNombre));