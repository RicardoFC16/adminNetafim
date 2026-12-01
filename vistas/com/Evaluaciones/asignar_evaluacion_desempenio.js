/* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
var main = null;
var combos;
var listaPreguntaEliminada = [];
var listaPeriodoEliminado = [];
var tipoEvaluacion = 1;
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
                loaderClose();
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
            case 'guardarComentario':
                onResponseGuardarComentario(response.data);
                loaderClose();
                break;
            case 'verEvaluacionDesempenioGeneral':
                onResponseVerEvaluacionDesempenioGeneral(response.data);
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

var dataConfiguracionInicial;
function onResponseObtenerConfiguracionesIniciales(data) {
    dataConfiguracionInicial = data;

    var revision = '';
    var autoEvaluacion = '';
    var visualizar = '';
    var periodo;
    if (data.periodo) {
        $.each(data.periodo, (i, item) => {
            if (item.estado == 1) {
                periodo = item.periodo_id;
            }
        });
        select2.cargarSeleccione('cboCategoria', data.categoria, 'id', ['descripcion'], 'Seleccione nivel');
        select2.asignarValor('cboCategoria', -1);
        select2.cargarSeleccione('cboPeriodo', data.periodo, 'periodo_id', ['periodo'], 'Seleccione periodo');
        select2.asignarValor('cboPeriodo', -1);
        select2.cargarSeleccione('cboCategoriaInsertar', data.categoria, 'id', ['descripcion'], 'Seleccione categoria');

        select2.asignarValor('cboPeriodo', periodo);
        obtenerEvaluacionesXPeriodo();
    }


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
        loaderShow('#modalEvaluacion');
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

var dataListaEvaluacion;
var autoEvaluacionId = 0;
function onResponseObtenerEvaluacionesXPeriodo(data) {
    dataListaEvaluacion = data;
    autoEvaluacionId = 0;

    var autoEvaluacion = '';
    var revision = '';
    var visualizar = '';
    if (!isEmpty(data)) {
        //SI TODAS LAS EVALUACIONES FUERON EVALUADAS POR EL USUARIO CAMBIA A FINALIZADO TODAS
        var evaluacionFinalizadoGeneral = 1;
        var comentario = '';
        var textoComentario = '';

        $.each(data, function (i, item) {
            if (item.evaluado_por_usuario == 0) {
                evaluacionFinalizadoGeneral = 0;
            }
        });

        /* "width": "80px", */
        $('#tablaEvaluaciones').dataTable({
            "data": data,
            /* "scrollX": true, */
            "autoWidth": true,
            "order": [2, "asc"],
            "columns": [
                /* {"data": "codigo", "width": "60px",  "sClass": "text-center"},  */
                { "data": "usuario", "width": "200px", "sClass": "text-center" },
                { "data": "cargo", "sClass": "text-center" },
                { "data": "categoria_nueva", "sClass": "text-center" },
                { "data": "periodo", "sClass": "text-center" },
                // {"data": "fortaleza",  "sClass": "text-center"},//comentario
                { "data": "estado_evaluacion", "sClass": "text-center" },
                { "data": "id", "sClass": "text-center" }
            ],
            "columnDefs": [
                {
                    "render": function (data, type, row) {
                        if (type === 'sort') {
                            return data;
                        } else {
                            var tipoEvaluacionDescripcion = '';

                            // Su líder directo lo evalúa como jefe aunque tengan la misma jerarquía (es_lider)
                            if (data * 1 < dataConfiguracionInicial.usuario[0].categoria_nueva || row.es_lider == 1) {
                                tipoEvaluacionDescripcion = 'A Subordinado';
                            } else if (data * 1 == dataConfiguracionInicial.usuario[0].categoria_nueva) {
                                tipoEvaluacionDescripcion = 'Autoevaluación';
                                autoEvaluacionId = row.id;
                            }
                            // if (data * 1 > dataConfiguracionInicial.usuario[0].categoria_nueva) {
                            //     tipoEvaluacionDescripcion='A Jefe';
                            // }
                            if (data * 1 == 4) {
                                tipoEvaluacionDescripcion = 'A Operarios';
                            }

                            return tipoEvaluacionDescripcion;
                        }
                    },
                    "targets": 2
                },
                // {
                //     "render": (data, type, row) => {
                //         textoComentario='';

                //         if (row.categoria_nueva * 1 < dataConfiguracionInicial.usuario[0].categoria_nueva) {
                //             textoComentario=(isEmpty(row.fortaleza)?'Agregar':'Actualizar');
                //             comentario = '<a class="accionComentar" onClick="prepareComentar(' + row.id + ',' + (isEmpty(data)?0:1) + ',1)">'+textoComentario+'</a>';
                //         }
                //         if (row.categoria_nueva * 1 == dataConfiguracionInicial.usuario[0].categoria_nueva) {
                //             if(isEmpty(row.fortaleza)){
                //                 comentario='Sin comentario';
                //             }else{
                //                 textoComentario='Visualizar';
                //                 comentario = '<a class="accionComentar" onClick="prepareComentar(' + row.id + ',' + (isEmpty(data)?0:1) + ',0)">'+textoComentario+'</a>';
                //             }
                //         }

                //         if (row.categoria_nueva * 1 > dataConfiguracionInicial.usuario[0].categoria_nueva) {
                //             comentario='';
                //         }

                //         return comentario;
                //     },
                //     "targets": 4
                // },
                {
                    "render": function (data, type, row) {
                        //return (row.evaluacion_finalizada==1?'Finalizado':(row.evaluado_por_usuario==1?'Evaluado':data));

                        return (evaluacionFinalizadoGeneral == 1 ? 'Finalizado' : (row.evaluado_por_usuario == 1 ? 'Evaluado' : data));
                    },
                    "targets": 4
                },
                {
                    "render": (data, type, row) => {

                        autoEvaluacion = '<a onclick="confirmarAutoEvaluacion(' + data + ')" title="Rendir evaluación"><i style="color:green;" class="ion-play"></i></a>';
                        revision = '<a onclick="revision(' + data + ')" title="Revisar"><i style="color:green;" class="ion-checkmark-round"></i></a>';
                        // revision = '';//NO SE USARÀ
                        visualizar = '<a onclick="visualzarEvaluacion(' + data + ')" title="Visualizar"><i style="color:#4abed8;" class="ion-search"></i></a>';
                        /* switch (row.jefe_gerente) {
                            case '1':
                                autoEvaluacion = '';
                                break;
                            case '0':
                                revision = '';
                                break;
                        } */


                        if (row.evaluacion_finalizada == 1 || row.evaluado_por_usuario == 1) {
                            autoEvaluacion = '';
                        }

                        switch (row.perfil_id) {
                            case 12:
                                //                                autoEvaluacion = '';
                                break;
                            case 13:
                                //                                autoEvaluacion = '';
                                break;
                            case 14:
                                revision = '';
                                break;
                        }
                        if (row.indicador_mismo_usuario == "1") {
                            revision = '';
                        }
                        switch (row.estado_evaluacion_id) {
                            case 1:
                                return autoEvaluacion + ' ' + visualizar;
                                break;
                            // case 2:
                            //     return revision + ' ' + visualizar;
                            //     break;
                            case 12:
                                return visualizar;
                        }
                    },
                    "targets": 5
                }],
            "destroy": true
            // ,
            // "fnRowCallback": function (nRow, aData, iDisplayIndex, iDisplayIndexFull) {
            //     if (aData.categoria_nueva * 1 < dataConfiguracionInicial.usuario[0].categoria_nueva) {
            //         $('td', nRow).css('background-color', '#dfdfff');
            //     }
            //     if (aData.categoria_nueva * 1 == dataConfiguracionInicial.usuario[0].categoria_nueva) {
            //         $('td', nRow).css('background-color', '#e2ffe2');//c8e6c9
            //     }
            //     // if (aData.categoria_nueva * 1 > dataConfiguracionInicial.usuario[0].categoria_nueva) {
            //     //     $('td', nRow).css('background-color', '#ffe5e5');
            //     // }
            //      if (aData.categoria_nueva * 1 == 4) {
            //         $('td', nRow).css('background-color', '#ffe5e5');
            //     }
            // }
        });
    } else {
        var table = $('#tablaEvaluaciones').DataTable();
        table.clear().draw();
    }
}

function prepareComentar(id, datos, edita) {
    $('#footerComentario').html('');

    var footer = '';
    footer += '<button id="btnGuardarComentario" onclick="guardarComentario(' + id + ')" type="button" class="btn btn-info"><i class="fa fa-paper-plane"></i> Enviar</button>';
    footer += '<button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cerrar</button>';
    $('#footerComentario').html(footer);
    $('#modalComentario').modal('show');

    if (datos == 1) {
        var itemLista = obtenerItemDeArrayXId(dataListaEvaluacion, 'id', id)

        $('#txtFortaleza').val(itemLista.fortaleza);
        $('#txtOportunidadMejora').val(itemLista.oportunidad_mejora);
    } else {
        $('#txtFortaleza').val('');
        $('#txtOportunidadMejora').val('');
    }

    if (edita == 0) {
        $('#txtFortaleza').attr("readonly", "true");
        $('#txtOportunidadMejora').attr("readonly", "true");
        $('#btnGuardarComentario').hide();
    } else {
        $('#txtFortaleza').removeAttr("readonly");
        $('#txtOportunidadMejora').removeAttr("readonly");
        $('#btnGuardarComentario').show();
    }
}

function guardarComentario(id) {
    var fortaleza = $('#txtFortaleza').val();
    var oportunidadMejora = $('#txtOportunidadMejora').val();

    var bandera = true;
    if (isEmpty(fortaleza)) {
        mostrarAdvertencia('Ingrese la fortaleza');
        bandera = false;
    }
    if (isEmpty(oportunidadMejora)) {
        mostrarAdvertencia('Ingrese la oportunidad de mejora');
        bandera = false;
    }

    if (bandera) {
        loaderShow('#modalComentario');
        ax.setAccion('guardarComentario');
        ax.addParamTmp('idEvaluacion', id);
        ax.addParamTmp('fortaleza', fortaleza);
        ax.addParamTmp('oportunidadMejora', oportunidadMejora);
        ax.consumir();
    }
}

function onResponseGuardarComentario(data) {
    $('#modalComentario').modal('hide');
    obtenerEvaluacionesXPeriodo();
}

function confirmarAutoEvaluacion(id) {
    swal({
        title: "¿Está seguro?",
        text: 'Solo podrá llenar la evaluación una sola vez. Luego de registrada le evaluación no podrá ser editada.',
        type: "warning",
        html: true,
        showCancelButton: true,
        confirmButtonColor: "#33b86c",
        confirmButtonText: "Si, evaluar!",
        cancelButtonColor: '#d33',
        cancelButtonText: "No, cancelar!",
        closeOnConfirm: true,
        closeOnCancel: true
    }, function (isConfirm) {
        if (isConfirm) {
            autoEvaluacion(id)
        }
    });
}


function autoEvaluacion(id) {
    loaderShow();
    estadoEvaluacion = 2;
    estadoEditar = 1;
    ax.setAccion('obtenerConfiguracionesAutoevaluacion');
    ax.addParamTmp('id', id);
    ax.consumir();
}

var dataConfiguracionModal;
var pintaNivel0;

function onResponseObtenerConfiguracionesAutoevaluacion(data) {
    dataConfiguracionModal = data;

    $('#tbodyEvaluacion').html('');
    $('#theadEvaluacion').html('');
    evaluacionAsignada = data.preguntas[0]['evaluacion_asignada_id'];
    var valor4 = '';
    var valor5 = '';
    var valor6 = '';
    var valor7 = '';
    var valor8 = '';

    pintaNivel0 = data.pintaNivel0;
    if (pintaNivel0 == 1) {
        $('#modalEvaluacionTitulo').html('Evaluación de ' + data.cabecera[0]['descripcion'] + '   -    Operario: ' + data.cabecera[0]['nombres']);

        $('#theadEvaluacion').html('<tr>' +
            '<th style="text-align:center;vertical-align: middle;">Objetivos</th>' +
            '<th style="text-align:center;vertical-align: middle;">Bajo lo esperado</th>' +
            '<th style="text-align:center;vertical-align: middle;">Promedio a la esperado</th>' +
            '<th style="text-align:center;vertical-align: middle;">Esperado</th>' +
            '<th style="text-align:center;vertical-align: middle;">Bueno</th>' +
            '<th style="text-align:center;vertical-align: middle;">Sobresaliente</th>' +
            '</tr>');
        $.each(data.preguntas, (i, item) => {
            valor4 = (item.valor == 0) ? 'checked="checked"' : '';
            valor5 = (item.valor == 1) ? 'checked="checked"' : '';
            valor6 = (item.valor == 2) ? 'checked="checked"' : '';
            valor7 = (item.valor == 3) ? 'checked="checked"' : '';
            valor8 = (item.valor == 4) ? 'checked="checked"' : '';
            $('#tbodyEvaluacion').append('<tr class="marcadoF"> ' +
                '<td style="text-align:left;">' + item.descripcion + '</td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label><input class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="0" ' + valor4 + '></label> </td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label><input class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="1" ' + valor5 + '></label> </td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label><input class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="2" ' + valor6 + '></label> </td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label><input class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="3" ' + valor7 + '></label> </td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label><input class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="4" ' + valor8 + '></label> </td>' +
                '</tr>'
            );
        });
    } else {
        $('#modalEvaluacionTitulo').html('Evaluación de ' + data.cabecera[0]['descripcion'] + '   -     Usuario : ' + data.cabecera[0]['nombres']);

        $('#theadEvaluacion').html('<tr>' +
            '<th style="text-align:center;vertical-align: middle;">Pregunta</th>' +
            '<th style="text-align:center;vertical-align: middle;">Básico</th>' +
            '<th style="text-align:center;vertical-align: middle;">En desarrollo</th>' +
            '<th style="text-align:center;vertical-align: middle;">Desarrollado</th>' +
            '<th style="text-align:center;vertical-align: middle;">Experto</th>' +
            '</tr>');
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
    }




    $('#modalEvaluacion').modal('show');
    /* $('#evaluacionFooter').html('<button type="button" class="btn btn-info" onclick="guardarPreguntas()" data-toggle="reload"><i class="ion-navigate"></i> Enviar</button>' +
            '<button type="button" class="btn btn-warning" onclick="guardarPreguntasEditar()" data-toggle="reload"><i class="fa fa-save"></i> Guardar</button>' +
            '<button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cancelar</button>') */
    $('#evaluacionFooter').html('<button type="button" class="btn btn-info" onclick="confirmarGuardarPreguntasEditar()" data-toggle="reload"><i class="fa fa-save"></i> Guardar</button>' +
        '<button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cancelar</button>')

}
function guardarPreguntas() {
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

function confirmarGuardarPreguntasEditar() {
    swal({
        title: "¿Está seguro?",
        text: 'Confirme el registro, ya que no se podrá modificar.',
        type: "warning",
        html: true,
        showCancelButton: true,
        confirmButtonColor: "#33b86c",
        confirmButtonText: "Si, guardar!",
        cancelButtonColor: '#d33',
        cancelButtonText: "No, cancelar!",
        closeOnConfirm: true,
        closeOnCancel: true
    }, function (isConfirm) {
        if (isConfirm) {
            guardarPreguntasEditar();
        }
    });
}

function guardarPreguntasEditar() {
    var listaPregunta = [];
    var preguntas = $('.valor').map((i, item) => {
        return item;
    }).get();

    if (pintaNivel0 == 1) {
        var cantidadPreguntas = preguntas.length / 5;
    } else {
        var cantidadPreguntas = preguntas.length / 4;
    }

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
    ax.addParamTmp('estadoEvaluacion', estadoEditar);
    ax.addParamTmp('categoriaIdUsuario', dataConfiguracionInicial.usuario[0].categoria_nueva);
    ax.addParamTmp('categoriaIdEvaluacion', dataConfiguracionModal.cabecera[0].categoria_nueva);
    ax.addParamTmp('tipoEvaluacion', 1);

    ax.consumir();
}
function onResponseGuardarPreguntas(data) {
    evaluacionAsignada = null;
    if (data[0]['vout_exito'] * 1 == 1) {
        $('#modalEvaluacion').modal('hide');
        mostrarOk('Evaluación guardada correctamente');

        obtenerEvaluacionesXPeriodo();
    }

}

function revision(id) {
    loaderShow();
    estadoEvaluacion = 3;
    estadoEditar = 2;
    ax.setAccion('obtenerConfiguracionesAutoevaluacion');
    ax.addParamTmp('id', id);
    ax.consumir();
}
function visualzarEvaluacion(id) {
    loaderShow();
    ax.setAccion('obtenerConfiguracionesVisualizar');
    ax.addParamTmp('id', id);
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
    var pintaNivel0 = data.pintaNivel0;

    if (pintaNivel0 == 1) {
        $('#modalEvaluacionTitulo').html('Evaluación de ' + data.cabecera[0]['descripcion'] + '   -    Operario: ' + data.cabecera[0]['nombres']);

        $('#theadEvaluacion').html('<tr>' +
            '<th style="text-align:center;vertical-align: middle;">Objetivos</th>' +
            '<th style="text-align:center;vertical-align: middle;">Bajo lo esperado</th>' +
            '<th style="text-align:center;vertical-align: middle;">Promedio a la esperado</th>' +
            '<th style="text-align:center;vertical-align: middle;">Esperado</th>' +
            '<th style="text-align:center;vertical-align: middle;">Bueno</th>' +
            '<th style="text-align:center;vertical-align: middle;">Sobresaliente</th>' +
            '</tr>');
        $.each(data.preguntas, (i, item) => {
            valor4 = (item.valor == 0) ? 'checked="checked"' : '';
            valor5 = (item.valor == 1) ? 'checked="checked"' : '';
            valor6 = (item.valor == 2) ? 'checked="checked"' : '';
            valor7 = (item.valor == 3) ? 'checked="checked"' : '';
            valor8 = (item.valor == 4) ? 'checked="checked"' : '';
            $('#tbodyEvaluacion').append('<tr class="marcadoF"> ' +
                '<td style="text-align:left;">' + item.descripcion + '</td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label><input disabled class="valor"  id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="0" ' + valor4 + '></label> </td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label><input disabled class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="1" ' + valor5 + '></label> </td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label><input disabled class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="2" ' + valor6 + '></label> </td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label><input disabled class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="3" ' + valor7 + '></label> </td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label><input disabled class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="4" ' + valor8 + '></label> </td>' +
                '</tr>'
            );
        });
    } else {

        $('#theadEvaluacion').html('<tr>' +
            '<th style="text-align:center;vertical-align: middle;">Pregunta</th>' +
            '<th style="text-align:center;vertical-align: middle;">Básico</th>' +
            '<th style="text-align:center;vertical-align: middle;">En desarrollo</th>' +
            '<th style="text-align:center;vertical-align: middle;">Desarrollado</th>' +
            '<th style="text-align:center;vertical-align: middle;">Experto</th>' +
            '</tr>');

        $('#modalEvaluacionTitulo').html('Evaluación de ' + data.cabecera[0]['descripcion'] + '   -     Usuario: ' + data.cabecera[0]['nombres']);
        $.each(data.preguntas, (i, item) => {
            valor4 = (item.valor == 0) ? 'checked="checked"' : '';
            valor5 = (item.valor == 1) ? 'checked="checked"' : '';
            valor6 = (item.valor == 2) ? 'checked="checked"' : '';
            valor7 = (item.valor == 3) ? 'checked="checked"' : '';
            valor8 = (item.valor == 4) ? 'checked="checked"' : '';
            $('#tbodyEvaluacion').append('<tr class="marcadoF"> ' +
                '<td style="text-align:left;">' + item.descripcion + '</td>' +
                // // '<td style="text-align:center;vertical-align: middle;"> <label><input disabled class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="0" ' + valor4 + '></label> </td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label><input disabled class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="1" ' + valor5 + '></label> </td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label><input disabled class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="2" ' + valor6 + '></label> </td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label><input disabled class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="3" ' + valor7 + '></label> </td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label><input disabled class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="4" ' + valor8 + '></label> </td>' +
                '</tr>'
            );
        });
    }
    $('#modalEvaluacion').modal('show');
    $('#evaluacionFooter').html('<button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cerrar</button>');
}

function verEvaluacionDesempenioGeneral() {
    if (autoEvaluacionId != 0) {
        loaderShow();
        ax.setAccion('verEvaluacionDesempenioGeneral');
        ax.addParamTmp('autoEvaluacionId', autoEvaluacionId);
        ax.consumir();
    } else {
        mostrarAdvertencia('Sin datos, falta evaluación');
    }
}

function onResponseVerEvaluacionDesempenioGeneral(data) {
    if (isEmpty(data.preguntas)) {
        mostrarAdvertencia('Sin datos, falta la evaluación del jefe');
    } else {
        $('#modalEvaluacionDesempenioGeneral').modal('show');

        var itemLista = obtenerItemDeArrayXId(dataListaEvaluacion, 'id', autoEvaluacionId)

        $('#pFortalezaEv').html((isEmpty(itemLista.fortaleza) ? '' : itemLista.fortaleza));
        $('#pOportunidadMejoraEv').html((isEmpty(itemLista.oportunidad_mejora) ? '' : itemLista.oportunidad_mejora));

        $('#modalTituloEvaluacionDesempenioGeneral').html('Evaluación de desempeño<br>' + itemLista.usuario);

        //Resultado final
        var totalValorPreguntas = data.preguntas.length * 4;
        var totalValorEvaluado = 0;
        $.each(data.preguntas, function (i, item) {
            totalValorEvaluado += item.valor * 1;
        });

        var porcentaje = (totalValorEvaluado / totalValorPreguntas) * 100;
        var descripcionResultado = '';

        if (porcentaje < 33) {
            descripcionResultado = 'C - DESEMPEÑO BAJO';
        } else if (porcentaje < 67) {
            descripcionResultado = 'B - DESEMPEÑO MEDIO';
        } else {
            descripcionResultado = 'A - BUEN DESEMPEÑO';
        }

        $('#pResultadoFinal').html(descripcionResultado);
    }
}