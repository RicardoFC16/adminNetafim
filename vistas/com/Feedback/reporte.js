/*
 * Reporte de feedback (Feedback > Reporte de feedback), para Talento Humano: avance del feedback del período por
 * empresa, área y líder, lectura confirmada, avisos por correo y resultados de las preguntas cerradas.
 * Los filtros se aplican en el servidor (FeedbackReporteNegocio): la pantalla y el Excel muestran los mismos números.
 *
 * Secciones:
 *   1. Arranque y respuestas del servidor
 *   2. Filtros
 *   3. Indicadores y distribución por estado
 *   4. Por líder y por área
 *   5. Resultados de las preguntas
 *   6. Detalle por colaborador (con su feedback completo) y exportación
 */

/** Estados del reporte (FeedbackReporteNegocio::ESTADOS_REPORTE): color del chip y de la barra. */
var FBR_ESTADOS = {
    EVALUACION_PENDIENTE: {clase: '', ayuda: 'Sin feedback y con la evaluación del período incompleta: aún no puede recibirlo.'},
    SIN_INICIAR: {clase: 'rojo', ayuda: 'Sin feedback y ya puede recibirlo: su líder aún no lo registra.'},
    BORRADOR: {clase: 'ambar', ayuda: 'Registrado por el líder y aún no enviado al colaborador.'},
    ENVIADO: {clase: 'azul', ayuda: 'Enviado al colaborador, que aún no lo abre.'},
    VISTO: {clase: 'violeta', ayuda: 'El colaborador lo abrió y aún no confirma la lectura.'},
    CONFIRMADO: {clase: 'verde', ayuda: 'El colaborador confirmó la lectura.'}
};

var datos = null;
var tablas = {};

/* 1. Arranque y respuestas del servidor ------------------------------------------------------------------- */
$(document).ready(function () {
    ax.setSuccess('successReporteFeedback');
    mxTooltips('.mx-page');
    mxSelect('#cboPeriodo', {placeholder: 'Período'});
    $.each(['#cboEmpresa', '#cboArea', '#cboLider', '#cboEstado'], function (i, combo) {
        mxSelect(combo);
    });
    $('#cboPeriodo').on('change', function () {
        if (datos && !isEmpty($(this).val()) && String($(this).val()) !== String(datos.periodoId)) {
            // Las áreas y los líderes son los de cada período: se empieza sin filtros
            quitarFiltros();
        }
    });
    $('#cboEmpresa').on('change', function () {
        // El área elegida puede no ser de la nueva empresa
        mxSelectValor('#cboArea', '');
        cargar();
    });
    $('#cboArea, #cboLider, #cboEstado').on('change', cargar);
    $('#txtBuscar').on('input', mxRetrasar(dibujarDetalle, 200));
    $('#tablaDetalle').on('click', '.fbr-ver', function () {
        verFeedback($(this).data('id'));
    });
    mxIniciarPestanas('#pestanasReporte', function () {
        $.each(tablas, function (i, tabla) {
            tabla.columns.adjust();
        });
    });
    cargar();
});

function successReporteFeedback(response) {
    loaderClose();
    mxBotonCargando('#btnExportar', false);
    if (response.status !== 'ok') {
        return;
    }
    switch (response[PARAM_ACCION_NAME]) {
        case 'obtenerReporte':
            mostrar(response.data);
            break;
        case 'exportarExcel':
            descargarArchivoBase64(response.data.nombre, response.data.base64);
            break;
        case 'verFeedback':
            mostrarFeedback(response.data);
            break;
    }
}

function cargar() {
    loaderShow();
    ax.setAccion('obtenerReporte');
    ax.addParamTmp('periodoId', datos ? $('#cboPeriodo').val() : null);
    ax.addParamTmp('filtros', filtrosElegidos());
    ax.consumir();
}

function mostrar(data) {
    datos = data;
    if (!data.periodoId) {
        $('#avisoPeriodo').html('<div class="mx-aviso ambar"><i class="fa fa-exclamation-triangle"></i><div>No hay períodos con feedback.</div></div>');
        return;
    }
    mxSelectOpciones('#cboPeriodo', $.map(data.periodos, function (p) {
        return {value: String(p.id), text: fbNombrePeriodo(p)};
    }), String(data.periodoId));
    $('#avisoPeriodo').html(data.habilitado ? '' : '<div class="mx-aviso ambar"><i class="fa fa-exclamation-triangle"></i>' +
        '<div>El feedback no está habilitado en el período ' + escaparHtml(data.periodo) + ' (Configuración por período &gt; Reglas).</div></div>');
    mostrarFiltros(data);
    mostrarIndicadores(data.resumen);
    dibujarGrupos('#tablaLideres', 'lideres', data.porLider, 'liderId', 'colaboradores a cargo');
    dibujarGrupos('#tablaAreas', 'areas', data.porArea, 'areaId', 'colaboradores');
    dibujarPreguntas(data.preguntas);
    $.each(data.colaboradores, function (i, c) {
        c.busqueda = mxNormalizar([c.nombres, c.documento_numero, c.puesto, c.area, c.sub_area, c.lider, c.empresa].join(' '));
    });
    dibujarDetalle();
}

/* 2. Filtros -------------------------------------------------------------------------------------------- */
function filtrosElegidos() {
    return {empresaId: $('#cboEmpresa').val() || '', areaId: $('#cboArea').val() || '', liderId: $('#cboLider').val() || '',
        estado: $('#cboEstado').val() || ''};
}

/** Combos con las opciones del período (sin filtrar) y los filtros que aplicó el servidor. */
function mostrarFiltros(data) {
    var f = data.filtros;
    var valor = function (id) {
        return id === null ? '' : String(id);
    };
    mxSelectOpciones('#cboEmpresa', $.map(data.opciones.empresas, function (e) {
        return {value: String(e.id), text: e.nombre};
    }), valor(f.empresaId), 'Todas las empresas');
    mxSelectOpciones('#cboArea', $.map($.grep(data.opciones.areas, function (a) {
        return f.empresaId === null || a.empresaId === f.empresaId;
    }), function (a) {
        return {value: String(a.id), text: a.nombre};
    }), valor(f.areaId), 'Todas las áreas');
    mxSelectOpciones('#cboLider', $.map(data.opciones.lideres, function (l) {
        return {value: String(l.id), text: l.nombre};
    }), valor(f.liderId), 'Todos los líderes');
    mxSelectOpciones('#cboEstado', $.map(data.estados, function (texto, clave) {
        return {value: clave, text: texto};
    }), f.estado || '', 'Todos los estados');
    $('#btnQuitarFiltros').toggle(f.empresaId !== null || f.areaId !== null || f.liderId !== null || f.estado !== null);
}

function quitarFiltros() {
    $.each(['#cboEmpresa', '#cboArea', '#cboLider', '#cboEstado'], function (i, combo) {
        mxSelectValor(combo, '');
    });
    cargar();
}

/** Botón de las tablas por líder y por área: filtra todo el reporte por esa fila. */
function filtrarPor(campo, id) {
    mxSelectValor(campo === 'liderId' ? '#cboLider' : '#cboArea', String(id));
    cargar();
}

/* 3. Indicadores y distribución por estado ---------------------------------------------------------------- */
function mostrarIndicadores(r) {
    $('#indEntregados').text(mxNumero(r.entregados));
    $('#indPctEntregados').text(r.pctEntregados + '%');
    $('#indTotal').text(mxNumero(r.total));
    $('#indConfirmados').text(mxNumero(r.confirmados));
    $('#indPctConfirmados').text(r.pctConfirmados + '%');
    $('#indSinConfirmar').text(mxNumero(r.sinConfirmar));
    $('#indPendientes').text(mxNumero(r.pendientesJefe));
    $('#indPctPendientes').text(r.pctPendientes + '%');
    $('#indSinIniciar').text(mxNumero(r.conteo.SIN_INICIAR));
    $('#indBorradores').text(mxNumero(r.conteo.BORRADOR));
    $('#indEvaluacionPendiente').text(mxNumero(r.conteo.EVALUACION_PENDIENTE));
    $('#indDias').text(r.diasConfirmacion === null ? '-' : String(r.diasConfirmacion).replace('.', ',') + (r.diasConfirmacion === 1 ? ' día' : ' días'));
    $('#indAvisos').text(mxNumero(r.avisos));
    $('#indComentarios').text(mxNumero(r.conComentario));
    $('#distribucionEstados').html(r.total === 0 ? '<div class="mx-vacio"><i class="fa fa-info-circle"></i>No hay colaboradores con los filtros elegidos.</div>'
        : fbrBarra(r.conteo, r.total, true) + '<div class="fbr-leyenda">' + $.map(datos.estados, function (texto, clave) {
            return '<span class="fbr-leyenda-item" data-tip="' + escaparHtml(FBR_ESTADOS[clave].ayuda) + '"><i class="fbr-punto ' + FBR_ESTADOS[clave].clase + '"></i>' +
                escaparHtml(texto) + ' <b>' + mxNumero(r.conteo[clave]) + '</b> <small>' + mxPorcentaje(r.conteo[clave], r.total) + '%</small></span>';
        }).join('') + '</div>');
}

/** Barra apilada con la cantidad de colaboradores en cada estado del reporte. */
function fbrBarra(conteo, total, grande) {
    return '<div class="fbr-barra' + (grande ? ' grande' : '') + '">' + $.map(FBR_ESTADOS, function (e, clave) {
        var cantidad = conteo[clave] || 0;
        return cantidad === 0 ? '' : '<span class="fbr-segmento ' + e.clase + '" style="width: ' + (cantidad * 100 / total) + '%;" data-tip="' +
            escaparHtml(datos.estados[clave] + ': ' + cantidad + ' (' + mxPorcentaje(cantidad, total) + '%)') + '"></span>';
    }).join('') + '</div>';
}

/* 4. Por líder y por área ------------------------------------------------------------------------------- */
function dibujarGrupos(selector, clave, grupos, filtro, textoTotal) {
    if (tablas[clave]) {
        tablas[clave].clear().rows.add(grupos).draw();
        return;
    }
    tablas[clave] = mxTabla(selector, {
        "data": grupos,
        "ordering": false,
        "language": $.extend({}, MX_IDIOMA_TABLA, {"sInfo": "Mostrando _START_ a _END_ de _TOTAL_", "sEmptyTable": "No hay colaboradores con los filtros elegidos"}),
        "columns": [
            {"data": "nombre", "render": function (data, type, row) {
                return '<div class="mx-celda-principal">' + escaparHtml(data) + '</div>' +
                    (row.detalle ? '<small class="mx-texto-tenue">' + escaparHtml(row.detalle) + '</small>' : '');
            }},
            {"data": "total", "render": function (data) {
                return '<b>' + mxNumero(data) + '</b> <small class="mx-texto-tenue">' + textoTotal + '</small>';
            }},
            {"data": "pendientesJefe", "render": function (data, type, row) {
                return (data > 0 ? '<span class="mx-chip ambar" data-tip="Sin iniciar: ' + row.conteo.SIN_INICIAR + ' · En borrador: ' + row.conteo.BORRADOR + '">' + mxNumero(data) + '</span>'
                    : '<span class="mx-texto-tenue">0</span>') +
                    (row.conteo.EVALUACION_PENDIENTE > 0 ? '<br><small class="mx-texto-tenue">' + row.conteo.EVALUACION_PENDIENTE + ' con evaluación pendiente</small>' : '');
            }},
            {"data": "entregados", "render": function (data, type, row) {
                return '<b>' + mxNumero(data) + '</b> <small class="mx-texto-tenue">' + row.pctEntregados + '%</small>';
            }},
            {"data": "confirmados", "render": function (data, type, row) {
                return '<b>' + mxNumero(data) + '</b> <small class="mx-texto-tenue">' + row.pctConfirmados + '% de entregados</small>';
            }},
            {"data": "conteo", "render": function (data, type, row) {
                return fbrBarra(data, row.total, false);
            }},
            {"data": "diasConfirmacion", "render": function (data) {
                return data === null ? '<span class="mx-texto-tenue">-</span>' : String(data).replace('.', ',') + (data === 1 ? ' día' : ' días');
            }},
            {"data": "id", "render": function (data, type, row) {
                // "Sin área" no es una opción del combo de áreas: no se filtra por ella
                return parseInt(data, 10) === 0 && filtro === 'areaId' ? '' : '<button type="button" class="mx-btn-icono" data-tip="Ver solo ' +
                    escaparHtml(row.nombre) + '" aria-label="Filtrar" onclick="filtrarPor(\'' + filtro + '\', ' + parseInt(data, 10) + ')"><i class="fa fa-filter"></i></button>';
            }}
        ]
    });
}

/* 5. Resultados de las preguntas ------------------------------------------------------------------------- */
function dibujarPreguntas(preguntas) {
    $('#listaPreguntas').html(preguntas.length === 0
        ? '<div class="mx-vacio"><i class="fa fa-info-circle"></i>No hay feedback entregados con los filtros elegidos.</div>'
        : $.map(preguntas, function (p) {
            var cuerpo = p.tipo === 'ESCALA' ? resultadoEscala(p) : (p.tipo === 'OPCIONES' ? resultadoOpciones(p)
                : '<p class="mx-texto-tenue">Respuesta de texto libre: está en el Excel (hoja Detalle).</p>');
            return '<div class="fbr-pregunta"><div class="fbr-pregunta-cabecera"><span class="fbr-numero">' + p.orden + '</span>' +
                '<div><b>' + escaparHtml(p.texto) + '</b><small class="mx-texto-tenue">' + {ESCALA: 'Escala de 1 a 5', OPCIONES: 'Opciones', ABIERTA: 'Abierta'}[p.tipo] +
                ' · respondida en ' + p.respondidas + ' de ' + p.feedbacks + ' feedback</small></div></div>' + cuerpo + '</div>';
        }).join(''));
}

function resultadoEscala(p) {
    var maximo = Math.max.apply(null, p.distribucion.concat([1]));
    return '<div class="fbr-escala"><div class="fbr-promedio"><b>' + (p.promedio === null ? '-' : String(p.promedio).replace('.', ',')) + '</b><small>promedio de 5</small>' +
        fbEstrellas(p.promedio === null ? 0 : Math.round(p.promedio), false) + '</div><div class="fbr-filas">' +
        $.map(p.distribucion, function (cantidad, i) {
            var etiqueta = i === 0 ? p.etiquetaMinima : (i === 4 ? p.etiquetaMaxima : '');
            return fbrFila((i + 1) + (etiqueta ? ' · ' + etiqueta : ''), cantidad, cantidad * 100 / maximo, mxPorcentaje(cantidad, p.respondidas));
        }).join('') + '</div></div>';
}

function resultadoOpciones(p) {
    var otras = p.otras.length === 0 ? '' : '<details class="fbr-otras"><summary>Otras (' + p.otras.length + ')</summary><ul>' + $.map(p.otras, function (texto) {
        return '<li>' + escaparHtml(texto) + '</li>';
    }).join('') + '</ul></details>';
    return '<div class="fbr-filas">' + $.map(p.opciones, function (o) {
        return fbrFila(o.texto, o.cantidad, o.porcentaje, o.porcentaje);
    }).join('') + '</div>' + otras;
}

/** Fila con barra horizontal: etiqueta, barra (ancho en %), cantidad y porcentaje sobre los que respondieron. */
function fbrFila(etiqueta, cantidad, ancho, porcentaje) {
    return '<div class="fbr-fila"><span class="fbr-fila-etiqueta">' + escaparHtml(etiqueta) + '</span>' +
        '<span class="mx-progreso"><span style="width: ' + ancho + '%;"></span></span>' +
        '<span class="fbr-fila-valor"><b>' + mxNumero(cantidad) + '</b> <small class="mx-texto-tenue">' + porcentaje + '%</small></span></div>';
}

/* 6. Detalle por colaborador y exportación -------------------------------------------------------------- */
function dibujarDetalle() {
    var texto = mxNormalizar($.trim($('#txtBuscar').val()));
    var filas = $.grep(datos ? datos.colaboradores : [], function (c) {
        return texto === '' || c.busqueda.indexOf(texto) !== -1;
    });
    if (tablas.detalle) {
        tablas.detalle.clear().rows.add(filas).draw();
        return;
    }
    tablas.detalle = mxTabla('#tablaDetalle', {
        "data": filas,
        "ordering": false,
        "language": $.extend({}, MX_IDIOMA_TABLA, {"sInfo": "Mostrando _START_ a _END_ de _TOTAL_ colaboradores", "sEmptyTable": "No hay colaboradores con los filtros elegidos"}),
        "columns": [
            {"data": "nombres", "render": function (data, type, row) {
                return '<div class="fb-celda-persona"><span class="fb-avatar chico">' + escaparHtml(fbIniciales(data)) + '</span><div>' +
                    '<div class="mx-celda-principal">' + escaparHtml(data) + '</div><small class="mx-texto-tenue">' + escaparHtml(row.documento_numero) + '</small></div></div>';
            }},
            {"data": "puesto", "render": function (data, type, row) {
                return escaparHtml(data || '-') + '<br><small class="mx-texto-tenue">' + escaparHtml([row.empresa, row.area].filter(Boolean).join(' · ')) + '</small>';
            }},
            {"data": "lider", "render": function (data, type, row) {
                return row.lider_id ? escaparHtml(data) : '<span class="mx-texto-tenue">Sin líder directo</span>';
            }},
            {"data": "estado_reporte", "render": function (data, type, row) {
                var ayuda = data === 'EVALUACION_PENDIENTE' && row.evaluacion_pendiente ? 'Falta: ' + row.evaluacion_pendiente : FBR_ESTADOS[data].ayuda;
                return '<span class="mx-chip ' + FBR_ESTADOS[data].clase + '" data-tip="' + escaparHtml(ayuda) + '">' + escaparHtml(datos.estados[data]) + '</span>';
            }},
            {"data": "fecha_reunion", "render": function (data) {
                return data ? escaparHtml(data) : '<span class="mx-texto-tenue">-</span>';
            }},
            {"data": "fecha_envio", "render": function (data) {
                return data ? escaparHtml(data) : '<span class="mx-texto-tenue">-</span>';
            }},
            {"data": "fecha_confirmacion", "render": function (data, type, row) {
                var comentario = $.trim(row.comentario_colaborador || '') === '' ? ''
                    : ' <i class="fa fa-comment-o mx-texto-tenue" data-tip="' + escaparHtml('Comentario del colaborador: ' + row.comentario_colaborador) + '"></i>';
                if (data) {
                    return escaparHtml(data) + comentario + '<br><small class="mx-texto-tenue">' + (row.dias_confirmacion === null ? ''
                        : (parseInt(row.dias_confirmacion, 10) === 1 ? '1 día' : row.dias_confirmacion + ' días') + ' después del envío') + '</small>';
                }
                return row.dias_sin_confirmar === null ? '<span class="mx-texto-tenue">-</span>'
                    : '<span class="mx-chip ambar">Sin confirmar</span><br><small class="mx-texto-tenue">hace ' +
                        (parseInt(row.dias_sin_confirmar, 10) === 1 ? '1 día' : row.dias_sin_confirmar + ' días') + (row.fecha_visto ? ' · visto' : '') + '</small>';
            }},
            {"data": "notificaciones", "render": function (data, type, row) {
                return parseInt(data, 10) > 0 ? '<span data-tip="' + escaparHtml('Último aviso: ' + (row.fecha_notificacion || '-')) + '">' + mxNumero(data) + '</span>'
                    : '<span class="mx-texto-tenue">0</span>';
            }},
            {"data": "feedback_id", "className": "fbr-celda-ver", "render": function (data) {
                return data ? '<button type="button" class="mx-btn-icono fbr-ver" data-id="' + parseInt(data, 10) + '" data-tip="Ver el feedback completo">' +
                    '<i class="fa fa-eye"></i></button>' : '';
            }}
        ]
    });
}

/** Feedback completo del colaborador: sus datos, lo que registró el líder, las respuestas y la lectura. */
function verFeedback(feedbackId) {
    loaderShow();
    ax.setAccion('verFeedback');
    ax.addParamTmp('feedbackId', feedbackId);
    ax.consumir();
}

function mostrarFeedback(data) {
    var f = data.feedback;
    var dato = function (etiqueta, valor) {
        return '<div><small class="mx-texto-tenue">' + etiqueta + '</small><div>' + valor + '</div></div>';
    };
    var lectura;
    if (f.estado === 'CONFIRMADO') {
        lectura = '<div class="mx-aviso"><i class="fa fa-check-circle"></i><div><b>Lectura confirmada el ' + escaparHtml(f.fecha_confirmacion) + '</b><br>' +
            ($.trim(f.comentario_colaborador || '') === '' ? 'No dejó comentarios.' : 'Comentario del colaborador: ' + escaparHtml(f.comentario_colaborador)) + '</div></div>';
    } else if (f.estado === 'BORRADOR') {
        lectura = '<div class="mx-aviso ambar"><i class="fa fa-pencil"></i><div>Borrador: el líder aún no lo envía al colaborador.</div></div>';
    } else {
        lectura = '<div class="mx-aviso ambar"><i class="fa fa-clock-o"></i><div>Entregado el ' + escaparHtml(f.fecha_envio || '-') + ' y aún sin confirmar' +
            (f.fecha_visto ? ' (lo abrió el ' + escaparHtml(f.fecha_visto) + ').' : ': el colaborador todavía no lo abre.') + '</div></div>';
    }
    $('#contenidoFeedback').html(
        '<div class="fb-celda-persona"><span class="fb-avatar">' + escaparHtml(fbIniciales(f.nombres)) + '</span><div>' +
        '<div class="mx-celda-principal">' + escaparHtml(f.nombres) + '</div><small class="mx-texto-tenue">' +
        escaparHtml([f.documento_numero, f.puesto, f.area].filter(Boolean).join(' · ')) + '</small></div></div>' +
        '<div class="fbr-datos-feedback mx-mt">' + dato('Líder', escaparHtml(f.lider || '-')) + dato('Resultado del 9Box', fbChipResultado(data.resultado)) +
        dato('Avisos por correo', mxNumero(f.notificaciones || 0)) + '</div>' +
        '<div class="mx-mt">' + lectura + '</div>' +
        fbDetalleColaborador(data));
    mxTooltips('#contenidoFeedback');
    $('#modalFeedback').modal('show');
}

function exportarExcel() {
    if (!datos || !datos.periodoId) {
        return;
    }
    mxBotonCargando('#btnExportar', true);
    ax.setAccion('exportarExcel');
    ax.addParamTmp('periodoId', datos.periodoId);
    ax.addParamTmp('filtros', filtrosElegidos());
    ax.consumir();
}
