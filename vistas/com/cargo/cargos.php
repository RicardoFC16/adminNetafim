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
                    <!--<h3 class="title">Performance-Potential Matrix</h3>-->                    
                    <h3 class="title">Cargos</h3>
                </div>
            </div>
        </div>
        <div class="panel" id="PeriodoContenedor">
            <div class="row">
                <div class="col-lg-9">

                </div>
                <div class="col-lg-3">
                    <select onchange="obtenerCargoXEmpresa()" class="select2" data-placeholder="Seleccione"  id="cboEmpresa">                        
                    </select>
                </div>
            </div>
            <br>
            <div class="row">
                <div class="col-lg-12">
                    <table id="tablaCargos" class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>Empresa</th>
                                <th>Descripción</th>
                                <th>Categoría</th>
                                <th>Opciones</th>
                            </tr>
                        </thead>
<!--                        <tbody id="tbodyCargos">
                            
                        </tbody>-->
                    </table>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-12">
                    <div style="clear:left">
                        <p>
                            <b>Leyenda:&nbsp;&nbsp;</b>
                            <a class="accionEditar" title="Editar"><i class="fa fa-pencil-square-o"></i></a> Editar
                            <!--<a class="accionEliminar" title="Eliminar"><i class="fa  fa-trash"></i></a> Eliminar-->
                            <!-- <a title="Activar"><i style="color:green;" class="fa fa-check-circle"></i></a> Activar periodo -->
                            <!-- <a title="Desactivar"><i class="fa fa-minus-circle" style="color:red;"></i></a> Desactivar periodo -->
                        </p>
                    </div>
                </div>
            </div>
        </div>
        
        <div id="modalCargo" class="modal fade" role="dialog">
            <div class="modal-dialog">
                <!-- Modal content-->
                <div class="modal-content" id="loaderCargo">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title" id = "tituloModalCargo"></h4>
                    </div>
                    <div  class="modal-body">
                        <div class="row">
                            <div class="form-group col-md-12 ">
                                <label>Categoria</label>
                                <div class="input-group col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                    <select id="cboCategoria" class="select2">
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <!--<a href="#" style="border-radius: 0px;" class="btn btn-info w-md" onclick="cargarModal()"><i class=" fa fa-plus-square-o" style="font-size: 18px;"></i>&nbsp;&nbsp;<i> </i><i> </i>Nuevo</a>-->
                        <button type="button" class="btn btn-success" onclick="guardar()" data-toggle="reload"><i class="fa fa-save"></i> Guardar</button>                        
                        <button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cancelar</button>
                    </div>
                </div>
            </div>
        </div>


        <script src="vistas/com/cargo/cargos.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
    </body>

    <!-- Mirrored from coderthemes.com/velonic/admin/ by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 14 May 2015 23:15:09 GMT -->
</html>

