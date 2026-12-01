<html lang="es">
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
            td.rotate {
                /* Something you can count on */
                height: 140px;
                white-space: nowrap;
              }

              td.rotate > div {
                transform: 
                  /* Magic Numbers */
                  translate(15px, 51px)
                  /* 45 is really 360 - 45 */
                  rotate(270deg);
                width: 20px;
              }
              td.rotate > div > span {
                padding: 0px -20px;
              }
        </style>
    </head>
    <body>
        <div class="page-title">
            <div class="row">
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <!--<h3 class="title">Performance-Potential Matrix</h3>-->
                    <h3 class="title">Matriz de potencial de rendimiento</h3>
                </div>
                <div class="col-lg-9 col-md-8 col-sm-6">
                    <select onchange="obtenerReporteXPeriodo()" class="select2" id="cboPeriodo">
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
                                     <span><b>Potencial</b></span>
                                 </div>
                             </td>
                             <td><b>Potencial Alto</b></td>
                             <td class="txt"></td>
                             <td class="bg-info txt"></td>
                             <td class="bg-success txt"></td>
                         </tr>
                         <tr>
                             <td><b>Potencial Medio</b></td>
                             <td class="txt"></td>
                             <td class="txt"></td>
                             <td class="bg-info txt"></td>
                         </tr>
                         <tr>
                             <td><b>Potencial Bajo</b></td>
                             <td class="bg-muted txt"></td>
                             <td class="txt"></td>
                             <td class="txt"></td>
                         </tr>
                         <tr>
                             <td class="txt" colspan="2" rowspan="2"></td>
                             <td><b>Por debajo de las expectativas</b></td>
                             <td><b>Como se esperaba</b></td>
                             <td><b>Sobre las expectativas</b></td>
                         </tr>
                         <tr>
                             <td style="text-align:center;" colspan="3"><b >Rendimiento</b></td>
                         </tr>
                     </table>
                 </div>
             </div>
            <div class="row">
                <div class="col-lg-4">
                    <div style="clear:left">
                        <p>
                            <b>Leyenda:&nbsp;&nbsp;</b>
                            <b>*</b>Key Talent
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <script src="vistas/com/SuccessPlaning/matriz_potencial.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
    </body>
    <!-- Mirrored from coderthemes.com/velonic/admin/ by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 14 May 2015 23:15:09 GMT -->
</html>

