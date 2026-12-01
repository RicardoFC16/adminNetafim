<html lang="es">
    <head>
        <script>
            altura();
        </script>
        <style>
            .mtable thead tr th{
                vertical-align: top;
                text-align: center;
            }
            .input-participantes{
                text-align: right;
            }
        </style>
    </head>
    <body>
        <div class="page-title">
            <div class="row">
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <h3 class="title">Organizational level actions</h3>
                </div>
                <div class="col-lg-9 col-md-8 col-sm-6">
                    <select class="select2" id="cboAnio">
                        <option value="">Seleccione un periodo</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="panel panel-default" id="ActionContenedor">
            <a href="#" style="border-radius: 0px;" class="btn btn-info w-md" onclick="nuevo()"><i class=" fa fa-pencil" style="font-size: 18px;"></i>&nbsp;&nbsp;<i> </i><i> </i>Nuevo</a>
            <br><br>
            <div class="panel panel-body">
                <div class="row">
                    <div class="col-lg-12">
                        <table id="ActionTable" class="table table-responsive table-striped table-bordered mtable" style="width:105%;">
                            <thead>
                                <tr>
                                    <th>Group/ Unit Name</th>
                                    <th>Objective</th>
                                    <th>Needed Action</th>
                                    <th>Owner</th>
                                    <th>Participants</th>
                                    <th>Status</th>
                                    <th>Did the action achieve the objective ?</th>
                                    <th>Comments</th>
                                    <th>Options</th>
                                </tr>
                            </thead>
                            <tbody>
                            </tbody>
                        </table>
                    </div>
                </div>
            
                <div style="clear:left">
                    <p><b>Leyenda:&nbsp;&nbsp;</b>
                        <a class="accionEditar" title="Editar"><i class="fa fa-pencil-square-o"></i></a> Editar &nbsp;&nbsp;&nbsp;
                        <a class="accionEliminar" title="Eliminar"><i class="fa fa-trash"></i></a> Eliminar &nbsp;&nbsp;&nbsp;
                    </p>
                </div>
            </div>
            <div id="modalAO" class="modal fade" role="dialog">
                <div class="modal-dialog">
                    <!-- Modal content-->
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                            <h4 class="modal-title"></h4>
                        </div>
                        <div  class="modal-body">
                            <div class="row">
                                <div class="form-group col-md-12 ">
                                    <label>Group/Unit</label>
                                    <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                        <select name="cboOrganizacion" id="cboOrganizacion" class="select2">

                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-md-6">
                                    <label>Objective</label>
                                    <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                        <textarea type="text" id="txtObjetivo" name="txtObjetivo" value="" maxlength="500" rows="2" placeholder="Objective" style="height: auto;width: 100%;display: block;padding: 6px 12px;transition: border-color ease-in-out .15s,box-shadow ease-in-out .15s;"></textarea>
                                    </div>
                                </div>
                                <div class="form-group col-md-6">
                                    <label>Needed Action</label>
                                    <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                        <textarea type="text" id="txtAccion" name="txtAccion" value="" maxlength="500" rows="2" placeholder="Needed Action" style="height: auto;width: 100%;display: block;padding: 6px 12px;transition: border-color ease-in-out .15s,box-shadow ease-in-out .15s;"></textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-md-6">
                                    <label>Owner</label>
                                    <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                        <select name="cboUsuario" id="cboUsuario" class="select2">

                                        </select>
                                    </div>
                                </div>
                                <div class="form-group col-md-6">
                                    <label>Participants</label>
                                    <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                        <input type="number" id="txtParticipantes" name="txtParticipantes" value="0" class="form-control"/>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-md-6">
                                    <label>Status</label>
                                    <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                        <select name="cboAccion" id="cboAccion" class="select2">

                                        </select>
                                    </div>
                                </div>
                                <div class="form-group col-md-6">
                                    <label>Did the action achieve the objective?</label>
                                    <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                        <select name="cboCumplio" id="cboCumplio" class="select2">
                                            <option value="-1">Select</option>
                                            <option value="1">Yes</option>
                                            <option value="0">No</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-md-12 ">
                                    <label>Comments</label>
                                    <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                        <textarea type="text" id="txtComentario" name="txtComentario" value="" maxlength="500" rows="2" placeholder="Needed Action" style="height: auto;width: 100%;display: block;padding: 6px 12px;transition: border-color ease-in-out .15s,box-shadow ease-in-out .15s;"></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <!--<a href="#" style="border-radius: 0px;" class="btn btn-info w-md" onclick="cargarModal()"><i class=" fa fa-plus-square-o" style="font-size: 18px;"></i>&nbsp;&nbsp;<i> </i><i> </i>Nuevo</a>-->
                            <button type="button" class="btn btn-info" onclick="guardar()"><i class="fa fa-save"></i> Guardar</button>
                            <button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cancelar</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <script src="vistas/com/SuccessPlaning/actionOrg.js"></script>
    </body>
    <!-- Mirrored from coderthemes.com/velonic/admin/ by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 14 May 2015 23:15:09 GMT -->
</html>