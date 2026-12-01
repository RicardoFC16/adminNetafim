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
        <div class="panel" id="ActionContenedor">
            <div class="row">
                <div class="col-lg-12">
                    <table id="ActionTable" class="table table-responsive table-striped table-bordered mtable" style="width:105%;">
                        <thead>
                            <tr>
                                <th class="active" colspan="8">Individual level actions</th>
                            </tr>
                            <tr>
                                <th>Group/ Unit Name</th>
                                <th>Objective</th>
                                <th>Needed Action</th>
                                <th>Owner</th>
                                <th>Participants</th>
                                <th>Status</th>
                                <th>Did the action achieve the objective ?</th>
                                <th>Comments</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-12">
                    <a id="btnCancelar" style="border-radius: 0px;" class="btn btn-danger w-md" onclick="cancelar()"><i class="fa ion-android-close"></i> Cancelar</a>
                    <a id="btnGuardar" style="border-radius: 0px;" class="btn btn-info w-md" onclick="guardar(false);"><i class=" fa fa-save"></i> Guardar</a>
                </div>
            </div>
        </div>

        <script src="vistas/com/SuccessPlaning/actionOrg.js"></script>
    </body>
    <!-- Mirrored from coderthemes.com/velonic/admin/ by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 14 May 2015 23:15:09 GMT -->
</html>

