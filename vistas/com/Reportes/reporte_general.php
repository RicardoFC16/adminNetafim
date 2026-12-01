<html lang="es">

<head>
    <link href="vistas/libs/imagina/assets/nestable/jquery.nestable.css" rel="stylesheet" />
    <script>
        altura();
    </script>
    <style>
        .cuadrante {
            width: 30px;
            height: 50px;
            text-align: center;
            color: white;
        }

        .cuadrante2 {
            width: 30px;
            height: 50px;
            text-align: center;
        }

        .cuadrante-seleccionado {
            width: 50px;
            height: 50px;
            font-size: 18px;
        }

        .cuadrante-seleccionado2 {
            width: 50px;
            height: 50px;
            font-size: 18px;
        }

        .cuadrante-grafico {
            width: 100px;
            height: 100px;
            text-align: center;
            color: white;
        }

        .cuadrante-grafico2 {
            width: 100px;
            height: 100px;
            text-align: center;
            color: white;
        }

        .cuadrante-seleccionado-grafico {
            width: 90px;
            height: 90px;
            font-size: 21px;
        }

        .cuadrante-seleccionado-grafico2 {
            width: 90px;
            height: 90px;
            font-size: 21px;
        }

        .btn-cuadrante-grafico {
            width: 80px;
            height: 80px;
            font-size: 18px;
        }

        .btn-cuadrante-grafico2 {
            width: 80px;
            height: 80px;
            font-size: 18px;
        }

        .info-seleccionado-grafico {
            font-size: 15px;
            font-weight: bold;
            color: black;
        }

        .info-seleccionado-grafico2 {
            font-size: 15px;
            font-weight: bold;
            color: black;
        }

        .rojo {
            background-color: #fc0b18;
        }

        .azul {
            background-color: #1085ff;
        }

        .verde {
            background-color: #5dff2a;
        }

        .verde-oscuro {
            background-color: #4eb53e;
        }
    </style>
    <link href="vistas/com/EvaluacionFuncion/visor_funcion.css" rel="stylesheet" />
    <link href="vistas/com/Evaluaciones/visor_competencias.css" rel="stylesheet" />
</head>

<body>
    <div class="page-title">
        <div class="row">
            <div class="col-lg-9 col-md-9 col-sm-9">
                <h3 class="title">Reporte general</h3>
            </div>
            <div class="col-lg-3 col-md-3 col-sm-3">
                <select onchange="getAll()" class="select2" data-placeholder="Seleccione" id="cboPeriodoArbol">
                </select>
            </div>
        </div>
    </div>
    <div class="row">

        <!--<div class="col-md-12 col-md-12 col-xs-12">-->
        <div class="panel panel-default">
            <div class="panel panel-body">
                <div class="dd" id="tree">
                </div>
            </div>

            <div style="clear:left">
                <p><b>Leyenda:&nbsp;&nbsp;</b>
                    <a class="accionInmediato" title="Ver reporte inmediato"><i class="fa fa-user"></i></a> Ver reporte inmediato &nbsp;&nbsp;&nbsp;
                    <a class="accionTotal" title="Ver reporte total"><i class="fa fa-users"></i></a> Ver reporte total &nbsp;&nbsp;&nbsp;
                    <a class="accionVisualizar" title="Ver gráfico inmediato"><i class="fa fa-line-chart"></i></a> Ver gráfico inmediato &nbsp;&nbsp;&nbsp;
                    <a class="accionVisualizar" title="Ver gráfico total"><i class="fa fa-area-chart"></i></a> Ver gráfico total &nbsp;&nbsp;&nbsp;
                </p>
            </div>
        </div>
        <div id="modalReporteInmediato" class="modal fade" role="dialog" data-backdrop="static">
            <!-- <div class="modal-dialog modal-lg"> -->
            <div class="modal-dialog modal-full">
                <!-- Modal content-->
                <div class="modal-content" id="loaderReporteInmediato">
                    <div class="modal-header">
                        <div class="row">
                            <div class="col-12">
                                <div class="col-sm-9">
                                    <h4 id="modalEvaluacionesTitulo" class="modal-title"></h4>
                                </div>
                                <div class="col-sm-3">
                                    <select onchange="obtenerReporteXPeriodo()" class="select2" data-placeholder="Seleccione" id="cboPeriodo">
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-body">
                        <div id="reporteInmediatoContenedor" class="panel panel-default">
                            <div class="row">
                                <div class="col-lg-12">
                                    <div class="panel panel-body">
                                        <div class="col-md-12 col-sm-12 col-xs-12">
                                            <table id="tablaEvaluaciones" class="table table-striped table-bordered">
                                                <thead>
                                                    <tr>
                                                        <th style='text-align:center;'>Usuario</th>
                                                        <th style='text-align:center;'>Cargo</th>
                                                        <th style='text-align:center;'><span class="rr-titulo-desempenio">Desempeño</span> (%)</th>
                                                        <th style='text-align:center;'><span class="rr-titulo-potencial">Competencias</span> (%)</th>
                                                        <th style='text-align:center;'>Acciones</th>
                                                    </tr>
                                                </thead>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cerrar</button>
                    </div>
                    <div style="clear:left">
                        <p><b>Leyenda:&nbsp;&nbsp;</b>
                            <a class="accionVisualizar" title="Visualizar"><i class="fa fa fa-search"></i></a> Visualizar &nbsp;&nbsp;&nbsp;
                            <a class="accionEliminar" title="Ver PDF"><i class="fa fa-file-pdf-o"></i></a> Ver PDF &nbsp;&nbsp;&nbsp;
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div id="modalEvaluacion" class="modal fade" role="dialog" data-backdrop="static" style="z-index: 99999 !important;">
            <div class="modal-dialog modal-lg">
                <!-- Modal content-->
                <div class="modal-content">
                    <div class="modal-header" id="modalEvaluacionHeader">
                    </div>
                    <div class="modal-body">
                        <ul class="nav nav-tabs">
                            <li class="active" id="li-active">
                                <a href="#jefe" data-toggle="tab" aria-expanded="true">
                                    <span class="visible-xs"><i class="fa fa-home"></i></span>
                                    <span class="hidden-xs" id="estadoEvaluaciónJefe"> </span>
                                </a>
                            </li>
                            <li class="" id="li-asignado">
                                <a href="#asignado" data-toggle="tab" aria-expanded="false">
                                    <span class="visible-xs"><i class="fa fa-user"></i></span>
                                    <span class="hidden-xs" id="estadoEvaluaciónAsignado"></span>
                                </a>
                            </li>
                        </ul>
                        <div class="tab-content">
                            <div class="tab-pane active" id="jefe">
                                <!-- <table id="tablaEvaluacion" class="table table-striped table-bordered">
                                    <thead>
                                        <tr>
                                            <th style='text-align:center;vertical-align: middle;'>Pregunta</th>
                                            <th style='text-align:center;vertical-align: middle;'>Básico</th>
                                            <th style='text-align:center;vertical-align: middle;'>En desarrollo</th>
                                            <th style='text-align:center;vertical-align: middle;'>Desarrollado</th>
                                            <th style='text-align:center;vertical-align: middle;'>Experto</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyEvaluacion">
                                    </tbody>
                                </table> -->
                            </div>
                            <div class="tab-pane" id="asignado">

                            </div>

                        </div>
                    </div>
                    <div class="modal-footer" id="evaluacionFooter">
                        <!--<button type="button" class="btn btn-info" onclick="guardarPreguntas()" data-toggle="reload"><i class="fa fa-save"></i> Guardar</button>-->
                        <!--                            <button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cerrar</button>-->
                    </div>
                </div>
            </div>
        </div>



        <div id="modalEvaluacionObjetivo" class="modal fade" role="dialog">
            <div class="modal-dialog modal-lg">
                <!-- Modal content-->
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 id="modalEvaluacionTituloObjetivo" class="modal-title"></h4>
                    </div>
                    <div class="modal-body">
                        <!--                    <row>
                            <div class="col-md-12 col-sm-12 col-xs-12" >-->
                        <table id="tablaEvaluacionObjetivo" class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th style='text-align:center;vertical-align: middle;'>Objetivos</th>
                                    <th style='text-align:center;vertical-align: middle;'>Peso</th>
                                    <th style='text-align:center;vertical-align: middle;'>Meta lograda</th>
                                    <th style='text-align:center;vertical-align: middle;'>Puntaje obtenido</th>

                                </tr>
                            </thead>
                            <tbody id="tbodyEvaluacionObjetivo">
                            </tbody>
                        </table>

                    </div>
                    <div class="modal-footer" id="evaluacionFooterObjetivo">
                        <!--                    <button type="button" class="btn btn-info" onclick="guardarPreguntas()" data-toggle="reload"><i class="fa fa-save"></i> Guardar</button>
                        <button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cerrar</button>-->
                        <button onclick="cerrarModal2()" type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cerrar</button>
                    </div>
                </div>
            </div>
        </div>





        <div id="modal" class="modal fade" role="dialog" data-backdrop="static" style="z-index: 99999 !important;">
            <div class="modal-dialog">
                <!-- Modal content-->
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" onclick="cerrarModal()" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title"></h4>
                    </div>
                    <div class="modal-body">
                        <div style="width: 100%;">
                            <table>
                                <tr>
                                    <td>Potencial alto (16 - 20)</td>
                                    <!-- <td class="cuadrante"><button type="button" id="cuadranteB3" class="btn btn-cuadrante btn-info">B3</button></td>
                                    <td class="cuadrante"><button type="button" id="cuadranteB6" class="btn btn-cuadrante btn-warning">B6</button></td>
                                    <td class="cuadrante"><button type="button" id="cuadranteB9" class="btn btn-cuadrante btn-warning">B9</button></td> -->
                                    <td class="cuadrante"><button type="button" id="cuadranteB3" class="btn btn-cuadrante azul">B3</button></td>
                                    <td class="cuadrante"><button type="button" id="cuadranteB6" class="btn btn-cuadrante verde">B6</button></td>
                                    <td class="cuadrante"><button type="button" id="cuadranteB9" class="btn btn-cuadrante verde-oscuro">B9</button></td>
                                </tr>
                                <tr>
                                    <td>Potencial promedio (9 - 15)</td>
                                    <!-- <td class="cuadrante"><button type="button" id="cuadranteB2" class="btn btn-cuadrante btn-success">B2</button></td>
                                    <td class="cuadrante"><button type="button" id="cuadranteB5" class="btn btn-cuadrante btn-success">B5</button></td>
                                    <td class="cuadrante"><button type="button" id="cuadranteB8" class="btn btn-cuadrante btn-warning">B8</button></td> -->
                                    <td class="cuadrante"><button type="button" id="cuadranteB2" class="btn btn-cuadrante rojo">B2</button></td>
                                    <td class="cuadrante"><button type="button" id="cuadranteB5" class="btn btn-cuadrante azul">B5</button></td>
                                    <td class="cuadrante"><button type="button" id="cuadranteB8" class="btn btn-cuadrante verde">B8</button></td>
                                </tr>
                                <tr>
                                    <td>Potencial bajo (0 - 8)</td>
                                    <!-- <td class="cuadrante"><button type="button" id="cuadranteB1" class="btn btn-cuadrante btn-danger">B1</button></td>
                                    <td class="cuadrante"><button type="button" id="cuadranteB4" class="btn btn-cuadrante btn-success">B4</button></td>
                                    <td class="cuadrante"><button type="button" id="cuadranteB7" class="btn btn-cuadrante btn-info">B7</button></td> -->
                                    <td class="cuadrante"><button type="button" id="cuadranteB1" class="btn btn-cuadrante rojo">B1</button></td>
                                    <td class="cuadrante"><button type="button" id="cuadranteB4" class="btn btn-cuadrante rojo">B4</button></td>
                                    <td class="cuadrante"><button type="button" id="cuadranteB7" class="btn btn-cuadrante azul">B7</button></td>
                                </tr>
                                <tr>
                                    <td></td>
                                    <td style="text-align: center">Bajo (0-40)</td>
                                    <td style="text-align: center">Promedio (41-70)</td>
                                    <td style="text-align: center">Alto (71-80)</td>
                                </tr>
                                <tr>
                                    <td></td>
                                    <td style="text-align: center" colspan="3">Desempeño</td>
                                </tr>
                            </table>
                        </div>
                        <div class="info-grafico">
                            <h4><span id="tituloNineBox"></span></h4>
                            <p class="text-muted"><span id="descNineBox"></span></p>
                        </div>
                    </div>
                    <div class="modal-footer" id="footer9Box">
                        <!--<button type="button" class="btn btn-danger" data-dismiss="modal">Cerrar</button>-->
                    </div>
                </div>
            </div>
        </div>
        <div id="modalGrafico" class="modal fade" role="dialog" data-backdrop="static">
            <div class="modal-dialog modal-lg">
                <!-- Modal content-->
                <div class="modal-content" id="loaderGraficoInmediato">
                    <div class="modal-header">
                        <div class="row">
                            <div class="col-12">
                                <div class="col-sm-3">
                                    <h3 class="panel-title">Selecciona el periodo</h3>
                                </div>
                                <div class="col-sm-9">
                                    <form class="form-inline" role="form" target="_blank" action="vistas/com/reporte/graficoInmediatoRGeneralPDF.php" method="post">
                                        <div class="form-group col-md-8">
                                            <select onchange="obtenerGraficoInmediatoXPeriodo()" class="select2" data-placeholder="Seleccione" id="cboPeriodoGrafico">
                                            </select>
                                        </div>
                                        <input type="hidden" id="periodoIdGI" name="periodoIdGI" value="" />
                                        <input type="hidden" id="tipoGI" name="tipoGI" value="" />
                                        <input type="hidden" id="idGI" name="idGI" value="" />
                                        <a onclick="parentNode.submit();" class="btn btn-danger" title="Ver PDF"><i class="fa fa-file-pdf-o"></i> Ver PDF</a>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="panel panel-default">
                                    <div class="panel-heading">
                                        <h3 class="panel-title">Gráfico</h3>
                                    </div>
                                    <table>
                                        <tr>
                                            <td>Potencial alto (16 - 20)</td>
                                            <!-- <td class="cuadrante-grafico"><button type="button" onclick="infoSeleccionado('B3')" id="cuadrante-graficoB3" class="btn btn-cuadrante-grafico disabled btn-info">B3<br><span id="porcentaje-graficoB3" class="cuadrante-porcentaje-grafico"></span></button></td>
                                            <td class="cuadrante-grafico"><button type="button" onclick="infoSeleccionado('B6')" id="cuadrante-graficoB6" class="btn btn-cuadrante-grafico disabled btn-warning">B6<br><span id="porcentaje-graficoB6" class="cuadrante-porcentaje-grafico"></span></button></td>
                                            <td class="cuadrante-grafico"><button type="button" onclick="infoSeleccionado('B9')" id="cuadrante-graficoB9" class="btn btn-cuadrante-grafico disabled btn-warning">B9<br><span id="porcentaje-graficoB9" class="cuadrante-porcentaje-grafico"></span></button></td> -->
                                            <td class="cuadrante-grafico"><button type="button" onclick="infoSeleccionado('B3')" id="cuadrante-graficoB3" class="btn btn-cuadrante-grafico disabled azul">B3<br><span id="porcentaje-graficoB3" class="cuadrante-porcentaje-grafico"></span></button></td>
                                            <td class="cuadrante-grafico"><button type="button" onclick="infoSeleccionado('B6')" id="cuadrante-graficoB6" class="btn btn-cuadrante-grafico disabled verde">B6<br><span id="porcentaje-graficoB6" class="cuadrante-porcentaje-grafico"></span></button></td>
                                            <td class="cuadrante-grafico"><button type="button" onclick="infoSeleccionado('B9')" id="cuadrante-graficoB9" class="btn btn-cuadrante-grafico disabled verde-oscuro">B9<br><span id="porcentaje-graficoB9" class="cuadrante-porcentaje-grafico"></span></button></td>
                                        </tr>
                                        <tr>
                                            <td>Potencial promedio (9 - 15)</td>
                                            <!-- <td class="cuadrante-grafico"><button type="button" onclick="infoSeleccionado('B2')" id="cuadrante-graficoB2" class="btn btn-cuadrante-grafico disabled btn-success">B2<br><span id="porcentaje-graficoB2" class="cuadrante-porcentaje-grafico"></span></button></td>
                                            <td class="cuadrante-grafico"><button type="button" onclick="infoSeleccionado('B5')" id="cuadrante-graficoB5" class="btn btn-cuadrante-grafico disabled btn-success">B5<br><span id="porcentaje-graficoB5" class="cuadrante-porcentaje-grafico"></span></button></td>
                                            <td class="cuadrante-grafico"><button type="button" onclick="infoSeleccionado('B8')" id="cuadrante-graficoB8" class="btn btn-cuadrante-grafico disabled btn-warning">B8<br><span id="porcentaje-graficoB8" class="cuadrante-porcentaje-grafico"></span></button></td> -->
                                            <td class="cuadrante-grafico"><button type="button" onclick="infoSeleccionado('B2')" id="cuadrante-graficoB2" class="btn btn-cuadrante-grafico disabled rojo">B2<br><span id="porcentaje-graficoB2" class="cuadrante-porcentaje-grafico"></span></button></td>
                                            <td class="cuadrante-grafico"><button type="button" onclick="infoSeleccionado('B5')" id="cuadrante-graficoB5" class="btn btn-cuadrante-grafico disabled azul">B5<br><span id="porcentaje-graficoB5" class="cuadrante-porcentaje-grafico"></span></button></td>
                                            <td class="cuadrante-grafico"><button type="button" onclick="infoSeleccionado('B8')" id="cuadrante-graficoB8" class="btn btn-cuadrante-grafico disabled verde">B8<br><span id="porcentaje-graficoB8" class="cuadrante-porcentaje-grafico"></span></button></td>
                                        </tr>
                                        <tr>
                                            <td>Potencial bajo (0 - 8)</td>
                                            <!-- <td class="cuadrante-grafico"><button type="button" onclick="infoSeleccionado('B1')" id="cuadrante-graficoB1" class="btn btn-cuadrante-grafico disabled btn-danger">B1<br><span id="porcentaje-graficoB1" class="cuadrante-porcentaje-grafico"></span></button></td>
                                            <td class="cuadrante-grafico"><button type="button" onclick="infoSeleccionado('B4')" id="cuadrante-graficoB4" class="btn btn-cuadrante-grafico disabled btn-success">B4<br><span id="porcentaje-graficoB4" class="cuadrante-porcentaje-grafico"></span></button></td>
                                            <td class="cuadrante-grafico"><button type="button" onclick="infoSeleccionado('B7')" id="cuadrante-graficoB7" class="btn btn-cuadrante-grafico disabled btn-info">B7<br><span id="porcentaje-graficoB7" class="cuadrante-porcentaje-grafico"></span></button></td> -->
                                            <td class="cuadrante-grafico"><button type="button" onclick="infoSeleccionado('B1')" id="cuadrante-graficoB1" class="btn btn-cuadrante-grafico disabled rojo">B1<br><span id="porcentaje-graficoB1" class="cuadrante-porcentaje-grafico"></span></button></td>
                                            <td class="cuadrante-grafico"><button type="button" onclick="infoSeleccionado('B4')" id="cuadrante-graficoB4" class="btn btn-cuadrante-grafico disabled rojo">B4<br><span id="porcentaje-graficoB4" class="cuadrante-porcentaje-grafico"></span></button></td>
                                            <td class="cuadrante-grafico"><button type="button" onclick="infoSeleccionado('B7')" id="cuadrante-graficoB7" class="btn btn-cuadrante-grafico disabled azul">B7<br><span id="porcentaje-graficoB7" class="cuadrante-porcentaje-grafico"></span></button></td>
                                        </tr>
                                        <tr>
                                            <td></td>
                                            <td style="text-align: center">Bajo (0-40)</td>
                                            <td style="text-align: center">Promedio (41-70)</td>
                                            <td style="text-align: center">Alto (71-80)</td>
                                        </tr>
                                        <tr>
                                            <td></td>
                                            <td style="text-align: center" colspan="3">Desempeño</td>
                                        </tr>
                                    </table>
                                </div>

                                <div class="panel panel-default">
                                    <div class="panel-heading">
                                        <h3 class="panel-title">Porcentaje de avance</h3>
                                    </div>
                                    <div class="container">
                                        <div id="flot-pie-chart-inmediato" style="width:350px;height:350px;"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="panel panel-default">
                                    <div class="panel-heading">
                                        <h3 class="panel-title">Resumen</h3>
                                    </div>
                                    <div id="contenedorResumen" class="panel-body">

                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cerrar</button>
                    </div>
                </div>
            </div>
        </div>






        <div id="modalGrafico-total" class="modal fade" role="dialog" data-backdrop="static">
            <div class="modal-dialog modal-lg">
                <!-- Modal content-->
                <div class="modal-content" id="loaderGraficoTotal">
                    <div class="modal-header">
                        <div class="row">
                            <div class="col-12">
                                <div class="col-sm-3">
                                    <h3 class="panel-title">Selecciona el periodo</h3>
                                </div>
                                <div class="col-sm-9">
                                    <form class="form-inline" role="form" target="_blank" action="vistas/com/reporte/graficoTotalRGeneralPDF.php" method="post">
                                        <div class="form-group col-md-8">
                                            <select onchange="obtenerGraficoTotalXPeriodo()" class="select2" data-placeholder="Seleccione" id="cboPeriodoGrafico2">
                                            </select>
                                        </div>
                                        <input type="hidden" id="periodoIdGT" name="periodoIdGT" value="" />
                                        <input type="hidden" id="tipoGT" name="tipoGT" value="" />
                                        <input type="hidden" id="idGT" name="idGT" value="" />
                                        <a onclick="parentNode.submit();" class="btn btn-danger" title="Ver PDF"><i class="fa fa-file-pdf-o"></i> Ver PDF</a>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="panel panel-default">
                                    <div class="panel-heading">
                                        <h3 class="panel-title">Gráfico</h3>
                                    </div>
                                    <table>
                                        <tr>
                                            <td>Potencial alto (16 - 20)</td>
                                            <td class="cuadrante-grafico"><button type="button" onclick="infoSeleccionado('B3')" id="cuadrante-grafico2B3" class="btn btn-cuadrante-grafico2 disabled azul">B3<br><span id="porcentaje-grafico2B3" class="cuadrante-porcentaje-grafico2"></span></button></td>
                                            <td class="cuadrante-grafico"><button type="button" onclick="infoSeleccionado('B6')" id="cuadrante-grafico2B6" class="btn btn-cuadrante-grafico2 disabled verde">B6<br><span id="porcentaje-grafico2B6" class="cuadrante-porcentaje-grafico2"></span></button></td>
                                            <td class="cuadrante-grafico"><button type="button" onclick="infoSeleccionado('B9')" id="cuadrante-grafico2B9" class="btn btn-cuadrante-grafico2 disabled verde-oscuro">B9<br><span id="porcentaje-grafico2B9" class="cuadrante-porcentaje-grafico2"></span></button></td>
                                        </tr>
                                        <tr>
                                            <td>Potencial promedio (9 - 15)</td>
                                            <td class="cuadrante-grafico2"><button type="button" onclick="infoSeleccionado('B2')" id="cuadrante-grafico2B2" class="btn btn-cuadrante-grafico2 disabled rojo">B2<br><span id="porcentaje-grafico2B2" class="cuadrante-porcentaje-grafico2"></span></button></td>
                                            <td class="cuadrante-grafico2"><button type="button" onclick="infoSeleccionado('B5')" id="cuadrante-grafico2B5" class="btn btn-cuadrante-grafico2 disabled azul">B5<br><span id="porcentaje-grafico2B5" class="cuadrante-porcentaje-grafico2"></span></button></td>
                                            <td class="cuadrante-grafico2"><button type="button" onclick="infoSeleccionado('B8')" id="cuadrante-grafico2B8" class="btn btn-cuadrante-grafico2 disabled verde">B8<br><span id="porcentaje-grafico2B8" class="cuadrante-porcentaje-grafico2"></span></button></td>
                                        </tr>
                                        <tr>
                                            <td>Potencial bajo (0 - 8)</td>
                                            <td class="cuadrante-grafico2"><button type="button" onclick="infoSeleccionado('B1')" id="cuadrante-grafico2B1" class="btn btn-cuadrante-grafico2 disabled rojo">B1<br><span id="porcentaje-grafico2B1" class="cuadrante-porcentaje-grafico2"></span></button></td>
                                            <td class="cuadrante-grafico2"><button type="button" onclick="infoSeleccionado('B4')" id="cuadrante-grafico2B4" class="btn btn-cuadrante-grafico2 disabled rojo">B4<br><span id="porcentaje-grafico2B4" class="cuadrante-porcentaje-grafico2"></span></button></td>
                                            <td class="cuadrante-grafico2"><button type="button" onclick="infoSeleccionado('B7')" id="cuadrante-grafico2B7" class="btn btn-cuadrante-grafico2 disabled azul">B7<br><span id="porcentaje-grafico2B7" class="cuadrante-porcentaje-grafico2"></span></button></td>
                                        </tr>
                                        <tr>
                                            <td></td>
                                            <td style="text-align: center">Bajo (0-40)</td>
                                            <td style="text-align: center">Promedio (41-70)</td>
                                            <td style="text-align: center">Alto (71-80)</td>
                                        </tr>
                                        <tr>
                                            <td></td>
                                            <td style="text-align: center" colspan="3">Desempeño</td>
                                        </tr>
                                    </table>
                                </div>


                                <div class="panel panel-default">
                                    <div class="panel-heading">
                                        <h3 class="panel-title">Porcentaje de avance</h3>
                                    </div>
                                    <div class="container">
                                        <div id="flot-pie-chart" style="width:350px;height:350px;"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="panel panel-default">
                                    <div class="panel-heading">
                                        <h3 class="panel-title">Resumen</h3>
                                    </div>
                                    <div id="contenedorResumen2" class="panel-body">

                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cerrar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <script src="vistas/com/EvaluacionFuncion/visor_funcion.js"></script>
    <script src="vistas/com/Evaluaciones/visor_competencias.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
    <script src="vistas/com/util/nine_box.js"></script>
    <script src="vistas/com/Reportes/resultado_reporte.js"></script>
    <script src="vistas/com/Reportes/reporte_general.js"></script>


</body>
<!-- Mirrored from coderthemes.com/velonic/admin/ by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 14 May 2015 23:15:09 GMT -->

</html>