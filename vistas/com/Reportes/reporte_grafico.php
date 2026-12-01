<html lang="es">

<head>
    <!--C3 Chart CSS -->
    <link href="vistas/libs/imagina/assets/c3-chart/c3.css" rel="stylesheet" />
    <style>
        .cuadrante {
            width: 100px;
            height: 100px;
            text-align: center;
            color: white;

        }

        .cuadrante-seleccionado {
            width: 90px;
            height: 90px;
            font-size: 21px;
        }

        .btn-cuadrante {
            width: 80px;
            height: 80px;
            font-size: 18px;
        }

        .info-seleccionado {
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
</head>

<body>
    <div class="page-title">
        <h3 class="title"><span id="tituloPrincipal">Gráfico historico</span></h3>
    </div>





    <div class="col-lg-9">

        <div class="portlet"><!-- /primary heading -->
            <div class="portlet-heading">
                <h3 class="portlet-title text-dark">
                    Evaluación desempeño | Usuarios
                </h3>
                <div class="portlet-widgets">
                    <a href="javascript:;" data-toggle="reload" onclick="obtenerGraficoPorColaborador();"><i class="ion-refresh"></i></a>
                    <span class="divider"></span>
                    <a data-toggle="collapse" data-parent="#accordion1" href="#portlet3"><i class="ion-minus-round"></i></a>
                    <span class="divider"></span>
                </div>
                <div class="clearfix"></div>
            </div>
            <div id="portlet3" class="panel-collapse collapse in">
                <div class="portlet-body">
                    <div id="combine-chart"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-3">
        <a id="aFiltrosEvaluacion" data-toggle="collapse" class="text-white" href="#accordion-styled-group1">
            <div class="bg-info">
                <h5 style="padding: 4px"><i class="ion-funnel" style="margin-left: 10px"></i> Filtrar por</h5>
            </div>
        </a>
        <div id="accordion-styled-group1" class="collapse" data-parent="#accordion-styled">
            <div class="panel panel-body">

                <div class="row">
                    <div class="col-md-12" id="selectUsuario">
                        <div class="form-group">
                            <label>Colaborador:</label>
                            <!--<input id="txtUsuario" type="text" class="form-control">-->
                            <select id="cboColaborador" class="select2" data-placeholder="Seleccione"></select>
                        </div>
                    </div>

                </div>
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group ml-md-auto" style="display: flex;justify-content: flex-end;">
                            <button id="btnLimpiar" onclick="limpiarFiltros()" type="button" class="btn btn-default" ><i class="icon-eraser2"></i> Limpiar</button>
                            <button id="btnBuscarSolicitud" onclick="obtenerGraficoPorColaborador()" type="button" class="btn btn-info" style="margin-left: 10px;"><i class="icon-search4"></i> Buscar</button>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>


    <!--C3 Chart-->
    <script src="vistas/libs/imagina/assets/c3-chart/d3.v3.min.js"></script>
    <script src="vistas/libs/imagina/assets/c3-chart/c3.js"></script>


    <script src="vistas/com/Reportes/resultado_reporte.js"></script>
    <script src="vistas/com/Reportes/reporte_grafico.js"></script>


    <!-- <script src="vistas/libs/imagina/assets/c3-chart/c3-chart.init.js"></script> -->
</body>
<!-- Mirrored from coderthemes.com/velonic/admin/ by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 14 May 2015 23:15:09 GMT -->

</html>