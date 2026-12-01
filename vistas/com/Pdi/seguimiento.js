/*
 * Seguimiento PDI (PDI > Seguimiento PDI): consulta del estado del plan de los colaboradores elegibles.
 * Talento Humano ve a todos; el jefe, a los colaboradores de su equipo. Es solo informativa. Alerta a quienes
 * tenían PDI en el período anterior y con el resultado actual ya no son elegibles (perdieron la clasificación).
 * El ojo de cada fila muestra los seguimientos registrados del plan con el avance de cada actividad y sus evidencias.
 */

var datos = null;
var colaboradores = [];
var tabla = null;

$(document).ready(function () {
    ax.setSuccess("successSeguimientoPdi");
    mxTooltips('.mx-page');
    mxTooltips('#modalSeguimientos');
    mxSelect('#cboPeriodo', {placeholder: 'Período'});
    $('#cboPeriodo').on('change', function () {
        if (datos && !isEmpty($(this).val()) && String($(this).val()) !== String(datos.periodoId)) {
            cargar($(this).val());
        }
    });
    $('#txtBuscar').on('input', mxRetrasar(aplicarFiltros, 200));
    pdIniciarFiltros(aplicarFiltros);
    $('#cboFiltroEstado, #chkPendientes, #chkPerdida').on('change', aplicarFiltros);
    cargar(null);
});

function successSeguimientoPdi(response) {
    loaderClose();
    mxBotonCargando('#btnExportar', false);
    if (response.status !== 'ok') {
        return;
    }
    switch (response[PARAM_ACCION_NAME]) {
        case 'obtenerSeguimiento':
            mostrar(response.data);
            break;
        case 'obtenerSeguimientosPlan':
            mostrarSeguimientosPlan(response.data);
            break;
        case 'exportarExcel':
        case 'descargarEvidencia':
            descargarArchivoBase64(response.data.nombre, response.data.base64);
            break;
    }
}

function cargar(periodoId) {
    loaderShow();
    ax.setAccion('obtenerSeguimiento');
    ax.addParamTmp('periodoId', periodoId);
    ax.consumir();
}

function mostrar(data) {
    datos = data;
    colaboradores = data.colaboradores || [];
    if (!data.periodoId) {
        $('#avisoPeriodo').html('<div class="mx-aviso ambar"><i class="fa fa-exclamation-triangle"></i><div>No hay períodos configurados.</div></div>');
        return;
    }
    mxSelectOpciones('#cboPeriodo', $.map(data.periodos, function (p) {
        return {value: String(p.id), text: pdNombrePeriodo(p)};
    }), String(data.periodoId));
    $('#lblSubtitulo').text(data.administracion
        ? 'Estado del plan de desarrollo de todos los colaboradores elegibles (solo consulta).'
        : 'Estado del plan de desarrollo de los colaboradores de tu equipo (solo consulta).');
    var c = data.configuracion;
    $('#lblDisponible').toggleClass('apagado', !c.habilitado).html(c.habilitado
        ? '<i class="fa fa-trophy"></i><div>Disponible para resultados:<b>' + escaparHtml(c.texto) + '</b></div>'
        : '<i class="fa fa-ban"></i><div>PDI no habilitado<b>en el período elegido</b></div>');
    $('#avisoPeriodo').html(c.habilitado ? '' : '<div class="mx-aviso ambar"><i class="fa fa-exclamation-triangle"></i><div>El PDI no está habilitado en este período.</div></div>');

    var r = data.resumen;
    $('#indElegibles').text(mxNumero(r.elegibles));
    $('#indSinPlan').text(mxNumero(r.SIN_PLAN));
    $('#indPorAprobar').text(mxNumero(r.BORRADOR + r.PENDIENTE_APROBACION + r.EN_REVISION_TH + r.OBSERVADO));
    $('#indBorradores').text(mxNumero(r.BORRADOR + r.OBSERVADO));
    $('#indRevision').text(mxNumero(r.EN_REVISION_TH));
    $('#indVigentes').text(mxNumero(r.VIGENTE));
    $('#indPendientes').text(mxNumero(r.seguimientoPendiente));
    $('#indCumplimiento').text(r.cumplimiento === null ? '-' : pdNumero(r.cumplimiento) + '%');
    $('#indCerrados').text(mxNumero(r.CERRADO));

    $.each(colaboradores, function (i, x) {
        x.busqueda = mxNormalizar([x.nombres, x.documento_numero, x.puesto, x.area, x.sub_area, x.lider].join(' '));
    });
    var actual = $('#cboFiltroEstado').val();
    mxSelectOpciones('#cboFiltroEstado', $.map(PD_ESTADOS, function (e, clave) {
        return {value: clave, text: e.texto};
    }), actual || '', 'Todos los estados');
    $('#avisoPerdida').html(pdAvisoPerdida(colaboradores));
    aplicarFiltros();
}

function aplicarFiltros() {
    var texto = mxNormalizar($.trim($('#txtBuscar').val()));
    var estado = $('#cboFiltroEstado').val();
    var pendientes = $('#chkPendientes').is(':checked');
    var perdida = $('#chkPerdida').is(':checked');
    var avance = pdRangoAvance();
    var filtrados = $.grep(colaboradores, function (c) {
        return (texto === '' || c.busqueda.indexOf(texto) !== -1) && (!estado || c.estado_pdi === estado) && (!pendientes || c.seguimiento_pendiente)
            && (!perdida || c.perdio_clasificacion) && pdEnRangoAvance(c.avance, avance);
    });
    if (tabla) {
        tabla.clear().rows.add(filtrados).draw();
        return;
    }
    tabla = mxTabla('#tablaSeguimiento', {
        "data": filtrados,
        "ordering": false,
        "language": $.extend({}, MX_IDIOMA_TABLA, {"sInfo": "Mostrando _START_ a _END_ de _TOTAL_ colaboradores", "sEmptyTable": "No hay colaboradores elegibles en el período"}),
        "columns": [
            {"data": "nombres", "render": function (data, type, row) {
                return '<div class="pd-celda-persona"><span class="pd-avatar">' + escaparHtml(pdIniciales(data)) + '</span><div>' +
                    '<div class="mx-celda-principal">' + escaparHtml(data) + '</div><small class="mx-texto-tenue">' + escaparHtml(row.documento_numero) + '</small></div></div>';
            }},
            {"data": "puesto", "render": function (data, type, row) {
                return escaparHtml(data || '-') + '<br><small class="mx-texto-tenue">' + escaparHtml(row.area || '') + '</small>';
            }},
            {"data": "lider", "render": function (data) {
                return data ? escaparHtml(data) : '<span class="mx-texto-tenue">Sin líder</span>';
            }},
            {"data": "resultado", "render": function (data, type, row) {
                return pdChipResultado(data, row.resultado_color) + pdChipPerdida(row);
            }},
            {"data": "estado_pdi", "render": pdChipEstado},
            {"data": "pdi_id", "render": function (data, type, row) {
                if (!data) {
                    return '<span class="mx-texto-tenue">-</span>';
                }
                var marca = function (fecha, quien) {
                    return '<small style="display: block;">' + (fecha ? '<i class="fa fa-check-circle mx-texto-verde"></i> ' : '<i class="fa fa-circle-o mx-texto-tenue"></i> ') +
                        quien + (fecha ? ' · ' + escaparHtml(fecha) : '') + '</small>';
                };
                // Flujo JEFE (PDI_FLUJO): el líder envía el plan y Talento Humano lo aprueba
                return datos.flujo === 'JEFE' ? marca(row.fecha_aprobacion_lider, 'Envío del líder') + marca(row.fecha_aprobacion_th, 'Talento Humano')
                    : marca(row.fecha_aprobacion_colaborador, 'Colaborador') + marca(row.fecha_aprobacion_lider, 'Líder');
            }},
            {"data": "avance", "render": pdProgreso},
            {"data": "ultimo_seguimiento", "render": function (data, type, row) {
                // Plan vigente: fecha límite del siguiente seguimiento (días configurados desde el último o la aprobación)
                var plazo = !row.proximo_seguimiento ? '' : (row.seguimiento_pendiente
                    ? '<span class="mx-chip rojo">Pendiente desde el ' + escaparHtml(row.proximo_seguimiento) + '</span>'
                    : '<span class="mx-chip azul">Próximo antes del ' + escaparHtml(row.proximo_seguimiento) + '</span>') + '<br>';
                return plazo + '<small class="mx-texto-tenue">Último: ' + escaparHtml(data || 'ninguno') +
                    (row.seguimientos ? ' · ' + row.seguimientos + (row.seguimientos === 1 ? ' seguimiento' : ' seguimientos') : '') + '</small>';
            }},
            {"data": "pdi_id", "render": function (data) {
                return data ? '<button type="button" class="mx-btn-icono" data-tip="Seguimientos y evidencias" aria-label="Seguimientos y evidencias" onclick="abrirSeguimientosPlan(' +
                    parseInt(data, 10) + ')"><i class="fa fa-eye"></i></button>' : '<span class="mx-texto-tenue">-</span>';
            }}
        ]
    });
}

/* Seguimientos registrados de un plan, con el avance de cada actividad y sus evidencias (pdi_comun.js) */
function abrirSeguimientosPlan(pdiId) {
    loaderShow();
    ax.setAccion('obtenerSeguimientosPlan');
    ax.addParamTmp('pdiId', pdiId);
    ax.consumir();
}

function mostrarSeguimientosPlan(data) {
    var total = data.seguimientos.length;
    $('#lblPlanSeguimientos').html('<b>' + escaparHtml(data.pdi.nombres) + '</b> · ' + pdChipEstado(data.pdi.estado) + ' · ' +
        total + (total === 1 ? ' seguimiento registrado' : ' seguimientos registrados'));
    $('#listaSeguimientos').html(pdSeguimientosHtml(data.seguimientos, data.evidenciasSueltas));
    $('#modalSeguimientos').modal('show');
}

function descargarEvidencia(id) {
    ax.setAccion('descargarEvidencia');
    ax.addParamTmp('evidenciaId', id);
    ax.consumir();
}

function exportarExcel() {
    mxBotonCargando('#btnExportar', true);
    ax.setAccion('exportarExcel');
    ax.addParamTmp('periodoId', datos.periodoId);
    ax.consumir();
}
