    <head>
        <script>
            altura();
        </script>   
    </head>

    <body>
        <div class="page-title">
            <!--<h3 class="title">Mantenimiento de participantes del Succession Planing</h3>-->
            <h3 class="title">Mantenimiento de participantes del Plan de Sucesión</h3>
        </div>
        <div class="row">
            <div class="panel panel-default" id="ActionContenedor">
                <div class="row">
                    <div class="col-md-6">
                        <select class="select2" id="cboPeriodo" onclick="obtenerParticipantesXPeriodo()">
                            <option value="">Seleccione un periodo</option>
                        </select>
                    </div>
                    <a href="#" style="border-radius: 0px;" class="btn btn-info w-md" onclick="nuevo()"><i class=" fa fa-pencil" style="font-size: 18px;"></i>&nbsp;&nbsp;<i> </i><i> </i>Nuevo</a>
                </div>
                <br>
                <div class="panel panel-body">
                    <div class="col-md-12 col-sm-12 col-xs-12" >
                        <table id="datatable" class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th style='text-align:center;'>Usuario</th>
                                    <th style='text-align:center;'>Organizacion</th>
                                    <th style='text-align:center;'>Jefe</th>
                                    <th style='text-align:center;'>Gerente</th>
                                    <th style='text-align:center;'>Cargo</th>
                                    <!--<th style='text-align:center;'>Estado</th>-->
                                    <th style='text-align:center;'>Acciones</th>
                                </tr>
                            </thead>  
                        </table>
                    </div>
                </div>
                
                <div style="clear:left">
                    <p><b>Leyenda:&nbsp;&nbsp;</b>
                        <a class="accionEliminar" title="Eliminar"><i class="fa fa-trash"></i></a> Eliminar &nbsp;&nbsp;&nbsp;
                    </p>
                </div>

                <div id="modalUsuario" class="modal fade" role="dialog">
                    <div class="modal-dialog">
                        <!-- Modal content-->
                        <div class="modal-content" id="loaderUsuario">
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                                <h4 class="modal-title"></h4>
                            </div>
                            <div  class="modal-body">
                                <div class="row">
                                    <div class="form-group col-md-12 ">
                                        <label>Empresa</label>
                                        <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                            <select onchange="obtenerUuariosXEmpresa()" name="cboEmpresa" id="cboEmpresa" class="select2">
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="form-group col-md-12 ">
                                        <label>Usuario</label>
                                        <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                            <select name="cboUsuario" id="cboUsuario" class="select2">
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <!--<a href="#" style="border-radius: 0px;" class="btn btn-info w-md" onclick="cargarModal()"><i class=" fa fa-plus-square-o" style="font-size: 18px;"></i>&nbsp;&nbsp;<i> </i><i> </i>Nuevo</a>-->
                                <button type="button" class="btn btn-success" onclick="agregarSeguir()" data-toggle="reload"><i class="fa fa-save"></i> Agregar y seguir</button>
                                <button type="button" class="btn btn-info" onclick="agregarCerrar()" data-toggle="reload"><i class="fa fa-save"></i> Agregar y cerrar</button>
                                <button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cancelar</button>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
        <script src="vistas/com/Participante/participante.js"></script>
    </body>
    <!-- Mirrored from coderthemes.com/velonic/admin/ by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 14 May 2015 23:15:09 GMT -->
