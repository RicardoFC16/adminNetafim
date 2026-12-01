/* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
var main = null;
var combos;
var listaPreguntaEliminada = [];
var listaPeriodoEliminado = [];
var tipoEvaluacion = 3;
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
            case 'obtenerEvaluacionesPeriodoPrueba':
                onResponseObtenerEvaluacionesPeriodoPrueba(response.data);
                loaderClose();
                break;
            case 'guardarEvaluacion':
                onResponseGuardarEvaluacion(response.data);
                loaderClose('modalEvaluaciones');
                break;
            case 'eliminarEvaluacion':
                onResponseEliminarEvaluacion(response.data);
                loaderClose();
                break;
            case 'obtenerConfiguracionesPeriodoPrueba':
                onResponseObtenerConfiguracionesPeriodoPrueba(response.data);
                loaderClose();
                break;
            case 'guardarPreguntas':
                onResponseGuardarPreguntas(response.data);
                loaderClose('#modalEvaluacion');
                break;
            case 'obtenerConfiguracionesVisualizarPeriodoPrueba':
                onResponseObtenerConfiguracionesVisualizarPeriodoPrueba(response.data);
                loaderClose();
                break;
            case 'obtenerNoRegistradosXPeriodo':
                onResponseObtenerNoRegistradosXPeriodo(response.data);
                loaderClose();
                break;
            case 'obtenerEvaluacionesXCriterios':
                onResponseObtenerEvaluacionesXCriterios(response.data);
                loaderClose();
                break;
            case 'obtenerEstados':
                onResponseObtenerEstados(response.data);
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
function obtenerEvaluacionesXCriterios() {
    loaderShow();
    var bandera = 0;
    var usuario = select2.obtenerText('cboUsuario');
    var estado = select2.obtenerValor('cboEstado');
    var fecha_inicio = $("#date_inicio").val();
    var fecha_fin = $("#date_fin").val();

    if (!isEmpty(fecha_inicio) && isEmpty(fecha_fin)) {
        mostrarAdvertencia('Debe Ingresar la fecha final');
        bandera = 0;
        loaderClose();
        return false;

    }
    if (fecha_inicio > fecha_fin) {
        mostrarAdvertencia('La fecha es mayor a la fecha final');
        bandera = 0;
        loaderClose();
        return false;
    }
    obtenerEvaluacionesPeriodoPrueba(estado, fecha_inicio, fecha_fin, usuario);
//    ax.setAccion('obtenerEvaluacionesXCriterios');
//    ax.addParamTmp('usuario', usuario);
//    ax.addParamTmp('estado', estado);
//    ax.addParamTmp('fecha_inicio', fecha_inicio);
//    ax.addParamTmp('fecha_fin', fecha_fin);
//    ax.consumir();
}
function limpiarFiltros() {
    select2.asignarValor('cboEstado', '');
    $('#date_inicio').val("");
    select2.asignarValor('cboUsuario', '');
    $('#date_fin').val("");
    obtenerEvaluacionesPeriodoPrueba();
}
function onResponseObtenerEvaluacionesXCriterios(data) {
    var autoEvaluacion = '';
    var revision = '';
    var visualizar = '';
    var cancelado = '';
    var eliminar = '';

    if (!isEmpty(data.evaluaciones))
    {
        $('#tablaEvaluaciones').dataTable({
            "data": data.evaluaciones,
            "order": [0, "asc"],
            "columns": [
                {"data": "codigo", "width": "80px", "sClass": "text-center"},
                {"data": "usuario", "width": "80px", "sClass": "text-center"},
                {"data": "Resultado", "width": "80px", "sClass": "text-center"},
                {"data": "fecha_evaluacion", "width": "120px", "sClass": "text-center"},
                {"data": "cierre_contrato", "width": "120px", "sClass": "text-center"},
                {"data": "estado", "width": "120px", "sClass": "text-center"}
            ],
            "columnDefs": [
                {
                    "render": (data, type, row) => {
                        revision = '<a onclick="revision(' + row.id + ')" title="Revisar"><i style="color:green;" class="ion-checkmark-round"></i></a>';
                        visualizar = '<a onclick="visualizar(' + row.id + ')" title="Visualizar"><i style="color:#4abed8;" class="ion-search"></i></a>';
                        eliminar = '<a onclick="eliminarEvaluacion(' + row.id + ',\'' + row.personal_id + '\',\'' + row.usuario + '\')" class="accionEliminar" title="Cancelar"><i class="fa  fa-trash"></i></a>';
                        cancelado = '<label class="fa fa-warning ">Cancelado</label>';

                        switch (row.estado_evaluacion_id) {
                            case 0:
                                return cancelado;
                                break;
                            case 1:
                                return autoEvaluacion + ' ' + visualizar;
                                break;
                            case 4:
                                return revision + ' ' + visualizar + ' ' + eliminar;
                                break;
                            case 3:
                                return visualizar;
                        }

                    },
                    "targets": 6
                },
                {
                    "render": (data, type, row) => {
                        return '<label >' + formatearNumeroPorCantidadDecimales(row.suma_valor_periodo_prueba * 100 / (row.cantidad_preguntas_periodo_prueba * 4), 2) + '</label>';
                    },
                    "targets": 2

                }

            ],
            "destroy": true
        });
    } else
    {
        mostrarAdvertencia('No existen datos');
        var table = $('#tablaEvaluaciones').DataTable();

        table.clear().draw();
//        obtenerEvaluacionesEnPeriodoPruebaXPeriodo();
    }
}
function obtenerEstados() {
    loaderShow();
    ax.setAccion('obtenerEstados');
    ax.consumir();
}
function onResponseObtenerEstados(data) {
    if (!isEmpty(data.estados)) {
        select2.cargar('cboEstado', data.estados, 'id', 'descripcion');
    }
    if (!isEmpty(data.usuarios)) {
        select2.cargar('cboUsuario', data.usuarios, 'persona_id', 'nombres');
    }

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
    select2.cargarSeleccione('cboCategoria', data.categoria, 'id', ['descripcion'], 'Seleccione nivel');
    select2.asignarValor('cboCategoria', -1);
    select2.cargarSeleccione('cboPeriodo', data.periodo, 'periodo_id', ['periodo'], 'Seleccione periodo');
    select2.asignarValor('cboPeriodo', -1);
    select2.cargarSeleccione('cboCategoriaInsertar', data.categoria, 'id', ['descripcion'], 'Seleccione categoria');

    select2.asignarValor('cboPeriodo', periodo);
    obtenerEvaluacionesPeriodoPrueba();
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
        mostrarAdvertencia('Seleccione un nivel correcto');
        return false;
    }
    return bandera;
}

function obtenerEvaluacionesPeriodoPrueba(estadoId = null, fechaInicio = null, fechaFin = null, persona = null) {
    //var periodo = select2.obtenerValor('cboPeriodo');
    loaderShow();
    //if (periodo != -1) {
    ax.setAccion('obtenerEvaluacionesPeriodoPrueba');
    ax.addParamTmp('estadoId', estadoId);
    ax.addParamTmp('fechaInicio', fechaInicio);
    ax.addParamTmp('fechaFin', fechaFin);
    ax.addParamTmp('persona', persona);
    ax.consumir();
//    } else {
//        obtenerConfiguracionesIniciales();
//    }
}
function onResponseObtenerEvaluacionesPeriodoPrueba(data) {
    var autoEvaluacion = '';
    var revision = '';
    var visualizar = '';
    var eliminar = '';
    var cancelado = '';

    if (!isEmpty(data[0])) {
        $('#tablaEvaluaciones').dataTable({
            "data": data,
            "order": [0, "asc"],
            "columns": [
                {"data": "codigo", "width": "80px", "sClass": "text-center"},
                {"data": "usuario", "width": "80px", "sClass": "text-center"},
                {"data": "suma_valor_periodo_prueba", "width": "80px", "sClass": "text-center"},
                {"data": "fecha_evaluacion", "width": "120px", "sClass": "text-center"},
                {"data": "cierre_contrato", "width": "120px", "sClass": "text-center"},
                {"data": "estado", "width": "120px", "sClass": "text-center"},
                {"data": "id", "width": "120px", "sClass": "text-center"}
            ],
            "columnDefs": [
                {
                    "render": (data, type, row) => {
                        revision = '<a onclick="revision(' + row.id + ')" title="Evaluar"><i style="color:green;" class="ion-checkmark-round"></i></a>';
                        visualizar = '<a onclick="visualizar(' + row.id + ')" title="Visualizar"><i style="color:#4abed8;" class="ion-search"></i></a>';
                        eliminar = '<a onclick="eliminarEvaluacion(' + row.id + ',\'' + row.personal_id + '\',\'' + row.usuario + '\')" class="accionEliminar" title="Cancelar"><i class="ion-close"></i></a>';
                        cancelado = '<label class="fa fa-warning ">Cancelado</label>';

                        switch (row.estado_evaluacion_id) {
                            case 0:
                                return cancelado;
                                break;
                            case 1:
                                return autoEvaluacion + ' ' + visualizar;
                                break;
                            case 2:    
                            case 4:
                                return revision + ' ' + visualizar + ' ' + eliminar;
                                break;
                            case 3:
                                return visualizar;
                        }

                    },
                    "targets": 6
                },
                {
                    "render": (data, type, row) => {
                        return '<label >' + formatearNumeroPorCantidadDecimales(row.suma_valor_periodo_prueba * 100 / (row.cantidad_preguntas_periodo_prueba * 4), 2) + '</label>';
                    },
                    "targets": 2

                }

            ],
            "destroy": true
        });
    } else {
        var table = $('#tablaEvaluaciones').DataTable();
        table.clear().draw();
    }
    obtenerEstados();
}
function eliminarEvaluacion(id, personal_id, usuario) {

    swal({
        title: "¿Está seguro?",
        text: "Se eliminará evaluacion del usuario: " + usuario,
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#DD6B55",
        confirmButtonText: "Si, eliminar",
        cancelButtonText: "No, cancelar",
        closeOnConfirm: false,
        closeOnCancel: false
    }, function (isConfirm) {
        if (isConfirm) {
            var periodo = select2.obtenerValor('cboPeriodo');
            loaderShow();
            if (periodo != -1) {
                loaderShow();
                ax.setAccion('eliminarEvaluacion');
                ax.addParam("evaluacion_asignada", id);
                ax.addParam("personal_id", personal_id);
                ax.addParam("periodoId", periodo);

                ax.consumir();
            }
        } else {
            swal("Cancelado", "La Acción fue cancelada", "error");
        }
    });
}
function onResponseEliminarEvaluacion(data) {
    if (data[0].vout_exito * 1 == 1) {
        swal("Aceptado", "Se eliminó correctamente", "success");
        obtenerConfiguracionesIniciales();
    } else {
        swal("Cancelado", data, "error");
    }
}
function autoEvaluacion(id) {
    loaderShow();
    estadoEvaluacion = 2;
    estadoEditar = 1;
    ax.setAccion('obtenerConfiguracionesAutoEvaluacion');
    ax.addParamTmp('id', id);
    ax.consumir();
}
function onResponseObtenerConfiguracionesPeriodoPrueba(data) {
    $('#tbodyEvaluacion').html('');
    evaluacionAsignada = data.preguntas[0]['evaluacion_asignada_id'];
    var valor4 = '';
    var valor5 = '';
    var valor6 = '';
    var valor7 = '';
    var valor8 = '';
    var valor9 = '';
    var valor10 = '';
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
    $.each(data.preguntas, (i, item) => {
        valor9 = (item.cierre_contrato == 1) ? 'checked="checked"' : '';
        valor10 = (item.cierre_contrato == 0) ? 'checked="checked"' : '';
        $('#evaluacionCierreContrato').html('<tr><td><label>De acuerdo a lo evaluado ¿Considera Ud. que la persona en mención aprueba el periodo de prueba?</label></td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label>Si<input class="valor" id="cierreContrato" type="radio" name="radio_' + item.cierre_contrato + '" valor="1" ' + valor9 + ' value="cierreContrato"></label> </td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label>No<input class="valor" id="cierreContrato" type="radio" name="radio_' + item.cierre_contrato + '" valor="0" ' + valor10 + ' value="cierreContrato"></label> </td></tr>'
                );
    });
    $('#evaluacionFooter').html('<button type="button" class="btn btn-info" onclick="guardarPreguntas()" data-toggle="reload"><i class="ion-navigate"></i> Enviar</button>' +
            '<button type="button" class="btn btn-warning" onclick="guardarPreguntasEditar()" data-toggle="reload"><i class="fa fa-save"></i> Guardar</button>' +
            '<button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cancelar</button>');
}
function guardarPreguntas() {
    var listaPregunta = [];
    var preguntas = $('.valor').map((i, item) => {
        return item;
    }).get();
    
    var cantidadPreguntas = ((preguntas.length - 2) / 5);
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
    if (listaPregunta.length >= 10) {
        loaderShow('#modalEvaluacionLoader');
        ax.setAccion('guardarPreguntas');
        ax.addParamTmp('listaPregunta', listaPregunta);
        ax.addParamTmp('idEvaluacion', evaluacionAsignada);
        ax.addParamTmp('estadoEvaluacion', estadoEvaluacion);
        ax.addParamTmp('tipoEvaluacion', tipoEvaluacion);
        ax.consumir();
    } else {
        swal("Cancelado", "Debe marcar todas las preguntas", "error");
    }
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
    ax.addParamTmp('tipoEvaluacion', tipoEvaluacion);
    ax.consumir();
}
function onResponseGuardarPreguntas(data) {
    evaluacionAsignada = null;
    if (data[0]['vout_exito'] * 1 == 1) {
        $('#modalEvaluacion').modal('hide');
        mostrarOk('Evaluación guardada correctamente');
    }
    obtenerConfiguracionesIniciales();
}

function revision(id) {
    loaderShow();
    estadoEvaluacion = 3;
    estadoEditar = 4;
    ax.setAccion('obtenerConfiguracionesPeriodoPrueba');
    ax.addParamTmp('id', id);
    ax.consumir();
}
function visualizar(id) {
    loaderShow();
    ax.setAccion('obtenerConfiguracionesVisualizarPeriodoPrueba');
    ax.addParamTmp('id', id);
    ax.consumir();
}
function onResponseObtenerConfiguracionesVisualizarPeriodoPrueba(data) {
    $('#tbodyEvaluacion').html('');
    evaluacionAsignada = data.preguntas[0]['evaluacion_asignada_id'];
    var valor4 = '';
    var valor5 = '';
    var valor6 = '';
    var valor7 = '';
    var valor8 = '';
    var valor9 = '';
    var valor10 = '';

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
    $.each(data.preguntas, (i, item) => {
        valor9 = (item.cierre_contrato == 1) ? 'checked="checked"' : '';
        valor10 = (item.cierre_contrato == 0) ? 'checked="checked"' : '';
        $('#evaluacionCierreContrato').html('<tr class="marcadoF"><td  style="text-align:left;vertical-align: middle;width:62%"><label>De acuerdo a lo evaluado ¿Considera Ud. que la persona en mención aprueba el periodo de prueba?</label></td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label>Si<input class="valor" id="cierreContrato" type="radio" name="radio_' + item.cierre_contrato + '" valor="1" ' + valor9 + ' value="cierreContrato"></label> </td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label>No<input class="valor" id="cierreContrato" type="radio" name="radio_' + item.cierre_contrato + '" valor="0" ' + valor10 + ' value="cierreContrato"></label> </td></tr>'
                );
    });
    $('#evaluacionFooter').html('<button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cerrar</button>');
}
function nuevaEvaPeriodoPrueba() {
    $('#modalNuevaEvPeriodoPrueba').modal('show');
    obtenerNoRegistradosXPeriodo();
}
function obtenerNoRegistradosXPeriodo() {
    loaderShow('#modalNuevaEvPeriodoPrueba');
    ax.setAccion('obtenerNoRegistradosXPeriodo');
    ax.consumir();
}
function onResponseObtenerNoRegistradosXPeriodo(data) {
    var htmlColaboradores = '';
    if (!isEmpty(data)) {
        htmlColaboradores += ' <tr >';
        htmlColaboradores += '<td >';
        htmlColaboradores += '<label>Colaborador</label>';
        htmlColaboradores += '<select id="cboColaborador"    multiple class="form-control search "   >';
        htmlColaboradores += ' </select>';
        htmlColaboradores += '</td>';
        htmlColaboradores += ' </tr>';
        $("#tablaNoRegistrados").html(htmlColaboradores);
        select2.cargarSeleccione('cboColaborador', data.colaboradores, 'documento_numero', ['documento_numero', 'nombres']);
    } else {
        var table = $('#tablaNoRegistrados').DataTable();
        table.clear().draw();
    }
}