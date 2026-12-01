<html lang="es">

<head>
    <link href="vistas/com/Evaluaciones/visor_competencias.css" rel="stylesheet" />
    <link href="vistas/com/EvaluacionFuncion/visor_funcion.css" rel="stylesheet" />
    <link href="vistas/com/MiEvaluacion/mi_evaluacion.css?<?php echo date('Y.m.d.H') ?>" rel="stylesheet" />
    <script>
        altura();
    </script>
</head>

<body>
    <div class="mx-page">
        <div class="mx-migas">Ev. Desempeño &rsaquo; <b>Mi evaluación</b></div>
        <div class="me-cabecera">
            <div>
                <h1 class="mx-titulo">Mi evaluación</h1>
                <p class="mx-subtitulo">Revisa tu evaluación de competencias personales y de funciones del puesto. Está disponible cuando inicia tu proceso de feedback.</p>
            </div>
            <div class="me-periodo">
                <select class="mx-control" id="cboPeriodo" aria-label="Período"></select>
            </div>
        </div>

        <div id="estadoGeneral"></div>

        <section class="mx-tarjeta" id="tarjetaCompetencias" style="display: none;">
            <div class="mx-tarjeta-titulo"><i class="fa fa-star-half-o"></i> Competencias personales <span class="mx-derecha" id="chipCompetencias"></span></div>
            <div id="contenidoCompetencias"></div>
        </section>

        <section class="mx-tarjeta" id="tarjetaFunciones" style="display: none;">
            <div class="mx-tarjeta-titulo"><i class="fa fa-check-square-o"></i> Funciones del puesto <span class="mx-derecha" id="chipFunciones"></span></div>
            <div id="contenidoFunciones"></div>
        </section>
    </div>

    <script src="vistas/com/Evaluaciones/visor_competencias.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
    <script src="vistas/com/EvaluacionFuncion/visor_funcion.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
    <script src="vistas/com/MiEvaluacion/mi_evaluacion.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
</body>

</html>
