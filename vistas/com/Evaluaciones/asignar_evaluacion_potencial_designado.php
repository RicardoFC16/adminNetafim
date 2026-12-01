<?php
$id = null;
if (isset($_GET['id'])) {
    $idEvaluacionObjetivo = $_GET['id'];
}

?>
<html lang="es">

<head>
    <link href="vistas/libs/imagina/assets/dropzone/dropzone.css" rel="stylesheet" type="text/css" />
    <link href="vistas/libs/imagina/dist/jkanban.min.css" rel="stylesheet" />

    <style>
        

        .success {
            background: #00b961;
        }

        .info {
            background: #2a92bf;
        }

        .warning {
            background: #f4ce46;
        }

        .error {
            background: #fb7d44;
        }

        .fondo {
            background: rgb(0, 0, 0, 0.0);
        }

       
    </style>
</head>

<body>
    <h1>Asignar evaluador potencial </h1>





    <script src="vistas/libs/imagina/dist/jkanban.js"></script>
    <script src="vistas/com/Objetivos/asignar_evaluacion_potencial_designado.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
</body>


</html>