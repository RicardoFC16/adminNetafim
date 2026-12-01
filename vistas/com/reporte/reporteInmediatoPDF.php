<?php
require_once __DIR__.'/../util/Seguridad.php';
include_once __DIR__.'/../../../util/Configuraciones.php';     
require_once __DIR__.'/../../../controlador/9box/PDFNineBoxControlador.php';
include_once __DIR__.'/../../../util/ObjectUtil.php';

$anio = $_POST['anio'];
$codAD = $_POST['cod_ad'];
$evaluacionValor = $_POST['evaluacion_valor'];
$prpValor = $_POST['prp_valor'];
// Opcionales: periodo del reporte y colaborador (detalle por componente)
$periodoId = isset($_POST['periodo_id']) ? $_POST['periodo_id'] : null;
$usuarioId = isset($_POST['usuario_id']) ? $_POST['usuario_id'] : null;





header("Content-type:application/pdf");
echo(getPDFEvaluacion($anio, $codAD, $evaluacionValor, $prpValor, $periodoId, $usuarioId));
