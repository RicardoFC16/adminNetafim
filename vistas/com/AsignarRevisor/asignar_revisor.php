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
                <div class="col-lg-3 col-md-4 col-sm-6">           
                    <h3 class="title">Asignar revisor</h3>
                </div>
            </div>
        </div>
        <div class="panel" id="UsuarioContenedor">
            <div class="row">
                <div class="col-lg-12">
                    <div class="col-lg-9">
                        <a href="#" style="border-radius: 0px;" class="btn btn-info w-md" onclick="nuevoUsuario()" id="btnNuevo"><i class=" fa fa-pencil" style="font-size: 18px;"></i>&nbsp;&nbsp;<i> </i><i> </i>Nuevo</a>
                        <!--<a href="#" style="border-radius: 0px;" class="btn btn-success w-md" onclick="importarParticipante()" id="btnNuevo"><i class="fa fa-download" style="font-size: 18px;"></i>&nbsp;&nbsp;<i> </i><i> </i>Importar participantes</a>-->
                    </div>   
                    <div class="col-lg-3">
<!--                        <select onchange="obtenerParticipantesXPeriodo()" class="select2" data-placeholder="Seleccione"  id="cboPeriodo">
                        </select>-->
                    </div>
                    <br><br>
                    <div class="panel panel-body">
                        <div class="col-md-12 col-sm-12 col-xs-12" >
                            <table id="tablaAsignados" class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Usuario</th>
                                        <th>Revisor</th>
                                        <!--<th>Gerente</th>-->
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
                            <a title="Activar"><i style="color:green;" class="fa fa-check-circle"></i></a> Activar
                            <a class="accionEliminar" title="Desactivar"><i class="ion-ios7-minus"></i></a> Desactivar                            
                            <!--<a title="Desactivar"><i class="fa fa-minus-circle" style="color:red;"></i></a> Desactivar periodo-->
                        </p>
                    </div>
                </div>
            </div>
        </div>
        <div id="modalNuevoUsuario" class="modal fade" role="dialog">
            <div class="modal-dialog">
                <!-- Modal content-->
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 id="modalUsuarioTitulo" class="modal-title"></h4>
                    </div>
                    <div  class="modal-body">
                        <div class="form-group row">
                            <div class="col-md-12 col-sm-12 col-xs-12" >
                                <label>Seleccione Usuario: </label>
                                <select class="select2" data-placeholder="Seleccione"  id="cboUsuario">
                                </select>
                            </div>
                        </div>
                        <div class="form-group row">
                            <div class="col-md-12 col-sm-12 col-xs-12" >
                                <label>Seleccione Revisor: </label>
                                <select class="select2" data-placeholder="Seleccione"  id="cboJefe">
                                </select>
                            </div>
                        </div>
<!--                        <div class="form-group row">
                            <div class="col-md-12 col-sm-12 col-xs-12" >
                                <label>Seleccione Gerente: </label>
                                <select class="select2" data-placeholder="Seleccione"  id="cboGerente">
                                </select>
                            </div>
                        </div>-->
                    </div>
                    <div class="modal-footer" id="botonesFooter">
                        <!--<a href="#" style="border-radius: 0px;" class="btn btn-info w-md" onclick="cargarModal()"><i class=" fa fa-plus-square-o" style="font-size: 18px;"></i>&nbsp;&nbsp;<i> </i><i> </i>Nuevo</a>-->
                        <button type="button" class="btn btn-info" onclick="guardarUsuario()" data-toggle="reload"><i class="fa fa-save"></i> Guardar</button>
                        <button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cancelar</button>
                    </div>
                </div>
            </div>
        </div>

        <script src="vistas/com/AsignarRevisor/asignar_revisor.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
    </body>

    <!-- Mirrored from coderthemes.com/velonic/admin/ by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 14 May 2015 23:15:09 GMT -->
</html>

