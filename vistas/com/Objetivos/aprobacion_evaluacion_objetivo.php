<html lang="es">

<head>
    <script>
        altura();
    </script>
    <style>
        .mtable thead tr th {
            vertical-align: top;
            text-align: center;
            font-size: 18px;
        }

        td.rotate {
            /* Something you can count on */
            height: 140px;
            white-space: nowrap;
        }

        td.rotate>div {
            transform:
                /* Magic Numbers */
                translate(25px, 51px)
                /* 45 is really 360 - 45 */
                rotate(270deg);
            width: 20px;
        }

        td.rotate>div>span {
            padding: 5px 10px;
        }
    </style>
</head>

<body>
    <div class="page-title">
        <div class="row">
            <div class="col-lg-6 col-md-6 col-sm-6">
                <h3 class="title">Aprobación de objetivos personales administrativos</h3>
            </div>

        </div>
        <div class="row" style="display:flex;align-items:center;" >
            <div class="col-lg-6" >
                <div class="" style="gap:10px;display: flex;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20px" height="20px" viewBox="0 0 24 24">
                        <rect width="20" height="20" fill="none" />
                        <path fill="black" d="M12 4a4 4 0 0 1 4 4a4 4 0 0 1-4 4a4 4 0 0 1-4-4a4 4 0 0 1 4-4m0 10c4.42 0 8 1.79 8 4v2H4v-2c0-2.21 3.58-4 8-4" />
                    </svg>
                    <div>
                        <span id="txtUsuario" style="font-size: 14px;font-weight:600;"></span>

                    </div>
                    <div>
                        <span id="txtCargo" style="font-size: 14px;font-weight:600;"></span>

                    </div>
                </div>
            </div>
        </div>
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
                        <label>Periodo</label>
                        <select onchange="obtenerObjetivosAnioXPeriodo()" class="select2" data-placeholder="Seleccione" id="cboPeriodo"></select>
                    </div>
                </div>
                <div class="col-md-3" id="selectArea">
                    <div class="form-group">
                        <label>Area:</label>
                        <!--<input id="txtUsuario" type="text" class="form-control">-->
                        <select id="cboArea" class="select2" data-placeholder="Seleccione"></select>
                    </div>
                </div>
                <div class="col-md-4" id="selectUsuario">
                    <div class="form-group">
                        <label>Colaborador:</label>
                        <!--<input id="txtUsuario" type="text" class="form-control">-->
                        <select id="cboUsuario" class="select2" data-placeholder="Seleccione"></select>
                    </div>
                </div>
                


                
            </div>
            <div class="col-lg-10"></div>
            <div class="row">
                <div class="form-group ml-md-auto">
                    <button id="btnLimpiar" onclick="limpiarFiltros()" type="button" class="btn btn-default"><i class="icon-eraser2"></i> Limpiar</button>
                    <button id="btnBuscarSolicitud" onclick="obtenerEvaluacionObjetivosXCriterios()" type="button" class="btn btn-info"><i class="icon-search4"></i> Buscar</button>
                </div>
            </div>
        </div>
    </div>



    <div class="panel" id="ObjetivosContenedor">
        <div class="row">
            <!-- <div class="col-lg-8">
                <a style="border-radius: 0px;" class="btn btn-info w-md" onclick="nuevoObjetivo()" id="btnNuevo"><i class=" fa fa-pencil" style="font-size: 18px;"></i>&nbsp;&nbsp;<i> </i><i> </i>Nuevo</a>
            </div> -->

            <br><br><br>
            <table id="tablaObjetivos" class="table table-striped table-bordered table-responsive">
                <thead>
                    <tr>
                        <th>Periodo</th>
                        <th>Colaborador</th>
                        <th>Empresa</th>
                        <th>Área</th>
                        <th>Cargo</th>
                        <th>Fecha Creación</th>
                        <th>Estado</th>
                        <th>Opciones</th>
                    </tr>
                </thead>
            </table>
            <!--</div>-->
        </div>
        <div class="row">
            <div class="col-lg-12">
                <div style="clear:left">
                    <p>
                        <b>Leyenda:&nbsp;&nbsp;</b>
                        <span id="aEliminar"> <a class="accionEliminar" title="Desactivar"><i class="fa  fa-trash"></i></a> Eliminar</span>
                        <a title="Visualizar"> <i style="color:#E5BE01;" id="aVisualizar" class="ion-ios7-play"></i></a> Dar seguimiento &nbsp;&nbsp;
                        <a title="Exportar objetivos en excel"><i style="color: #007e33;" class="fa fa-file-text"></i></a> Exportar excel &nbsp;&nbsp;
                        <a title="Exportar objetivos en excel"><i class="fa fa-file-pdf-o" style="color:red" aria-hidden="true"></i></a> Exportar PDF &nbsp;&nbsp;
                        <a title="Exportar objetivos en excel"><i style="color:blue" class="ion-eye"></i></a> Visualizar &nbsp;&nbsp;

                        <!--<a title="Desactivar"><i class="fa fa-minus-circle" style="color:red;"></i></a> Desactivar periodo-->
                    </p>
                </div>
            </div>
        </div>
    </div>




    <div id="modalObjetivoXAnio" class="modal fade" role="dialog">
        <div class="modal-dialog">
            <!-- Modal content-->
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 id="modal-title-objetivo-individual"></h4>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="form-group col-md-12 ">
                            <label>Periodo</label>
                            <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                <select name="cboPeriodos3" id="cboPeriodos3" onchange="obtenerObjetivosIndividualesXPeriodo()" class="select2">
                                </select>
                            </div>
                        </div>

                    </div>
                
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-info" onclick="guardarEvaluacionObjetivo()"><i class="fa fa-save"></i> Guardar</button>
                    <button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cancelar</button>
                </div>
            </div>
        </div>
    </div>
   

                <script src="vistas/com/Objetivos/aprobacion_evaluacion_objetivo.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
</body>

<!-- Mirrored from coderthemes.com/velonic/admin/ by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 14 May 2015 23:15:09 GMT -->

</html>