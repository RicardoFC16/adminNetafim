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
        </style>
    </head>
    <body>
        <div class="page-title">
            <div class="row">
                <div class="col-lg-6 col-md-6 col-sm-6">           
                    <h3 class="title">Objetivos individuales</h3>
                </div>
            </div>
        </div>
        <a id="aFiltrosEvaluacion" data-toggle="collapse" class="text-white" href="#accordion-styled-group1" >
            <div class="bg-slate-400">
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
                            <select onchange="obtenerObjetivosAnioXPeriodo()" class="select2" data-placeholder="Seleccione"  id="cboPeriodo"></select>
                        </div>
                    </div>
                    <div class="col-md-4" id="selectUsuario" >
                        <div class="form-group">
                            <label>Colaborador:</label>
                            <!--<input id="txtUsuario" type="text" class="form-control">-->
                            <select id="cboUsuario" class="select2" data-placeholder="Seleccione" ></select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <!--                            <label>Estado:</label>   
                                                        <select id="cboEstadoC" class="select2" data-placeholder="Seleccione" ></select>-->
                        </div>
                    </div>
                </div>
                <div class="col-lg-10"></div>
                <div class="row">
                    <div class="form-group ml-md-auto">
                        <button id="btnLimpiar" onclick="limpiarFiltros()" type="button" class="btn btn-outline-dark bg-slate-400 text-slate border-slate"><i class="icon-eraser2"></i> Limpiar</button>                    
                        <button id="btnBuscarSolicitud" onclick="obtenerObjetivosXCriterios()" type="button" class="btn btn-outline-dark bg-slate-400 text-slate border-slate" ><i class="icon-search4"></i> Buscar</button>                        
                    </div>
                </div> 
            </div>
        </div>     
        <div class="panel" id="ObjetivosContenedor">
            <div class="row">
                <div class="col-lg-8">
                    <a style="border-radius: 0px;" class="btn btn-info w-md" onclick="nuevoObjetivo()" id="btnNuevo"><i class=" fa fa-pencil" style="font-size: 18px;"></i>&nbsp;&nbsp;<i> </i><i> </i>Nuevo</a>
                </div>                    

                <br><br><br>
                <table id="tablaObjetivos" class="table table-striped table-bordered table-responsive">
                    <thead>
                        <tr>
                            <th>Periodo</th>
                            <th>Colaborador</th>
                            <th>Objetivo</th>
                            <th>Peso(%)</th>
                            <th>Meta(%)</th>
                            <th>Logro(%)</th>
                            <th>Indicador Final(%)</th>
                            <th>Estado</th>
                            <th>Comentario</th>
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
                            <span id="aSeguimiento">  <a class="accionEditar" title="Editar"><i class="ion-ios7-play"></i></a> Dar seguimiento</span>
                            <span  id="aEliminar"> <a class="accionEliminar" title="Desactivar"><i class="fa  fa-trash"></i></a> Eliminar</span>
                            <a title="Visualizar"><i style="color:blue;" id="aVisualizar" class="ion-eye"></i></a> Visualizar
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
                    <div  class="modal-body">
                        <div class="row">
                            <div class="form-group col-md-12 ">
                                <label>Periodo</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <select name="cboPeriodos3" id="cboPeriodos3" onchange="obtenerObjetivosIndividualesXPeriodo()"  class="select2">
                                    </select>
                                </div>
                            </div>

                        </div>
                        <div class="row">
                            <div class="form-group col-md-12">
                                <label>Colaborador</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <select name="cboUsuarios3" id="cboUsuarios3" class="select2">

                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-md-12">
                                <label>Objetivo</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <textarea type="text" id="txtObjetivo" name="txtObjetivo" value="" maxlength="500" rows="2" placeholder="Objetivo" style="height: auto;width: 100%;display: block;padding: 6px 12px;transition: border-color ease-in-out .15s,box-shadow ease-in-out .15s;"></textarea>
                                </div>
                            </div>
                            <div class="form-group col-md-12">
                                <label>Acción necesaria</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <textarea type="text" id="txtAccion" name="txtAccion" value="" maxlength="500" rows="2" placeholder="Acción necesaria" style="height: auto;width: 100%;display: block;padding: 6px 12px;transition: border-color ease-in-out .15s,box-shadow ease-in-out .15s;"></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="row">

                            <div class="form-group col-md-4">
                                <label>Peso &nbsp;</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <input type="text" id="txtPeso3" name="txtPeso3" minlength="0" maxlength="100" onkeyup="agregarPesoAcumulado()" placeholder="%" class="form-control"/>
                                </div> 
                                <label>Sumatoria peso: &nbsp;
                                    <span class="badge-info " style="color:white;border-radius: 6px;" id="PesoAcumulado" >%</span>

                                </label>
                            </div>
                            <div class="form-group col-md-4">
                                <label>Meta</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <input type="text" id="txtMeta3" name="txtMeta3" placeholder="%" class="form-control"/>
                                </div>
                            </div>
                            <div class="form-group col-md-4">
                                <label>Estado</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <select name="cboEstados3" id="cboEstados3" class="select2">

                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <!--                            <div class="form-group col-md-6">
                                                            <label>Estado</label>
                                                            <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                                                <select name="cboEstados3" id="cboEstados3" class="select2">
                            
                                                                </select>
                                                            </div>
                                                        </div>-->
                            <!--                            <div class="form-group col-md-6">
                                                            <label>¿La acción cumplió el objetivo?</label>
                                                            <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                                                <select name="cboCumplio" id="cboCumplio" class="select2">
                                                                    <option value="-1">Select</option>
                                                                    <option value="1">Si</option>
                                                                    <option value="0">No</option>
                                                                </select>
                                                            </div>
                                                        </div>-->
                        </div>
                        <!--                        <div class="row">
                                                    <div class="form-group col-md-12 ">
                                                        <label>Comentario</label>
                                                        <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                                            <textarea type="text" id="txtComentario" name="txtComentario" value="" maxlength="500" rows="2" placeholder="Comentario" style="height: auto;width: 100%;display: block;padding: 6px 12px;transition: border-color ease-in-out .15s,box-shadow ease-in-out .15s;"></textarea>
                                                        </div>
                                                    </div>
                                                </div>-->
                    </div>
                    <div class="modal-footer">
                        <!--<a href="#" style="border-radius: 0px;" class="btn btn-info w-md" onclick="cargarModal()"><i class=" fa fa-plus-square-o" style="font-size: 18px;"></i>&nbsp;&nbsp;<i> </i><i> </i>Nuevo</a>-->
                        <button type="button" class="btn btn-info" onclick="guardarObjetivoIndividual()"><i class="fa fa-save"></i> Guardar</button>
                        <button type="button" class="btn btn-warning" onclick="guardarContinuarObjetivoIndividual()"><i class="fa fa-save"></i> Guardar y Siguiente</button>
                        <button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cancelar</button>
                    </div>
                </div>
            </div>
        </div>
        <div id="modalObjetivoIndividualSeguimiento" class="modal fade" role="dialog">
            <div class="modal-dialog">
                <!-- Modal content-->
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 id="modal-title-objetivos-individuales"></h4>
                    </div>
                    <div  class="modal-body">
                        <div class="row">
                            <div class="form-group col-md-12 ">
                                <label>Periodo</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <select name="cboPeriodos2" id="cboPeriodos2" onchange="obtenerObjetivosIndividualesXPeriodo()"  class="select2" disabled="">
                                    </select>
                                </div>
                            </div>

                        </div>
                        <div class="row">
                            <div class="form-group col-md-12">
                                <label>Colaborador</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <select name="cboUsuarios2" id="cboUsuarios2" class="select2" disabled="">

                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-md-12">
                                <label>Objetivo</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <textarea type="text"   id="txtObjetivo2" name="txtObjetivo" value="" maxlength="500" rows="2" placeholder="Objetivo" style="height: auto;width: 100%;display: block;padding: 6px 12px;transition: border-color ease-in-out .15s,box-shadow ease-in-out .15s;"></textarea>
                                </div>
                            </div>
                            <div class="form-group col-md-12">
                                <label>Acción necesaria</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <textarea type="text" id="txtAccion2" name="txtAccion" value="" maxlength="500" rows="2" placeholder="Acción necesaria" style="height: auto;width: 100%;display: block;padding: 6px 12px;transition: border-color ease-in-out .15s,box-shadow ease-in-out .15s;"></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-md-4">
                                <label>Peso</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <input type="text" id="txtPeso" name="txtPeso" placeholder="%" class="form-control" />
                                </div>
                            </div>
                            <div class="form-group col-md-4">
                                <label>Meta</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <input type="text" id="txtMeta" name="txtMeta" placeholder="%" class="form-control"/>
                                </div>
                            </div>
                            <div class="form-group col-md-4">
                                <label>Logro</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <input type="text" id="txtLogro" name="txtLogro" placeholder="%" class="form-control"/>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-md-6">
                                <label>Estado</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <select name="cboEstados2" id="cboEstados2" class="select2">

                                    </select>
                                </div>
                            </div>
                            <div class="form-group col-md-6">
                                <label>¿La acción cumplió el objetivo?</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <select name="cboCumplio" id="cboCumplio" class="select2">
                                        <option value="-1">Select</option>
                                        <option value="1">Si</option>
                                        <option value="0">No</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-md-12 ">
                                <label>Comentario</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <textarea type="text" id="txtComentario" name="txtComentario" value="" maxlength="500" rows="2" placeholder="Comentario" style="height: auto;width: 100%;display: block;padding: 6px 12px;transition: border-color ease-in-out .15s,box-shadow ease-in-out .15s;"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <!--<a href="#" style="border-radius: 0px;" class="btn btn-info w-md" onclick="cargarModal()"><i class=" fa fa-plus-square-o" style="font-size: 18px;"></i>&nbsp;&nbsp;<i> </i><i> </i>Nuevo</a>-->
                        <!--<button type="button" class="btn btn-info" onclick="guardarObjetivoIndividual()"><i class="fa fa-save"></i> Guardar</button>-->
                        <button type="button" class="btn btn-warning" onclick="guardarSeguimientoObjetivoIndividual()" id="btnGuardarOI"><i class="fa fa-save"></i> Guardar y Siguiente</button>
                        <button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cancelar</button>
                    </div>
                </div>
            </div>
        </div>
        <div id="modalObjetivoIndividualVisualizar" class="modal fade" role="dialog">
            <div class="modal-dialog">
                <!-- Modal content-->
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 id="modal-title-objetivos-visualizar"></h4>
                    </div>
                    <div  class="modal-body">
                        <!--                        <div class="row">
                                                    <div class="form-group col-md-12 ">
                                                        <label>Periodo</label>
                                                        <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                                            <select name="cboPeriodov" id="cboPeriodov"  disabled="">
                                                            </select>
                                                        </div>
                                                    </div>
                        
                                                </div>-->
                        <!--                        <div class="row">
                                                    <div class="form-group col-md-12">
                                                        <label>Colaborador</label>
                                                        <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                                            <select name="cboUsuariosv" id="cboUsuariosv" class="select2" disabled="">
                        
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>-->
                        <div class="row" style="padding: 20px; padding-top: 0px; padding-bottom: 0px;">
                            <div class="table-responsive">
                                <table class="">
                                    <tbody>

                                        <tr>
                                            <td> <label>Objetivo:</label></td>
                                            <td> <div id="txtObjetivov" ></div></td>
                                        </tr>

                                        <tr>
                                            <td><label>Acción necesaria:</label></td>
                                            <td>  <div  id="txtAccionv" ></div></td>

                                        </tr>
                                        <tr>
                                            <td><label>Peso:</label></td>

                                            <td>  <div  id="txtPesov"></div></td>
                                        </tr>
                                        <tr>
                                            <td><label>Meta:</label></td>


                                            <td>  <div  id="txtMetav"></div></td>

                                        </tr>
                                        <tr>
                                            <td><label>Logro:</label></td>
                                            <td> <div  id="txtLogrov"></div></td>
                                        </tr>
                                        <tr>
                                            <td><label>Estado:</label></td>
                                            <td> <div id="txtEstado" > </div></td>
                                        </tr>
                                        <tr>
                                            <td><label>¿La acción cumplió el objetivo?:</label></td>

                                            <td><div id="cboCumpliov" ></div></td>
                                        </tr>
                                        <tr><td> <label>Comentario:</label></td>
                                            <td> <div  id="txtComentario" ></div></td></tr>
                                    </tbody></table>
                                <div class="modal-footer">
                                    <!--<a href="#" style="border-radius: 0px;" class="btn btn-info w-md" onclick="cargarModal()"><i class=" fa fa-plus-square-o" style="font-size: 18px;"></i>&nbsp;&nbsp;<i> </i><i> </i>Nuevo</a>-->
                                    <!--<button type="button" class="btn btn-info" onclick="guardarObjetivoIndividual()"><i class="fa fa-save"></i> Guardar</button>-->
                                    <button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cancelar</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <script src="vistas/com/Objetivos/objetivo_individual.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
                    </body>

                    <!-- Mirrored from coderthemes.com/velonic/admin/ by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 14 May 2015 23:15:09 GMT -->
                    </html>

