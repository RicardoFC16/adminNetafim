<html lang="es">
    <head>
        <link href="vistas/libs/imagina/assets/nestable/jquery.nestable.css" rel="stylesheet" />
        <script>
            altura();
        </script>   
    </head>

    <body >
        <div class="page-title">
            <h3 class="title">Reporte general</h3>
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
            <div id="modalReporteInmediato" class="modal fade" role="dialog">
                <div class="modal-dialog modal-lg">
                    <!-- Modal content-->
                    <div class="modal-content">
                        <div class="modal-header">
                            <div id="reporteInmediatoContenedor" class="panel panel-default">  
                                <div class="row">
                                    <div class="col-lg-12">
                                        <div class="col-sm-9">
                                        </div>
                                        <div class="col-sm-3">
                                            <select onchange="obtenerReporteXPeriodo()" class="select2" data-placeholder="Seleccione"  id="cboPeriodo">
                                            </select>
                                        </div>
                                        <br><br>
                                        <div class="panel panel-body">
                                            <div class="col-md-12 col-sm-12 col-xs-12" >
                                                <table id="tablaEvaluaciones" class="table table-striped table-bordered">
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
                </div>
            </div>
        </div>


        <script src="vistas/com/reporte/reporteEO.js"></script>
    </body>
    <!-- Mirrored from coderthemes.com/velonic/admin/ by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 14 May 2015 23:15:09 GMT -->
</html>

