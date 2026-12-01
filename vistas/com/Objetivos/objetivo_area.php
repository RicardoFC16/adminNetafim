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
                    <h3 class="title">Objetivos organizacionales por área</h3>
                </div>
            </div>
        </div>
        <div class="panel" id="ObjetivosContenedor">
            <div class="row">
                <div class="col-lg-12">
                    <div class="col-lg-3">
                        <select onchange="obtenerObjetivosAreaXArea()" class="select2" data-placeholder="Seleccione"  id="cboPeriodo">
                        </select>
                    </div>
                    <div class="col-lg-3">
                        <select onchange="obtenerObjetivosAreaXArea()" class="select2" data-placeholder="Seleccione"  id="cboArea">
                        </select>
                    </div>

                    <div class="col-lg-6">
                        <a style="border-radius: 0px;" class="btn btn-info w-md" onclick="nuevoObjetivo()" id="btnNuevo"><i class=" fa fa-pencil" style="font-size: 18px;"></i>&nbsp;&nbsp;<i> </i><i> </i>Nuevo</a>
                    </div>                    

                    <br><br>
                    <table id="tablaObjetivos" class="table table-striped table-bordered table-sm table-responsive" cellspacing="0" width="100%">                        <thead>
                            <tr>
                                <th>Periodo</th>
                                <th>Propietario</th>
                                <th>Área</th>
                                <th>Objetivo</th>
                                <th>Acción necesaria</th>
                                <th>Objetivo Organizacional</th>
                                <th>Peso(%)</th>
                                <th>Meta(%)</th>
                                <th>Logro(%)</th>
                                <th>Indicador Final(%)</th>
                                <th>¿La acción cumplió el objetivo?</th>
                                <th>Estado</th>
                                <th>Comentarios</th>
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
                            <a class="accionEditar" title="Editar"><i class="fa fa-pencil-square-o"></i></a> Editar
                            <a class="accionEliminar" title="Eliminar"><i class="fa  fa-trash"></i></a> Eliminar
                            <!--<a title="Activar"><i style="color:green;" class="fa fa-check-circle"></i></a> Activar-->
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
                        <h4 class="modal-title"></h4>
                    </div>
                    <div  class="modal-body">
                        <div class="row">
                            <div class="form-group col-md-12">
                                <label>Área</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <select name="cboAreaRegistrar" id="cboAreaRegistrar" class="select2" disabled="">
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-12">
                                <select  class="select2" id="cboPeriodoRegistrar" disabled="">
                                </select>
                            </div>

                        </div>


                        <div class="row">
                            <div class="form-group col-md-12">
                                <label>Objetivo por área</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <textarea type="text" id="txtObjetivo" name="txtObjetivo" value="" maxlength="500" rows="2" placeholder="Objetivo" style="height: auto;width: 100%;display: block;padding: 6px 12px;transition: border-color ease-in-out .15s,box-shadow ease-in-out .15s;"></textarea>
                                </div>
                            </div></div>
                        <div class="row">
                            <div class="form-group col-md-12">
                                <label>Acción necesaria</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <textarea type="text" id="txtAccion" name="txtAccion" value="" maxlength="500" rows="2" placeholder="Acción necesaria" style="height: auto;width: 100%;display: block;padding: 6px 12px;transition: border-color ease-in-out .15s,box-shadow ease-in-out .15s;"></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-md-12">
                                <label>Propietario</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <select name="cboUsuario" onchange="obtenerObjetivoAnioXPropietario()" id="cboUsuario" class="select2">

                                    </select>
                                </div>
                            </div>

                        </div>
                        <div class="row">
                            <div class="form-group col-md-12">
                                <label>Objetivo Organizacional</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <select name="cboObjOrganizacional" id="cboObjOrganizacional" class="select2"> </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-md-4">
                                <label>Peso &nbsp;<span class="badge-info" style="color:white;border-radius: 6px;" id="PesoAcumulado" ></span>%</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <input type="text" id="txtPeso" name="txtPeso" onkeyup="agregarPesoAcumuladoPorArea()" placeholder="%" class="form-control"/>
                                </div>
                            </div>
                            <div class="form-group col-md-4">
                                <label>Meta</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <input type="text" id="txtMeta" name="txtMeta" placeholder="%" class="form-control"/>
                                </div>
                            </div>
                            <div class="form-group col-md-4">
                                <label>Estado</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <select name="cboEstado" id="cboEstado" class="select2">

                                    </select>
                                </div>
                            </div>
                        </div>

                        <!--                        <div class="row">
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
                                                </div>-->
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
                        <button type="button" class="btn btn-info" onclick="guardar()"><i class="fa fa-save"></i> Guardar</button>
                        <button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cancelar</button>
                    </div></div></div></div>
        <div id="modalObjetivoXAnio-editar" class="modal fade" role="dialog">
            <div class="modal-dialog">
                <!-- Modal content-->
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title"></h4>
                    </div>
                    <div  class="modal-body">
                        <div class="row">
                            <div class="form-group col-md-12">
                                <label>Área</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <select name="cboAreaRegistrar2" id="cboAreaRegistrar2" class="select2" disabled="">
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-12">
                                <select  class="select2" id="cboPeriodoRegistrar2" disabled="">
                                </select>
                            </div>

                        </div>                     
                        <div class="row">
                            <div class="form-group col-md-12">
                                <label>Objetivo por área</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <textarea type="text" id="txtObjetivo2" name="txtObjetivo2" value="" maxlength="500" rows="2" placeholder="Objetivo" style="height: auto;width: 100%;display: block;padding: 6px 12px;transition: border-color ease-in-out .15s,box-shadow ease-in-out .15s;"></textarea>
                                </div>
                            </div></div>
                        <div class="row">
                            <div class="form-group col-md-12">
                                <label>Acción necesaria</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <textarea type="text" id="txtAccion2" name="txtAccion2" value="" maxlength="500" rows="2" placeholder="Acción necesaria" style="height: auto;width: 100%;display: block;padding: 6px 12px;transition: border-color ease-in-out .15s,box-shadow ease-in-out .15s;"></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-md-12">
                                <label>Propietario</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <select name="cboUsuario2" onchange="obtenerObjetivoAnioXPropietario()" id="cboUsuario2" class="select2">

                                    </select>
                                </div>
                            </div>

                        </div>
                        <div class="row">
                            <div class="form-group col-md-12">
                                <label>Objetivo Organizacional</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <select name="cboObjOrganizacional2" id="cboObjOrganizacional2" class="select2"> </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-md-4">
                                <label>Peso &nbsp;<span class="badge-info" style="color:white;border-radius: 6px;" id="PesoAcumulado" ></span>%</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <input type="text" id="txtPeso2" name="txtPeso2"  placeholder="%" class="form-control"/>
                                </div>
                            </div>
                            <div class="form-group col-md-4">
                                <label>Meta</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <input type="text" id="txtMeta2" name="txtMeta2" placeholder="%" class="form-control"/>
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
                                <label>¿La acción cumplió el objetivo?</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <select name="cboCumplio2" id="cboCumplio2" class="select2">
                                        <option value="-1">Select</option>
                                        <option value="1">Si</option>
                                        <option value="0">No</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group col-md-6">
                                <label>Estado</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <select name="cboEstado2" id="cboEstado2" class="select2">

                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-md-12 ">
                                <label>Comentario</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <textarea type="text" id="txtComentario2" name="txtComentario2" value="" maxlength="500" rows="2" placeholder="Comentario" style="height: auto;width: 100%;display: block;padding: 6px 12px;transition: border-color ease-in-out .15s,box-shadow ease-in-out .15s;"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <!--<a href="#" style="border-radius: 0px;" class="btn btn-info w-md" onclick="cargarModal()"><i class=" fa fa-plus-square-o" style="font-size: 18px;"></i>&nbsp;&nbsp;<i> </i><i> </i>Nuevo</a>-->
                        <button type="button" class="btn btn-info" onclick="editarObjetivosArea()"><i class="fa fa-save"></i> Guardar</button>
                        <button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cancelar</button>
                    </div>
                </div>
            </div>
        </div>

        <script src="vistas/com/Objetivos/objetivo_area.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
    </body>

    <!-- Mirrored from coderthemes.com/velonic/admin/ by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 14 May 2015 23:15:09 GMT -->
</html>

