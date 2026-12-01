/* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
var main = null;
var combos;
var listaPreguntaEliminada = [];
var listaPeriodoEliminado = [];
var tipoEvaluacion = 2;
var evaluacionAsignada;
var estadoEvaluacion;
var estadoEditar;
$(document).ready(function () {
    select2.iniciar();
    loaderShow("#EvaluacionesContenedor");
    ax.setSuccess("successTalent");
    obtenerConfiguracionesIniciales();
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
            case 'obtenerParticipantes':
                onResponseObtenerParticipantes(response.data);
                loaderClose();
                break;
            case 'obtenerEvaluacionesXPeriodo':
                onResponseObtenerEvaluacionesXPeriodo(response.data);
                loaderClose();
                break;
            case 'guardarEvaluacion':
                onResponseGuardarEvaluacion(response.data);
                loaderClose('modalEvaluaciones');
                break;
            case 'obtenerConfiguracionesAutoevaluacion':
                onResponseObtenerConfiguracionesAutoevaluacion(response.data);
                loaderClose();
                break;
            case 'guardarPreguntas':
                onResponseGuardarPreguntas(response.data);
                loaderClose('#modalEvaluacion');
                break;
            case 'obtenerConfiguracionesVisualizar':
                onResponseObtenerConfiguracionesVisualizar(response.data);
                loaderClose();
                break;
        }
    }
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
    obtenerEvaluacionesXPeriodo();
}

function nuevaEvaluacion() {
    select2.asignarValor('cboCategoriaInsertar', select2.obtenerValor('cboCategoria'));
    obtenerParticipantes();
    $('#modalEvaluaciones').modal('show');
}
function obtenerParticipantes() {
    var categoria = select2.obtenerValor('cboCategoriaInsertar');
    ax.setAccion('obtenerParticipantes');
    ax.addParamTmp('categoriaId', categoria);
    ax.consumir();
}
function onResponseObtenerParticipantes(data) {
    select2.cargarSeleccione('cboParticipante', data, 'id', ['cod_ad'], 'Seleccione participante');
    select2.asignarValor('cboParticipante', -1);
}
function guardar() {
    var bandera = validarData();
    var categoria = select2.obtenerValor('cboCategoriaInsertar');
    var participante = select2.obtenerValor('cboParticipante');
    if (bandera == true) {
        loaderShow('modalEvaluaciones');
        ax.setAccion('guardarEvaluacion');
        ax.addParamTmp('participanteId', participante);
        ax.addParamTmp('categoriaId', categoria);
        ax.addParamTmp('tipoEvaluacion', tipoEvaluacion);
        ax.consumir();
    }
}
function onResponseGuardarEvaluacion(data) {
    var categoria = select2.obtenerValor('cboCategoria');
    if (categoria * 1 != -1) {
        obtenerEvaluacionesXCategoria();
    } else {
        obtenerConfiguracionesIniciales();
    }
}
function validarData() {
    var bandera = true;
    var participante = select2.obtenerValor('cboParticipante');
    var categoria = select2.obtenerValor('cboCategoriaInsertar');
    if (isEmpty(participante) || participante * 1 == -1) {
        mostrarAdvertencia('Seleccione un participante correcto');
        return false;
    }
    if (isEmpty(categoria) || participante * 1 == -1) {
        mostrarAdvertencia('Seleccione una categoria correcta');
        return false;
    }
    return bandera;
}

function obtenerEvaluacionesXPeriodo() {
    var periodo = select2.obtenerValor('cboPeriodo');
    loaderShow();
    if (periodo != -1) {
        loaderShow();
        ax.setAccion('obtenerEvaluacionesXPeriodo');
        ax.addParamTmp('periodoId', periodo);
        ax.addParamTmp('tipoEvaluacion', tipoEvaluacion);
        ax.consumir();
    } else {
        obtenerConfiguracionesIniciales();
    }
}
function onResponseObtenerEvaluacionesXPeriodo(data) {
    var autoEvaluacion = '';
    var revision = '';
    var visualizar = '';
    if (!isEmpty(data)) {
        $('#tablaEvaluaciones').dataTable({
            "data": data,
            "order": [0, "asc"],
            "columns": [                
                {"data": "codigo", "width": "60px",  "sClass": "text-center"}, 
                {"data": "usuario",  "width": "200px", "sClass": "text-center"},
                {"data": "cargo",  "sClass": "text-center"},
                {"data": "categoria",  "sClass": "text-center"},
                {"data": "periodo",  "sClass": "text-center"},
                {"data": "estado_evaluacion",  "sClass": "text-center"},
                {"data": "id",  "sClass": "text-center"}
            ],
            "columnDefs": [
                {
                    "render": (data, type, row) => {
                        autoEvaluacion = '<a onclick="autoEvaluacion(' + data + ')" title="Rendir Evaluación"><i style="color:green;" class="ion-play"></i></a>';
                        revision = '<a onclick="revision(' + data + ')" title="Revisar"><i style="color:green;" class="ion-checkmark-round"></i></a>';
						visualizar = '<a onclick="visualizar(' + data + ')" title="Visualizar"><i style="color:#4abed8;" class="ion-search"></i></a>';
                        switch (row.jefe_gerente) {
                            case '1':
                                autoEvaluacion = '';
                                break;
                            case '0':
                                revision = '';
                                break;
                        }
                        switch (row.perfil_id) {
                            case '12':
//                                autoEvaluacion = '';
                                break;
                            case '13':
//                                autoEvaluacion = '';
                                break;
                            case '14':
                                autoEvaluacion = '';
                                revision = '';
                                break;
                        }
                        if (row.indicador_mismo_usuario == "1") {
                            autoEvaluacion = '';
                            revision = '';
                        }
                        switch (row.estado_evaluacion_id) {
                            case '1':
                                return autoEvaluacion + ' ' + visualizar;
                                break;
                            case '2':
                                return revision + ' ' + visualizar;
                                break;
                            case '3':
                                return visualizar;
							case '4':
                                return autoEvaluacion + ' ' + visualizar;
                        }
                    },
                    "targets": 6
                }],
            "destroy": true
        });
    } else {
        var table = $('#tablaEvaluaciones').DataTable();
        table.clear().draw();
    }
}

function autoEvaluacion(id) {
    loaderShow();
    estadoEvaluacion = 3;
    estadoEditar = 1;
    ax.setAccion('obtenerConfiguracionesAutoevaluacion');
    ax.addParamTmp('id', id);
    ax.consumir();
}
function onResponseObtenerConfiguracionesAutoevaluacion(data) {
    $('#tbodyEvaluacion').html('');
    evaluacionAsignada = data.preguntas[0]['evaluacion_asignada_id'];
    var valor4 = '';
    var valor5 = '';
    var valor6 = '';
    var valor7 = '';
    var valor8 = '';
    $('#modalEvaluacionTitulo').html('Evaluación de ' + data.cabecera[0]['descripcion'] + '   -     Usuario: ' + data.cabecera[0]['nombres']);
    $.each(data.preguntas, (i, item) => {
        valor4 = (item.valor == 0) ? 'checked="checked"' : '';
        valor5 = (item.valor == 1) ? 'checked="checked"' : '';
        valor6 = (item.valor == 2) ? 'checked="checked"' : '';
        valor7 = (item.valor == 3) ? 'checked="checked"' : '';
        valor8 = (item.valor == 4) ? 'checked="checked"' : '';
        $('#tbodyEvaluacion').append('<tr class="marcadoF"> ' +
                '<td style="text-align:left;">' + item.descripcion + '</td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label><input class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="1" ' + valor5 + '></label> </td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label><input class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="2" ' + valor6 + '></label> </td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label><input class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="3" ' + valor7 + '></label> </td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label><input class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="4" ' + valor8 + '></label> </td>' +
                '</tr>'
                );
    });
    $('#modalEvaluacion').modal('show');
    $('#evaluacionFooter').html('<button type="button" class="btn btn-info" onclick="guardarPreguntas()" data-toggle="reload"><i class="ion-navigate"></i> Enviar</button>' +
            '<button type="button" class="btn btn-warning" onclick="guardarPreguntasEditar()" data-toggle="reload"><i class="fa fa-save"></i> Guardar</button>' +
            '<button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cancelar</button>')
}
function guardarPreguntas() {
	estadoEvaluacion=3;
    var listaPregunta = [];
    var preguntas = $('.valor').map((i, item) => {
        return item;
    }).get();

    var cantidadPreguntas = preguntas.length / 5;
    $.each(preguntas, function (index, value) {
        if (value.checked) {
            var objetoDetalle = {};
            objetoDetalle.idPregunta = value.id;
            objetoDetalle.valor = value.attributes.valor.value;
            listaPregunta.push(objetoDetalle);
        }
    });
    if (listaPregunta.length < cantidadPreguntas) {
        mostrarAdvertencia('Hay ' + (cantidadPreguntas - listaPregunta.length) + ' pregunta(s) sin marcar.');
        return;
    }
    loaderShow('#modalEvaluacionLoader');
    ax.setAccion('guardarPreguntas');
    ax.addParamTmp('listaPregunta', listaPregunta);
    ax.addParamTmp('idEvaluacion', evaluacionAsignada);
    ax.addParamTmp('estadoEvaluacion', estadoEvaluacion);
    ax.consumir();
}
function guardarPreguntasEditar() {
    var listaPregunta = [];
    var preguntas = $('.valor').map((i, item) => {
        return item;
    }).get();

    $.each(preguntas, function (index, value) {
        if (value.checked) {
            var objetoDetalle = {};
            objetoDetalle.idPregunta = value.id;
            objetoDetalle.valor = value.attributes.valor.value;
            listaPregunta.push(objetoDetalle);
        }
    });
    loaderShow('#modalEvaluacionLoader');
    ax.setAccion('guardarPreguntas');
    ax.addParamTmp('listaPregunta', listaPregunta);
    ax.addParamTmp('idEvaluacion', evaluacionAsignada);
    ax.addParamTmp('estadoEvaluacion', estadoEditar);
    ax.consumir();
}
function onResponseGuardarPreguntas(data) {
    evaluacionAsignada = null;
    if (data[0]['vout_exito'] * 1 == 1) {
        $('#modalEvaluacion').modal('hide');
        mostrarOk('Evaluación guardada correctamente');
    }
    obtenerEvaluacionesXPeriodo();
}

function revision(id) {
    loaderShow();
    estadoEvaluacion = 3;
    estadoEditar = 2;
    ax.setAccion('obtenerConfiguracionesAutoevaluacion');
    ax.addParamTmp('id', id);
    ax.consumir();
}
function visualizar(id) {
    loaderShow();
    ax.setAccion('obtenerConfiguracionesVisualizar');
    ax.addParamTmp('id', id);
    ax.addParamTmp('tipoEvaluacion', tipoEvaluacion);
    ax.consumir();
}
function onResponseObtenerConfiguracionesVisualizar(data) {
    $('#tbodyEvaluacion').html('');
    evaluacionAsignada = data.preguntas[0]['evaluacion_asignada_id'];
    var valor4 = '';
    var valor5 = '';
    var valor6 = '';
    var valor7 = '';
    var valor8 = '';
    $('#modalEvaluacionTitulo').html('Evaluación de ' + data.cabecera[0]['descripcion'] + '   -     Usuario: ' + data.cabecera[0]['nombres']);
    $.each(data.preguntas, (i, item) => {
        valor4 = (item.valor == 0) ? 'checked="checked"' : '';
        valor5 = (item.valor == 1) ? 'checked="checked"' : '';
        valor6 = (item.valor == 2) ? 'checked="checked"' : '';
        valor7 = (item.valor == 3) ? 'checked="checked"' : '';
        valor8 = (item.valor == 4) ? 'checked="checked"' : '';
        $('#tbodyEvaluacion').append('<tr class="marcadoF"> ' +
                '<td style="text-align:left;">' + item.descripcion + '</td>' +
                // '<td style="text-align:center;vertical-align: middle;"> <label><input disabled class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="0" ' + valor4 + '></label> </td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label><input disabled class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="1" ' + valor5 + '></label> </td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label><input disabled class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="2" ' + valor6 + '></label> </td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label><input disabled class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="3" ' + valor7 + '></label> </td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label><input disabled class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="4" ' + valor8 + '></label> </td>' +
                '</tr>'
                );
    });
    $('#modalEvaluacion').modal('show');
    $('#evaluacionFooter').html('<button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cerrar</button>');
}