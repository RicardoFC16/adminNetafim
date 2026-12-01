/* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */


var main = null;
var combos;
var idEvalObjetivo;
var tipo = 1;
var anterior;
$(document).ready(function () {
    select2.iniciar();
    loaderShow("#ObjetivosContenedor");
    ax.setSuccess("successTalent");
    obtenerConfiguracionesIniciales();

    $('#btnNuevo').hide();

});
function successTalent(response) {
    if (response.status == 'ok') {
        if (response.data == null)
            response.data = [];
        switch (response[PARAM_ACCION_NAME]) {
            case 'obtenerConfiguracionesIniciales':
                onResponseObtenerConfiguracionesIniciales(response.data);
                loaderClose();
                break;
            case 'obtenerObjetivosIndividuales':
                onResponseObtenerObjetivosIndividuales(response.data);
                loaderClose();
                break;
            case 'obtenerConfiguracionesObjetivoIndividual':

                onResponseObtenerConfiguracionesObjetivoIndividual(response.data);
                loaderClose();
                break;
            case 'guardarEvaluacionObjetivo':
                onResponseGuardarObjetivoIndividual(response.data);
                break;

            case 'eliminarEvaluacionObjetivoIndividual':
                onResponseEliminarObjetivoIndividual(response.data);
                loaderClose();
                break;
            case 'seguimientoObjetivoIndividual':
                onResponseSeguimientoObjetivoIndividual(response.data);
                loaderClose();
                break;
            case 'agregarPesoAcumulado':
                onResponseAgregarPesoAcumulado(response.data);
                loaderClose();
                break;
            case 'guardarSeguimientoObjetivoIndividual':
                onResponseGuardarSeguimientoObjetivoIndividual(response.data);
                loaderClose();
                break;
            case 'eliminarEvaluacionObjetivoIndividual':
                onResponseEliminarObjetivoIndividual(response.data);
                loaderClose();
                break;
            case 'visualizarObjetivo':
                onResponseVisualizarObjetivo(response.data);
                loaderClose();
                break;
            case 'obtenerIndicadorFinalXId':
                onResponseObtenerIndicadorFinalXId(response.data);
                //                loaderClose();
                break;
            case 'obtenerEvaluacionIndividualObjetivoXCriterios':

                onResponseObtenerObjetivosXCriterios(response.data);
                break;
            case 'exportarExcelObjetivosRevisionAnual':
                loaderClose();
                archivo = response.data;
                location.href = URL_BASE + "util/formatos/" + archivo;
                break;

            case 'exportarExcelObjetivosPlanificados':
                loaderClose();
                 
                archivo = response.data;
                location.href = URL_BASE + "util/formatos/" + archivo;
                break;
            case 'exportarPDFRevisionAnual':
                loaderClose();
                onResponseExportarPdfRevisionAnual(response.data);
                break;
            case 'exportarPDFPlanificado':
                loaderClose();
                onResponseExportarPdfRevisionAnual(response.data);
                break;
    

                
        }


    }
}

function obtenerConfiguracionesIniciales() {
    loaderShow();
    ax.setAccion('obtenerConfiguracionesIniciales');
    ax.consumir();
}
function onResponseObtenerConfiguracionesIniciales(data) {

    select2.cargarSeleccione('cboPeriodo', data.periodo, 'periodo_id', ['periodo'], 'Seleccione periodo');
    //cambiar procedimiento 
    //    if ( data.perfil[0] == 14) {
    if (!isEmpty(data.perfil)) {
        $('#selectUsuario').hide();
        // $('#btnNuevo').hide();
        $('#aSeguimiento').hide();
        // $('#aEliminar').hide();
    }

    if (!isEmpty(data.estado)) {
        select2.cargarSeleccione('cboEstado', data.estado, 'id', ['descripcion'], 'Seleccione estado');
    }
    if (!isEmpty(data.colaboradores)) {
        select2.cargarSeleccione('cboUsuario', data.colaboradores, 'id', ['cod_ad'], 'Seleccione colaborador');
    }
    var periodoActivo;

    if(data.periodo){
        $.each(data.periodo, (i, item) => {
            if (item.estado == 1) {
                periodoActivo = item.periodo_id;
            }
        });
        if (!isEmpty(periodoActivo)) {
            select2.asignarValor('cboPeriodo', periodoActivo);
        }
    
        obtenerEvaluacionObjetivosXCriterios();
    }
   
}

function obtenerObjetivosIndividuales() {
    var periodoId = select2.obtenerValor('cboPeriodo');
    loaderShow();
    ax.setAccion('obtenerObjetivosIndividuales');
    ax.addParamTmp('periodoId', periodoId);
    ax.consumir();
}
function onResponseObtenerObjetivosIndividuales(data) {
    var seguimiento = '';
    var eliminar = '';
    var desactivar = '';
    var visualizar = '';

    $('#tablaObjetivos').dataTable({
        //        "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">'
        "data": data,
        "order": [0, "asc"],
        "columns": [
            { "data": "periodo", "width": "80px", "sClass": "text-left" },
            { "data": "propietario", "width": "80px", "sClass": "text-left" },
            { "data": "objetivo", "width": "120px", "sClass": "text-center" },
            { "data": "peso", "width": "30px", "sClass": "text-center" },
            { "data": "meta", "width": "30px", "sClass": "text-center" },
            { "data": "logro", "width": "30px", "sClass": "text-left" },
            { "data": "indicador_final", "width": "30px", "sClass": "text-left" },
            { "data": "estado", "width": "80px", "sClass": "text-center" },
            { "data": "comentario", "width": "120px", "sClass": "text-right mx-celda-texto" },

            { "data": "id", "width": "120px", "sClass": "text-center" }
        ],
        "columnDefs": [

            {
                "render": (data, type, row) => {
                    seguimiento = '<a onclick="seguimientoObjetivoIndividual(' + data + ')" class="accionEditar" title="Dar seguimiento"><i class="ion-ios7-play"></i></a>';
                    eliminar = '<a onclick="eliminarEvaluacionObjetivoIndividual(' + data + ',\'' + row.propietario + '\')" class="accionEliminar" title="Eliminar"><i class="fa  fa-trash"></i></a>';
                    visualizar = '<a onclick="visualizarObjetivo(' + data + ')" title="Visualizar"><i style="color:blue;" class="ion-eye"></i></a>';

                    switch (row.usuarioSesion) {
                        //                        case '3':
                        case 12:
                        case 13:
                        case 4:
                        case 2:
                            return seguimiento + ' ' + visualizar + ' ' + eliminar;
                            break;
                        case 14:
                            return visualizar;
                            break;
                    }
                },

                "targets": 9
            },
            {
                "render": (data, type, row) => {
                    obtenerIndicadorFinalXId(row.id);
                    return '<label ><div id="indicador_final' + row.colaborador_id + '"></div></label>';
                },
                "targets": 6

            }
        ],
        "destroy": true
    });


}
function obtenerEvaluacionObjetivosXCriterios() {
    var periodo = select2.obtenerValor('cboPeriodo');
    var colaborador = select2.obtenerValor('cboUsuario');
    ax.setAccion('obtenerEvaluacionIndividualObjetivoXCriterios');
    ax.addParamTmp('periodo', periodo);
    ax.addParamTmp('colaborador', colaborador);
    ax.consumir();
}
function onResponseObtenerObjetivosXCriterios(data) {
    
    var eliminar = '';
    var visualizar = '';
    var bandera_RRHH ;
    usuarioNombre = data.dataUsuario[0]['empleado_nombre'];
    $("#txtUsuario").html(usuarioNombre);

    bandera_RRHH=  data.dataUsuario[0].bandera_RRHH;



    if (!isEmpty(data)) {
        if (data.dataUsuario[0].perfil_id == 14) {
            $('#selectUsuario').hide();
        }
    }

    if (!isEmpty(data.evaluacion_objetivo)) {
        $('#btnNuevo').hide();
        $('#tablaObjetivos').dataTable({
            "data": data.evaluacion_objetivo,
            "order": [0, "asc"],
            "columns": [
                { "data": "periodo", "width": "80px", "sClass": "text-left" },
                { "data": "nombre_apellido", "width": "80px", "sClass": "text-left" },
                { "data": "razon_social", "width": "80px", "sClass": "text-left" },
                { "data": "area_descripcion", "width": "80px", "sClass": "text-left" },
                { "data": "cargo_descripcion", "width": "120px", "sClass": "text-center" },
                { "data": "fecha_creacion", "width": "120px", "sClass": "text-center" },
                { "data": "descripcion_estado", "width": "120px", "sClass": "text-center" },

                { "data": "id", "width": "120px", "sClass": "text-center" }
            ],
            "columnDefs": [

                {
                    "render": function (data, type, row) {
                        var fecha = '';
                        if (!isEmpty(data)) {
                            fecha = formatearFechaBDCadena(data);
                        }
                        return fecha;
                    },
                    "targets": 5
                },

                {
                    "render": (data, type, row) => {
                        eliminar = '<a onclick="eliminarEvaluacionObjetivoIndividual(' + data + ',\'' + row.nombre_apellido + '\')" class="accionEliminar" title="Eliminar"><i class="fa  fa-trash"></i></a>';
                        visualizar = '<a onclick="visualizarObjetivo(' + data + ')" title="Visualizar"><i style="color:#E5BE01;" class="fa fa-pencil"></i></a>';

                        espera = '<a onclick="pendienteObjetivo()" title="Pendiente de aprobación"><i class="fa fa-circle-o-notch fa-spin fa-lg fa-fw"></i></a>';
                        esperaEvaluacion = '<a onclick="pendienteEvaluacionObjetivo()" title="Pendiente de evaluacion"><i class="fa fa-circle-o-notch fa-spin fa-lg fa-fw"></i></a>';
                        ver = '<a onclick="visualizarObjetivo(' + data + ')" title="Visualizar"><i style="color:blue;" class="ion-eye"></i></a>';
                        excelAnual = '';
                        excelPlanificado = '';


                        PDFPlanificado = '<a onclick="exportarPDFPlanificado(' + data + ')" title="Exportar objetivos"><i class="fa fa-file-pdf-o" style="color:red" aria-hidden="true"></i></a>';
                        PDFAnual = '<a onclick="exportarPDFRevisionAnual(' + data + ')" title="Exportar objetivos"><i class="fa fa-file-pdf-o" style="color:red" aria-hidden="true"></i></a>';

                        

                        // si es de rrhh el excel se llena sino se pasa vacio 
                        if(bandera_RRHH == 1){
                            excelAnual = '<a onclick="exportarExcelAnual(' + data + ')" title="Exportar objetivos anual"><i style="color: #007e33;" class="fa fa-file-text"></i></a>';
                            excelPlanificado = '<a onclick="exportarExcelPlanificado(' + data + ')" title="Exportar objetivos planificados"><i style="color: #007e33;" class="fa fa-file-text"></i></a>';
    
                        }

                        switch (row.estado) {
                            case 0:
                                // return visualizar + ' ' +editar + ' ' + eliminar;
                                return '';
                                break;
                            case 1:
                                return visualizar + ' ' + eliminar;
                                break;
                            case 2:
                                return espera;
                                break;
                            case 3:
                                return visualizar + ' ' + eliminar;
                                break;
                            case 4:
                                return visualizar + ' ' + eliminar;
                                break;
                            case 5:
                                return espera;
                                break;
                            case 6:
                                return  PDFPlanificado + '  ' + excelPlanificado + '  ' + visualizar;
                                break;
                            case 7:
                                return  esperaEvaluacion;
                                break;
                            case 8:
                                return ver + ' ' + excelAnual + '   ' + PDFAnual;
                                break;

                            case 9:
                                return 'Vencido';
                                break;
                        }
                    },

                    "targets": 7
                }


            ],
            "destroy": true
        });
    } else {
        $('#btnNuevo').show();

        $('#tablaObjetivos').DataTable().clear().draw();
    }





}
function limpiarFiltros() {
    select2.asignarValor('cboPeriodo', '');
    select2.asignarValor('cboUsuario', '');

    obtenerEvaluacionObjetivosXCriterios();
}
function obtenerIndicadorFinalXId(id) {
    //    loaderShow('#tablaObjetivos');
    ax.setAccion('obtenerIndicadorFinalXId');
    ax.addParamTmp('id', id);
    ax.consumir();
}
function onResponseObtenerIndicadorFinalXId(data) {

    $("#tablaObjetivos #indicador_final" + data[0].colaborador_id).html(data[0].indicador_final + '%');

}
function visualizarObjetivo(id) {
    loaderShow();
    var url = URL_BASE + "vistas/com/Objetivos/objetivo_individual_kanbam.php?id=" + id;
    cargarDiv("#window", url);

}
function onResponseVisualizarObjetivo(data) {
    select2.cargarSeleccione('cboPeriodov', data.periodo, 'periodo_id', ['periodo'], 'Seleccione periodo');
    select2.cargarSeleccione('cboUsuariosv', data.colaboradores, 'id', ['cod_ad'], 'Seleccione colaborador');
    select2.cargarSeleccione('cboEstadosv', data.estado, 'id', ['descripcion'], 'Seleccione estado');
    $('#modal-title-objetivos-visualizar').html(data.objetivo[0].nombres + '-' + data.objetivo[0].periodo);


    if (!isEmpty(data.objetivo)) {
        var objetivo = data.objetivo[0];
        select2.asignarValor('cboUsuariosv', objetivo.colaborador_id);
        select2.asignarValor('cboEstadosv', objetivo.accion_estado_id);
        //        select2.asignarValor('cboPeriodov', objetivo.periodo_id);
        $('#txtEstado').html(objetivo.estado);
        $('#txtPesov').html(objetivo.peso);
        $('#txtMetav').html(objetivo.meta);
        $('#txtLogrov').html(objetivo.logro);
        $('#txtObjetivov').html(objetivo.objetivo);
        $('#txtAccionv').html(objetivo.necesidad);
        $('#txtComentario').html(objetivo.comentario);
        $('#cboCumpliov').html(objetivo.exito);
        idEvalObjetivo = objetivo.id;
    } else {
        idEvalObjetivo = null;
    }

    $('#modalObjetivoIndividualVisualizar').modal('show');

}
function nuevoObjetivo(id) {
    loaderShow();
    ax.setAccion('obtenerConfiguracionesObjetivoIndividual');
    ax.addParamTmp('id', id);
    ax.consumir();
}
function onResponseObtenerConfiguracionesObjetivoIndividual(data) {





    select2.cargarSeleccione('cboPeriodos3', data.periodo, 'periodo_id', ['periodo'], 'Seleccione periodo');
    select2.asignarValor('cboPeriodos3', data.periodo[0].periodo_id);

    select2.cargarSeleccione('cboUsuarios3', data.colaboradores, 'id', ['cod_ad'], 'Seleccione colaborador');
    select2.asignarValor('cboUsuarios3', "");
    select2.cargarSeleccione('cboEstados3', data.estado, 'id', ['descripcion'], 'Seleccione estado');
    select2.asignarValor('cboEstados3', 3);

    $('#txtObjetivo').val('');
    $('#txtAccion').val('');
    $('#txtComentario').val('');
    $('#txtPeso3').val('');
    $('#txtMeta3').val('');
    $('#PesoAcumulado').html('%');

    var objetivo = data.objetivo;



    if (!isEmpty(objetivo)) {
        //        select2.asignarValor('cboEmpresa', objetivo[0].empresa_id);
        select2.asignarValor('cboUsuario', objetivo[0].propietario_id);
        select2.asignarValor('cboEstado', objetivo[0].accion_estado_id);
        select2.asignarValor('cboCumplio', objetivo[0].exito);
        $('#txtObjetivo').val(objetivo[0].objetivo);
        $('#txtAccion').val(objetivo[0].necesidad);
        $('#txtComentario').val(objetivo[0].comentario);
        $('#txtParticipantes').val(objetivo[0].participantes);
        idEvalObjetivo = objetivo[0].id;
    } else {
        idEvalObjetivo = null;
    }
    $('#modalObjetivoXAnio').modal('show');
    $('#modal-title-objetivo-individual').html('Registro de evaluación de objetivos');


}
function agregarPesoAcumulado() {
    var colaboradorId = select2.obtenerValor('cboUsuarios3');
    var periodo = select2.obtenerValor('cboPeriodos3');
    var val = 1;
    if (isEmpty(colaboradorId)) {
        mostrarAdvertencia('Debe ingresar el colaborador');
        val = 0;
        return val;
    }
    ax.setAccion('agregarPesoAcumulado');
    ax.addParamTmp('colaboradorId', colaboradorId);
    ax.addParamTmp('periodo', periodo);
    ax.consumir();
}
function onResponseAgregarPesoAcumulado(data) {
    var acumulado = $('#txtPeso3').val();
    var val = 1;
    var colaboradorId = $('#cboUsuarios3').val();
    if (isEmpty(colaboradorId)) {
        mostrarAdvertencia('Debe ingresar el colaborador');
        val = 0;
        return false;
    }
    if (!isEmpty(data[0].acumulado)) {
        var pesoData = data[0].acumulado;
        var pesoNuevo = parseInt(acumulado) + parseInt(pesoData);
        if (acumulado > pesoNuevo || parseInt(pesoNuevo) > 100) {
            mostrarAdvertencia('Ya superó el peso de los objetivos,intente con otro colaborador');
            $('#modalObjetivoXAnio').modal('show');
            val = 0;
            return false;
        }
        $('#PesoAcumulado').html(+pesoNuevo);


    } else {
        $('#PesoAcumulado').html(+acumulado);
        return val;
    }


    return val;
}
function seguimientoObjetivoIndividual(id) {
    var colaborador = select2.obtenerValor('cboUsuarios2');
    loaderShow();
    ax.setAccion('seguimientoObjetivoIndividual');
    ax.addParamTmp('id', id);
    if (isEmpty(id)) {
        ax.addParamTmp('id', colaborador);
    }
    ax.consumir();
}
function onResponseSeguimientoObjetivoIndividual(data) {
    $('#modal-title-objetivos-individuales').html('Seguimiento de objetivos individuales');
    select2.cargarSeleccione('cboPeriodos2', data.periodo, 'periodo_id', ['periodo'], 'Seleccione periodo');
    select2.cargarSeleccione('cboUsuarios2', data.colaboradores, 'id', ['cod_ad'], 'Seleccione colaborador');
    select2.cargarSeleccione('cboEstados2', data.estado, 'id', ['descripcion'], 'Seleccione estado');

    if (!isEmpty(data.objetivo)) {
        var objetivo = data.objetivo[0];
        //        select2.asignarValor('cboEmpresa', objetivo[0].empresa_id);
        select2.asignarValor('cboUsuarios2', objetivo.colaborador_id);
        select2.asignarValor('cboEstados2', objetivo.accion_estado_id);
        select2.asignarValor('cboPeriodos2', objetivo.periodo_id);
        $('#txtPeso').val(objetivo.peso);
        $('#txtMeta').val(objetivo.meta);
        $('#txtLogro').val(objetivo.logro);
        $('#txtObjetivo2').val(objetivo.objetivo);
        $('#txtAccion2').val(objetivo.necesidad);
        $('#txtComentario').val(objetivo.comentario);
        $('#cboCumplio').val(objetivo.exito);
        idEvalObjetivo = objetivo.id;
    } else {
        idEvalObjetivo = null;
    }
    if (isEmpty(data.objetivo)) {
        $('#modalObjetivoIndividualSeguimiento').modal('hide');
        mostrarAdvertencia('Ya finalizo el seguimiento de este colaborador');

    } else {
        $('#modalObjetivoIndividualSeguimiento').modal('show');
    }
}




function guardarEvaluacionObjetivo() {

    var periodo = select2.obtenerValor('cboPeriodos3');

    var validaDatos = validarDatos(periodo);
    if (validaDatos == 1) {
        loaderShow();
        ax.setAccion('guardarEvaluacionObjetivo');
        ax.addParamTmp('id', idEvalObjetivo);
        ax.addParamTmp('periodoId', periodo);
        ax.consumir();
    } else {
        mostrarAdvertencia('Algunos datos no estan correctos');
    }
}



function onResponseGuardarObjetivoIndividual(data) {
    
    if (data[0]['vout_exito'] == 1) {
        var acum;
        mostrarOk('Se registró correctamente');
        $('#modalObjetivoXAnio').modal('hide');
        $('#modalObjetivoXAnio').hide();

        var $backdrop = $('.modal-backdrop.fade.in');
        $backdrop.remove();
        // modal-backdrop fade in
        id = data[0]['evaluacion_id'];

        var url = URL_BASE + "vistas/com/Objetivos/objetivo_individual_kanbam.php?id=" + id;
        $('#modalObjetivoXAnio').modal('hide');
        $('#modalObjetivoXAnio').hide();

        cargarDiv("#window", url);

        loaderClose();

    } else {
        loaderClose();
        mostrarError('Ocurrió un error');

        obtenerEvaluacionObjetivosXCriterios();
    }
}


function onResponseGuardarContinuarObjetivoIndividual(data) {
    if (data[0]['vout_exito'] == 1) {
        loaderClose();
        document.getElementById("txtObjetivo").value = "";
        document.getElementById("txtAccion").value = "";
        document.getElementById("txtPeso3").value = "";
        document.getElementById("txtMeta3").value = "";
        var acum;
        mostrarOk('Se registró correctamente');
        $('#modalObjetivoXAnio').modal('show');
        acum = $('#PesoAcumulado').html();
        if (acum >= 100) {
            $('#PesoAcumulado').html("");
        }

        obtenerEvaluacionObjetivosXCriterios();
    } else {
        mostrarError('Ocurrió un error');

        obtenerEvaluacionObjetivosXCriterios();
    }
}

function onResponseGuardarSeguimientoObjetivoIndividual(data) {
    if (data[0]['vout_exito'] == 1) {
        mostrarOk('Se registró correctamente');
        seguimientoObjetivoIndividual();

        obtenerEvaluacionObjetivosXCriterios();
    } else {
        mostrarError('Ocurrió un error');

        obtenerEvaluacionObjetivosXCriterios();
    }
}
function validarDatos(periodo) {
    var val = 1;

    if (isEmpty(periodo)) {
        mostrarAdvertencia('Debe ingresar el periodo');
        val = 0;
        return false;
    }

    return val;
}

function eliminarEvaluacionObjetivoIndividual(id, colaborador) {
    swal({
        title: "¿Está seguro?",
        text: "Se eliminara la evaluacion de objetivo de " + colaborador,
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#DD6B55",
        confirmButtonText: "Si, eliminar",
        cancelButtonText: "No, cancelar",
        closeOnConfirm: false,
        closeOnCancel: false
    }, function (isConfirm) {
        if (isConfirm) {
            loaderShow();
            ax.setAccion('eliminarEvaluacionObjetivoIndividual');
            ax.addParamTmp('id', id);
            ax.consumir();
            swal("Aceptado", "Objetivo Eliminado", "success");
        } else {
            swal("Cancelado", "La eliminación fue cancelada", "error");
        }
    });

}

function onResponseEliminarObjetivoIndividual(data) {
    if (data[0]['vout_exito']) {

        mostrarAdvertencia('Se eliminó el objetivo');
        obtenerEvaluacionObjetivosXCriterios();
    } else {
        mostrarError('Ocurrió un error');
    }
}

function pendienteObjetivo() {
    swal({
        title: "Su evaluación está pendiente de aprobación",
        text: "Se cerrará en 3 segundos.",
        timer: 3000,
        showConfirmButton: true
    });
}
function pendienteEvaluacionObjetivo() {
    swal({
        title: "Su evaluación esta siendo evaluada por el área de talento humano",
        text: "Se cerrará en 3 segundos.",
        timer: 3000,
        showConfirmButton: true
    });
}


function exportarExcelAnual(id) {
    loaderShow();
    ax.setAccion('exportarExcelObjetivosRevisionAnual');
    ax.addParamTmp('id', id);
    ax.consumir();
}

function exportarExcelPlanificado(id) {
    loaderShow();
    ax.setAccion('exportarExcelObjetivosPlanificados');
    ax.addParamTmp('id', id);
    ax.consumir();
}

function exportarPDFRevisionAnual(id) {
    loaderShow();
    ax.setAccion('exportarPDFRevisionAnual');
    ax.addParamTmp('id', id);
    ax.consumir();
}

function exportarPDFPlanificado(id) {
    loaderShow();
    ax.setAccion('exportarPDFPlanificado');
    ax.addParamTmp('id', id);
    ax.consumir();
}



function onResponseExportarPdfRevisionAnual(data) {
     

    // url = URL_BASE + "vistas/com/Objetivo/documentosPDF/" + data.pdf;

    var url = URL_BASE + "vistas/com/Objetivos/documentosPDF/" + data.pdf;
    var direccion = URL_BASE + "pdf2.php?url_pdf=" + encodeURIComponent(url) + "&nombre_pdf=" + encodeURIComponent(data.nombre);
    window.open(direccion);

    

    

    setTimeout(function () {
        ax.setAccion("eliminarPDF");
        ax.addParamTmp("pdf", data.pdf);
        ax.consumir();
    }, 5000);

}
