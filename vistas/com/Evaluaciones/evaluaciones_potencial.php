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
            <div class="col-lg-6 col-md-6 col-sm-4">
                <h3 class="title">Evaluaciones de competencias</h3>
            </div>
            <div class="col-lg-4 col-md-3 col-sm-4">
                <!-- <select onchange="obtenerEvaluacionXPeriodoXCategoria()" class="select2" data-placeholder="Seleccione" id="cboCategoria"></select> -->
            </div>
            <div class="col-lg-2 col-md-3 col-sm-4">
                <a href="#" style="border-radius: 0px;" class="btn btn-info w-md" onclick="nuevoEvaluaciones()" id="btnNuevo"><i class=" fa fa-pencil" style="font-size: 18px;"></i>&nbsp;&nbsp;<i> </i><i> </i>Nuevo</a>
            </div>
        </div>
    </div>
    </div>
    <div class="panel" id="EvaluacionesContenedor">
        <div class="row">
            <div class="col-md-12 col-sm-12 col-xs-12">
                <table id="tablaEvaluaciones" class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Descripción</th>
                            <th>Categoría</th>
                            <th>Cargo</th>
                            <th>Periodo asignado</th>
                            <th>Estado</th>
                            <th>Opciones</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-12">
                <div style="clear:left">
                    <p>
                        <b>Leyenda:&nbsp;&nbsp;</b>
                        <a class="accionEditar" title="Editar"><i class="fa fa-pencil-square-o"></i></a> Editar &nbsp;&nbsp;
                        <a class="accionEliminar" title="Desactivar"><i class="fa  fa-trash"></i></a> Eliminar &nbsp;&nbsp;
                        <a class="accionEliminar" title="Cerrar"><i style="color:red;" class="ion-locked"></i></a> Cerrar evaluación &nbsp;&nbsp;
                        <a title="Desactivar"><i style="color:red;" class="ion-flash-off"></i></a> Desactivar evaluación
                    </p>
                </div>
            </div>
        </div>
    </div>
    <div id="modalEvaluaciones" class="modal fade" role="dialog">
        <div class="modal-dialog modal-lg">
            <!-- Modal content-->
            <div class="modal-content" id="modalLoader">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 id="modalEvaluacionesTitulo" class="modal-title"></h4>
                </div>
                <div class="modal-body">
                    <div class="form-group row">

                        <div class="col-lg-6">
                            <div class="row">
                                <div class="radio-inline">
                                    <label class="cr-styled" for="radioCategoria">
                                        <input type="radio" id="radioCategoria" name="example-radios1" value="" onclick="mostrarSelectSeleccionado()">
                                        <i class="fa" style=" border-color: #1ca8dd;color: #1ca8dd;"></i>
                                        Categoria
                                    </label>
                                </div>
                                <div class="radio-inline">
                                    <label class="cr-styled" for="radioCargo">
                                        <input type="radio" id="radioCargo" name="example-radios1" value="" onclick="mostrarSelectSeleccionado()">
                                        <i class="fa" style=" border-color: #1ca8dd;color: #1ca8dd;"></i></i>
                                        Cargo
                                    </label>
                                </div>
                            </div>
                            <br>
                            <!-- Select Categoría -->
                            <div class="row" id="divCategoria" hidden>
                                <div class="col-lg-12">
                                    <!-- <label>Categoría *</label> -->
                                    <select class="select2" data-placeholder="Seleccione" id="cboCategoriaInsertar"></select>
                                </div>
                                <br>
                            </div>
                            <!-- Select Cargo -->
                            <div class="row" id="divCargo" hidden>
                                <div class="col-lg-12">
                                    <!-- <label>Cargo *</label> -->
                                    <select class="select2" data-placeholder="Seleccione" id="cboCargoInsertar"></select>
                                </div>
                                <br>
                            </div>

                            <div class="form-group row">
                                <div class="col-md-12">
                                    <br>
                                    <label>Descripción *</label>
                                    <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                        <input type="text" class="form-control" placeholder="descripción" id="txtDescripcion" name="txtDescripcion" value="">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-group row">
                            <div class="col-lg-3">
                                <label>Periodos:</label>
                                <div id="selectPeriodo">
                                </div>
                            </div>
                            <div class="col-lg-3">
                                <label>Periodo Asignado:</label>
                            </div>
                        </div>

                        <div class="row">
                            <div class=" col-lg-12">
                                <div class="form-group-row">
                                    <div class="panel-group panel-group-joined" id="evaluacion-acordion">
                                    </div>
                                </div>
                                <br>
                                <div class="form-group-row">
                                    <div class="col-lg-12">
                                        <div class="col-lg-9">
                                            <button onclick="agregarPregunta()" class="btn btn-info m-b-5"> <i class="ion-plus-round"></i>
                                                <span>Agregar pregunta</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" id="botonesFooter">
                    <!--<a href="#" style="border-radius: 0px;" class="btn btn-info w-md" onclick="cargarModal()"><i class=" fa fa-plus-square-o" style="font-size: 18px;"></i>&nbsp;&nbsp;<i> </i><i> </i>Nuevo</a>-->
                    <!--                        <button type="button" class="btn btn-info" onclick="guardarEvaluaciones()" data-toggle="reload"><i class="fa fa-save"></i> Guardar</button>
                        <button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cancelar</button>-->
                </div>
            </div>
        </div>
    </div>
    <div id="modalEvaluacionXPeriodo" class="modal fade" role="dialog">
        <div class="modal-dialog">
            <!-- Modal content-->
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 id="modalEvaluacionXPeriodoTitulo" class="modal-title"></h4>
                </div>
                <div class="modal-body">
                    <div class="form-group-row">
                        <div class="col-lg-12">
                        </div>
                    </div>
                    <div class="form-group row">
                        <div class="col-lg-6">
                            <!--                                <select onchange="obtenerEvaluacionXPeriodoXCategoria()" class="select2" data-placeholder="Seleccione"  id="cboCategoriaXPeriodo">
                                </select>-->
                        </div>
                        <div class="col-lg-6">
                            <select onchange="obtenerEvaluacionXPeriodoXCategoria()" class="select2" data-placeholder="Seleccione" id="cboPeriodoXPeriodo">
                            </select>
                        </div>
                        <br><br>
                        <!--                        </div>
                                                    <div class="form-group-row">-->
                        <div class="col-lg-12">
                            <table id="tablaEvaluacionesXPeriodo" class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Código</th>
                                        <th>Descripción</th>
                                        <th>Estado</th>
                                        <th>Opciones</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" id="evaluacionXPeriodoFooter">
                </div>
            </div>
        </div>
    </div>

    <script src="vistas/com/Evaluaciones/evaluaciones_potencial.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
</body>

<!-- Mirrored from coderthemes.com/velonic/admin/ by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 14 May 2015 23:15:09 GMT -->

</html>