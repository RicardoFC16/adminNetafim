<html lang="es">.
    <head>
        <script>
            altura();
        </script>
        <style>
            table thead tr th{
                vertical-align: top;
                text-align: center;
            }
            .bg-warning{
                background-color: rgb(255,135,0);
            }
            .bg-danger{
                background-color: rgb(255,0,0);
            }
            .table thead tr th, .table tbody tr td {
                padding: 0px;
            }
            .table tbody tr td {
                text-align: center;
            }
            .info ul {
                margin: 20px;
            }

            .span-color {
                position: relative;
            }
            .span-color span {
                padding-left: 20px;
            }
            .span-color .color-box {
                width: 10px;
                height: 10px;
                display: inline-block;
                position: absolute;
                left: 5px;
                top: 5px;
            }
            .mtable-default{
                width: 100%; 
                border: solid 1px;
            }
            .mtable-danger-dash{
                width: 100%; 
                border: dashed red;
            }
            .mtable-danger-line{
                width: 100%; 
                border: solid red;
            }
        </style>
    </head>
    <body>
        <div class="page-title">
            <div class="row">
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <!--<h3 class="title">Managerial Strength</h3>-->
                    <h3 class="title">Fuerza Gerencial</h3>
                </div>
                <div class="col-lg-9 col-md-8 col-sm-6">
                    <select onchange="obtenerReporteXPeriodo()" class="select2" id="cboPeriodo">
                        <option value="">Seleccione un periodo</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="panel" id="MatrixContenedor">
            <div class="row" id="base" hidden>
                <div class="col-lg-4 col-1"></div>
                <div class="col-lg-4 col-2"></div>
                <div class="col-lg-4 col-3"></div>
            </div> 
             <div class="row" id="first">
                 <div class="col-lg-4 col-1"></div>
                 <div class="col-lg-4 col-2"></div>
                 <div class="col-lg-4 col-3"></div>
             </div>
            <div class="row">
                <div class="col-lg-12">
                    <b>Leyenda:</b>
                </div>
            </div>
            <br>
            <div class="row">
                <div class="col-lg-4">
                    <table class="table table-bordered mtable-default" id="table-model">
                        <thead>
                            <tr>
                                <th colspan="3" class="posicion">Posición</th>
                            </tr>
                            <tr>
                                <th colspan="3" class="nombre">Nombre</th>
                            </tr>
                            <tr>
                                <th colspan="3" class="rendimiento">Puntuación de rendimiento TR  |  Riesgo de irse</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td rowspan="2" style="width:25%;">Sucesores</td>
                                <td class="sucesor1"></td>
                                <td class="spreparacion1"></td>
                            </tr>
                            <tr>
                                <td class="sucesor2"></td>
                                <td class="spreparacion2"></td>
                            </tr>
                            <tr>
                                <td rowspan="2" style="color: rgb(58,76,193);">Nominaciones</td>
                                <td class="nominacion1"></td>
                                <td class="npreparacion1"></td>
                            </tr>
                            <tr>
                                <td class="nominacion2"></td>
                                <td class="npreparacion2"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="col-lg-6 info">
                    <b>Performance Potential</b>
                    <br>
                    <ul>
                        <li>
                            <div class="span-color">
                                <span><b>(Alto potencial, por encima de las expectativas)</b></span>
                                <div class="color-box bg-success"></div>
                            </div>
                        </li>
                        <li>
                            <div class="span-color">
                                <span><b>(Potencial alto, como se esperaba) (Potencial medio, por encima de las expectativas)</b></span>
                                <div class="color-box bg-info"></div>
                            </div>
                        </li>
                        <li>
                            <div class="span-color">
                                <span><b>(En potencial, por encima de las expectativas)</b></span>
                                <div class="color-box bg-muted"></div>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
            <br>
            <div class="row">
                <div class="col-lg-8">
                    <p><b>*</b>Telento clave</p>
                    <p>Las posiciones críticas de Ecosac Acuícola se marcarán con un borde de línea <span style="color:red;">ROJO</span> <span style="color:red;">(----)</span></p>
                    <p>Las posiciones críticas de Ecosac Acuícola se marcarán con un borde de guión <span style="color:red;">ROJO</span> <span style="color:red;">(- - -)</span></p>
                </div>
            </div>
        </div>

        <script src="vistas/com/SuccessPlaning/fuerza_gerencial.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
    </body>
    <!-- Mirrored from coderthemes.com/velonic/admin/ by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 14 May 2015 23:15:09 GMT -->
</html>

