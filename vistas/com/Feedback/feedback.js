/*
 * Proceso de feedback (Feedback > Proceso de feedback).
 * El líder (o Administración) registra la reunión de feedback de cada colaborador (fechas de reunión y de seguimiento y
 * las preguntas configuradas para el período, como los acuerdos y las acciones de desarrollo) y la envía al colaborador, que la ve en Mi
 * feedback y confirma la lectura. Al enviarla se avisa por correo; "Enviar notificación" recuerda a quienes aún no
 * confirman. Las preguntas del período pueden ser abiertas, de escala o de opción múltiple (Configuración > Preguntas
 * de feedback). El espacio del registro (y su panel lateral) solo se muestra mientras se hace el feedback de un
 * colaborador elegido; al cancelar se oculta.
 *
 * Secciones:
 *   1. Estado y arranque
 *   2. Respuestas del servidor
 *   3. Indicadores, período, aviso y preguntas activas
 *   4. Colaboradores del período
 *   5. Selección del colaborador
 *   6. Registro: mostrar
 *   7. Panel lateral: notificaciones y vista del colaborador
 *   8. Registro: guardar, enviar, eliminar y notificar
 */

/* 1. Estado y arranque ------------------------------------------------------------------- */
var panel = null;
var colaboradores = [];
var tablaFeedback = null;
var detalle = null;

$(document).ready(function () {
    ax.setSuccess("successFeedback");
    mxTooltips('.mx-page');
    mxSelect('#cboPeriodo', {placeholder: 'Período'});
    mxSelect('#cboColaborador', {placeholder: 'Busque al colaborador...'});
    mxFecha('#txtFechaReunion');
    mxFecha('#txtFechaSeguimiento');

    fbIniciarEstrellas('#preguntasRegistro');
    fbIniciarContadores('#preguntasRegistro');
    fbIniciarOpciones('#preguntasRegistro');

    $('#cboPeriodo').on('change', function () {
        if (panel && !isEmpty($(this).val()) && String($(this).val()) !== String(panel.periodoId)) {
            cerrarRegistro();
            cargarPanel($(this).val());
        }
    });
    $('#txtBuscar').on('input', mxRetrasar(aplicarFiltros, 200));
    mxSelect('#cboFiltroEstado');
    $('#cboFiltroEstado').on('change', aplicarFiltros);

    cerrarRegistro();
    cargarPanel(null);
});

/* 2. Respuestas del servidor ---------------------------------------------------------------- */
function successFeedback(response) {
    if (response.status !== 'ok') {
        loaderClose();
        $.each(['#btnGuardarBorrador', '#btnEnviar', '#btnExportar', '#btnNotificarPendientes', '#btnNotificar'], function (i, boton) {
            mxBotonCargando(boton, false);
        });
        return;
    }
    var data = response.data;
    switch (response[PARAM_ACCION_NAME]) {
        case 'obtenerPanel':
            cargarDatosPanel(data);
            loaderClose();
            break;
        case 'iniciarFeedback':
        case 'obtenerDetalle':
            loaderClose();
            mostrarRegistro(data);
            break;
        case 'guardarFeedback':
            mxBotonCargando('#btnGuardarBorrador', false);
            mxBotonCargando('#btnEnviar', false);
            if (data.feedback.estado === 'BORRADOR') {
                mxToast('Borrador guardado.');
            } else if (data.avisado === false) {
                mostrarAdvertencia('Feedback enviado. ' + data.feedback.nombres + ' no tiene un correo válido registrado: no se le pudo avisar por correo.');
            } else {
                mxToast('Feedback enviado. Se avisó por correo al colaborador.');
            }
            mostrarRegistro(data);
            cargarPanel(panel.periodoId);
            break;
        case 'eliminarBorrador':
            mxToast(data[0].vout_mensaje);
            cerrarRegistro();
            cargarPanel(panel.periodoId);
            break;
        case 'notificarFeedback':
            mxBotonCargando('#btnNotificar', false);
            mxToast('Recordatorio enviado al colaborador.');
            mostrarRegistro(data);
            break;
        case 'notificarPendientes':
            mxBotonCargando('#btnNotificarPendientes', false);
            respuestaNotificarPendientes(data);
            break;
        case 'exportarExcel':
            mxBotonCargando('#btnExportar', false);
            descargarArchivoBase64(data.nombre, data.base64);
            break;
    }
}

function cargarPanel(periodoId) {
    loaderShow();
    ax.setAccion("obtenerPanel");
    ax.addParamTmp("periodoId", periodoId);
    ax.consumir();
}

/* 3. Indicadores, período, aviso y preguntas activas ------------------------------------------------- */
function cargarDatosPanel(data) {
    panel = data;
    colaboradores = data.colaboradores || [];
    $.each(colaboradores, function (i, c) {
        c.busqueda = mxNormalizar([c.nombres, c.documento_numero, c.puesto, c.area, c.sub_area, c.lider].join(' '));
    });

    mxSelectOpciones('#cboPeriodo', $.map(data.periodos, function (p) {
        return {value: String(p.id), text: 'Período ' + fbNombrePeriodo(p) + ' · ' + p.estado_periodo};
    }), data.periodoId ? String(data.periodoId) : '');
    $('#lblSubtitulo').text(data.administracion
        ? 'Registra la reunión de feedback y gestiona preguntas configurables por período.'
        : 'Registra la reunión de feedback de los colaboradores a tu cargo.');
    $('#btnConfigurar, #lnkConfigurar').toggle(!!data.opcionPreguntas);

    dibujarIndicadores(data.resumen, data.resumenAnterior, data.preguntas || []);
    $('#lblRequisitoFeedback').html(data.requiereEvaluacion
        ? ' Se habilita cuando la evaluación del colaborador está completa (desempeño y competencias del período)' +
          (data.resumen.evaluacionPendiente ? '; <b>' + data.resumen.evaluacionPendiente + '</b> aún con evaluación pendiente.' : '.')
        : '');
    dibujarPreguntasActivas(data.preguntas || []);
    dibujarAviso();
    aplicarFiltros();
}

/**
 * Métricas del resumen: programados (con feedback registrado), completados (enviados) y pendientes por jefe
 * (sin registrar que ya pueden recibirlo + borradores; ver FeedbackNegocio::resumir).
 */
function metricas(r) {
    var completados = r.ENVIADO + r.VISTO + r.CONFIRMADO;
    return {programados: r.total - r.SIN_REGISTRAR, completados: completados, pendientes: r.pendientesJefe};
}

function dibujarIndicadores(r, anterior, preguntas) {
    var m = metricas(r);
    // Sin feedback registrado en el período anterior (aún no se usaba el proceso) no hay con qué comparar
    var a = anterior && anterior.total > anterior.SIN_REGISTRAR ? metricas(anterior) : null;
    $('#indProgramados').text(mxNumero(m.programados));
    $('#indTotal').text(mxNumero(r.total));
    $('#indCompletados').text(mxNumero(m.completados));
    $('#indCompletadosPct').text(mxPorcentaje(m.completados, m.programados) + '%');
    $('#indConfirmados').text(mxNumero(r.CONFIRMADO));
    $('#indPendientes').text(mxNumero(m.pendientes));
    $('#indPendientesPct').text(mxPorcentaje(m.pendientes, r.habilitados) + '%');
    $('#indSinIniciar').text(mxNumero(r.sinIniciar));
    $('#indBorradores').text(mxNumero(r.BORRADOR));
    $('#tndProgramados').html(tendencia(m.programados, a && a.programados, false));
    $('#tndCompletados').html(tendencia(m.completados, a && a.completados, false));
    $('#tndPendientes').html(tendencia(m.pendientes, a && a.pendientes, true));

    var abiertas = $.grep(preguntas, function (p) {
        return p.tipo === 'ABIERTA';
    }).length;
    $('#indPreguntas').text(preguntas.length);
    $('#indAbiertas').text(abiertas);
    $('#indCerradas').text(preguntas.length - abiertas);
}

/** Variación frente al período anterior. menosEsMejor: una baja se muestra en verde (p. ej. pendientes). */
function tendencia(actual, previo, menosEsMejor) {
    if (previo === null || previo === undefined || previo === 0) {
        return '';
    }
    var variacion = Math.round((actual - previo) * 100 / previo);
    if (variacion === 0) {
        return '';
    }
    var buena = menosEsMejor ? variacion < 0 : variacion > 0;
    return '<span class="mx-tendencia' + (buena ? '' : ' ambar') + '" data-tip="Frente al período anterior">' +
        '<i class="fa fa-caret-' + (variacion > 0 ? 'up' : 'down') + '"></i> ' + Math.abs(variacion) + '%</span>';
}

function dibujarPreguntasActivas(preguntas) {
    $('#preguntasActivas').html(preguntas.length === 0
        ? '<li class="mx-texto-tenue fb-sin-numero">El período no tiene preguntas configuradas.</li>'
        : $.map(preguntas, function (p) {
            var tipo = {ABIERTA: ['azul', 'Abierta'], ESCALA: ['ambar', 'Escala'], OPCIONES: ['violeta', 'Opciones']}[p.tipo] || ['', p.tipo];
            return '<li><span class="fb-pregunta-activa" data-tip="' + escaparHtml(p.texto) + '">' + escaparHtml(p.texto) + '</span>' +
                '<span class="mx-chip ' + tipo[0] + '">' + tipo[1] + '</span></li>';
        }).join(''));
}

function periodoActual() {
    return $.grep(panel.periodos, function (p) {
        return String(p.id) === String(panel.periodoId);
    })[0] || {};
}

/** Explica por qué no se puede registrar feedback en el período elegido. */
function dibujarAviso() {
    var p = periodoActual();
    var aviso = '';
    if (!panel.periodoId) {
        aviso = 'No hay períodos configurados.';
    } else if (p.feedback_habilitado != 1) {
        aviso = 'El feedback no está habilitado en este período. Actívelo en Configuración por período &gt; Reglas del período.';
    } else if (p.estado != 1) {
        aviso = 'El período no está abierto: puede consultar los feedback registrados, pero no registrar nuevos.';
    }
    $('#avisoPeriodo').html(aviso ? '<div class="mx-aviso ambar"><i class="fa fa-exclamation-triangle"></i><div>' + aviso + '</div></div>' : '');
}

function puedeRegistrar() {
    var p = periodoActual();
    return p.feedback_habilitado == 1 && p.estado == 1;
}

/** Abre Configuración > Preguntas de feedback (solo si el usuario tiene esa opción del menú). */
function configurarPreguntas() {
    if (panel && panel.opcionPreguntas) {
        cargarContenido(panel.opcionPreguntas.id, panel.opcionPreguntas.url);
    }
}

/* 4. Colaboradores del período -------------------------------------------------------------------------- */
function aplicarFiltros() {
    var texto = mxNormalizar($.trim($('#txtBuscar').val()));
    var estado = $('#cboFiltroEstado').val();
    dibujarTabla($.grep(colaboradores, function (c) {
        return (texto === '' || c.busqueda.indexOf(texto) !== -1) &&
            (estado === '' || c.estado_feedback === estado || (estado === 'PENDIENTE_JEFE' && pendienteDelJefe(c)));
    }));
}

/** Feedback que el jefe debe hacer ya: sin registrar con la evaluación completa, o en borrador (indicador "Pendientes por jefe"). */
function pendienteDelJefe(c) {
    return (c.estado_feedback === 'SIN_REGISTRAR' && c.evaluacion_completa !== false) || c.estado_feedback === 'BORRADOR';
}

function dibujarTabla(datos) {
    if (tablaFeedback) {
        tablaFeedback.clear().rows.add(datos).draw();
        return;
    }
    tablaFeedback = mxTabla('#tablaFeedback', {
        "data": datos,
        "ordering": false,
        "language": $.extend({}, MX_IDIOMA_TABLA, {"sInfo": "Mostrando _START_ a _END_ de _TOTAL_ colaboradores", "sEmptyTable": "No hay colaboradores a su cargo"}),
        "columns": [
            {"data": "nombres", "render": function (data, type, row) {
                return '<div class="fb-celda-persona"><span class="fb-avatar chico">' + escaparHtml(fbIniciales(data)) + '</span><div>' +
                    '<div class="mx-celda-principal">' + escaparHtml(data) + '</div><small class="mx-texto-tenue">' + escaparHtml(row.documento_numero) + '</small></div></div>';
            }},
            {"data": "puesto", "render": function (data, type, row) {
                return escaparHtml(data || '-') + '<br><small class="mx-texto-tenue">' + escaparHtml(row.area || '') + '</small>';
            }},
            {"data": "lider", "render": function (data) {
                return data ? escaparHtml(data) : '<span class="mx-texto-tenue">Sin líder</span>';
            }},
            {"data": "estado_feedback", "render": fbChipEstado},
            {"data": "fecha_reunion", "render": function (data) {
                return data ? escaparHtml(data) : '<span class="mx-texto-tenue">-</span>';
            }},
            {"data": "persona_id", "render": renderAccion}
        ]
    });
}

function renderAccion(data, type, row) {
    if (row.feedback_id) {
        var borrador = row.estado_feedback === 'BORRADOR';
        return '<button type="button" class="mx-btn chico' + (borrador ? '' : ' neutro') + '" onclick="abrirFeedback(' + parseInt(row.feedback_id, 10) + ')">' +
            '<i class="fa ' + (borrador ? 'fa-pencil' : 'fa-eye') + '"></i> ' + (borrador ? 'Continuar' : 'Ver') + '</button>';
    }
    if (puedeRegistrar() && row.evaluacion_completa === false) {
        // Regla del periodo: el feedback se registra cuando la evaluacion del colaborador esta completa
        return '<span class="mx-chip ambar" data-tip="Falta completar: ' + escaparHtml(row.evaluacion_pendiente) + '"><i class="fa fa-clock-o"></i> Evaluación pendiente</span>';
    }
    return puedeRegistrar()
        ? '<button type="button" class="mx-btn chico primario" onclick="iniciarFeedback(' + parseInt(data, 10) + ')"><i class="fa fa-plus"></i> Registrar</button>'
        : '<span class="mx-texto-tenue">-</span>';
}

function exportarExcel() {
    mxBotonCargando('#btnExportar', true);
    ax.setAccion("exportarExcel");
    ax.addParamTmp("periodoId", panel.periodoId);
    ax.consumir();
}

/* 5. Selección del colaborador ----------------------------------------------------------------------- */
function abrirSeleccion() {
    if (!puedeRegistrar()) {
        mostrarAdvertencia('No se puede registrar feedback en el período seleccionado.');
        return;
    }
    mxSelectOpciones('#cboColaborador', $.map($.grep(colaboradores, pendienteDelJefe), function (c) {
        return {value: String(c.persona_id), text: c.nombres + ' · ' + (c.puesto || 'Sin puesto') + (c.estado_feedback === 'BORRADOR' ? ' (borrador)' : '')};
    }), '', '');
    $('#modalSeleccion').modal('show');
}

function confirmarSeleccion() {
    var personaId = $('#cboColaborador').val();
    if (isEmpty(personaId)) {
        mostrarAdvertencia('Seleccione al colaborador.');
        return;
    }
    $('#modalSeleccion').modal('hide');
    iniciarFeedback(personaId);
}

function iniciarFeedback(personaId) {
    loaderShow();
    ax.setAccion("iniciarFeedback");
    ax.addParamTmp("periodoId", panel.periodoId);
    ax.addParamTmp("personaId", personaId);
    ax.consumir();
}

function abrirFeedback(feedbackId) {
    loaderShow();
    ax.setAccion("obtenerDetalle");
    ax.addParamTmp("feedbackId", feedbackId);
    ax.consumir();
}

/* 6. Registro: mostrar ------------------------------------------------------------------------------ */
function mostrarRegistro(data) {
    var otro = !detalle || String(detalle.feedback.id) !== String(data.feedback.id);
    detalle = data;
    var f = data.feedback;
    var editable = f.estado === 'BORRADOR';

    $('#pasosRegistro').html(fbPasos(f, 3));
    $('#datosColaborador').html(datosColaborador(f, data.resultado));
    llenarCampos(f, editable);
    $('#seccionPreguntas').toggle(data.respuestas.length > 0);
    $('#preguntasRegistro').html(data.respuestas.length === 0
        ? '<div class="mx-vacio"><i class="fa fa-question-circle"></i>Este feedback no tiene preguntas.</div>'
        : $.map(data.respuestas, function (r, i) {
            return fbPregunta($.extend({}, r, {numero: i + 1, texto: r.texto_pregunta}), editable);
        }).join(''));
    $('#comentarioColaborador').html(f.comentario_colaborador
        ? '<div class="mx-aviso"><i class="fa fa-comment-o"></i><div><b>Comentario del colaborador</b>' + escaparHtml(f.comentario_colaborador) + '</div></div>' : '');
    $('.fb-solo-borrador').toggle(editable);

    $('#espacioRegistro').show();
    dibujarHistorial(data.historial, f.id);
    dibujarNotificaciones(f);
    dibujarVistaColaborador(f);
    if (otro) {
        document.getElementById('tarjetaRegistro').scrollIntoView({behavior: 'smooth', block: 'start'});
    }
}

/** Vuelve al estado inicial: sin colaborador elegido y sin el espacio del registro. */
function cerrarRegistro() {
    detalle = null;
    $('#espacioRegistro, #tarjetaHistorial, #lnkVistaCompleta').hide();
    $('#pasosRegistro, #datosColaborador, #preguntasRegistro, #comentarioColaborador, #estadoNotificaciones, #vistaColaborador').empty();
}

/** Cancelar en el registro: lo cierra y vuelve a la lista de colaboradores. */
function cancelarRegistro() {
    cerrarRegistro();
    document.getElementById('tablaFeedback').scrollIntoView({behavior: 'smooth', block: 'center'});
}

function datosColaborador(f, resultado) {
    var dato = function (etiqueta, valor) {
        return '<div class="fb-dato">' + etiqueta + '<b>' + valor + '</b></div>';
    };
    return '<div class="fb-persona"><div class="fb-persona-nombre"><span class="fb-avatar">' + escaparHtml(fbIniciales(f.nombres)) + '</span>' +
        '<div><b class="mx-negrita">' + escaparHtml(f.nombres) + '</b><small class="mx-texto-tenue">' + escaparHtml(f.puesto || '') + '</small></div></div>' +
        dato('Documento', escaparHtml(f.documento_numero || '-')) + dato('Puesto', escaparHtml(f.puesto || '-')) + dato('Área', escaparHtml(f.area || '-')) +
        dato('Líder directo', escaparHtml(f.lider || '-')) + dato('Período', escaparHtml(f.periodo)) +
        dato('Resultado de evaluación', fbChipResultado(resultado)) + '</div>';
}

function llenarCampos(f, editable) {
    // En un borrador sin fecha de reunión se propone la de hoy (se guarda al guardar o enviar)
    var hoy = new Date();
    var fechaHoy = ('0' + hoy.getDate()).slice(-2) + '/' + ('0' + (hoy.getMonth() + 1)).slice(-2) + '/' + hoy.getFullYear();
    var campos = {'#txtFechaReunion': f.fecha_reunion || (editable ? fechaHoy : ''), '#txtFechaSeguimiento': f.fecha_seguimiento};
    $.each(campos, function (selector, valor) {
        var campo = $(selector)[0];
        if (campo._flatpickr) {
            campo._flatpickr.setDate(valor || null, false, 'd/m/Y');
            campo._flatpickr.set('clickOpens', editable);
        } else {
            $(selector).val(valor || '').trigger('input');
        }
        $(selector).prop('readonly', !editable);
    });
}

/** Historial del colaborador en todos los períodos, con el resultado del 9Box de cada uno. */
function dibujarHistorial(historial, feedbackActual) {
    $('#tablaHistorial tbody').html(historial.length === 0
        ? '<tr><td colspan="6" class="mx-texto-tenue">Sin feedback registrados.</td></tr>'
        : $.map(historial, function (h) {
            var actual = String(h.id) === String(feedbackActual);
            var celda = function (etiqueta, contenido) {
                return '<td data-label="' + etiqueta + '">' + contenido + '</td>';
            };
            return '<tr' + (actual ? ' class="seleccionada"' : '') + '>' +
                celda('Fecha', escaparHtml(h.fecha_reunion || '-')) + celda('Período', '<b>' + escaparHtml(h.periodo) + '</b>') +
                celda('Líder directo', escaparHtml(h.lider || '-')) + celda('Estado', fbChipEstado(h.estado)) +
                celda('Resultado', fbChipResultado(h.resultado)) +
                celda('Acciones', actual ? '<span class="mx-texto-tenue">Abierto</span>'
                    : '<a class="mx-enlace" onclick="abrirFeedback(' + parseInt(h.id, 10) + ')">Ver</a>') + '</tr>';
        }).join(''));
    $('#tarjetaHistorial').show();
}

/* 7. Panel lateral: notificaciones y vista del colaborador ------------------------------------------------ */
function dibujarNotificaciones(f) {
    var fila = function (hecho, titulo, fecha, chip) {
        return '<div class="fb-notificacion' + (hecho ? ' hecho' : '') + '"><i class="fa ' + (hecho ? 'fa-check-circle' : 'fa-clock-o') + '"></i>' +
            '<div><b>' + titulo + '</b>' + (fecha ? '<small>' + escaparHtml(fecha) + '</small>' : '') + '</div>' +
            '<span class="mx-chip' + (hecho ? ' verde' : '') + '">' + chip + '</span></div>';
    };
    var avisos = parseInt(f.notificaciones, 10) || 0;
    var html = fila(!!f.fecha_envio, 'Feedback enviado al colaborador', f.fecha_envio, f.fecha_envio ? 'Enviado' : 'Pendiente') +
        fila(avisos > 0, 'Notificación por correo', avisos > 0 ? f.fecha_notificacion + (avisos > 1 ? ' · ' + avisos + ' avisos' : '') : '',
            avisos > 0 ? 'Enviada' : (f.fecha_envio ? 'Sin aviso' : 'Pendiente')) +
        fila(!!f.fecha_visto, 'Visto por el colaborador', f.fecha_visto, f.fecha_visto ? 'Visto' : 'Pendiente') +
        fila(!!f.fecha_confirmacion, 'Confirmación de lectura', f.fecha_confirmacion, f.fecha_confirmacion ? 'Confirmada' : 'Pendiente');
    if (f.estado === 'ENVIADO' || f.estado === 'VISTO') {
        html += '<button type="button" class="mx-btn chico fb-ancho" id="btnNotificar" onclick="notificarFeedback()"><i class="fa fa-paper-plane-o"></i> Enviar recordatorio</button>';
    }
    $('#estadoNotificaciones').html(html);
}

/** Tarjeta de lo que verá el colaborador en Mi feedback. */
function dibujarVistaColaborador(f) {
    var textos = {
        BORRADOR: ['Aún en borrador', 'El colaborador lo verá cuando lo envíes.', ''],
        ENVIADO: ['Tienes un feedback disponible', 'Tu líder registró la reunión de feedback del período ' + f.periodo + '. Revisa el resumen y comparte tus comentarios.', 'ambar'],
        VISTO: ['Feedback revisado', 'El colaborador abrió el feedback; falta que confirme la lectura.', 'violeta'],
        CONFIRMADO: ['Lectura confirmada', 'El colaborador confirmó la lectura el ' + (f.fecha_confirmacion || '') + '.', 'verde']
    }[f.estado] || ['', '', ''];
    var chip = {BORRADOR: 'Borrador', ENVIADO: 'Pendiente por revisar', VISTO: 'Visto', CONFIRMADO: 'Confirmado'}[f.estado] || f.estado;
    $('#vistaColaborador').html('<div class="fb-vista">' +
        '<div class="fb-persona-nombre"><span class="fb-avatar">' + escaparHtml(fbIniciales(f.nombres)) + '</span>' +
        '<div><b class="mx-negrita">' + escaparHtml(f.nombres) + '</b><small class="mx-texto-tenue">' + escaparHtml(f.puesto || '') + '</small></div>' +
        '<div class="fb-vista-periodo"><small>Feedback ' + escaparHtml(f.periodo) + '</small><span class="mx-chip ' + textos[2] + '">' + escaparHtml(chip) + '</span></div></div>' +
        '<div class="fb-vista-mensaje"><i class="fa fa-comment-o"></i><div><b>' + escaparHtml(textos[0]) + '</b><p>' + escaparHtml(textos[1]) + '</p></div></div>' +
        '<button type="button" class="mx-btn primario fb-ancho" onclick="abrirVistaCompleta()">Ver mi feedback</button></div>');
    $('#lnkVistaCompleta').show();
}

function abrirVistaCompleta() {
    if (!detalle) {
        return;
    }
    // Lo que verá el colaborador: el feedback con lo que está escrito ahora en el formulario
    var f = $.extend({}, detalle.feedback);
    if (f.estado === 'BORRADOR') {
        $.extend(f, {fecha_reunion: $('#txtFechaReunion').val(), fecha_seguimiento: $('#txtFechaSeguimiento').val()});
    }
    var respuestas = $.map(detalle.respuestas, function (r) {
        var leida = $.grep(fbLeerRespuestas('#preguntasRegistro'), function (x) {
            return String(x.id) === String(r.id);
        })[0];
        return f.estado === 'BORRADOR' && leida ? $.extend({}, r, {respuesta_texto: leida.texto, respuesta_valor: leida.valor}) : r;
    });
    $('#contenidoVista').html(fbDetalleColaborador({feedback: f, respuestas: respuestas}));
    $('#modalVista').modal('show');
}

/* 8. Registro: guardar, enviar, eliminar y notificar ---------------------------------------------------------- */
function guardarFeedback(enviar) {
    var datos = {
        fechaReunion: $.trim($('#txtFechaReunion').val()),
        fechaSeguimiento: $.trim($('#txtFechaSeguimiento').val())
    };
    var guardar = function () {
        mxBotonCargando(enviar ? '#btnEnviar' : '#btnGuardarBorrador', true);
        ax.setAccion("guardarFeedback");
        ax.addParamTmp("feedbackId", detalle.feedback.id);
        ax.addParamTmp("datos", datos);
        ax.addParamTmp("respuestas", fbLeerRespuestas('#preguntasRegistro'));
        ax.addParamTmp("enviar", enviar ? 1 : 0);
        ax.consumir();
    };
    if (!enviar) {
        guardar();
        return;
    }
    mxConfirmar({
        titulo: '¿Enviar el feedback a ' + detalle.feedback.nombres + '?',
        texto: 'Recibirá un aviso por correo y lo verá en "Mi feedback". Ya no podrá modificarse.',
        boton: 'Sí, enviar'
    }).then(function (confirmado) {
        if (confirmado) {
            guardar();
        }
    });
}

function eliminarBorrador() {
    mxConfirmar({titulo: '¿Eliminar el borrador?', texto: 'Se perderá lo registrado en este feedback.', boton: 'Sí, eliminar', peligro: true}).then(function (confirmado) {
        if (confirmado) {
            ax.setAccion("eliminarBorrador");
            ax.addParamTmp("feedbackId", detalle.feedback.id);
            ax.consumir();
        }
    });
}

/** Recordatorio por correo al colaborador abierto. */
function notificarFeedback() {
    mxConfirmar({titulo: '¿Enviar un recordatorio a ' + detalle.feedback.nombres + '?', texto: 'Recibirá un correo para revisar y confirmar su feedback.', boton: 'Sí, enviar'}).then(function (confirmado) {
        if (confirmado) {
            mxBotonCargando('#btnNotificar', true);
            ax.setAccion("notificarFeedback");
            ax.addParamTmp("feedbackId", detalle.feedback.id);
            ax.consumir();
        }
    });
}

/** Recordatorio a todos los colaboradores del período con feedback enviado sin confirmar. */
function notificarPendientes() {
    var pendientes = $.grep(colaboradores, function (c) {
        return c.estado_feedback === 'ENVIADO' || c.estado_feedback === 'VISTO';
    }).length;
    if (pendientes === 0) {
        mostrarAdvertencia('No hay feedback enviados pendientes de confirmar en el período.');
        return;
    }
    mxConfirmar({
        titulo: '¿Enviar un recordatorio a ' + pendientes + (pendientes === 1 ? ' colaborador' : ' colaboradores') + '?',
        texto: 'Recibirán un correo los colaboradores con feedback enviado que aún no confirman la lectura.',
        boton: 'Sí, enviar'
    }).then(function (confirmado) {
        if (confirmado) {
            mxBotonCargando('#btnNotificarPendientes', true);
            ax.setAccion("notificarPendientes");
            ax.addParamTmp("periodoId", panel.periodoId);
            ax.consumir();
        }
    });
}

function respuestaNotificarPendientes(data) {
    var sinCorreo = data.sinCorreo || [];
    if (sinCorreo.length > 0) {
        mostrarAdvertencia('Se enviaron ' + data.enviados + ' recordatorios. Sin correo válido: ' + sinCorreo.join(', ') + '.');
    } else {
        mxToast('Se enviaron ' + data.enviados + ' recordatorios.');
    }
    cargarPanel(panel.periodoId);
    if (detalle) {
        abrirFeedback(detalle.feedback.id);
    }
}
