/* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
var main = null;
var combos;
var listaPreguntaEliminada = [];
var listaPeriodoEliminado = [];
var dataCopia;
var tipoEvaluacion = 3;
$(document).ready(function () {
    select2.iniciar();
    loaderShow("#PRPContenedor");
    ax.setSuccess("successTalent");
    obtenerConfiguracionesInicialesPeriodoPrueba();
});
function successTalent(response) {
    if (response.status == 'ok') {
        if (response.data == null)
            response.data = [];
        switch (response[PARAM_ACCION_NAME]) {

            case 'obtenerConfiguracionesInicialesPeriodoPrueba':
                onResponseObtenerConfiguracionesInicialesPeriodoPrueba(response.data);
                loaderClose();
                break;
            case 'guardarEvaluacionPeriodoPrueba':
                onResponseGuardarEvaluacionPeriodoPrueba(response.data);
                loaderClose();
                break;
            case 'obtenerParticipantesEnPeriodoPruebaXPeriodo':
                onResponseObtenerParticipantesEnPeriodoPruebaXPeriodo(response.data);
                loaderClose();
                break;
            case 'obtenerNoRegistradosXPeriodo':
                onResponseObtenerNoRegistradosXPeriodo(response.data);
                loaderClose();
                break;
            case 'activarUsuario':
                onResponseActivarUsuario(response.data);
//                loaderClose('#modalNuevoParticipante');
                break;
            case 'eliminarUsuario':
                onResponseEliminarUsuario(response.data);
                loaderClose();
                break;

        }
    }
}

function obtenerConfiguracionesInicialesPeriodoPrueba() {
    loaderShow();
    ax.setAccion('obtenerConfiguracionesInicialesPeriodoPrueba');
    ax.addParamTmp('tipoEvaluacion', tipoEvaluacion);
    ax.consumir();
}
function guardarEvaluacionPeriodoPrueba() {
    loaderShow();
    ax.setAccion('guardarEvaluacionPeriodoPrueba');
    ax.addParamTmp('tipoEvaluacion', tipoEvaluacion);
    ax.consumir();
}
function onResponseGuardarEvaluacionPeriodoPrueba(data) {
    var revision = '';
    var autoEvaluacion = '';
    var visualizar = '';
    var periodo;
    $.each(data.periodo, (i, item) => {
        if (item.estado == 1) {
            periodo = item.periodo_id;
        }
    });
    select2.cargarSeleccione('cboPeriodo', data.periodo, 'periodo_id', ['periodo'], 'Seleccione periodo');
    select2.asignarValor('cboPeriodo', -1);
    select2.cargarSeleccione('cboCategoriaInsertar', data.categoria, 'id', ['descripcion'], 'Seleccione categoria');

    select2.asignarValor('cboPeriodo', periodo);
    obtenerParticipantesEnPeriodoPruebaXPeriodo();

}

function onResponseObtenerConfiguracionesInicialesPeriodoPrueba(data) {
    var revision = '';
    var autoEvaluacion = '';
    var visualizar = '';
    var periodo;
    $.each(data, (i, item) => {
        if (item.estado == 1) {
            periodo = item.periodo_id;
        }
    });
    select2.cargarSeleccione('cboPeriodo', data, 'periodo_id', ['periodo'], 'Seleccione periodo');
    select2.asignarValor('cboPeriodo', -1);
    select2.asignarValor('cboPeriodo', periodo);
    obtenerParticipantesEnPeriodoPruebaXPeriodo();
}
function obtenerConfiguracionesIniciales() {
    loaderShow();
    ax.setAccion('obtenerConfiguracionesIniciales');
    ax.addParamTmp('tipoEvaluacion', tipoEvaluacion);
    ax.consumir();
}
function onResponseObtenerConfiguracionesIniciales(data) {
    var revision = '';
    var autoEvaluacion = '';
    var visualizar = '';
    var periodo;
    $.each(data.periodo, (i, item) => {
        if (item.estado == 1) {
            periodo = item.periodo_id;
        }
    });
//    if (!isEmpty(data.evaluacion)) {
//        $('#tablaEvaluaciones').dataTable({
//            "data": data.evaluacion,
//            "order": [0, "asc"],
//            "columns": [
//                {"data": "codigo", "width": "80px", "sClass": "text-center"},
//                {"data": "usuario", "width": "80px", "sClass": "text-center"},
////                {"data": "categoria", "width": "80px", "sClass": "text-center"},
//                {"data": "periodo", "width": "120px", "sClass": "text-center"},
//                {"data": "estado_evaluacion", "width": "120px", "sClass": "text-center"},
//                {"data": "id", "width": "120px", "sClass": "text-center"}
//            ],
//            "columnDefs": [
//                {
//                    "render": (data, type, row) => {
//                        autoEvaluacion = '<a onclick="autoEvaluacion(' + data + ')" title="Rendir autoevaluación"><i style="color:green;" class="ion-play"></i></a>';
//                        revision = '<a onclick="revision(' + data + ')" title="Revisar"><i style="color:green;" class="ion-checkmark-round"></i></a>';
//                        visualizar = '<a onclick="visualizar(' + data + ')" title="Visualizar"><i style="color:#4abed8;" class="ion-search"></i></a>';
//                        switch (row.jefe_gerente) {
//                            case '1':
//                                autoEvaluacion = '';
//                        }
//                        switch (row.perfil_id) {
//                            case '12':
////                                autoEvaluacion = '';
//                                break;
//                            case '13':
////                                autoEvaluacion = '';
//                                break;
//                            case '14':
//                                revision = '';
//                                break;
//                        }
//                        switch (row.estado_evaluacion_id) {
//                            case '1':
//                                return autoEvaluacion + ' ' + visualizar;
//                                break;
//                            case '2':
//                                return revision + ' ' + visualizar;
//                                break;
//                            case '3':
//                                return visualizar;
//                        }
//                    },
//                    "targets": 4
//                }],
//            "destroy": true
//        });
//    } else {
//        var table = $('#tablaEvaluaciones').DataTable();
//        table.clear().draw();
//    }
    select2.cargarSeleccione('cboCategoria', data.categoria, 'id', ['descripcion'], 'Seleccione categoría');
    select2.asignarValor('cboCategoria', -1);
    select2.cargarSeleccione('cboPeriodo', data.periodo, 'periodo_id', ['periodo'], 'Seleccione periodo');
    select2.asignarValor('cboPeriodo', -1);
    select2.cargarSeleccione('cboCategoriaInsertar', data.categoria, 'id', ['descripcion'], 'Seleccione categoria');

    select2.asignarValor('cboPeriodo', periodo);
    obtenerParticipantesEnPeriodoPruebaXPeriodo();
}


function obtenerParticipantesEnPeriodoPruebaXPeriodo() {
    loaderShow();
    var periodo = select2.obtenerValor('cboPeriodo');
    ax.setAccion('obtenerParticipantesEnPeriodoPruebaXPeriodo');
    ax.addParamTmp('periodoId', periodo);
    ax.consumir();
}
function onResponseObtenerParticipantesEnPeriodoPruebaXPeriodo(data) {
    loaderShow();
//    console.log(data);
    var eliminar = '';
    if (!isEmpty(data)) {
        $('#tablaPRP').dataTable({
            "data": data,
            "order": [0, "asc"],
            "columns": [
                {"data": "usuario", "width": "80px", "sClass": "text-center"},
                {"data": "estado", "width": "80px", "sClass": "text-center"},
                {"data": "id", "width": "80px", "sClass": "text-center"}
            ],
            "columnDefs": [
                {
                    "render": (data, type, row) => {
                        switch (data) {
                            case '1':
                                return 'Activo';
                                break;
                            case '2':
                                return 'Inactivo';
                                break;
                        }
                    },
                    "targets": 1
                },
                {
                    "render": (data, type, row) => {
                        eliminar = '<a onclick="eliminarUsuario(' + data + '    )" class="accionEliminar" title="Quitar"><i class="ion-ios7-minus"></i></a>';
                        return eliminar;
                    },
                    "targets": 2
                }],
            "destroy": true
        });
    } else {
        var table = $('#tablaPRP').DataTable();
        table.clear().draw();
    }
}
function nuevoParticipantePeriodPrueba(id) {
    $('#modalNuevoParticipantePeriodoPrueba').modal('show');
    obtenerNoRegistradosXPeriodo();
}
function obtenerNoRegistradosXPeriodo() {
    var periodo = select2.obtenerValor('cboPeriodo');
    loaderShow('#modalNuevoParticipantePeriodoPrueba');
    ax.setAccion('obtenerNoRegistradosXPeriodo');
    ax.addParamTmp('periodoId', periodo);
    ax.consumir();
}
function onResponseObtenerNoRegistradosXPeriodo(data) {
    var activar = '';
    if (!isEmpty(data)) {
        $('#tablaNoRegistrados').dataTable({
            "data": data,
            "order": [0, "asc"],
            "columns": [
                {"data": "usuario", "width": "80px", "sClass": "text-left"},
            ],
            "columnDefs": [
                {
                    "render": (data, type, row) => {
                        activar = ' <a onclick="activarUsuario(' + row.id + ')" title="Activar"><i style="color:green;" class="ion-plus-circled"></i></a>   ' + row.usuario;
                        return activar;
                    },
                    "targets": 0
                }],
            "destroy": true
        });
    } else {
        var table = $('#tablaNoRegistrados').DataTable();
        table.clear().draw();
    }
}
function activarUsuario(id) {
    var periodo = select2.obtenerValor('cboPeriodo');
    loaderShow('#modalNuevoParticipante');
    ax.setAccion('activarUsuario');
    ax.addParamTmp('usuarioId', id);
    ax.addParamTmp('periodoId', periodo);
    ax.consumir();
}
function onResponseActivarUsuario(data) {
    if (data[0]['vout_exito'] * 1 == 1) {
        obtenerNoRegistradosXPeriodo();
        obtenerParticipantesXPeriodo();
    } else {
        mostrarError('Ocurrió un error');
    }
}

function eliminarUsuario(id) {
    loaderShow();
    var periodo = select2.obtenerValor('cboPeriodo');
    ax.setAccion('eliminarUsuario');
    ax.addParamTmp('usuarioId', id);
    ax.addParamTmp('periodoId', periodo);
    ax.consumir();
}
function onResponseEliminarUsuario(data) {
    if (data[0]['vout_exito'] * 1 == 1) {
        obtenerParticipantesXPeriodo();
    } else {
        mostrarError('Ocurrió un error');
    }
}