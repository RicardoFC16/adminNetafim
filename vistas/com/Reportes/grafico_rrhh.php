<html lang="es">
    <head>
        <style>
            .cuadrante{
                width: 100px;
                height: 100px;
                text-align: center;
                color: white;
            }
            .cuadrante-seleccionado{
                width: 90px;
                height: 90px;
                font-size: 21px;
            }
            .btn-cuadrante{
                width: 80px;
                height: 80px;
                font-size: 18px;
            }
            .info-seleccionado{
                font-size: 15px;
                font-weight: bold;
                color: black;
            }
            .rojo{
                background-color: #fc0b18 ;
            }
            .azul{
                background-color: #1085ff ;
            }
            .verde{
                background-color: #5dff2a;
            }

            .verde-oscuro{
                background-color:  #4eb53e;
            }
        </style>
    </head>

    <body >
        <div class="page-title">
            <h3 class="title"><span id="tituloPrincipal">Gráfico RRHH</span></h3>
        </div>
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h3 class="panel-title">Selecciona el periodo</h3>
                    </div>
                    <div class="panel-body">
                        <!-- PDF del gráfico de esta pantalla, con su período y el filtro de posiciones estratégicas -->
                        <form class="form-inline" role="form" target="_blank" action="vistas/com/reporte/graficoRRHHPDF.php" method="post">
                            <div class="form-group col-md-10">
                                <select onclick="getGrafico()" name="cboPeriodo" id="cboPeriodo" class="select2"></select>
                            </div>
                            <input type="hidden" id="usuarioId" name="id" value="<?php echo $_GET['usuarioId']; ?>"/>
                            <input type="hidden" id="usuarioCodAd" name="codAd" value="<?php echo $_GET['usuarioCodAd']; ?>"/>
                              <input type="hidden" id="periodo2" name="periodo2" value="<?php echo $_GET['periodo']; ?>"/>
                            <input type="hidden" id="txtEstrategicaPDF" name="estrategica" value="0"/>
                            <a onclick="parentNode.submit();" class="btn btn-danger" title="Ver PDF"><i class="fa fa-file-pdf-o"></i> Ver PDF</a>
                            <!--<input type="hidden" name="id" value="0"/>-->
                        </form>
                        <!-- Solo Talento Humano (POSICIONES_ESTRATEGICAS_PERFILES) -->
                        <div class="mx-oculto" id="filtroEstrategica" style="clear: both; padding-top: 10px;">
                            <label class="mx-casilla" title="Solo los colaboradores que hoy ocupan un puesto marcado como posición estratégica (Configuración > Competencias > Asignación por puesto)">
                                <input type="checkbox" id="chkEstrategica" onchange="getGrafico()"> Solo posiciones estratégicas</label>
                        </div>

                    </div> <!-- panel-body -->
                </div> <!-- panel -->
            </div> <!-- col -->

        </div> <!-- End row -->
        
        <div class="row">
            <div class="col-md-6">
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h3 class="panel-title">Gráfico</h3>
                    </div>
                    <table>
                       <tr>
                           <td>Potencial alto (16 - 20)</td>
                           <!-- <td class="cuadrante"><button type="button" onclick="infoSeleccionado('B3')" id="cuadranteB3" class="btn btn-cuadrante disabled btn-info">B3<br><span id="porcentajeB3" class="cuadrante-porcentaje"></span></button></td>
                           <td class="cuadrante"><button type="button" onclick="infoSeleccionado('B6')" id="cuadranteB6" class="btn btn-cuadrante disabled btn-warning">B6<br><span id="porcentajeB6" class="cuadrante-porcentaje"></span></button></td>
                           <td class="cuadrante"><button type="button" onclick="infoSeleccionado('B9')" id="cuadranteB9" class="btn btn-cuadrante disabled btn-warning">B9<br><span id="porcentajeB9" class="cuadrante-porcentaje"></span></button></td> -->
                           <td class="cuadrante"><button type="button" onclick="infoSeleccionado('B3')" id="cuadranteB3" class="btn btn-cuadrante disabled azul">B3<br><span id="porcentajeB3" class="cuadrante-porcentaje"></span></button></td>
                           <td class="cuadrante"><button type="button" onclick="infoSeleccionado('B6')" id="cuadranteB6" class="btn btn-cuadrante disabled verde">B6<br><span id="porcentajeB6" class="cuadrante-porcentaje"></span></button></td>
                           <td class="cuadrante"><button type="button" onclick="infoSeleccionado('B9')" id="cuadranteB9" class="btn btn-cuadrante disabled verde-oscuro">B9<br><span id="porcentajeB9" class="cuadrante-porcentaje"></span></button></td>
                        </tr>
                       <tr>
                           <td>Potencial promedio (9 - 15)</td>
                           <!-- <td class="cuadrante"><button type="button" onclick="infoSeleccionado('B2')" id="cuadranteB2" class="btn btn-cuadrante disabled btn-success">B2<br><span id="porcentajeB2" class="cuadrante-porcentaje"></span></button></td>
                           <td class="cuadrante"><button type="button" onclick="infoSeleccionado('B5')" id="cuadranteB5" class="btn btn-cuadrante disabled btn-success">B5<br><span id="porcentajeB5" class="cuadrante-porcentaje"></span></button></td>
                           <td class="cuadrante"><button type="button" onclick="infoSeleccionado('B8')" id="cuadranteB8" class="btn btn-cuadrante disabled btn-warning">B8<br><span id="porcentajeB8" class="cuadrante-porcentaje"></span></button></td> -->
                           <td class="cuadrante"><button type="button" onclick="infoSeleccionado('B2')" id="cuadranteB2" class="btn btn-cuadrante disabled rojo">B2<br><span id="porcentajeB2" class="cuadrante-porcentaje"></span></button></td>
                           <td class="cuadrante"><button type="button" onclick="infoSeleccionado('B5')" id="cuadranteB5" class="btn btn-cuadrante disabled azul">B5<br><span id="porcentajeB5" class="cuadrante-porcentaje"></span></button></td>
                           <td class="cuadrante"><button type="button" onclick="infoSeleccionado('B8')" id="cuadranteB8" class="btn btn-cuadrante disabled verde">B8<br><span id="porcentajeB8" class="cuadrante-porcentaje"></span></button></td>
                       </tr>
                       <tr>
                           <td>Potencial bajo (0 - 8)</td>
                           <!-- <td class="cuadrante"><button type="button" onclick="infoSeleccionado('B1')" id="cuadranteB1" class="btn btn-cuadrante disabled btn-danger">B1<br><span id="porcentajeB1" class="cuadrante-porcentaje"></span></button></td>
                           <td class="cuadrante"><button type="button" onclick="infoSeleccionado('B4')" id="cuadranteB4" class="btn btn-cuadrante disabled btn-success">B4<br><span id="porcentajeB4" class="cuadrante-porcentaje"></span></button></td>
                           <td class="cuadrante"><button type="button" onclick="infoSeleccionado('B7')" id="cuadranteB7" class="btn btn-cuadrante disabled btn-info">B7<br><span id="porcentajeB7" class="cuadrante-porcentaje"></span></button></td> -->
                           <td class="cuadrante"><button type="button" onclick="infoSeleccionado('B1')" id="cuadranteB1" class="btn btn-cuadrante disabled rojo">B1<br><span id="porcentajeB1" class="cuadrante-porcentaje"></span></button></td>
                           <td class="cuadrante"><button type="button" onclick="infoSeleccionado('B4')" id="cuadranteB4" class="btn btn-cuadrante disabled rojo">B4<br><span id="porcentajeB4" class="cuadrante-porcentaje"></span></button></td>
                           <td class="cuadrante"><button type="button" onclick="infoSeleccionado('B7')" id="cuadranteB7" class="btn btn-cuadrante disabled azul">B7<br><span id="porcentajeB7" class="cuadrante-porcentaje"></span></button></td>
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
      

        <script src="vistas/com/util/nine_box.js"></script>
        <script src="vistas/com/Reportes/grafico_rrhh.js"></script>
    </body>
    <!-- Mirrored from coderthemes.com/velonic/admin/ by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 14 May 2015 23:15:09 GMT -->
</html>

