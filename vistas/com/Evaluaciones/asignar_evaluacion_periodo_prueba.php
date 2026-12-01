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
                    translate(25px, 51px)
                    /* 45 is really 360 - 45 */
                    rotate(270deg);
                width: 20px;
            }
            td.rotate > div > span {
                padding: 5px 10px;
            }
            /* Removes the clear button from date inputs */
            input[type="date"]::-webkit-clear-button {
                display: none;
            }

            /* Removes the spin button */
            input[type="date"]::-webkit-inner-spin-button { 
                display: none;
            }

            /* Always display the drop down caret */
            input[type="date"]::-webkit-calendar-picker-indicator {
                color: #2c3e50;
            }

        </style>


    </head>
    <body>
        <div class="page-title">
            <div class="row">
                <div class="col-lg-4 col-md-4 col-sm-6">           
                    <h3 class="title">Evaluación de periodo de prueba</h3>
                </div>
            </div>
        </div>
        <a id="aFiltrosEvaluacion" data-toggle="collapse" class="text-white" href="#accordion-styled-group1" >
            <div class="bg-info">
                <h5 style="padding: 4px"><i class="ion-funnel" style="margin-left: 10px"></i> Filtrar por</h5>
            </div>
        </a>
        <div id="accordion-styled-group1" class="collapse" data-parent="#accordion-styled">
            <!--<div class="panel">-->
            <div class="panel panel-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Usuario a evaluar:</label>
                            <!--<input id="txtUsuario" type="text" class="form-control">-->
                            <select id="cboUsuario" class="select2" data-placeholder="Seleccione"  ></select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Estado:</label>   
                            <select id="cboEstado" class="select2" data-placeholder="Seleccione" ></select>
                        </div>
                    </div>

                    <!--                        <div class="col-md-2">
                                                <div class="form-group">
                                                    <label>fechas</label></div>
                                            </div>-->

                </div><br><br>
                <div class="row">
                    <div class="col-lg-2">
                        <label>Fechas de evaluación</label>   
                    </div> 
                    <div class="form-group"  style="width:75%">
                        <div class="col-sm-3">
                            <div class='input-group date'   >
                                <input type='date' class="form-control " id="date_inicio" />
                                <span class="input-group-addon">
                                    <span class="glyphicon glyphicon-calendar"></span>
                                </span>
                            </div>


                        </div>
                        <!--                        </div>
                                                <div class="form-group">-->
                        <div class="col-sm-2 ">
                            <div class='input-group date'>
                                <input type='date' class="form-control" id="date_fin"/>
                                <span class="input-group-addon ">
                                    <span class="glyphicon glyphicon-calendar"></span>
                                </span>
                            </div>
                        </div>
                    </div>                
                <!--</div>-->
                <div class="col-lg-10"></div>
                <!--<div class="row">-->
                    <div class="form-group ml-md-auto">
                        <button id="btnLimpiar" onclick="limpiarFiltros()" type="button" class="btn btn-default"><i class="icon-eraser2"></i> Limpiar</button>                    
                        <button id="btnBuscarSolicitud" onclick="obtenerEvaluacionesXCriterios(1)" type="button" class="btn btn-info" ><i class="icon-search4"></i> Buscar</button>                        
                    </div>
                </div> 
            </div>
        </div>        
        <div class="panel" id="EvaluacionesContenedor">
            <div class="row">  
                <div class="col-lg-12">  
                    <!--                    <div class="col-lg-3">
                                            <select onchange="obtenerEvaluacionesXPeriodo()" class="select2" data-placeholder="Seleccione"  id="cboPeriodo">
                                            </select>
                                        </div>-->
                    <br><br>
                    <div class=" panel-body">
                        <div class="col-md-12 col-sm-12 col-xs-12" >
                            <table id="tablaEvaluaciones" class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Código</th>
                                        <th>Usuario</th>
                                        <th>Resultado(%)</th>
                                        <th>Fecha</th>
                                        <th>Cierre de contrato</th>
                                        <th>Estado</th>
                                        <th>Opciones</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-12">
                    <div style="clear:left">
                        <p>
                            <b>Leyenda:&nbsp;&nbsp;</b>
                            <a title="Evaluar"><i style="color:green;" class="ion-checkmark-round"></i></a> Evaluar
                            <a title="Visualizar"><i style="color:#4abed8;" class="ion-search"></i></a> Visualizar  
                            <a class="accionEliminar" title="Cancelar"><i class="ion-close"></i></a> Cancelar                                                        <!--<a title="Desactivar"><i class="fa fa-minus-circle" style="color:red;"></i></a> Desactivar periodo-->
                        </p>
                    </div>
                </div>
            </div>
        </div>
        <div id="modalEvaluaciones" class="modal fade" role="dialog">
            <div class="modal-dialog">
                <!-- Modal content-->
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 id="modalEvaluacionesTitulo" class="modal-title"></h4>
                    </div>
                    <div  class="modal-body">
                        <div class="row">
                            <div class="form-group col-md-12 ">
                                <label>Seleccione el nivel: *</label>
                                <select onchange="obtenerParticipantes()" class="select2" data-placeholder="Seleccione participante"  id="cboCategoriaInsertar">
                                </select>
                            </div>
                        </div>                           
                        <div class="row">
                            <div class="form-group col-md-12 ">
                                <label>Seleccione el participante: *</label>
                                <select class="select2" data-placeholder="Seleccione participante"  id="cboParticipante">
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer" id="botonesFooter">                    
                        <button type="button" class="btn btn-info" onclick="guardar()" data-toggle="reload"><i class="fa fa-save"></i> Guardar</button>
                        <button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cancelar</button>
                    </div>
                </div>

            </div>
        </div>
    </div>
    <div id="modalEvaluacion" class="modal fade" role="dialog" data-backdrop="static">
        <div class="modal-dialog modal-lg" id="modalEvaluacionLoader">
            <!-- Modal content-->
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 id="modalEvaluacionTitulo" class="modal-title"></h4>
                </div>
                <div  class="modal-body">
    <!--                    <row>
                        <div class="col-md-12 col-sm-12 col-xs-12" >-->
                    <table id="tablaEvaluacion" class="table table-striped table-bordered" cellspacing="5" cellpadding="5" >
                        <thead>
                            <tr>
                                <th style='text-align:center;vertical-align: middle;'>Pregunta</th>
                                <th style='text-align:center;vertical-align: middle;'>Malo</th>
                                <th style='text-align:center;vertical-align: middle;'>Regular</th>
                                <th style='text-align:center;vertical-align: middle;'>Bueno</th>
                                <th style='text-align:center;vertical-align: middle;'>Muy bueno</th>
                                <th style='text-align:center;vertical-align: middle;'>Excelente</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyEvaluacion">
                        </tbody>    
                    </table>
                    <!--                        </div>
                                        </row>-->
                    <!--<div class="table table-striped" id="evaluacionCierreContrato">-->  
                    <table id="evaluacionCierreContrato" class="table table-striped table-bordered">

                    </table>
                    <!--</div>-->
                </div>

                <div class="modal-footer" id="evaluacionFooter">         
    <!--                    <button type="button" class="btn btn-info" onclick="guardarPreguntas()" data-toggle="reload"><i class="fa fa-save"></i> Guardar</button>
                    <button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cancelar</button>-->
                </div>
            </div>
        </div>
    </div>
    <div id="modalNuevaEvPeriodoPrueba" class="modal fade" role="dialog">
        <div class="modal-dialog">
            <!-- Modal content-->
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 id="modalEvaluacionesTitulo" class="modal-title"></h4>
                </div>
                <div  class="modal-body">
                    <div class="form-group row">
                        <div class="col-md-12 col-sm-12 col-xs-12" >
                            <table id="tablaNoRegistrados" class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Colaborador</th>                                            
                                        <!--<th>Opciones</th>-->
                                    </tr>
                                </thead>
                            </table>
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

    <script src="vistas/libs/imagina/assets/summernote/summernote.min.js" type="text/javascript"></script>

    <script src="vistas/com/Evaluaciones/asignar_evaluacion_periodo_prueba.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
</body>

<!-- Mirrored from coderthemes.com/velonic/admin/ by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 14 May 2015 23:15:09 GMT -->
</html>

