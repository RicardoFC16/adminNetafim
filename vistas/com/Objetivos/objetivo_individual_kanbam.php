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
        .comentario-texto {
            white-space: normal;
            word-wrap: break-word;
            overflow: visible;
        }

        /* Spinner de carga dentro del botón */
        #spinner svg {
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        .icon-transition {
            transition: opacity 0.2s ease-in-out;
            /* Transición suave en la opacidad */
            opacity: 1;
        }

        .icon-transition.hidden {
            opacity: 0;
            /* Icono invisible */
        }

        .oculto {
            display: none;
        }

        .kanban-drag-disable {
            pointer-events: none;
        }

        @media (max-width: 768px) {
            .responsive-grid {
                display: grid;
                gap: 5px;
                /* Añadir si necesitas un espacio entre los elementos en modo grid */
            }
        }

        #contenedor-historial {
            /* max-height: 400px;
            overflow-y: auto; */
            max-height: 400px;
            overflow-y: auto;
            border-radius: 8px;
            scrollbar-width: thin;
            scrollbar-color: rgb(136 136 136 / 44%) rgb(255, 255, 255);
            border: 8px solid transparent;
        }

        .kanban-drag .kanban-item {
            background-color: white !important;
            border-radius: 5px !important;
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1) !important;
            border-left: 5px solid #08c !important;
        }

        #myKanban {
            overflow-x: auto;

        }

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

        .custom-button {
            width: 100%;
            border: none;
            color: black;
            padding: 10px 15px;
            margin: 20px 0px;
            text-align: center;
            text-decoration: none;
            font-size: 16px;
            border-radius: 5px;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
            gap: 15px;
            /* Sombra personalizada grande */
        }

        .d-flex {
            display: flex;
        }

        .align-items-center {
            align-items: center;
        }

        .mr-3 {
            margin-right: 1rem;
        }

        /* Clase personalizada para tableros transparentes */
        .transparent-board {
            background-color: rgba(255, 255, 255, 0);
            /* Fondo blanco con 50% de opacidad */
            border: 1px solid rgba(0, 0, 0, 0);
            /* Bordes semitransparentes */
        }

        .kanban-drag .kanban-item {
            background-color: white;
            border-radius: 5px;
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
            /* Fondo de los ítems con 80% de opacidad */
        }

        .btn-disable {
            opacity: 0.5;
            /* Reduce la opacidad */
            cursor: not-allowed;
            /* Cambia el cursor a 'no permitido' */
            background-color: #ced4da;
            /* Cambia el color de fondo */
            color: #6c757d;
            /* Cambia el color del texto */
        }

        .card-title {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .card-per {
            margin-top: -12.5px;
        }


        .files input {
            -webkit-transition: outline-offset .15s ease-in-out, background-color .15s linear;
            transition: outline-offset .15s ease-in-out, background-color .15s linear;
            padding: 45px 0px 80px 23.5%;
            text-align: center !important;
            margin: 0;
            width: 100% !important;
            border: 1px dashed #92b0b3;
            cursor: pointer !important;
        }

        .files input:focus {
            /* outline: 2px dashed #92b0b3;
            outline-offset: -10px; */
            -webkit-transition: outline-offset .15s ease-in-out, background-color .15s linear;
            transition: outline-offset .15s ease-in-out, background-color .15s linear;
        }

        .files {
            position: relative
        }

        .files:after {
            pointer-events: none;
            top: 4px;
            left: 0;
            width: 40px;
            right: 0;
            height: 46px;
            content: "";
            background-image: url(vistas/images/fileLoad.svg);
            display: block;
            margin: 0 auto;
            background-size: 100%;
            background-repeat: no-repeat;
        }

        .color input {
            background-color: #f1f1f1;
        }

        .files:before {
            position: absolute;
            top: 40px;
            left: 0;
            pointer-events: none;
            width: 100%;
            right: 0;
            height: 57px;
            content: " Carga tu archivo (pdf, jpg, png, docx, xlsx, pptx) ";
            display: block;
            margin: 0 auto;
            color: #2ea591;
            font-weight: 400;
            text-transform: capitalize;
            text-align: center;
        }



        .comentario-container {
            margin-bottom: 15px;
        }

        .contenido-container {
            display: flex;
            align-items: flex-start;
        }

        .comentario-texto {
            flex: 1;
            margin-right: 15px;
        }

        .evidencias-container {
            display: flex;
            flex-direction: column;
        }

        .evidencias-container a {
            margin-bottom: 5px;
        }

        .colorFecha {

            color: #002A6F;
            font-weight: 900;
        }

        .file-input-hidden {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
            z-index: 1;
        }



        .contenedor-evidencias {
            max-height: 150px;
            overflow-y: auto;
            padding: 15px;
            border-radius: 8px;
            scrollbar-width: thin;
            scrollbar-color: rgb(136 136 136 / 44%) rgb(255, 255, 255);
            border: 8px solid transparent;
        }

        .progress_file {
            height: 5px;
            background-color: #f3f3f3;
        }

        .progress-bar_file {
            background-color: #17a2b8;
            /* Azul como el botón */
        }
    </style>
</head>

<body>
    <!-- Input oculto para almacenar el ID -->
    <input type="hidden" id="evaluacion_objetivo_id" value="<?php echo htmlspecialchars($idEvaluacionObjetivo); ?>">

    <div class="page-title" style=" padding-left: 30px;">
        <div class="row">
            <div class="col-lg-6 col-md-6 col-sm-6 d-flex align-items-center">
                <svg xmlns="http://www.w3.org/2000/svg" width="25px" height="25px" viewBox="0 0 16 16" class="mr-3">
                    <rect width="16" height="16" fill="none" />
                    <path fill="red" fill-rule="evenodd" d="M13.037.057A.75.75 0 0 1 13.5.75V2.5h1.75a.75.75 0 0 1 .53 1.28l-3 3a.75.75 0 0 1-.53.22h-.377a4 4 0 1 1-4.797-2.892a.75.75 0 0 1 .347 1.46A2.5 2.5 0 1 0 10.29 7h-.23L8.53 8.53a.75.75 0 1 1-1.06-1.06L9 5.94V3.75a.75.75 0 0 1 .22-.53l3-3a.75.75 0 0 1 .817-.163M10.5 4.061V5.5h1.44l1.5-1.5H12V2.56zM4.82 2.33a6.5 6.5 0 0 1 3.853-.796a.75.75 0 1 0 .155-1.492a8 8 0 1 0 7.129 7.128a.75.75 0 1 0-1.492.155A6.5 6.5 0 1 1 4.82 2.331Z" clip-rule="evenodd" />
                </svg>
                <h3>
                    Evaluación de objetivos
                </h3>
            </div>
        </div>
        <div class="row" style="display: flex;align-items:center;">
            <div style="width:45px"></div>
            <div class="col-lg-6">
                <div class="d-flex align-items-center" style="gap:10px; ">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20px" height="20px" viewBox="0 0 24 24">
                        <rect width="20" height="20" fill="none" />
                        <path fill="black" d="M12 4a4 4 0 0 1 4 4a4 4 0 0 1-4 4a4 4 0 0 1-4-4a4 4 0 0 1 4-4m0 10c4.42 0 8 1.79 8 4v2H4v-2c0-2.21 3.58-4 8-4" />
                    </svg>
                    <div>
                        <span id="txtUsuario" style="font-size: 14px;font-weight:600;"></span>

                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="d-flex align-items-center" style="gap:10px; margin-left:-10%">

                    <svg xmlns="http://www.w3.org/2000/svg" width="20px" height="20px" viewBox="0 0 36 36">
                        <rect width="36" height="36" fill="none" />
                        <path fill="black" d="M32.25 6h-4v3a2.2 2.2 0 1 1-4.4 0V6H12.2v3a2.2 2.2 0 0 1-4.4 0V6h-4A1.78 1.78 0 0 0 2 7.81v22.38A1.78 1.78 0 0 0 3.75 32h28.5A1.78 1.78 0 0 0 34 30.19V7.81A1.78 1.78 0 0 0 32.25 6M10 26H8v-2h2Zm0-5H8v-2h2Zm0-5H8v-2h2Zm6 10h-2v-2h2Zm0-5h-2v-2h2Zm0-5h-2v-2h2Zm6 10h-2v-2h2Zm0-5h-2v-2h2Zm0-5h-2v-2h2Zm6 10h-2v-2h2Zm0-5h-2v-2h2Zm0-5h-2v-2h2Z" class="clr-i-solid clr-i-solid-path-1" />
                        <path fill="black" d="M10 10a1 1 0 0 0 1-1V3a1 1 0 0 0-2 0v6a1 1 0 0 0 1 1" class="clr-i-solid clr-i-solid-path-2" />
                        <path fill="black" d="M26 10a1 1 0 0 0 1-1V3a1 1 0 0 0-2 0v6a1 1 0 0 0 1 1" class="clr-i-solid clr-i-solid-path-3" />
                        <path fill="none" d="M0 0h36v36H0z" />
                    </svg>
                    <div class="col-lg-2" style="gap:10px; padding:0px;">
                        <input style="width: 80px;border: none;color: black;" class="" id="periodoDesc"></input>
                    </div>
                </div>

            </div>
            <!-- Nuevo div con el botón alineado a la derecha -->
            <div class="col-lg-6" style="display: flex; justify-content: flex-end;">
                <div id="contenedor_boton_enviar">
                    <button type="button" id="btnEnviarEva" onclick="notificarAJefe();" class="btn btn-success"><i class="fa fa-send-o"></i>&ensp;Enviar a Jefe</button>&nbsp;&nbsp;
                </div>

                <div id="contenedor_boton_aprobar">
                    <button type="button" id="btnAprobarEva" onclick="envioAprobacionRRHH();" class="btn btn-success"><i class="fa fa-check-circle"></i>&ensp;Aprobar</button>&nbsp;&nbsp;
                </div>


                <div id="contenedor_boton_rechazo">
                    <button type="button" id="btnRechazoEva" onclick="rechazarObjetivoColaborador();" class="btn btn-danger"><i class="fa fa-times-circle"></i>&ensp;Desaprobar</button>&nbsp;&nbsp;
                </div>

                <div id="contenedor_boton_aprobar_rrhh">
                    <button type="button" id="btnAprobarRRHH" onclick="aprobarPorRRHH();" class="btn btn-success"><i class="fa fa-check-circle"></i>&ensp;Aprobar TH</button>&nbsp;&nbsp;
                </div>

                <div id="contenedor_boton_desaaprobar_rrhh">
                    <button type="button" id="btnDesaprobarRRHH" onclick="desaAprobarPorRRHH();" class="btn btn-danger"><i class="fa fa-times-circle"></i>&ensp;Desaprobar TH</button>&nbsp;&nbsp;
                </div>

                <div id="contenedor_boton_enviarEvaluacionARRHH">
                    <button type="button" id="btnEnviarEvaluacionARRHH" onclick="notificarEvaluacionARRHH();" class="btn btn-success"><i class="fa fa-send-o"></i>&ensp;Enviar a TH</button>&nbsp;&nbsp;
                </div>

                <div id="contenedor_boton_finalizarEvaluacionPorRRHH">
                    <button type="button" id="btnfinalizarEvaluacionPorRRHH" onclick="finalizarEvaluacionPorRRHH();" class="btn btn-success"><i class="fa fa-send-o"></i>&ensp;Finalizar evaluación</button>&nbsp;&nbsp;
                </div>






            </div>

        </div>
        <br>

        <div class="row" id="contenedorIconoHistorial">
            <div class="col-lg-12" style=" text-align: end;padding: 0px 23px;">
                <a onclick="abrirHistorialDeObjetivos();"><i style="color:blue;" class="fa fa-history"></i></a><span style="font-size: 12px;margin-left: 10px;" id="ultimaModificacion"> </span>
            </div>
        </div>

    </div>




    <div id="myKanban">

    </div>




    <!-- Modal Objetivos -->
    <div id="modalObjetivo" class="modal fade" tabindex="-2" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true" style="display: none;">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body">
                    <input id="id_evaluacion_objetivo_detalle" type="hidden">

                    <div class="d-flex align-items-center" style="gap:10px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="30px" height="30px" viewBox="0 0 16 16">
                            <rect width="16" height="16" fill="none" />
                            <path fill="grey" fill-rule="evenodd" d="M13.037.057A.75.75 0 0 1 13.5.75V2.5h1.75a.75.75 0 0 1 .53 1.28l-3 3a.75.75 0 0 1-.53.22h-.377a4 4 0 1 1-4.797-2.892a.75.75 0 0 1 .347 1.46A2.5 2.5 0 1 0 10.29 7h-.23L8.53 8.53a.75.75 0 1 1-1.06-1.06L9 5.94V3.75a.75.75 0 0 1 .22-.53l3-3a.75.75 0 0 1 .817-.163M10.5 4.061V5.5h1.44l1.5-1.5H12V2.56zM4.82 2.33a6.5 6.5 0 0 1 3.853-.796a.75.75 0 1 0 .155-1.492a8 8 0 1 0 7.129 7.128a.75.75 0 1 0-1.492.155A6.5 6.5 0 1 1 4.82 2.331Z" clip-rule="evenodd" />
                        </svg>
                        <input id="txtObjetivo" type="text" maxlength="200" class="form-control" style="border-radius: 5px;font-size:20px" placeholder="Ingrese objetivo ">
                    </div>
                    <br>
                    <div class="d-flex align-items-center" style="gap:10px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20px" height="20px" viewBox="0 0 24 24">
                            <rect width="20" height="20" fill="none" />
                            <path fill="black" d="M12 4a4 4 0 0 1 4 4a4 4 0 0 1-4 4a4 4 0 0 1-4-4a4 4 0 0 1 4-4m0 10c4.42 0 8 1.79 8 4v2H4v-2c0-2.21 3.58-4 8-4" />
                        </svg>
                        <div>
                            <span id="txtUsuarioModal" style="font-size: 16px;"></span>
                        </div>
                    </div>
                    <div style="color:#002A6F;font-weight:600;">
                        <p id="txtDescUsuario"></p>
                    </div>
                    <hr>
                    <div class="row">
                        <div class="col-md-6">
                            <label class="control-label">Peso</label>
                            <div class="input-group">
                                <input id="txtPeso" type="number" min="0" max="100" class="form-control" aria-label="Amount (to the nearest dollar)">
                                <span class="input-group-addon">%</span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="control-label">Progreso</label>
                                <select id="cbo_progreso" class="select2" name="selection" size="0">
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <label class="control-label">Indicador</label>

                            <div class="d-flex align-items-center" style="gap:10px;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20px" height="20px" viewBox="0 0 32 32">
                                    <rect width="32" height="32" fill="none" />
                                    <path fill="black" d="M7.667 27.503L2 22.448l1.331-1.492l5.641 5.031l7.69-7.445a1.93 1.93 0 0 1 2.674-.008l3.624 3.464l5.58-5.973L30 17.39l-5.581 5.975a1.996 1.996 0 0 1-2.838.08l-3.577-3.419l-7.666 7.42a1.963 1.963 0 0 1-2.671.056M30 11h-4l2-3zm-8-7h-4v2h4v2h-3v2h3v2h-4v2h4a2.003 2.003 0 0 0 2-2V6a2 2 0 0 0-2-2m-6 10h-6v-4a2 2 0 0 1 2-2h2V6h-4V4h4a2 2 0 0 1 2 2v2a2 2 0 0 1-2 2h-2v2h4zM6 12V4H4v1H2v2h2v5H2v2h6v-2z" />
                                </svg>
                                <input id="txtIndicador" type="text" maxlength="200" class="form-control" style="height: 25px; font-size:12px;" placeholder="Ingrese su indicador">
                            </div>
                            <br>
                            <div class="d-flex align-items-center" style="gap:10px;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20px" height="20px" viewBox="0 0 28 28">
                                    <rect width="28" height="28" fill="none" />
                                    <path fill="black" d="M18.45 4h1.8A2.75 2.75 0 0 1 23 6.75v8.142a1.75 1.75 0 0 0-.962-1.455l-.068-.034c-2.24-1.125-4.88.224-5.357 2.597h-.363a1.75 1.75 0 1 0 0 3.5h.072l-.356 4.766a.25.25 0 0 1-.362.205l-.069-.035A1.75 1.75 0 0 0 13 26H7.75A2.75 2.75 0 0 1 5 23.25V6.75A2.75 2.75 0 0 1 7.75 4h1.8A2.5 2.5 0 0 1 12 2h4a2.5 2.5 0 0 1 2.45 2M11 4.5a1 1 0 0 0 1 1h4a1 1 0 1 0 0-2h-4a1 1 0 0 0-1 1m11.066 15.742a1.57 1.57 0 0 0-2.254-.445a.75.75 0 1 0 .877 1.217a.07.07 0 0 1 .103.02l1 1.608l-2.072 2.072a.75.75 0 1 0 1.06 1.06l1.826-1.824l.815 1.31a1.566 1.566 0 0 0 2.28.418a.75.75 0 1 0-.91-1.192a.066.066 0 0 1-.096-.018l-1-1.608l2.08-2.08a.75.75 0 0 0-1.06-1.06l-1.834 1.833zm-4.521-3.693c.145-1.952 2.227-3.131 3.976-2.253l.069.035a.75.75 0 1 1-.673 1.34l-.069-.034a1.25 1.25 0 0 0-1.807 1.024l-.026.339h1.235a.75.75 0 0 1 0 1.5h-1.347l-.444 5.952c-.146 1.952-2.227 3.131-3.977 2.253l-.068-.035a.75.75 0 1 1 .673-1.34l.068.034a1.25 1.25 0 0 0 1.808-1.024l.436-5.84H16.25a.75.75 0 0 1 0-1.5h1.261z" />
                                </svg>
                                <input id="txtIndicadorFormula" type="text" maxlength="200" class="form-control" style="height: 25px;font-size:12px;" placeholder="Ingrese su formula del indicador">
                            </div>
                        </div>
                    </div>

                    <br>
                    <div class="row">
                        <div class="col-md-6" id="contenedorFechaNacimiento">
                            <label>Fecha de vencimiento </label>
                            <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                <input id="txtFechaVencimiento" type="txt" class="form-control fecha" placeholder="dd/mm/yyyy" autocomplete="off" name="txtFechaInicio" value="">

                            </div>
                        </div>
                        <div class="col-md-6" id="contenedorMetaEsperada">
                            <label class="control-label">Meta esperada</label>
                            <div class="input-group">
                                <input id="txtMeta" min="0" max="100" type="number" class="form-control" aria-label="Amount (to the nearest dollar)">
                                <span class="input-group-addon">%</span>
                            </div>
                        </div>




                    </div>

                    <div id="contenedorRevisionAnual">
                        <hr>

                        <div class="row">
                            <div class="col-md-6" id="">
                                <label class="control-label">Meta lograda</label>
                                <div class="input-group">
                                    <input id="txtMetaLograda" min="0" max="100" type="number" onchange="obtenerPuntajeObtenido();" onkeyup="obtenerPuntajeObtenido()" class="form-control" aria-label="">
                                    <span class="input-group-addon">%</span>
                                </div>
                            </div>
                            <div class="col-md-6" id="">
                                <label class="control-label">Puntaje obtenido</label>
                                <div class="input-group">
                                    <input id="txtPuntaje" min="0" max="100" type="number" class="form-control" aria-label="">
                                    <span class="input-group-addon">%</span>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <label>Comentario revisión </label>
                                <textarea id="txtComentarioRevision" style="min-height: 34px;border-radius: 5px;" class="form-control" placeholder="Escriba su comentario" autocomplete="off" maxlength="250"></textarea>
                            </div>

                        </div>

                    </div>




                    <hr>

                    <div class="row" id="contenedorComentario">

                        <div class="">
                            <div class="col-md-12">
                                <label>Estatus </label>
                                <textarea id="txtComentario" style="min-height: 34px;border-radius: 5px;" class="form-control" placeholder="Escriba su estatus" autocomplete="off" maxlength="250"></textarea>
                            </div>
                        </div>


                    </div>
                    <br>



                    <div class="" id="contenedorFile">


                        <div class="">
                            <div class="" style="border :1.8px dashed #92b0b3;padding: 20px 0px;">
                                <div class="form-group files">
                                    <input id="file-input" type="file" class="form-control file-input-hidden" multiple="" accept=".pdf,image/jpg,image/png,.doc,.docx,.xls,.xlsx, image/jpeg">
                                </div>
                                <input type="hidden" id="secretFile" value="" />
                                <div id="file-name" style="margin-top: 10px; color: #333; font-size: 16px;text-align: center;" class="file-name">No se ha seleccionado ningún archivo</div>
                                <input type="hidden" id="file-base64" style="margin-top: 10px; color: #333; font-size: 14px;"></input>
                            </div>
                        </div>
                        <br>

                        <div id="contenedorCheck" style="margin-top: 5px;">
                            <label class="cr-styled" style="text-align: left;">
                                <input type="checkbox" id="checkStatus" checked="false">
                                <i class="fa" style=" border-color: #1ca8dd !important; color: #1ca8dd !important;"></i>
                                Indicar como estatus final
                            </label>
                        </div>

                        <!-- <div class="" style="margin-top: 20px;">
                            <div class="" style="align-content: center;">
                                <button id="botonDisable" class="btn btn-info" onclick="guardarEvidencia();" style="width: 100%; font-size: 14px; line-height: 1.1;border-radius:3.5px;display: flex;justify-content: center;align-items: center;gap: 5px;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="22px" height="22px" viewBox="0 0 24 24">
                                        <rect width="24" height="24" fill="none" />
                                        <g fill="white" fill-rule="evenodd" clip-rule="evenodd">
                                            <path d="M2 12C2 6.477 6.477 2 12 2s10 4.477 10 10s-4.477 10-10 10S2 17.523 2 12m10-8a8 8 0 1 0 0 16a8 8 0 0 0 0-16" />
                                            <path d="M13 7a1 1 0 1 0-2 0v4H7a1 1 0 1 0 0 2h4v4a1 1 0 1 0 2 0v-4h4a1 1 0 1 0 0-2h-4z" />
                                        </g>
                                    </svg>Agregar estatus
                                </button>
                            </div>
                        </div> -->

                        <div class="" style="margin-top: 20px;">
                            <div class="" style="align-content: center;">
                                <!-- Botón con Spinner y texto dinámico -->
                                <button id="botonDisable" class="btn btn-info" onclick="guardarEvidencia();" style="width: 100%; font-size: 14px; line-height: 1.1;border-radius:3.5px;display: flex;justify-content: center;align-items: center;gap: 5px;">
                                    <svg id="iconoAgregar" xmlns="http://www.w3.org/2000/svg" width="22px" height="22px" viewBox="0 0 24 24">
                                        <rect width="24" height="24" fill="none" />
                                        <g fill="white" fill-rule="evenodd" clip-rule="evenodd">
                                            <path d="M2 12C2 6.477 6.477 2 12 2s10 4.477 10 10s-4.477 10-10 10S2 17.523 2 12m10-8a8 8 0 1 0 0 16a8 8 0 0 0 0-16" />
                                            <path d="M13 7a1 1 0 1 0-2 0v4H7a1 1 0 1 0 0 2h4v4a1 1 0 1 0 2 0v-4h4a1 1 0 1 0 0-2h-4z" />
                                        </g>
                                    </svg>
                                    <span id="textoBoton">Agregar estatus</span>
                                    <div id="spinner" class="spinner-border spinner-border-sm text-light" role="status" style="display: none;">
                                        <!-- Spinner animado -->

                                    </div>
                                </button>

                            </div>
                        </div>



                    </div>


                    <br>
                    <br>

                    <div id="contenedorComentarios" class="contenedor-evidencias">
                        <!-- Aquí se inyectarán los detalles con comentarios y evidencias -->
                    </div>


                </div>


                <div class="modal-footer">
                    <button type="button" id="btn-eliminar" onclick="eliminarObjetivoDetalle()" class="btn btn-danger mr-2" style="border-radius: 0px;">
                        <i class="fa fa-trash-o"></i>&ensp;Eliminar
                    </button>


                    <button type="button" id="btn-enviar" class="btn btn-info  mr-2" style="border-radius: 0px;">
                        <i class="fa fa-save"></i>&ensp;Guardar
                    </button>
                    <button type="button" id="CancelBtn" class="btn btn-default" data-dismiss="modal" style="border-radius: 0px; ">
                        <i class="fa fa-close"></i>&ensp;Cerrar
                    </button>
                </div>

            </div>
        </div>
    </div>

    <!-- Fin Modal Objetivos -->



    <!-- Modal modalMotivo -->
    <div id="modalMotivo" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true" style="display: none;">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalMotivoLabel">Motivo de desaprobación</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <textarea id="txtMotivo" class="form-control" maxlength="250" placeholder="Escribe el motivo aquí..."></textarea>
                </div>
                <div class="modal-footer">

                    <button type="button" id="btn-EnviarDesaprobacion" class="btn btn-info  mr-2" style="border-radius: 0px;">
                        <i class="fa fa-save"></i>&ensp;Enviar
                    </button>
                    <button type="button" id="" class="btn btn-danger " data-dismiss="modal" style="border-radius: 0px; ">
                        <i class="fa fa-close"></i>&ensp;Cancelar
                    </button>
                </div>

            </div>
        </div>
    </div>

    <!-- Fin  modalMotivo -->


    <!-- Modal modalMotivoRRHH -->
    <div id="modalMotivoRRHH" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true" style="display: none;">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalMotivoLabel">Motivo de desaprobación por talento humano</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <textarea id="txtMotivoRRHH" class="form-control" maxlength="250" placeholder="Escribe el motivo aquí..."></textarea>
                </div>
                <div class="modal-footer">

                    <button type="button" id="btn-EnviarDesaprobacionRRHH" class="btn btn-info  mr-2" style="border-radius: 0px;">
                        <i class="fa fa-save"></i>&ensp;Enviar
                    </button>
                    <button type="button" id="" class="btn btn-danger " data-dismiss="modal" style="border-radius: 0px; ">
                        <i class="fa fa-close"></i>&ensp;Cancelar
                    </button>
                </div>

            </div>
        </div>
    </div>

    <!-- Fin  modalMotivoRRHH -->

    <!-- Modal modalHistorico -->
    <div id="modalHistorico" class="modal fade" tabindex="-3" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true" style="display: none;">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    Historial de modificaciones&ensp;
                    <!-- <span style="float: right;" id="contadoMmodificaciones" class="badge bg-primary badge-pill"></span> -->
                    <span id="contadoMmodificaciones" class="badge bg-info badge-pill"></span>
                </div>

                <div class="modal-body">
                    <div id="contenedor-historial" class="historial-container">
                        <!-- El contenido se actualizará dinámicamente aquí -->
                    </div>
                </div>
                <div class="modal-footer">

                    <button type="button" id="" class="btn btn-danger " data-dismiss="modal" style="border-radius: 0px; ">
                        <i class="fa fa-close"></i>&ensp;Cancelar
                    </button>
                </div>

            </div>
        </div>
    </div>

    <!-- Fin  modalHistorico -->





    <script src="vistas/libs/imagina/dist/jkanban.js"></script>
    <script src="vistas/com/Objetivos/objetivo_individual_kanbam.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
</body>


</html>