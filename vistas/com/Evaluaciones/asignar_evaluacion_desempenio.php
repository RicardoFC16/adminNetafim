<html lang="es">

<head>
    <script>
        altura();
    </script>
    <style>
        .mtable thead tr th {
            vertical-align: top;
            text-align: center;
            font-size: 18px;
        }

        td.rotate {
            /* Something you can count on */
            height: 140px;
            white-space: nowrap;
        }

        td.rotate>div {
            transform:
                /* Magic Numbers */
                translate(25px, 51px)
                /* 45 is really 360 - 45 */
                rotate(270deg);
            width: 20px;
        }

        td.rotate>div>span {
            padding: 5px 10px;
        }

        .negrita {
            font-weight: bold;
        }
    </style>
</head>

<body>
    <div class="page-title">
        <div class="row">
            <div class="col-lg-7 col-md-7 col-sm-7">
                <h3 class="title">Evaluación de objetivos operativos</h3>
            </div>
            <div class="col-lg-2 col-md-2 col-sm-2">
                <!-- <button style="float: right;" onclick="verEvaluacionDesempenioGeneral()" type="button" class="btn btn-info"><i class="ion-android-star"></i> Desempeño</button> -->
            </div>
            <div class="col-lg-3 col-md-3 col-sm-3">
                <select onchange="obtenerEvaluacionesXPeriodo()" class="select2" data-placeholder="Seleccione" id="cboPeriodo">
                </select>
            </div>
        </div>
    </div>
    <div class="panel" id="EvaluacionesContenedor">
        <div class="row">
            <div class="col-md-12 col-sm-12 col-xs-12">
                <table id="tablaEvaluaciones" class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <!-- <th>Código</th> -->
                            <th>Usuario</th>
                            <th>Cargo</th>
                            <th>Tipo evaluación</th>
                            <th title="Periodo asignado">Periodo</th>
                            <!-- <th style='text-align:center;'>Comentario</th> -->
                            <th>Estado</th>
                            <th>Evalua aquí</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-12">
                <div style="clear:left">
                    <p>
                        <b>Leyenda:&nbsp;&nbsp;</b>
                        <a title="Evaluación"><i style="color:green;" class="ion-play"></i></a> Evaluación
                        <!-- <a title="Revisar"><i style="color:green;" class="ion-checkmark-round"></i></a> Revisar -->
                        <a title="Visualizar"><i style="color:#4abed8;" class="ion-search"></i></a> Visualizar
                        <!-- &nbsp; <b>Tipo de evaluación:</b>
                        &nbsp;<a class=" text-center" style="background-color: #dfdfff;">A Subordinado</a>
                        &nbsp;<a class=" text-center" style="background-color: #e2ffe2;">Autoevaluación</a>
                        &nbsp;<a class=" text-center" style="background-color: #ffe5e5;">A Jefe</a> -->
                    </p>
                </div>
            </div>
        </div>
    </div>
    <div id="modalEvaluaciones" class="modal fade" role="dialog">
        <div class="modal-dialog">
            <!-- Modal content-->
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 id="modalEvaluacionesTitulo" class="modal-title"></h4>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="form-group col-md-12 ">
                            <label>Seleccione el nivel: *</label>
                            <select onchange="obtenerParticipantes()" class="select2" data-placeholder="Seleccione participante" id="cboCategoriaInsertar">
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-12 ">
                            <label>Seleccione el participante: *</label>
                            <select class="select2" data-placeholder="Seleccione participante" id="cboParticipante">
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" id="botonesFooter">
                    <button type="button" class="btn btn-info" onclick="guardar()" data-toggle="reload"><i class="fa fa-save"></i> Guardar</button>
                    <button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cancelar</button>
                </div>
            </div>

        </div>
    </div>
    </div>
    <div id="modalEvaluacion" class="modal fade" role="dialog" data-backdrop="static">
        <div class="modal-dialog modal-lg" id="modalEvaluacionLoader">
            <!-- Modal content-->
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 id="modalEvaluacionTitulo" class="modal-title"></h4>
                </div>
                <div class="modal-body">
                    <!--                    <row>
                        <div class="col-md-12 col-sm-12 col-xs-12" >-->
                    <table id="tablaEvaluacion" class="table table-striped table-bordered">
                        <thead id="theadEvaluacion">
                            <!-- <tr>
                                <th style='text-align:center;vertical-align: middle;'>Pregunta</th>
                                <th style='text-align:center;vertical-align: middle;'>Básico</th>
                                <th style='text-align:center;vertical-align: middle;'>En desarrollo</th>
                                <th style='text-align:center;vertical-align: middle;'>Desarrollado</th>
                                <th style='text-align:center;vertical-align: middle;'>Experto</th>
                            </tr> -->
                        </thead>
                        <tbody id="tbodyEvaluacion">
                        </tbody>
                    </table>
                    <!--                        </div>
                                        </row>-->
                </div>
                <div class="modal-footer" id="evaluacionFooter">
                    <!--                    <button type="button" class="btn btn-info" onclick="guardarPreguntas()" data-toggle="reload"><i class="fa fa-save"></i> Guardar</button>
                    <button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cancelar</button>-->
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
                    <label>Fortaleza *</label>
                    <textarea placeholder="Max 512 caracteres" id="txtFortaleza" class="form-control" rows="4" maxlength="512"></textarea>
                    <label>Oportunidad de mejora *</label>
                    <textarea placeholder="Max 512 caracteres" id="txtOportunidadMejora" class="form-control" rows="4" maxlength="512"></textarea>
                </div>
                <div class="modal-footer" id="footerComentario">
                    <!--                        <button onclick="guardarComentario()" type="button" class="btn btn-info"><i class="fa fa-save"></i> Guardar</button>
                        <button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cerrar</button>-->
                </div>
            </div>
        </div>
    </div>
    <div id="modalEvaluacionDesempenioGeneral" class="modal fade" role="dialog">
        <div class="modal-dialog">
            <!-- Modal content-->
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title" id="modalTituloEvaluacionDesempenioGeneral">Evaluación de desempeño</h4>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <label>Resultado final:</label>
                            <p id="pResultadoFinal" class="negrita" style="background-color: rgb(138, 93, 188); color: white;"></p>
                        </div>

                        <div class="col-md-12">
                            <br>
                            <label>Fortaleza:</label>
                            <p id="pFortalezaEv"></p>
                            <label>Oportunidad de mejora:</label>
                            <p id="pOportunidadMejoraEv"></p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="vistas/com/Evaluaciones/asignar_evaluacion_desempenio.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
</body>

<!-- Mirrored from coderthemes.com/velonic/admin/ by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 14 May 2015 23:15:09 GMT -->

</html>