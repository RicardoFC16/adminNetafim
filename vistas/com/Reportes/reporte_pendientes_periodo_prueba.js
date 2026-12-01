
$(document).ready(function () {
    select2.iniciar();
    loaderShow("#reporteInmediatoContenedor");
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
            case 'obtenerReporteXPeriodoEvaluacionPeriodoPrueba':
                onResponseObtenerReporteXPeriodoEvaluacionPeriodoPrueba(response.data);
                loaderClose();
                break;
            case 'obtenerConfiguracionesVisualizar':
                onResponseObtenerConfiguracionesVisualizar(response.data);
                loaderClose();
                break;
            case 'reporteObtenerNineBox':
                onResponseReporteObtenerNineBox(response.data);
                loaderClose();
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
    //console.log(data);
    var periodoActivo;
    $.each(data.periodo, (i, item) => {
        if (item.estado * 1 == 1) {
            periodoActivo = item.periodo_id;
        }
    })
    select2.cargarSeleccione('cboPeriodo', data.periodo, 'periodo_id', ['periodo'], 'Seleccione categoría');
    select2.asignarValor('cboPeriodo', periodoActivo);
    obtenerReporteXPeriodoEvaluacionPeriodoPrueba();
}

function obtenerReporteXPeriodoEvaluacionPeriodoPrueba() {
    loaderShow();
    var periodo = select2.obtenerValor('cboPeriodo');
    ax.setAccion('obtenerReporteXPeriodoEvaluacionPeriodoPrueba');
    ax.addParamTmp('periodoId', periodo);
    ax.consumir();
}


function onResponseObtenerReporteXPeriodoEvaluacionPeriodoPrueba(data) {
   // console.log(data);
    var visualizar = '';
    var reportePDF = '';
    if (!isEmpty(data)) {
        $('#tablaEvaluaciones').dataTable({
//        "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">',
            "data": data,
            "order": [0, "asc"],
            "columns": [
                {"data": "usuario", "width": "80px", "sClass": "text-center"},
                {"data": "evaluacion_periodo_prueba_id", "width": "80px", "sClass": "text-center"}
            ],
            "columnDefs": [
                {
                    "render": (data, type, row) => {
                        if (isEmpty(row.evaluacion_potencial_id) || isEmpty(row.evaluacion_desempenio_id)) {
                            return '<i style="color:#E9D832;" class="fa fa-warning "></i> Evaluación pendiente';
                        } else {
                            visualizar = '<form target="_blank" action="vistas/com/reporte/reporteInmediatoPDF.php" method="post">' +
                                    ' <a onclick="visualizar(' + formatearNumeroPorCantidadDecimales(row.suma_valor_desempenio , 2) + ',' + formatearNumeroPorCantidadDecimales((row.suma_valor_potencial * 100 / (row.cantidad_preguntas_potencial * 4))*0.2, 2) + ')\n\
                        " class="accionVisualizar" title="Visualizar"><i class="fa fa fa-search"></i></a>';
                            reportePDF = '<a onclick="parentNode.submit();"\n\" class="accionEliminar" title="Reporte PDF"><i class="fa fa-file-pdf-o"></i></a>' +
                                    '<input type="hidden" name="anio" value="' + row.periodo + '"/>' +
                                    '<input type="hidden" name="cod_ad" value="' + row.cod_ad + '"/>' +
                            '<input type="hidden" name="usuario_id" value="' + (row.usuario_id || '') + '"/>' +
                            '<input type="hidden" name="periodo_id" value="' + (typeof rrPeriodoActual !== 'undefined' && rrPeriodoActual ? rrPeriodoActual.periodo_id : '') + '"/>' +
                                    '<input type="hidden" name="evaluacion_valor" value="' + formatearNumeroPorCantidadDecimales(row.suma_valor_desempenio * 100 / (row.cantidad_preguntas_desempenio * 4), 2) + '"/>' +
                                    '<input type="hidden" name="prp_valor" value="' + formatearNumeroPorCantidadDecimales((row.suma_valor_potencial * 100 / (row.cantidad_preguntas_potencial * 4))*0.2, 2) + '"/>';
                            '</form>';
                            return visualizar + ' ' + reportePDF;
                        }
                    },
                    "targets": 2
                },
               
                {
                    "render": (data, type, row) => {
                        return '<a class="accionEditar" onclick="visualzarEvaluacion(' + data + ')">' + formatearNumeroPorCantidadDecimales(row.suma_valor_periodo_prueba * 100 / (row.cantidad_preguntas_periodo_prueba * 4), 2) + '</a>';
                    },
                    "targets": 1
                }],
            "destroy": true
        });
    } else {
        var table = $('#tablaEvaluaciones').DataTable();
        table.clear().draw();
    }
}
function visualzarEvaluacion(id) {
    loaderShow();
    ax.setAccion('obtenerConfiguracionesVisualizar');
    ax.addParamTmp('id', id);
    ax.consumir();
}
function onResponseObtenerConfiguracionesVisualizar(data) {
    if (isEmpty(data)) {
        mostrarAdvertencia('Falta confirmar esta evaluación')
    } else {
        $('#tbodyEvaluacion').html('');        
        var valor4 = '';
        var valor5 = '';
        var valor6 = '';
        var valor7 = '';
        var valor8 = '';
        $('#modalEvaluacionTitulo').html('Evaluación de '+data.cabecera[0]['descripcion'] + '   -     Usuario: ' + data.cabecera[0]['nombres']);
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
        $('#evaluacionFooter').html('');
    }
}
function visualizar(evaluacionDesempenio, evaluacionPotencial) {
    if (isEmpty(evaluacionDesempenio) || isEmpty(evaluacionPotencial)) {
        mostrarAdvertencia("Primero debe completar la evaluación de desempeño y potencial");
        return;
    }
   // console.log(evaluacionDesempenio, ',', evaluacionPotencial);
    ax.setAccion("reporteObtenerNineBox");
    ax.addParamTmp("evaluacionDesempenio", evaluacionDesempenio);
    ax.addParamTmp("evaluacionPotencial", evaluacionPotencial);
    ax.consumir();
}
function onResponseReporteObtenerNineBox(data) {
    tituloModal("Nine Box: " + data.valor);
    $(".btn-cuadrante").addClass("disabled");
    $(".btn-cuadrante").removeClass("cuadrante-seleccionado");
    $("#cuadrante" + data.valor).removeClass("disabled");
    $("#cuadrante" + data.valor).addClass("cuadrante-seleccionado");
    $("#tituloNineBox").html(data.titulo);
    $("#descNineBox").html(data.descripcion);
    cargarModal();
}
function cargarModal()
{
    $('#modal').modal('show');
}
function tituloModal(titulo)
{
    $('.modal-title').empty();
    $('.modal-title').append(titulo);
}
