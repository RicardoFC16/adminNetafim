/*
 * Evaluación de funciones (Ev. Desempeño > Ev. Funciones).
 * El líder directo califica las funciones del puesto de cada participante del período con la escala configurable
 * (Funciones por puesto > Escala). El resultado alimenta el eje de desempeño según la composición del período.
 * Con la evaluación finalizada, Talento Humano la calibra por función (pestaña Calibración del visor); el resultado
 * vigente pasa a ser el calibrado y la calificación del líder se conserva (pestaña Jefe).
 * La evaluación se dibuja con el visor compartido con los reportes (visor_funcion.js).
 *
 * Secciones:
 *   1. Estado y arranque
 *   2. Respuestas del servidor
 *   3. Indicadores, período y aviso
 *   4. Listado y filtros
 *   5. Evaluación: mostrar
 *   6. Evaluación: guardar, finalizar y reabrir
 *   7. Calibración de Talento Humano
 */

/* 1. Estado y arranque ------------------------------------------------------------------- */
var panel = null;
var colaboradores = [];
var tablaEvaluaciones = null;
var detalle = null;

$(document).ready(function () {
    ax.setSuccess("successEvaluacionFuncion");
    mxTooltips('.mx-page');
    mxTooltips('#modalEvaluacion');
    mxSelect('#cboPeriodo', {placeholder: 'Período'});

    $('#cboPeriodo').on('change', function () {
        if (panel && !isEmpty($(this).val()) && String($(this).val()) !== String(panel.periodoId)) {
            cargarPanel($(this).val());
        }
    });
    $('#txtBuscar').on('input', mxRetrasar(aplicarFiltros, 200));
    $('#cboFiltroEstado, #cboFiltroCalibracion').on('change', aplicarFiltros);

    cargarPanel(null);
});

/* 2. Respuestas del servidor ---------------------------------------------------------------- */
function successEvaluacionFuncion(response) {
    if (response.status !== 'ok') {
        loaderClose();
        $.each(['#btnGuardar', '#btnFinalizar', '#btnReabrir', '#btnCalibrar', '#btnQuitarCalibracion', '#btnExportar', '#btnExportarAuditoria'], function (i, boton) {
            mxBotonCargando(boton, false);
        });
        return;
    }
    switch (response[PARAM_ACCION_NAME]) {
        case 'obtenerPanel':
            cargarDatosPanel(response.data);
            loaderClose();
            break;
        case 'iniciarEvaluacion':
        case 'obtenerDetalle':
            loaderClose();
            mostrarEvaluacion(response.data);
            break;
        case 'guardarEvaluacion':
            mxBotonCargando('#btnGuardar', false);
            mxBotonCargando('#btnFinalizar', false);
            if (response.data.evaluacion.estado === 'FINALIZADA') {
                $('#modalEvaluacion').modal('hide');
                mxToast('Evaluación finalizada.');
            } else {
                mxToast('Avance guardado.');
                mostrarEvaluacion(response.data);
            }
            cargarPanel(panel.periodoId);
            break;
        case 'reabrirEvaluacion':
            mxBotonCargando('#btnReabrir', false);
            mxToast('Evaluación reabierta.');
            mostrarEvaluacion(response.data);
            cargarPanel(panel.periodoId);
            break;
        case 'calibrarEvaluacion':
            mxBotonCargando('#btnCalibrar', false);
            mxToast('Calibración guardada.');
            mostrarEvaluacion(response.data);
            cargarPanel(panel.periodoId);
            break;
        case 'quitarCalibracion':
            mxBotonCargando('#btnQuitarCalibracion', false);
            mxToast('Se quitó la calibración.');
            mostrarEvaluacion(response.data);
            cargarPanel(panel.periodoId);
            break;
        case 'exportarAuditoria':
            mxBotonCargando('#btnExportarAuditoria', false);
            descargarArchivoBase64(response.data.nombre, response.data.base64);
            break;
        case 'exportarExcel':
            mxBotonCargando('#btnExportar', false);
            descargarArchivoBase64(response.data.nombre, response.data.base64);
            break;
    }
}

function cargarPanel(periodoId) {
    loaderShow();
    ax.setAccion("obtenerPanel");
    ax.addParamTmp("periodoId", periodoId);
    ax.consumir();
}

/* 3. Indicadores, período y aviso ------------------------------------------------------------- */
function cargarDatosPanel(data) {
    panel = data;
    colaboradores = data.colaboradores || [];
    $.each(colaboradores, function (i, c) {
        c.busqueda = mxNormalizar([c.nombres, c.documento_numero, c.puesto, c.area, c.sub_area, c.lider].join(' '));
    });

    mxSelectOpciones('#cboPeriodo', $.map(data.periodos, function (p) {
        return {value: String(p.id), text: 'Período ' + nombrePeriodo(p) + ' · ' + p.estado_periodo + (parseFloat(p.peso_funciones) > 0 ? '' : ' (sin funciones)')};
    }), data.periodoId ? String(data.periodoId) : '');
    $('#lblSubtitulo').text(data.calibracion && data.calibracion.puede
        ? 'Califica las funciones del puesto de cada participante del período y calibra las evaluaciones finalizadas por el líder.'
        : data.administracion
            ? 'Califica las funciones del puesto de cada participante del período.'
            : 'Califica las funciones del puesto de los colaboradores a tu cargo.');
    $('#lblComposicion').html(data.composicion
        ? '<i class="fa fa-pie-chart"></i> Desempeño del período: <b>' + escaparHtml(data.composicion) + '</b>' : '');

    dibujarIndicadores(data.resumen);
    dibujarAviso();
    aplicarFiltros();
}

function dibujarIndicadores(r) {
    $('#indFinalizadas').text(mxNumero(r.FINALIZADA));
    $('#indFinalizadasPct').text(mxPorcentaje(r.FINALIZADA, r.total) + '%');
    $('#indTotal').text(mxNumero(r.total));
    $('#indEnProceso').text(mxNumero(r.EN_PROCESO));
    $('#indPendientes').text(mxNumero(r.SIN_INICIAR + r.PENDIENTE));
    $('#indSinFunciones').text(mxNumero(r.sinFunciones));
    $('#indCalibradas').text(mxNumero(r.calibradas));
    $('#indCalibradasPct').text(mxPorcentaje(r.calibradas, r.FINALIZADA) + '%');
    $('#indPorCalibrar').text(mxNumero(r.porCalibrar));
    $('#indPromedio').html(r.promedio === null ? '-' : numeroCorto(r.promedio) + '%');
    var nivel = r.promedio === null ? '' : efEtiquetaNivel(r.promedio, panel.escala, true);
    $('#indPromedioNivel').html(nivel ? nivel + ' de las finalizadas' : 'de las evaluaciones finalizadas');
}

function periodoActual() {
    return $.grep(panel.periodos, function (p) {
        return String(p.id) === String(panel.periodoId);
    })[0] || {};
}

/** Explica por qué no se puede evaluar en el período elegido. */
function dibujarAviso() {
    var p = periodoActual();
    var aviso = '';
    if (!panel.periodoId) {
        aviso = 'No hay períodos configurados.';
    } else if (parseFloat(p.peso_funciones) <= 0) {
        aviso = 'Este período no evalúa funciones (peso 0%). Para incluirlas, ajuste la composición del desempeño en Configuración por período.';
    } else if (p.estado != 1) {
        aviso = 'El período no está abierto: puede consultar las evaluaciones, pero no calificar.';
    } else if (colaboradores.length === 0) {
        aviso = 'El período no tiene participantes a su cargo. Los participantes se registran en Ev. Desempeño &gt; Reg. Participantes.';
    }
    $('#avisoPeriodo').html(aviso ? '<div class="mx-aviso ambar"><i class="fa fa-exclamation-triangle"></i><div>' + aviso + '</div></div>' : '');
}

function puedeEvaluar() {
    var p = periodoActual();
    return p.estado == 1 && parseFloat(p.peso_funciones) > 0;
}

/** Talento Humano calibra las evaluaciones finalizadas mientras el período esté abierto. */
function puedeCalibrar(row) {
    return !!(panel.calibracion && panel.calibracion.puede) && row.estado_evaluacion === 'FINALIZADA' && puedeEvaluar();
}

/* 4. Listado y filtros -------------------------------------------------------------------------- */
function aplicarFiltros() {
    var texto = mxNormalizar($.trim($('#txtBuscar').val()));
    var estado = $('#cboFiltroEstado').val();
    var calibracion = $('#cboFiltroCalibracion').val();
    dibujarTabla($.grep(colaboradores, function (c) {
        return (texto === '' || c.busqueda.indexOf(texto) !== -1) && (estado === '' || c.estado_evaluacion === estado) &&
            (calibracion === '' || estadoCalibracion(c) === calibracion);
    }));
}

/** CALIBRADA, POR_CALIBRAR (finalizada sin calibrar) o vacío. */
function estadoCalibracion(c) {
    if (c.calibracion_estado === 'CALIBRADA') {
        return 'CALIBRADA';
    }
    return c.estado_evaluacion === 'FINALIZADA' ? 'POR_CALIBRAR' : '';
}

function dibujarTabla(datos) {
    if (tablaEvaluaciones) {
        tablaEvaluaciones.clear().rows.add(datos).draw();
        return;
    }
    tablaEvaluaciones = mxTabla('#tablaEvaluaciones', {
        "data": datos,
        "ordering": false,
        "language": $.extend({}, MX_IDIOMA_TABLA, {"sInfo": "Mostrando _START_ a _END_ de _TOTAL_ participantes", "sEmptyTable": "No hay participantes a su cargo"}),
        "columns": [
            {"data": "nombres", "render": function (data, type, row) {
                return '<div class="mx-celda-principal">' + escaparHtml(data) + '</div><small class="mx-texto-tenue">' + escaparHtml(row.documento_numero) + '</small>';
            }},
            {"data": "puesto", "render": function (data, type, row) {
                return escaparHtml(data || '-') + '<br><small class="mx-texto-tenue">' + escaparHtml(row.area || '') + '</small>';
            }},
            {"data": "lider", "render": function (data) {
                return data ? escaparHtml(data) : '<span class="mx-texto-tenue">Sin líder</span>';
            }},
            {"data": "calificadas", "render": renderAvance},
            {"data": "porcentaje", "render": renderCumplimiento},
            {"data": "estado_evaluacion", "render": function (data, type, row) {
                return chipEstado(data) + (data === 'FINALIZADA' ? '<br>' + efChipCalibracion(data, row.calibracion_estado) : '');
            }},
            {"data": "usuario_id", "render": renderAccion}
        ]
    });
}

function renderAvance(data, type, row) {
    if (!row.evaluacion_id) {
        return parseInt(row.funciones_puesto, 10) > 0
            ? '<span class="mx-texto-tenue">' + row.funciones_puesto + ' funciones</span>'
            : '<span class="mx-texto-rojo" data-tip="Registre las funciones del puesto en Configuración &gt; Funciones por puesto">Puesto sin funciones</span>';
    }
    var total = parseInt(row.funciones, 10) || 0;
    var calificadas = parseInt(row.calificadas, 10) || 0;
    return '<div class="ef-avance"><div class="mx-progreso"><span style="width: ' + mxPorcentaje(calificadas, total) + '%;"></span></div>' +
        '<small>' + calificadas + ' de ' + total + ' funciones</small></div>';
}

/** Cumplimiento vigente con su nivel alcanzado; si se calibró, el del líder en el tooltip. */
function renderCumplimiento(data, type, row) {
    if (data === null) {
        return '<span class="mx-texto-tenue">-</span>';
    }
    var lider = row.calibracion_estado === 'CALIBRADA' && row.porcentaje_jefe !== null
        ? ' data-tip="Calibrado por Talento Humano. Líder: ' + numeroCorto(row.porcentaje_jefe) + '%' +
          (parseInt(row.ajustadas, 10) > 0 ? ' (' + row.ajustadas + ' ' + (parseInt(row.ajustadas, 10) === 1 ? 'función ajustada' : 'funciones ajustadas') + ')' : ' (sin ajustes)') + '"' : '';
    return '<span class="ef-porcentaje"' + lider + '>' + numeroCorto(data) + '%</span><br>' + efEtiquetaNivel(data, panel.escala, true);
}

function renderAccion(data, type, row) {
    if (row.evaluacion_id && puedeCalibrar(row)) {
        return '<button type="button" class="mx-btn chico' + (row.calibracion_estado === 'CALIBRADA' ? ' neutro' : ' primario') + '" onclick="abrirEvaluacion(' + parseInt(row.evaluacion_id, 10) + ')">' +
            '<i class="fa fa-balance-scale"></i> ' + (row.calibracion_estado === 'CALIBRADA' ? 'Recalibrar' : 'Calibrar') + '</button>';
    }
    if (row.evaluacion_id) {
        var continuar = row.estado_evaluacion !== 'FINALIZADA' && puedeEvaluar();
        return '<button type="button" class="mx-btn chico' + (continuar ? '' : ' neutro') + '" onclick="abrirEvaluacion(' + parseInt(row.evaluacion_id, 10) + ')">' +
            '<i class="fa ' + (continuar ? 'fa-pencil' : 'fa-eye') + '"></i> ' + (continuar ? 'Continuar' : 'Ver') + '</button>';
    }
    return puedeEvaluar() && parseInt(row.funciones_puesto, 10) > 0
        ? '<button type="button" class="mx-btn chico primario" onclick="iniciarEvaluacion(' + parseInt(data, 10) + ')"><i class="fa fa-play"></i> Evaluar</button>'
        : '<span class="mx-texto-tenue">-</span>';
}

function exportarExcel() {
    mxBotonCargando('#btnExportar', true);
    ax.setAccion("exportarExcel");
    ax.addParamTmp("periodoId", panel.periodoId);
    ax.consumir();
}

/** Auditoría del período en Excel (Talento Humano: todas las evaluaciones; líder: las de su equipo). */
function exportarAuditoria() {
    mxBotonCargando('#btnExportarAuditoria', true);
    ax.setAccion("exportarAuditoria");
    ax.addParamTmp("periodoId", panel.periodoId);
    ax.consumir();
}

function iniciarEvaluacion(usuarioEvaluadoId) {
    loaderShow();
    ax.setAccion("iniciarEvaluacion");
    ax.addParamTmp("periodoId", panel.periodoId);
    ax.addParamTmp("usuarioEvaluadoId", usuarioEvaluadoId);
    ax.consumir();
}

function abrirEvaluacion(evaluacionId) {
    loaderShow();
    ax.setAccion("obtenerDetalle");
    ax.addParamTmp("evaluacionId", evaluacionId);
    ax.consumir();
}

/* 5. Evaluación: mostrar ------------------------------------------------------------------------------ */
function mostrarEvaluacion(data) {
    detalle = data;
    efVisorMostrar('#visorEvaluacion', data);

    var calibracion = data.calibracion || {};
    $('#btnGuardar, #btnFinalizar').toggle(data.editable);
    $('#btnReabrir').toggle(data.puedeReabrir);
    $('#btnCalibrar').toggle(!!calibracion.puede);
    $('#btnQuitarCalibracion').toggle(!!calibracion.puede && !!calibracion.calibrada);
    $('#modalEvaluacion').modal('show');
}

/* 6. Evaluación: guardar, finalizar y reabrir ---------------------------------------------------------------- */
function guardarEvaluacion(finalizar) {
    var calificaciones = efLeerCalificaciones('#visorEvaluacion');
    var guardar = function () {
        mxBotonCargando(finalizar ? '#btnFinalizar' : '#btnGuardar', true);
        ax.setAccion("guardarEvaluacion");
        ax.addParamTmp("evaluacionId", detalle.evaluacion.id);
        ax.addParamTmp("calificaciones", calificaciones);
        ax.addParamTmp("comentario", efLeerComentario('#visorEvaluacion'));
        ax.addParamTmp("finalizar", finalizar ? 1 : 0);
        ax.consumir();
    };
    if (!finalizar) {
        guardar();
        return;
    }
    var faltantes = $.grep(calificaciones, function (c) {
        return c.valor === '';
    }).length;
    if (faltantes > 0) {
        mostrarAdvertencia('Califique todas las funciones antes de finalizar (faltan ' + faltantes + ').');
        return;
    }
    mxConfirmar({
        titulo: '¿Finalizar la evaluación de ' + detalle.evaluacion.nombres + '?',
        texto: 'El resultado (' + efRecalcular($('#visorEvaluacion')) + ') pasará al desempeño del período y ya no podrá modificarse.',
        boton: 'Sí, finalizar'
    }).then(function (confirmado) {
        if (confirmado) {
            guardar();
        }
    });
}

function reabrirEvaluacion() {
    mxConfirmar({
        titulo: '¿Reabrir la evaluación?',
        texto: 'El líder podrá volver a calificar las funciones. El resultado quedará pendiente hasta que se finalice otra vez.',
        boton: 'Sí, reabrir'
    }).then(function (confirmado) {
        if (confirmado) {
            mxBotonCargando('#btnReabrir', true);
            ax.setAccion("reabrirEvaluacion");
            ax.addParamTmp("evaluacionId", detalle.evaluacion.id);
            ax.consumir();
        }
    });
}

/* 7. Calibración de Talento Humano -------------------------------------------------------------------------- */
function calibrarEvaluacion() {
    if (efValidarSustentos('#visorEvaluacion') > 0) {
        mostrarAdvertencia('Sustente cada función cuyo nivel cambia respecto del líder.');
        return;
    }
    var ajustadas = efContarAjustadas('#visorEvaluacion');
    mxConfirmar({
        titulo: '¿Guardar la calibración de ' + detalle.evaluacion.nombres + '?',
        texto: (ajustadas === 0 ? 'Se confirma la calificación del líder sin ajustes.' : ajustadas + (ajustadas === 1 ? ' función ajustada.' : ' funciones ajustadas.')) +
            ' El resultado del período pasará a ser ' + efRecalcular($('#visorEvaluacion')) + '. La calificación del líder se conserva.',
        boton: 'Sí, guardar'
    }).then(function (confirmado) {
        if (confirmado) {
            mxBotonCargando('#btnCalibrar', true);
            ax.setAccion("calibrarEvaluacion");
            ax.addParamTmp("evaluacionId", detalle.evaluacion.id);
            ax.addParamTmp("calibraciones", efLeerCalibraciones('#visorEvaluacion'));
            ax.addParamTmp("comentario", efLeerComentarioCalibracion('#visorEvaluacion'));
            ax.consumir();
        }
    });
}

function quitarCalibracion() {
    mxConfirmar({
        titulo: '¿Quitar la calibración?',
        texto: 'La evaluación vuelve a la calificación del líder (' + numeroCorto(detalle.evaluacion.porcentaje_jefe) + '%). Lo calibrado queda en la auditoría.',
        boton: 'Sí, quitar',
        peligro: true
    }).then(function (confirmado) {
        if (confirmado) {
            mxBotonCargando('#btnQuitarCalibracion', true);
            ax.setAccion("quitarCalibracion");
            ax.addParamTmp("evaluacionId", detalle.evaluacion.id);
            ax.consumir();
        }
    });
}

/* Apoyo ------------------------------------------------------------------------------------------------------ */
function chipEstado(estado) {
    return efChipEstado(estado);
}

function numeroCorto(valor) {
    return efNumeroCorto(valor);
}

function nombrePeriodo(p) {
    return p.anio + (parseInt(p.numero, 10) > 1 ? '-' + p.numero : '');
}
