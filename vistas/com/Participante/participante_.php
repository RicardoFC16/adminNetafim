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
        </style>
    </head>
    <body>
        <div class="page-title">
            <h3 class="title">Participantes del Success Planning</h3>
        </div>
        <div class="panel" id="ActionContenedor">
            <div class="row">
                <div class="col-md-6">
                    <select class="select2" id="cboAnio">
                        <option value="">Seleccione un periodo</option>
                    </select>
                </div>
            </div>
            <br><br>
            <div class="row">
                <div class="col-md-12" >
                    <table id="ParticipantesTable" class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th style='text-align:center;'>Usuario</th>
                                <th style='text-align:center;'>Organizacion</th>
                                <th style='text-align:center;'>Jefe</th>
                                <th style='text-align:center;'>Gerente</th>
                                <th style='text-align:center;'>Perfiles</th>
                                <th style='text-align:center;'>Participando</th>
                            </tr>
                        </thead>  
                    </table>
                </div>
            </div>
            <br><br>
            <div class="row">
                <div class="col-lg-12">
                    <a id="btnCancelar" style="border-radius: 0px;" class="btn btn-danger w-md" onclick="cancelar()"><i class="fa ion-android-close"></i> Cancelar</a>
                    <a id="btnGuardar" style="border-radius: 0px;" class="btn btn-info w-md" onclick="guardar();"><i class=" fa fa-save"></i> Guardar</a>
                </div>
            </div>
        </div>

        <script src="vistas/com/Participante/participante.js"></script>
    </body>
    <!-- Mirrored from coderthemes.com/velonic/admin/ by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 14 May 2015 23:15:09 GMT -->
</html>

