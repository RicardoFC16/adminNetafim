<html lang="es">

<head>
    <!--C3 Chart CSS -->
    <link href="vistas/libs/imagina/assets/c3-chart/c3.css" rel="stylesheet" />

    <link rel="stylesheet" type="text/css" href="vistas/libs/imagina/assets/form-wizard/jquery.steps.css" />
    <style>

    </style>
</head>

<body>
    <div class="page-title">
        <h3 class="title"><span id="tituloPrincipal">Reporte Capacitaciones Usuarios</span></h3>
    </div>




    <div class="col-md-12">
        <a id="aFiltrosEvaluacion" data-toggle="collapse" class="text-white" href="#accordion-styled-group1">
            <div class="bg-info">
                <h5 style="padding: 4px"><i class="ion-funnel" style="margin-left: 10px"></i> Filtrar por</h5>
            </div>
        </a>
        <div id="accordion-styled-group1" class="collapse" data-parent="#accordion-styled">
            <div class="panel panel-body">

                <div class="row">
                    <div class="col-md-6" id="selectUsuario">
                        <div class="form-group">
                            <label>Colaborador:</label>
                            <!--<input id="txtUsuario" type="text" class="form-control">-->
                            <select id="cboColaborador" class="select2" data-placeholder="Seleccione"></select>
                        </div>
                    </div>

                    <div class="col-md-6" id="selectUsuario">
                        <div class="form-group">
                            <label>Periodo:</label>
                            <select id="cboPeriodo" class="select2" data-placeholder="Seleccione">
                            </select>
                        </div>
                    </div>

                </div>
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group ml-md-auto" style="display: flex;justify-content: flex-end;">
                            <button id="btnLimpiar" onclick="descargarExcelCapacitaciones()" type="button" class="btn btn-success"><i class="fa fa-file-excel-o"></i> Exportar Excel</button>
                            <button id="btnLimpiar" onclick="limpiarFiltros()" type="button" class="btn btn-default"  style="margin-left: 10px;"><i class="fa fa-eraser"></i> Limpiar</button>
                            <button id="btnBuscarSolicitud" onclick="obtenerCapacitacionesXFiltros()" type="button" class="btn btn-info" style="margin-left: 10px;"><i class="ion-search"></i> Buscar</button>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!--<div class="col-md-12 col-md-12 col-xs-12">-->
    <div id="reporteCapacitaciones" class="panel panel-default">
        <div class="row">
            <div class="col-lg-12">

                <br><br>
                <div class="panel panel-body">
                    <div class="col-md-12 col-sm-12 col-xs-12">
                        <table id="tablaCapacitaciones" class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th style='text-align:center;'>Periodo</th>
                                    <th style='text-align:center;'>Colaborador</th>
                                    <th style='text-align:center;'>Evaluador Tipo</th>
                                    <th style='text-align:center;'>Evaluador</th>
                                    <th style='text-align:center;'>Capacitación</th>
                                    <th style='text-align:center;'>Descripción</th>
                                    <th style='text-align:center;'>Competencia que atenderia esta capacitación</th>
                                    <th style='text-align:center;'>Fecha Creación</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div style="clear:left">
            <p><b>Leyenda:&nbsp;&nbsp;</b>
                <a class="accionVisualizar" title="Visualizar"><i class="fa fa fa-search"></i></a> Visualizar Capacitaciones &nbsp;&nbsp;&nbsp;
                <a class="accionEliminar" title="Descargar"><i class="fa fa-file-excel-o" style="color: green;"></i></a> Descargar Excel &nbsp;&nbsp;&nbsp;
            </p>
        </div>
    </div>


    <div id="modalCapacitaciones" class="modal fade" role="dialog">
        <div class="modal-dialog modal-lg">
            <!-- Modal content-->
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" onclick="cerrarModal()" class="close" data-dismiss="modal">&times;</button>
                    <h4 id="modalCapacitacionTitulo" class="modal-title">Listado de capacitaciones </h4>
                </div>
                <div class="modal-body">
                    <div class="col-md-12 col-sm-12 col-xs-12">
                        <table id="tablaCapacitacionesXUsuario" class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th style='text-align:center;'>Propuesto por</th>
                                    <th style='text-align:center;'>Nombre de la capacitación</th>
                                    <th style='text-align:center;'>Descripción de los temas que requiere desarrollar</th>
                                    <th style='text-align:center;'>Competencia que atenderia esta capacitación</th>
                                </tr>
                            </thead>
                        </table>
                    </div>

                </div>
                <div class="modal-footer" id="evaluacionFooter">
                    <button onclick="cerrarModal()" type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cerrar</button>
                </div>
            </div>
        </div>
    </div>



    <!--C3 Chart-->
    <script src="vistas/libs/imagina/assets/c3-chart/d3.v3.min.js"></script>
    <script src="vistas/libs/imagina/assets/c3-chart/c3.js"></script>


    <script src="vistas/com/Reportes/reporte_capacitacion.js"></script>


    <!--Form Wizard-->
    <script src="vistas/libs/imagina/assets/form-wizard/jquery.steps.min.js" type="text/javascript"></script>
    <script src="vistas/libs/imagina/assets/jquery.validate/jquery.validate.min.js" type="text/javascript"></script>

    <script src="vistas/libs/imagina/assets/form-wizard/wizard-init.js" type="text/javascript"></script>


    <script src="vistas/libs/imagina/assets/fullcalendar/moment.min.js" type="text/javascript"></script>

    <!-- <script src="vistas/libs/imagina/assets/c3-chart/c3-chart.init.js"></script> -->
</body>
<!-- Mirrored from coderthemes.com/velonic/admin/ by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 14 May 2015 23:15:09 GMT -->

</html>