<html lang="es">

<head>
    <!--Morris Chart CSS -->
    <link href="vistas/libs/imagina/assets/morris/morris.css" rel="stylesheet">

    <style>
        .cuadrante {
            width: 30px;
            height: 50px;
            text-align: center;
        }

        .cuadrante-seleccionado {
            width: 50px;
            height: 50px;
            font-size: 18px;
        }

        .panel-title>a:before {
            float: right !important;
            font-family: FontAwesome;
            content: "\f068";
            /* Icono de menos */
            padding-right: 5px;
        }

        .panel-title>a.collapsed:before {
            content: "\f067";
            /* Icono de más */
        }
    </style>
</head>

<body>
    <input type="hidden" id="usuarioId" name="id" value="<?php echo $_GET['usuarioId']; ?>" />
    <input type="hidden" id="usuarioCodAd" name="codAd" value="<?php echo $_GET['usuarioCodAd']; ?>" />


    <div class="page-title">
        <h3 class="title"><span id="tituloPrincipal">Reporte de desempeño</span></h3>
    </div>

    <!--<div class="col-md-12 col-md-12 col-xs-12">-->
    <div id="reporteInmediatoContenedor" class="panel panel-default">
        <div class="row">
            <div class="col-lg-12">
                <div class="col-sm-9">
                </div>
                <div class="col-sm-3">
                    <select onchange="obtenerReporteXPeriodoDesempenio()" class="select2" data-placeholder="Seleccione" id="cboPeriodo">
                    </select>
                </div>
                <br><br>
                <div class="panel panel-body">
                    <div class="col-md-12 col-sm-12 col-xs-12">
                        <table id="tablaEvaluaciones" class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th style='text-align:center;'>Usuario</th>
                                    <th style='text-align:center;'>Cargo</th>
                                    <th style='text-align:center;'>Desempeño</th>
                                    <th style='text-align:center;'>Potencial</th>
                                    <th style='text-align:center;'>Comentario</th>
                                    <th style='text-align:center;'>Acciones</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div style="clear:left">
            <p><b>Leyenda:&nbsp;&nbsp;</b>
                <a class="accionVisualizar" title="Visualizar"><i class="fa fa fa-search"></i></a> Visualizar &nbsp;&nbsp;&nbsp;
                <a class="accionEliminar" title="Ver PDF"><i class="fa fa-file-pdf-o"></i></a> Ver PDF &nbsp;&nbsp;&nbsp;
            </p>
        </div>
    </div>

    <div id="modalEvaluacion" class="modal fade" role="dialog">
        <div class="modal-dialog modal-lg">
            <!-- Modal content-->
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" onclick="cerrarModal()" class="close" data-dismiss="modal">&times;</button>
                    <h4 id="modalEvaluacionTitulo" class="modal-title"></h4>
                </div>
                <div class="modal-body">
                    <!--                    <row>
                            <div class="col-md-12 col-sm-12 col-xs-12" >-->
                    <table id="tablaEvaluacion" class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th style='text-align:center;vertical-align: middle;'>Pregunta</th>
                                <th style='text-align:center;vertical-align: middle;'>Malo</th>
                                <th style='text-align:center;vertical-align: middle;'>Regular</th>
                                <th style='text-align:center;vertical-align: middle;'>Bueno</th>
                                <th style='text-align:center;vertical-align: middle;'>Muy bueno</th>
                                <th style='text-align:center;vertical-align: middle;'>Excelente</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyEvaluacion">
                        </tbody>
                    </table>
                    <!--                        </div>
                                            </row>-->
                </div>
                <div class="modal-footer" id="evaluacionFooter">
                    <!--<button type="button" class="btn btn-info" onclick="guardarPreguntas()" data-toggle="reload"><i class="fa fa-save"></i> Guardar</button>-->
                    <button onclick="cerrarModal()" type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cancelar</button>
                </div>
            </div>
        </div>
    </div>

    <div id="modal" class="modal fade" role="dialog" style="z-index: 99999 !important;">
        <div class="modal-dialog">
            <!-- Modal content-->
            <div class="modal-content" id="divModalContentEvaluacionDetalle">
                <div class="modal-header">
                    <button type="button" class="close" onclick="cerrarModal()" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title"></h4>
                </div>
                <div class="modal-body">
                    <p id="pDatosColaborador"></p>
                    <br>
                    <h4><span id="spanTituloNineBox"></span></h4>
                    <div style="width: 100%;">
                        <table>
                            <tr>
                                <td>Potencial alto (16 - 20)</td>
                                <td class="cuadrante"><button type="button" id="cuadranteB3" class="btn btn-cuadrante btn-info">B3</button></td>
                                <td class="cuadrante"><button type="button" id="cuadranteB6" class="btn btn-cuadrante btn-warning">B6</button></td>
                                <td class="cuadrante"><button type="button" id="cuadranteB9" class="btn btn-cuadrante btn-warning">B9</button></td>
                            </tr>
                            <tr>
                                <td>Potencial promedio (9 - 15)</td>
                                <td class="cuadrante"><button type="button" id="cuadranteB2" class="btn btn-cuadrante btn-success">B2</button></td>
                                <td class="cuadrante"><button type="button" id="cuadranteB5" class="btn btn-cuadrante btn-success">B5</button></td>
                                <td class="cuadrante"><button type="button" id="cuadranteB8" class="btn btn-cuadrante btn-warning">B8</button></td>
                            </tr>
                            <tr>
                                <td>Potencial bajo (0 - 8)< /td>
                                <td class="cuadrante"><button type="button" id="cuadranteB1" class="btn btn-cuadrante btn-danger">B1</button></td>
                                <td class="cuadrante"><button type="button" id="cuadranteB4" class="btn btn-cuadrante btn-success">B4</button></td>
                                <td class="cuadrante"><button type="button" id="cuadranteB7" class="btn btn-cuadrante btn-info">B7</button></td>
                            </tr>
                            <tr>
                                <td></td>
                                <td style="text-align: center">Bajo (0-40)</td>
                                <td style="text-align: center">Promedio (41-60)</td>
                                <td style="text-align: center">Alto (61-100)</td>
                            </tr>
                            <tr>
                                <td></td>
                                <td style="text-align: center" colspan="3">Desempeño</td>
                            </tr>
                        </table>
                    </div>
                    <div class="info">
                        <h4><span id="tituloNineBox"></span></h4>
                        <p class="text-muted"><span id="descNineBox"></span></p>
                    </div>
                    <!-- <div class="panel panel-default"> -->
                    <div class="">
                        <div class="panel-heading">
                            <h4 class="panel-title">
                                <a data-toggle="collapse" data-parent="#accordion-test-2" href="#collapseOne-2" aria-expanded="false" class="collapsed">
                                    Definición de cuadrantes
                                </a>
                            </h4>
                        </div>
                        <div id="collapseOne-2" class="panel-collapse collapse" aria-expanded="false" style="height: 0px;">
                            <div class="panel-body">
                                <h4><span>B1 BAJO RENDIMIENTO</span></h4>
                                <p class="text-muted"><span>Evaluar permanencia en la empresa</span></p>

                                <h4><span>B2 DILEMA POR EVALUAR</span></h4>
                                <p class="text-muted"><span>Ofrecerle entrenamiento para mejorar su rol actual</span></p>

                                <h4><span>B3 ENIGMA</span></h4>
                                <p class="text-muted"><span>Revisar reubicación de puesto y/o evaluar verdadera vocación</span></p>

                                <h4><span>B4 BUEN RENDIMIENTO</span></h4>
                                <p class="text-muted"><span>Puede mejorar, asistir con entrenamiento</span></p>

                                <h4><span>B5 FUTURO PROMETEDOR</span></h4>
                                <p class="text-muted"><span>Con potencial para seguir creciendo</span></p>

                                <h4><span>B6 ESTRELLA EN CRECIMIENTO</span></h4>
                                <p class="text-muted"><span>Talento valioso. Desarrollarle en el puesto actual</span></p>

                                <h4><span>B7 PROFESIONAL CONFIABLE</span></h4>
                                <p class="text-muted"><span>Muy valioso pero aún no promocionable. Puede ayudar al desarrollo de otros.</span></p>

                                <h4><span>B8 ESTRELLA EN SU ÁREA</span></h4>
                                <p class="text-muted"><span>Trabajador valioso. Motivarle para que aún apunte más alto</span></p>

                                <h4><span>B9 FUTURO LÍDER</span></h4>
                                <p class="text-muted"><span>Listo para promocionar y afrontar nuevos desafíos</span></p>

                            </div>
                        </div>
                    </div>
                    <br>
                    <h4><span><b>Evaluación de desempeño por competencias </b></span></h4>
                    <div id="bar-chart" style="height: 250px;"></div>
                    <br>
                    <h4><span><b>Evaluación general de desempeño: </b></span><span id="pEvaluacionGeneralDesempenio"></span></h4>
                    <br>
                    <h4><span><b>RESULTADO</b></span></h4>
                    <p id="pResultadoEvaluacion"></p>
                </div>
                <div class="modal-footer" id="footer9Box">
                    <!--<button type="button" class="btn btn-danger" data-dismiss="modal">Cerrar</button>-->
                </div>
            </div>
        </div>
    </div>

    <div id="modalReporteInmediato" class="modal fade" role="dialog" data-backdrop="static">
        <div class="modal-dialog modal-lg">
            <!-- Modal content-->
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Reporte inmediato</h4>
                </div>
                <div class="modal-body">
                    <div class="panel panel-body">
                        <div class="col-md-12 col-sm-12 col-xs-12">
                            <table id="tablaReporteInmediato" class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th style='text-align:center;'>Usuario</th>
                                        <th style='text-align:center;'>Desempeño (%)</th>
                                        <th style='text-align:center;'>Potencial (%)</th>
                                        <th style='text-align:center;'>Acciones</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <!--<button onclick="guardarComentario()" type="button" class="btn btn-info"><i class="fa fa-save"></i> Guardar</button>-->
                    <button onclick="cerrarReporteInmediato()" type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cerrar</button>
                </div>
            </div>
        </div>
    </div>
    <div id="modalComentario" class="modal fade" role="dialog" data-backdrop="static">
        <div class="modal-dialog">
            <!-- Modal content-->
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Comentarios</h4>
                </div>
                <div class="modal-body">
                    <label>Fortaleza</label>
                    <textarea placeholder="Max 512 caracteres" id="txtFortaleza" class="form-control" rows="4" maxlength="512"></textarea>
                    <label>Oportunidad de mejora</label>
                    <textarea placeholder="Max 512 caracteres" id="txtOportunidadMejora" class="form-control" rows="4" maxlength="512"></textarea>
                </div>
                <div class="modal-footer" id="footerComentario">
                    <!--                        <button onclick="guardarComentario()" type="button" class="btn btn-info"><i class="fa fa-save"></i> Guardar</button>
                        <button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cerrar</button>-->
                </div>
            </div>
        </div>
    </div>

    <!--Morris Chart-->
    <script src="vistas/libs/imagina/assets/morris/morris.min.js"></script>
    <script src="vistas/libs/imagina/assets/morris/raphael.min.js"></script>

    <script src="vistas/com/Reportes/reporte_desempenio.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
</body>
<!-- Mirrored from coderthemes.com/velonic/admin/ by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 14 May 2015 23:15:09 GMT -->

</html>