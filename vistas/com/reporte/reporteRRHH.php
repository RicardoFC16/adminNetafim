<html lang="es">
    <head>
        <style>
            .cuadrante{
                width: 30px;
                height: 50px;
                text-align: center;
            }
            .cuadrante-seleccionado{
                width: 50px;
                height: 50px;
                font-size: 18px;
            }
        </style>
    </head>

    <body >
        <div class="page-title">
            <h3 class="title">Reporte RRHH</h3>
        </div>
        <div class="row">

            <!--<div class="col-md-12 col-md-12 col-xs-12">-->
            <div class="panel panel-default">
                <div class="panel panel-body">
                    <div class="col-md-12 col-sm-12 col-    xs-12" >

                        <table id="datatable" class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th style='text-align:center;'>Año</th>
                                    <th style='text-align:center;'>Usuario</th>
                                    <th style='text-align:center;'>Organización</th>
                                    <th style='text-align:center;'>Potencial (%)</th>
                                    <th style='text-align:center;'>Desempeño</th>
                                    <th style='text-align:center;'>Comentario</th>
                                    <th style='text-align:center;'>Acciones</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
                
                <div style="clear:left">
                    <p><b>Leyenda:&nbsp;&nbsp;</b>
                        <a class="accionComentar" title="Comentar"><i class="fa fa-weixin"></i></a> Comentar &nbsp;&nbsp;&nbsp;
                        <a class="accionVisualizar" title="Visualizar"><i class="fa fa fa-search"></i></a> Visualizar &nbsp;&nbsp;&nbsp;
                        <a class="accionEliminar" title="Ver PDF"><i class="fa fa-file-pdf-o"></i></a> Ver PDF &nbsp;&nbsp;&nbsp;
                        <a class="accionInmediato" title="Ver reporte inmediato"><i class="fa fa-user"></i></a> Ver reporte inmediato &nbsp;&nbsp;&nbsp;
                        <a class="accionTotal" title="Ver reporte total"><i class="fa fa-users"></i></a> Ver reporte total &nbsp;&nbsp;&nbsp;
                    </p>
                </div>
                
                <div id="modal" class="modal fade" role="dialog" data-backdrop="static">
                    <div class="modal-dialog">
                        <!-- Modal content-->
                        <div class="modal-content">
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                                <h4 class="modal-title"></h4>
                            </div>
                            <div  class="modal-body">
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
                                            <td>Potencial bajo (0 - 8)</td>
                                            <td class="cuadrante"><button type="button" id="cuadranteB1" class="btn btn-cuadrante btn-danger">B1</button></td>
                                            <td class="cuadrante"><button type="button" id="cuadranteB4" class="btn btn-cuadrante btn-success">B4</button></td>
                                            <td class="cuadrante"><button type="button" id="cuadranteB7" class="btn btn-cuadrante btn-info">B7</button></td>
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
                            <div class="modal-footer">
                                <button type="button" class="btn btn-danger" data-dismiss="modal">Cerrar</button>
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
                            <div  class="modal-body">
                                <input type="hidden" id="evaluacionId"/>
                                <textarea id="comentario" class="form-control" rows="7" maxlength="500"></textarea>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-info" onclick="comentar()"><i class="fa fa-save"></i> Comentar</button>
                                <button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cerrar</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
      

        <script src="vistas/com/reporte/reporteRRHH.js"></script>
    </body>
    <!-- Mirrored from coderthemes.com/velonic/admin/ by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 14 May 2015 23:15:09 GMT -->
</html>

