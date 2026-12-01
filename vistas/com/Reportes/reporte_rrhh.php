<html lang="es">

<head>
    <style>
        .cuadrante {
            width: 30px;
            height: 50px;
            text-align: center;
            color: white;
        }

        .cuadrante-seleccionado {
            width: 50px;
            height: 50px;
            font-size: 18px;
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
    <input type="hidden" id="usuarioId" name="id" value="<?php echo $_GET['usuarioId']; ?>" />
    <input type="hidden" id="usuarioCodAd" name="codAd" value="<?php echo $_GET['usuarioCodAd']; ?>" />


    <div class="page-title">
        <h3 class="title"><span id="tituloPrincipal">Talento humano</span></h3>
    </div>


    <a id="aFiltrosEvaluacion" data-toggle="collapse" class="text-white" href="#accordion-styled-group1">
        <div class="bg-info">
            <h5 style="padding: 4px"><i class="ion-funnel" style="margin-left: 10px"></i> Filtrar por</h5>
        </div>
    </a>
    <div id="accordion-styled-group1" class="collapse" data-parent="#accordion-styled">
        <!--<div class="panel">-->
        <div class="panel panel-body">
            <div class="row">
                <div class="col-lg-2">
                    <div class="form-group">
                        <label>Area:</label>
                        <select id="cboArea" class="select2" data-placeholder="Seleccione"></select>
                    </div>
                </div>
                <div class="col-md-2" id="selectArea">
                    <div class="form-group">
                        <label>Sub Área:</label>
                        <select id="cboSubArea" class="select2" data-placeholder="Seleccione"></select>
                    </div>
                </div>
                <div class="col-md-4" id="selectUsuario">
                    <div class="form-group">
                        <label>Colaborador:</label>
                        <!--<input id="txtUsuario" type="text" class="form-control">-->
                        <select id="cboColaborador" class="select2" data-placeholder="Seleccione"></select>
                    </div>
                </div>
                <div class="col-md-2 rr-solo-objetivos" id="selectUsuario">
                    <div class="form-group">
                        <label>Objetivos:</label>

                        <select id="cboEstadoDesempeño" class="select2" data-placeholder="Seleccione estado objetivo" multiple>
                            <option value="-1">EVALUACIÓN NO INICIADA OBJETIVO</option>
                        </select>
                    </div>
                </div>
                <!-- Solo si el período evalúa funciones del puesto (resultado_reporte.js, rrAplicarTitulos) -->
                <div class="col-md-2 rr-solo-funciones">
                    <div class="form-group">
                        <label>Funciones del puesto:</label>
                        <select id="cboEstadoFuncion" class="select2" data-placeholder="Seleccione estado funciones" multiple></select>
                    </div>
                </div>
                <div class="col-md-2" id="selectUsuario">
                    <div class="form-group">
                        <label>Competencias:</label>

                        <select id="cboEstadoPotencial" class="select2" data-placeholder="Seleccione estado competencias" multiple></select>
                    </div>
                </div>
                <!-- Solo Talento Humano (POSICIONES_ESTRATEGICAS_PERFILES) -->
                <div class="col-md-2 mx-oculto" id="filtroEstrategica">
                    <div class="form-group">
                        <label>Posiciones estratégicas:</label>
                        <label class="mx-casilla" style="margin-top: 6px;" title="Solo los colaboradores que hoy ocupan un puesto marcado como posición estratégica (Configuración > Competencias > Asignación por puesto)">
                            <input type="checkbox" id="chkEstrategica" onchange="obtenerReporteXPeriodoRRHH()"> Solo posiciones estratégicas</label>
                    </div>
                </div>


            </div>
            <div class="col-lg-10"></div>
            <div class="row">
                <div class="form-group ml-md-auto">
                    <div class="btn-group dropdown">
                        <button type="button" class="btn btn-info" onclick="exportarExcelTalentoHumano(0)"><i class="fa fa-file-excel-o"></i> &nbsp; Exportar </button>
                        <button type="button" class="btn btn-info dropdown-toggle" data-toggle="dropdown" aria-expanded="false"><i class="caret"></i></button>
                        <ul class="dropdown-menu" role="menu">
                            <li><a onclick="exportarExcelTalentoHumano(1)" href="#">Todos</a></li>
                            <li class="divider"></li>
                            <li><a href="#" onclick="exportarExcelTalentoHumano(2)">Administrativos</a></li>
                            <li><a href="#" onclick="exportarExcelTalentoHumano(4)">Operarios</a></li>
                        </ul>
                    </div>
                    <button id="btnLimpiar" onclick="limpiarFiltros()" type="button" class="btn btn-default"><i class="icon-eraser2"></i> Limpiar</button>
                    <button id="btnBuscarSolicitud" onclick="obtenerReporteXPeriodoRRHH()" type="button" class="btn btn-info"><i class="icon-search4"></i> Buscar</button>
                </div>
            </div>
        </div>
    </div>







    <!--<div class="col-md-12 col-md-12 col-xs-12">-->
    <div id="reporteInmediatoContenedor" class="panel panel-default">
        <div class="row">
            <div class="col-lg-12">
                <div class="col-sm-9">
                </div>
                <div class="col-sm-3">
                    <select onchange="obtenerReporteXPeriodoRRHH()" class="select2" data-placeholder="Seleccione" id="cboPeriodo">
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
                                    <th style='text-align:center;'><span class="rr-titulo-desempenio">Desempeño</span>
                                        <small class="rr-composicion-desempenio" style="display:block;font-weight:400;"></small></th>
                                    <th style='text-align:center;'><span class="rr-titulo-potencial">Competencias</span>
                                        <small class="rr-composicion-potencial" style="display:block;font-weight:400;"></small></th>
                                    <th style='text-align:center;'>Evaluador</th>
                                    <th style='text-align:center;'>Evaluador Asignado</th>
                                    <th style='text-align:center;'>Estado</th>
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
                <ul class="nav nav-tabs">
                        <li class="active" id="li-active" >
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
                            <table id="tablaEvaluacion" class="table table-striped table-bordered">
                                <!-- <thead>
                                    <tr>
                                        <th style='text-align:center;vertical-align: middle;'>Pregunta</th>
                                        <th style='text-align:center;vertical-align: middle;'>Básico</th>
                                        <th style='text-align:center;vertical-align: middle;'>En desarrollo</th>
                                        <th style='text-align:center;vertical-align: middle;'>Desarrollado</th>
                                        <th style='text-align:center;vertical-align: middle;'>Experto</th>
                                    </tr>
                                </thead>
                                <tbody id="tbodyEvaluacion">
                                </tbody> -->
                            </table>
                        </div>
                        <div class="tab-pane" id="asignado">
                     
                        </div>

                    </div>
                </div>
                <div class="modal-footer" id="evaluacionFooter">
                    <!--<button type="button" class="btn btn-info" onclick="guardarPreguntas()" data-toggle="reload"><i class="fa fa-save"></i> Guardar</button>-->
                    <button onclick="cerrarModal()" type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cerrar</button>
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
                    <button onclick="cerrarModalEvaluacionObjetivo()" type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cerrar</button>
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
                                <!-- <td class="cuadrante"><button type="button" id="cuadranteB3" class="btn btn-cuadrante btn-info" >B3</button></td>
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
                    <div class="info">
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
                                        <th style='text-align:center;'><span class="rr-titulo-desempenio">Desempeño</span> (%)</th>
                                        <th style='text-align:center;'><span class="rr-titulo-potencial">Competencias</span> (%)</th>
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
                    <h4 class="modal-title">Comentario</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="evaluacionId" />
                    <textarea placeholder="Max 512 caracteres" id="comentario" class="form-control" rows="7" maxlength="512"></textarea>
                </div>
                <div class="modal-footer" id="footerComentario">
                    <!--                        <button onclick="guardarComentario()" type="button" class="btn btn-info"><i class="fa fa-save"></i> Guardar</button>
                        <button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cerrar</button>-->
                </div>
            </div>
        </div>
    </div>


    <script src="vistas/com/EvaluacionFuncion/visor_funcion.js"></script>
    <script src="vistas/com/Evaluaciones/visor_competencias.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
    <script src="vistas/com/util/nine_box.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
    <script src="vistas/com/Reportes/resultado_reporte.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
    <script src="vistas/com/Reportes/reporte_rrhh.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
</body>
<!-- Mirrored from coderthemes.com/velonic/admin/ by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 14 May 2015 23:15:09 GMT -->

</html>