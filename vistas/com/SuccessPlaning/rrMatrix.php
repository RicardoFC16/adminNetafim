<html lang="es">.
    <head>
        <script>
            altura();
        </script>
        <style>
            .mtable thead tr th{
                vertical-align: top;
                text-align: center;
                font-size: 18px;
            }
            table tbody tr td.ttitle {
                vertical-align: top;
                padding-bottom: 30px;
            }
            td.rotate {
                /* Something you can count on */
                height: 240px;
                white-space: nowrap;
            }

            td.rotate > div {
                transform: 
                    /* Magic Numbers */
                    translate(25px, 60px)
                    /* 45 is really 360 - 45 */
                    rotate(270deg);
                width: 30px;
            }
            td.rotate > div > span {
                /*padding: 5px 5px;*/
            }
            .bg-warning{
                background-color: rgb(255,135,0);
            }
            .bg-danger{
                background-color: rgb(255,0,0);
            }
        </style>
    </head>
    <body>
        <div class="page-title">
            <div class="row">
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <!--<h3 class="title">Risk-Readiness Matrix</h3>-->
                    <h3 class="title">Matriz de preparación para el riesgo</h3>
                </div>
                <div class="col-lg-9 col-md-8 col-sm-6">
                    <select class="select2" id="cboAnio">
                        <option value="">Seleccione un periodo</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="panel" id="MatrixContenedor">
            <div class="row">
                <div class="col-lg-12">
                    <table class="table table-bordered table-rotated" id="matrix">
                        <tr>
                            <td style="text-align:center; vertical-align: middle;" class="rotate" rowspan="3">
                                <div>
                                    <!--<span><b>Successor Readiness</b></span>-->
                                    <span><b>Disponibilidad del sucesor</b></span>
                                </div>
                            </td>
                            <td class="ttitle" style="width:20%;">
                                <b>Entre 2-3 años</b>
                            </td>
                            <td class="txt"></td>
                            <td class="bg-warning txt"></td>
                            <td class="bg-danger txt"></td>
                        </tr>
                        <tr>
                            <td class="ttitle"><b>Dentro de 6 meses - 2 años</b></td>
                            <td class="txt"></td>
                            <td class="bg-warning txt"></td>
                            <td class="bg-warning txt"></td>
                        </tr>
                        <tr>
                            <td class="ttitle"><b>Inmediatamente - 6 meses</b></td>
                            <td class="txt"></td>
                            <td class="txt"></td>
                            <td class="txt"></td>
                        </tr>
                        <tr>
                            <td colspan="2" rowspan="2"></td>
                            <td><b>Bajo</b></td>
                            <td><b>Medio</b></td>
                            <td><b>Alto</b></td>
                        </tr>
                        <tr>
                            <td style="text-align:center; width: 70%;" colspan="3"><b>Riesgo de irse</b></td>
                        </tr>
                    </table>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-12">
                    <div style="clear:left">
                        <b>Leyenda:</b><br>&nbsp;&nbsp;&nbsp;
                        Netafim critical positions will appear in <b><u>bold font and underline</u></b><br> &nbsp;&nbsp;&nbsp;
                        BU/GBU critical positions will appear in <b>bold font</b><br> &nbsp;&nbsp;&nbsp;
                        Position with no successor will appear in <i>italic font</i><br> &nbsp;&nbsp;&nbsp; 
                    </div>
                </div>
            </div>
        </div>

        <script src="vistas/com/SuccessPlaning/rrMatrix.js"></script>
    </body>
    <!-- Mirrored from coderthemes.com/velonic/admin/ by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 14 May 2015 23:15:09 GMT -->
</html>

