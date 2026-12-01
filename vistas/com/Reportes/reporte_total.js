
$(document).ready(function () {
    select2.iniciar();
    loaderShow("#reporteInmediatoContenedor");
    ax.setSuccess("successTalent");
    obtenerConfiguracionesIniciales();
    $('#modalEvaluacion').on('show.bs.modal', function () {
        // Reiniciar la pestaña "Jefe"
        $('#li-active').addClass('active').siblings().removeClass('active');
        $('.tab-pane').removeClass('active in');
        $('#jefe').addClass('active in');
    });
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
            case 'obtenerReporteXPeriodoTotal':
                onResponseObtenerReporteXPeriodoTotal(response.data);
                loaderClose();
                break;
            case 'obtenerReporteXPeriodoRRHH':
                onResponseObtenerReporteXPeriodoTotal(response.data);
                loaderClose();
                break;
            case 'obtenerConfiguracionesVisualizar':
                onResponseObtenerConfiguracionesVisualizar(response.data);
                loaderClose();
                break;
            case 'obtenerConfiguracionesVisualizarPotencialOperarios':
                onResponseObtenerConfiguracionesVisualizarPotencialOperarios(response.data);
                loaderClose();
                break;
            case 'reporteObtenerNineBox':
                onResponseReporteObtenerNineBox(response.data);
                loaderClose();
                break;
            case 'visualizarEvaluacionObjetivoDetalles':
                onResponsevisualizarEvaluacionObjetivoDetalles(response.data);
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
    //  console.log(data);
    var periodoActivo;
    $.each(data.periodo, (i, item) => {
        if (item.estado * 1 == 1) {
            periodoActivo = item.periodo_id;
        }
    })
    rrRegistrarPeriodos(data.periodo);
    select2.cargarSeleccione('cboPeriodo', data.periodo, 'periodo_id', ['periodo'], 'Seleccione período');
    select2.asignarValor('cboPeriodo', periodoActivo);
    obtenerReporteXPeriodoTotal(data.validacion[0].es_gerente_general);
}

function obtenerReporteXPeriodoTotal(esGerenteGeneral) {
    var periodo = select2.obtenerValor('cboPeriodo');
    rrAplicarTitulos(periodo);
    /* if (esGerenteGeneral == "1") {
        ax.setAccion('obtenerReporteXPeriodoRRHH');
    } else {
        ax.setAccion('obtenerReporteXPeriodoTotal');
    } */
    ax.setAccion('obtenerReporteXPeriodoTotal');
    ax.addParamTmp('periodoId', periodo);
    ax.consumir();
}

function onResponseObtenerReporteXPeriodoTotal(data) {
    //  console.log(data);
    var visualizar = '';
    var reportePDF = '';
    var activar = '';
    if (!isEmpty(data)) {
        $('#tablaEvaluaciones').dataTable({
            //        "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">',
            "data": data,
            "order": [0, "asc"],
            "columns": [
                { "data": "cod_ad", "width": "120px", "sClass": "text-center" },
                { "data": "cargo_descripcion", "width": "120px", "sClass": "text-center" },
                { "data": "evaluacion_desempenio_id", "width": "80px", "sClass": "text-center" },
                { "data": "evaluacion_potencial_id", "width": "80px", "sClass": "text-center" },
                { "data": "evaluacion_desempenio_id", "width": "80px", "sClass": "text-center" }
            ],
            "columnDefs": [
                {
                    "render": (data, type, row) => {
                        // Resultado calculado en el servidor segun la composicion del periodo
                        if (rrSinMatriz(row)) {
                            // Operario sin evaluación de competencias en el período: no se ubica en la matriz
                            return rrTextoSinMatriz();
                        }
                        if (!row.resultado_completo) {
                            // return '<i style="color:#E9D832;" class="fa fa-warning "></i> Evaluación pendiente';
                            return '';
                        }
                        visualizar = '<form target="_blank" action="vistas/com/reporte/reporteInmediatoPDF.php" method="post">' +
                            ' <a onclick="visualizar(' + rrValor(row.valor_desempenio) + ',' + rrValor(row.valor_potencial) + ')\n\
                            " class="accionVisualizar" title="Visualizar"><i class="fa fa fa-search"></i></a>';
                        reportePDF = '<a onclick="parentNode.submit();"\n\" class="accionEliminar" title="Reporte PDF"><i class="fa fa-file-pdf-o"></i></a>' +
                            '<input type="hidden" name="anio" value="' + row.periodo + '"/>' +
                            '<input type="hidden" name="cod_ad" value="' + row.cod_ad + '"/>' +
                            '<input type="hidden" name="usuario_id" value="' + (row.usuario_id || '') + '"/>' +
                            '<input type="hidden" name="periodo_id" value="' + (typeof rrPeriodoActual !== 'undefined' && rrPeriodoActual ? rrPeriodoActual.periodo_id : '') + '"/>' +
                            '<input type="hidden" name="evaluacion_valor" value="' + formatearNumeroPorCantidadDecimales(rrValor(row.valor_desempenio), 2) + '"/>' +
                            '<input type="hidden" name="prp_valor" value="' + formatearNumeroPorCantidadDecimales(rrValor(row.valor_potencial), 2) + '"/>';
                        '</form>';
                        return visualizar + ' ' + reportePDF;

                    },
                    "targets": 4
                },
                {
                    "render": (data, type, row) => {
                        return rrCeldaDesempenio(row, data, rrDesempenio(row));
                        // return '<a class="accionEditar" onclick="visualzarEvaluacion(' + data + ')">' + formatearNumeroPorCantidadDecimales(row.suma_valor_desempenio * 100 / (row.cantidad_preguntas_desempenio * 4), 2) + '</a>';

                    },
                    "targets": 2
                },
                {
                    "render": (data, type, row) => {
                        if (row.categoria_id != 4) {
                            return '<a class="accionEditar" onclick="visualzarEvaluacion(' + row.evaluacion_asignada_id + ')">' + rrPotencial(row) + '</a>' + rrDetallePotencial(row);
                        } else {
                            return '<a class="accionEditar" onclick="visualzarEvaluacionPotencial(' + data + ')">' + rrPotencial(row) + '</a>' + rrDetallePotencial(row);

                        }
                    },
                    "targets": 3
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
        mostrarAdvertencia('Falta confirmar esta evaluación');
        return;
    }
    // Visor comun de la evaluacion de competencias (vistas/com/Evaluaciones/visor_competencias.js); al cerrarlo se
    // vuelve al detalle del reporte si corresponde
    vcMostrarEvaluacion(data, function () {
        if (typeof cerrarModal === 'function') {
            cerrarModal(typeof vistaModal === 'undefined' ? 0 : vistaModal);
        }
    });
}


function visualzarEvaluacionPotencial(id) {
    loaderShow();
    ax.setAccion('obtenerConfiguracionesVisualizarPotencialOperarios');
    ax.addParamTmp('id', id);
    ax.consumir();
}


function onResponseObtenerConfiguracionesVisualizarPotencialOperarios(data) {
    if (isEmpty(data)) {
        mostrarAdvertencia('Falta confirmar esta evaluación');
        return;
    }
    // Visor comun de la evaluacion de competencias (vistas/com/Evaluaciones/visor_competencias.js); al cerrarlo se
    // vuelve al detalle del reporte si corresponde
    vcMostrarEvaluacion(data, function () {
        if (typeof cerrarModal === 'function') {
            cerrarModal(typeof vistaModal === 'undefined' ? 0 : vistaModal);
        }
    });
}





function visualizar(evaluacionDesempenio, evaluacionPotencial) {
    if (isEmpty(evaluacionDesempenio) || isEmpty(evaluacionPotencial)) {
        mostrarAdvertencia("Primero debe completar la evaluación de desempeño y potencial");
        return;
    }
    console.log(evaluacionDesempenio, ',', evaluacionPotencial);
    ax.setAccion("reporteObtenerNineBox");
    ax.addParamTmp("evaluacionDesempenio", evaluacionDesempenio);
    ax.addParamTmp("evaluacionPotencial", evaluacionPotencial);
    // Periodo consultado: el cuadrante y la matriz son los de su configuracion (sin periodo, el abierto)
    ax.addParamTmp("periodoId", rrPeriodoActual ? rrPeriodoActual.periodo_id : null);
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
function cargarModal() {
    $('#modal').modal('show');
}
function tituloModal(titulo) {
    $('.modal-title').empty();
    $('.modal-title').append(titulo);
}


function visualizarEvaluacionObjetivoDetalles(id, valor) {

    if (isEmpty(valor) || isEmpty(valor) || valor == 0) {
        mostrarAdvertencia("Primero debe completar la evaluación de desempeño ");
        return;
    }
    loaderShow();
    ax.setAccion("visualizarEvaluacionObjetivoDetalles");
    ax.addParamTmp("idEvaluacionObjetivoCabecera", id);
    ax.consumir();
}


function onResponsevisualizarEvaluacionObjetivoDetalles(data) {

    if (isEmpty(data)) {
        mostrarAdvertencia('Falta confirmar esta evaluación');
    } else {
        // Inicializar la variable para el total
        let totalPuntajeObtenido = 0;
        $('#tbodyEvaluacionObjetivo').html('');
        $('#modalEvaluacionTituloObjetivo').html('Evaluación de objetivo   -     Usuario: ' + data[0]['nombres']);
        $.each(data, (i, item) => {
            // Sumar el puntaje obtenido
            totalPuntajeObtenido += parseFloat(item.meta_puntaje_obtenido) || 0;
            $('#tbodyEvaluacionObjetivo').append('<tr class="marcadoF"> ' +
                '<td style="text-align:left;">' + item.descripcion + ' </td>' +
                '<td style="text-align:right;">' + item.peso + ' %</td>' +
                '<td style="text-align:right;">' + item.meta_lograda + ' %</td>' +
                '<td style="text-align:right;">' + item.meta_puntaje_obtenido + ' </td>'

            );
        });
        // Añadir una fila al final para mostrar el total
        $('#tbodyEvaluacionObjetivo').append('<tr class="marcadoF">' +
            '<td colspan="3" style="text-align:right; font-weight: bold;">Total:</td>' +
            '<td style="text-align:right; font-weight: bold;">' + totalPuntajeObtenido.toFixed(2) + '</td>' +
            '</tr>');
        $('#modalEvaluacionObjetivo').modal('show');
        $('#evaluacionFooterObjetivo').html('');
    }
}