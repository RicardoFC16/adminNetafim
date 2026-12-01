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
            <div class="row">
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <!--<h3 class="title">Talent Review</h3>-->
                    <h3 class="title">Revisión de talento</h3>
                </div>
                <div class="col-lg-9 col-md-8 col-sm-6">
                    <select class="select2" id="cboAnio">
                        <option value="">Seleccione un periodo</option>
                    </select>
                </div>
            </div>
            
        </div>
        
        <div class="row">
            <div id="talentReviewContenedor">
                <div class="col-lg-12"> 
                    <ul class="nav nav-tabs"> 
                        <li class="active"> 
                            <a href="#personal" data-toggle="tab" aria-expanded="true"> 
                                <span class="visible-xs"><i class="fa fa-home"></i></span> 
                                <span class="hidden-xs">Personal</span> 
                            </a> 
                        </li> 
                        <li class=""> 
                            <a href="#potential" data-toggle="tab" aria-expanded="false"> 
                                <span class="visible-xs"><i class="fa fa-user"></i></span> 
                                <!--<span class="hidden-xs">Personal-Potential</span>--> 
                                <span class="hidden-xs">Personal-Potencial</span> 
                            </a> 
                        </li> 
                        <li class=""> 
                            <a href="#nominations" data-toggle="tab" aria-expanded="false"> 
                                <span class="visible-xs"><i class="fa fa-envelope-o"></i></span> 
                                <!--<span class="hidden-xs">Nominations</span>--> 
                                <span class="hidden-xs">Nominaciones</span> 
                            </a> 
                        </li> 
                        <li class=""> 
                            <a href="#risk" data-toggle="tab" aria-expanded="false"> 
                                <span class="visible-xs"><i class="fa fa-cog"></i></span> 
                                <!--<span class="hidden-xs">Risk of Leaving</span>--> 
                                <span class="hidden-xs">Riesgo de irse</span> 
                            </a> 
                        </li> 
                        <li class=""> 
                            <a href="#successors" data-toggle="tab" aria-expanded="false"> 
                                <span class="visible-xs"><i class="fa fa-cog"></i></span> 
                                <!--<span class="hidden-xs">Succesors</span>--> 
                                <span class="hidden-xs">Sucesores</span> 
                            </a> 
                        </li>
                        <li class=""> 
                            <a href="#comments" data-toggle="tab" aria-expanded="false"> 
                                <span class="visible-xs"><i class="fa fa-cog"></i></span> 
                                <!--<span class="hidden-xs">Comments</span>--> 
                                <span class="hidden-xs">Comentarios</span> 
                            </a> 
                        </li>
                    </ul>
                    <div class="tab-content" style="padding: 10px 10px 10px 10px;"> 
                        <div class="tab-pane active" id="personal"> 
                            <div class="row"> 
                                <div class="col-lg-12">
                                    <table id="PersonalTable" hidden="hidden" style="width: 1940px;"  class="table table-responsive table-striped table-bordered mtable">
                                        <thead>
                                            <tr class="active">
                                                <th colspan="15">Datos personales y organizacionales</th>
                                            </tr>
                                            <tr>
<!--                                                <th>Employee Number (ID)</th>
                                                <th>Employee First Name</th>
                                                <th>Employee Last Name</th>
                                                <th>Job Title</th>
                                                <th>Job Name</th>
                                                <th>Function</th>
                                                <th>Direct Manager-Name</th>
                                                <th>Direct Manager– Job Name</th>
                                                <th>Division</th>
                                                <th>Business Unit</th>
                                                <th>Country</th>
                                                <th>Hire Date</th>
                                                <th>Ternure in position</th>
                                                <th>Gender</th>
                                                <th>Education</th>-->
                                                <th>(ID)</th>
                                                <th>Nombres</th>
                                                <th>Apellidos</th>
                                                <th>Título profesional</th>
                                                <th>Nombre del trabajo</th>
                                                <th>Función</th>
                                                <th>Nombre directo del gerente</th>
                                                <th>Nombre del trabajo del Gerente</th>
                                                <th>División/th>
                                                <th>Unidad de negocio</th>
                                                <th>País</th>
                                                <th>Fecha de contratación</th>
                                                <th>Ternure in position</th>
                                                <th>Género</th>
                                                <th>Educación</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        </tbody>
                                    </table>
                                </div>
                            </div> 
                        </div>
                        <div class="tab-pane" id="potential"> 
                            <div class="row"> 
                                <div class="col-lg-12">
                                    <table id="PotentialTable" style="width: 1300px;" class="table table-responsive table-striped table-bordered mtable">
                                        <thead>
                                            <tr>
                                                <th class="active" colspan="3">Información personal</th>
                                                <th class="text-white bg-info" colspan="6">Potencial de rendimiento</th>
                                            </tr>
                                            <tr>
<!--                                                <th>Employee Number (ID)</th>-->
                                                <th>(ID)</th>
                                                <!--<th>Employee First Name</th>-->
                                                <th>Nombres</th>
                                                <!--<th>Employee Last Name</th>-->
                                                <th>Apelldios</th>
                                                <th class="text-info"><span id="anio_anterior">2013</span> PRP</th>
                                                <!--<th class="text-info">Calculated Performance Score for Talent Review</th>-->
                                                <th class="text-info">Puntaje de rendimiento calculado para la revisión de talentos</th>
<!--                                                <th class="text-info">Final Performance Score for Talent Review</th>-->
                                                <th class="text-info">Puntaje de rendimiento final para la revisión del talento</th>
                                                <!--<th class="text-info">Potential Score</th>-->
                                                <th class="text-info">Puntuación potencial</th>
                                                <!--<th class="text-info">Key Talent</th>-->
                                                <th class="text-info">Talento clave</th>
                                                <!--<th class="text-info">Key Employee</th>-->
                                                <th class="text-info">Empleado clave</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        </tbody>
                                    </table>
                                </div>
                            </div> 
                        </div>
                        <div class="tab-pane" id="nominations"> 
                            <div class="row"> 
                                <div class="col-lg-12">
                                    <table id="NominationTable" style="width: 1180px;" class="table table-responsive table-striped table-bordered mtable">
                                        <thead>
                                            <tr>
                                                <th class="active" colspan="3">Información personal</th>
                                                <th class="text-white bg-purple" colspan="4">Nominaciones</th>
                                            </tr>
                                            <tr>
                                                <!--<th>Employee Number (ID)</th>-->
                                                <th>(ID)</th>
                                                <!--<th>Employee First Name</th>-->
                                                <th>Nombres</th>
                                                <!--<th>Employee Last Name</th>-->
                                                <th>Apellidos</th>
                                                <th class="text-purple">Nominacion 1</th>
                                                <th class="text-purple">Nominación 1 - Preparación</th>
                                                <th class="text-purple">Nominacion 2</th>
                                                <th class="text-purple">Nominación 2- Preparación</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        </tbody>
                                    </table>
                                </div>
                            </div> 
                        </div>
                        <div class="tab-pane" id="risk"> 
                            <div class="row"> 
                                <div class="col-lg-12">
                                    <table id="RiskTable" style="width: 900px;" class="table table-responsive table-striped table-bordered mtable">
                                        <thead>
                                            <tr>
                                                <th class="active" colspan="3">Información personal</th>
                                                <th class="text-white bg-warning" colspan="3">Riesgo de irse</th>
                                            </tr>
                                            <tr>
                                                <!--<th>Employee Number (ID)</th>-->
                                                <th>(ID)</th>
                                                <!--<th>Employee First Name</th>-->
                                                <th>Nombres</th>
                                                <!--<th>Employee Last Name</th>-->
                                                <th>Apellidos</th>
                                                <!--<th class="text-warning">Risk of Leaving</th>-->
                                                <th class="text-warning">Riesgo de irse</th>
                                                <!--<th class="text-warning">Reason of Leaving</th>-->
                                                <th class="text-warning">Razón de irse</th>
                                                <!--<th class="text-warning">Critical Positions</th>-->
                                                <th class="text-warning">Posiciones Críticas</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane" id="successors"> 
                            <div class="row"> 
                                <div class="col-lg-12">
                                    <table id="SuccessorsTable" style="width: 1180px;" class="table table-responsive table-striped table-bordered mtable">
                                        <thead>
                                            <tr>
                                                <th class="active" colspan="3">Información personal</th>
                                                <th class="text-white bg-success" colspan="4">Sucesoras</th>
                                            </tr>
                                            <tr>
                                                <!--<th>Employee Number (ID)</th>-->
                                                <th>(ID)</th>
                                                <!--<th>Employee First Name</th>-->
                                                <th>Nombres</th>
                                                <!--<th>Employee Last Name</th>-->
                                                <th>Apellidos</th>
                                                <!--<th class="text-success">Successor 1 Name</th>-->
                                                <th class="text-success">Nombre del sucesor 1</th>
                                                <!--<th class="text-success">Successor 1 Readiness</th>-->
                                                <th class="text-success">Preparación del sucesor 1</th>
                                                <!--<th class="text-success">Successor 2 Name</th>-->
                                                <th class="text-success">Nombre del sucesor 2</th>
                                                <!--<th class="text-success">Successor 2 Readiness</th>-->
                                                <th class="text-success">Sucesor 2 Preparación</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane" id="comments"> 
                            <div class="row"> 
                                <div class="col-lg-12">
                                    <table id="CommentsTable" style="width: 1000px;" class="table table-responsive table-striped table-bordered mtable">
                                        <thead>
                                            <tr>
                                                <th class="active" colspan="3">Datos Personales</th>
                                                <th class="bg-muted" rowspan="2" style="vertical-align: middle;">Comentarios</th>
                                            </tr>
                                            <tr>
                                                <!--<th>Employee Number (ID)</th>-->
                                                <th>(ID)</th>
                                                <!--<th>Employee First Name</th>-->
                                                <th>Nombres</th>
                                                <!--<th>Employee Last Name</th>-->
                                                <th>Apellidos</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-12">
                <a id="btnCancelar" style="border-radius: 0px;" class="btn btn-danger w-md" onclick="cancelar()"><i class="fa ion-android-close"></i> Cancelar</a>
                <a id="btnGuardar" style="border-radius: 0px;" class="btn btn-info w-md" onclick="guardar(false);"><i class=" fa fa-save"></i> Guardar</a>
            </div>
        </div>
        

        <script src="vistas/com/SuccessPlaning/talentReview.js"></script>
    </body>
    <!-- Mirrored from coderthemes.com/velonic/admin/ by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 14 May 2015 23:15:09 GMT -->
</html>

