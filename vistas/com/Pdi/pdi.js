/*
 * PDI 70-20-10 (PDI > PDI 70-20-10).
 * El plan se arma por dimensiones (experiencia, exposición y capacitación, con los pesos del período). Flujo
 * (PDI_FLUJO, llega como panel.flujo y detalle.flujo): JEFE, el líder lo arma y lo envía a Talento Humano, que lo
 * aprueba (el colaborador lo inicia) o lo rechaza (vuelve al líder); CONSENSUADO, el líder y el colaborador lo registran
 * y lo aprueban, y luego Talento Humano. Talento Humano lo cierra. Con el plan
 * vigente se registra el seguimiento (avance de cada actividad y evidencias) al menos cada N días (Configuración PDI).
 * El historial del PDI muestra cada acción sobre el plan con quién y cuándo.
 * El espacio del plan (plan y panel lateral) solo se muestra al abrir o registrar el plan de un colaborador.
 *
 * Secciones:
 *   1. Estado y arranque
 *   2. Respuestas del servidor
 *   3. Panel: período, indicadores y colaboradores elegibles
 *   4. Plan: mostrar
 *   5. Plan: actividades (edición)
 *   6. Panel lateral: avance, historial, recordatorios y documentos
 *   7. Flujo: guardar, registrar, aprobar, revisar, reabrir, cerrar y eliminar
 *   8. Seguimiento y evidencias
 */

/* 1. Estado y arranque ------------------------------------------------------------------- */
var panel = null;
var colaboradores = [];
var tablaColaboradores = null;
var detalle = null;
var archivosSeguimiento = [];
var actividadEvidencias = null;
var planEnviado = false; // El último guardado registró o envió el plan (no fue solo un borrador)

$(document).ready(function () {
    ax.setSuccess("successPdi");
    mxTooltips('.mx-page');
    mxTooltips('#modalSeguimiento');
    mxSelect('#cboPeriodo', {placeholder: 'Período'});
    mxFecha('#txtFechaSeguimiento');

    $('#cboPeriodo').on('change', function () {
        if (panel && !isEmpty($(this).val()) && String($(this).val()) !== String(panel.periodoId)) {
            cerrarPlan();
            cargarPanel($(this).val());
        }
    });
    $('#txtBuscar').on('input', mxRetrasar(aplicarFiltros, 200));
    pdIniciarFiltros(aplicarFiltros);
    mxSelect('#cboEvidenciaActividad', {dropdownParent: 'body'});
    $('#cboFiltroEstado').on('change', aplicarFiltros);
    $('#dimensiones').on('input', '.pd-campo-peso', recalcularPesos)
        .on('input', '.pd-campo-actividad, .pd-campo-indicador', function () {
            $(this).closest('.mx-campo').find('.pd-contador').text($(this).val().length + '/' + $(this).attr('maxlength'));
        })
        // Quita la marca de campo obligatorio vacío (validarActividadesPantalla) al completarlo
        .on('input change', '.pd-campo-con-error .pd-campo-actividad, .pd-campo-con-error .pd-campo-competencia', function () {
            if ($.trim($(this).val()) !== '') {
                $(this).closest('.mx-campo').removeClass('pd-campo-con-error');
            }
        })
        .on('click', '.pd-quitar', function () {
            var $dimension = $(this).closest('.pd-dimension');
            $(this).closest('.pd-actividad').remove();
            $dimension.find('.pd-sin-actividades').toggle($dimension.find('.pd-actividad').length === 0);
            numerarActividades();
            recalcularPesos();
        });
    $('#fileEvidencia').on('change', function () {
        adjuntarEvidencia(this.files[0]);
        $(this).val('');
    });
    $('#fileEvidenciaSuelta').on('change', function () {
        subirEvidenciaSuelta(this.files[0]);
        $(this).val('');
    });

    cerrarPlan();
    cargarPanel(null);
});

/* 2. Respuestas del servidor ---------------------------------------------------------------- */
function successPdi(response) {
    loaderClose();
    $.each(['#btnGuardarBorrador', '#btnRegistrar', '#btnExportar', '#btnGuardarSeguimiento', '#btnModalAccion', '#btnModalAccion2',
        '#btnFormatoPdf', '#btnFormatoExcel'], function (i, b) {
        mxBotonCargando(b, false);
    });
    if (response.status !== 'ok') {
        return;
    }
    var data = response.data;
    var accion = response[PARAM_ACCION_NAME];
    var estado = data && data.pdi ? data.pdi.estado : null;
    var jefe = data && data.flujo === 'JEFE';
    var mensajes = {
        guardarPdi: !planEnviado ? 'Borrador guardado.' : (jefe ? 'Plan enviado a Talento Humano para su aprobación.' : 'Plan registrado: pendiente de aprobación.'),
        aprobarPdi: estado === 'EN_REVISION_TH' ? 'Plan aprobado: pasa a revisión de Talento Humano.' : 'Aprobación registrada.',
        reabrirPdi: 'El plan volvió a borrador.',
        revisarPdi: estado === 'VIGENTE' ? (jefe ? 'Plan aprobado: queda vigente y el colaborador ya puede iniciarlo.' : 'Plan aprobado: queda vigente.')
            : 'Plan rechazado: vuelve al líder' + (jefe ? '' : ' y al colaborador') + ' para corregirlo.',
        cerrarPdi: 'PDI cerrado.',
        registrarSeguimiento: data && data.aviso ? 'Seguimiento registrado: todas las acciones quedaron completadas.' : 'Seguimiento registrado.',
        subirEvidencias: 'Evidencia cargada.',
        eliminarEvidencia: 'Evidencia quitada.'
    };
    switch (accion) {
        case 'obtenerPanel':
            cargarDatosPanel(data);
            break;
        case 'iniciarPdi':
        case 'obtenerDetalle':
            mostrarPlan(data, true);
            break;
        case 'eliminarBorrador':
            mxToast(data[0].vout_mensaje);
            cerrarPlan();
            cargarPanel(panel.periodoId);
            break;
        case 'descargarEvidencia':
        case 'descargarDocumento':
        case 'exportarExcel':
            descargarArchivoBase64(data.nombre, data.base64);
            break;
        case 'descargarFormato':
            descargarArchivoBase64(data.nombre, data.base64, /\.pdf$/i.test(data.nombre) ? 'application/pdf' : undefined);
            break;
        default:
            if (mensajes[accion]) {
                $('#modalSeguimiento, #modalTexto').modal('hide');
                // Aviso por correo del plan enviado, registrado o aprobado (al otro o a Talento Humano), aprobado, rechazado o
                // cerrado por Talento Humano (al colaborador, al líder o a ambos) o completado en el seguimiento (a Talento Humano)
                var aviso = data && data.aviso;
                mxToast(mensajes[accion] + (aviso ? ' ' + (aviso.enviado ? 'Se notificó por correo a ' + aviso.destinatario + '.' : aviso.texto + '.') : ''),
                    aviso && !aviso.enviado ? 'warning' : 'success');
                mostrarPlan(data, false);
                if (actividadEvidencias) {
                    dibujarEvidenciasActividad();
                }
                cargarPanel(panel.periodoId);
            }
    }
}

function cargarPanel(periodoId) {
    loaderShow();
    ax.setAccion("obtenerPanel");
    ax.addParamTmp("periodoId", periodoId);
    ax.consumir();
}

/* 3. Panel: período, indicadores y colaboradores elegibles --------------------------------------- */
function cargarDatosPanel(data) {
    panel = data;
    colaboradores = data.colaboradores || [];
    if (!data.periodoId) {
        $('#avisoPeriodo').html('<div class="mx-aviso ambar"><i class="fa fa-exclamation-triangle"></i><div>No hay períodos configurados.</div></div>');
        return;
    }
    $.each(colaboradores, function (i, c) {
        c.busqueda = mxNormalizar([c.nombres, c.documento_numero, c.puesto, c.area, c.sub_area, c.lider].join(' '));
    });
    mxSelectOpciones('#cboPeriodo', $.map(data.periodos, function (p) {
        return {value: String(p.id), text: pdNombrePeriodo(p)};
    }), String(data.periodoId));

    var c = data.configuracion;
    $('#lblDisponible').toggleClass('apagado', !c.habilitado).html(c.habilitado
        ? '<i class="fa fa-trophy"></i><div>Disponible para resultados:<b>' + escaparHtml(c.texto) + '</b></div>'
        : '<i class="fa fa-ban"></i><div>PDI no habilitado<b>en el período elegido</b></div>');

    var r = data.resumen;
    $('#indActivos').text(mxNumero(r.activos));
    $('#indElegibles, #indElegibles2').text(mxNumero(r.elegibles));
    $('#lblCiclo').text('para el período ' + periodoActual().periodo);
    $('#indPendientes').text(mxNumero(r.seguimientoPendiente));
    $('#indCumplimiento').text(r.cumplimiento === null ? '-' : pdNumero(r.cumplimiento) + '%');

    var aviso = !c.habilitado ? 'El PDI no está habilitado en este período. Talento Humano lo habilita en Configuración &gt; Configuración PDI.'
        : (periodoActual().estado === 3 ? 'El período está cerrado: puede consultar los planes, pero no registrar nuevos.' : '');
    $('#avisoPeriodo').html(aviso ? '<div class="mx-aviso ambar"><i class="fa fa-exclamation-triangle"></i><div>' + aviso + '</div></div>' : '');

    var estados = [];
    $.each(colaboradores, function (i, x) {
        if (estados.indexOf(x.estado_pdi) === -1) {
            estados.push(x.estado_pdi);
        }
    });
    var actual = $('#cboFiltroEstado').val();
    var perdida = r.perdieronClasificacion > 0;
    mxSelectOpciones('#cboFiltroEstado', $.map(estados, function (e) {
        return {value: e, text: (PD_ESTADOS[e] || {texto: e}).texto};
    }).concat(perdida ? [{value: 'PERDIO', text: 'Perdió clasificación'}] : []),
        estados.indexOf(actual) !== -1 || (actual === 'PERDIO' && perdida) ? actual : '', 'Todos los estados');
    $('#avisoPerdida').html(pdAvisoPerdida(colaboradores));
    aplicarFiltros();
    actualizarBotones();
}

function periodoActual() {
    return $.grep(panel.periodos, function (p) {
        return String(p.id) === String(panel.periodoId);
    })[0] || {};
}

function aplicarFiltros() {
    var texto = mxNormalizar($.trim($('#txtBuscar').val()));
    var estado = $('#cboFiltroEstado').val();
    var avance = pdRangoAvance();
    dibujarTabla($.grep(colaboradores, function (c) {
        return (texto === '' || c.busqueda.indexOf(texto) !== -1) && (!estado || (estado === 'PERDIO' ? c.perdio_clasificacion : c.estado_pdi === estado))
            && pdEnRangoAvance(c.avance, avance);
    }));
}

function dibujarTabla(datos) {
    if (tablaColaboradores) {
        tablaColaboradores.clear().rows.add(datos).draw();
        return;
    }
    tablaColaboradores = mxTabla('#tablaColaboradores', {
        "data": datos,
        "ordering": false,
        "language": $.extend({}, MX_IDIOMA_TABLA, {"sInfo": "Mostrando _START_ a _END_ de _TOTAL_ colaboradores", "sEmptyTable": "No hay colaboradores elegibles a su cargo en el período"}),
        "columns": [
            {"data": "nombres", "render": function (data, type, row) {
                return '<div class="pd-celda-persona"><span class="pd-avatar">' + escaparHtml(pdIniciales(data)) + '</span><div>' +
                    '<div class="mx-celda-principal">' + escaparHtml(data) + (row.rol === 'COLABORADOR' ? ' <span class="mx-chip azul">Tú</span>' : '') + '</div>' +
                    '<small class="mx-texto-tenue">' + escaparHtml(row.documento_numero) + '</small></div></div>';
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
            {"data": "avance", "render": pdProgreso},
            {"data": "persona_id", "render": renderAccion}
        ]
    });
}

function renderAccion(data, type, row) {
    if (row.pdi_id) {
        // Flujo JEFE: el colaborador ve su plan desde que Talento Humano lo aprueba
        return row.puede_abrir === false
            ? '<span class="mx-chip" data-tip="Su líder elabora su PDI. Podrá verlo e iniciarlo cuando Talento Humano lo apruebe."><i class="fa fa-clock-o"></i> En preparación</span>'
            : '<button type="button" class="mx-btn chico" onclick="abrirPlan(' + parseInt(row.pdi_id, 10) + ')"><i class="fa fa-folder-open-o"></i> Abrir</button>';
    }
    var activo = panel.configuracion.habilitado && [1, 4].indexOf(periodoActual().estado) !== -1;
    var jefe = panel.flujo === 'JEFE';
    // Quién registra el plan: flujo JEFE, el líder; flujo CONSENSUADO, el líder o el colaborador
    var registra = jefe ? row.rol === 'LIDER' : row.rol !== 'ADMIN';
    if (row.elegible && activo && jefe && row.rol === 'COLABORADOR') {
        return '<span class="mx-texto-tenue" data-tip="Su líder registra su PDI y Talento Humano lo aprueba; desde entonces usted lo inicia.">Lo registra su líder</span>';
    }
    if (row.elegible && activo && registra && row.requiere_feedback) {
        // Regla del periodo: el plan se registra despues de enviar el feedback del colaborador
        return '<span class="mx-chip ambar" data-tip="El PDI se registra después de enviar el feedback del colaborador."><i class="fa fa-comments-o"></i> Feedback pendiente</span>';
    }
    return row.elegible && activo && registra
        ? '<button type="button" class="mx-btn chico primario" onclick="iniciarPlan(' + parseInt(data, 10) + ')"><i class="fa fa-plus"></i> Registrar plan</button>'
        : '<span class="mx-texto-tenue">-</span>';
}

function iniciarPlan(personaId) {
    loaderShow();
    ax.setAccion("iniciarPdi");
    ax.addParamTmp("periodoId", panel.periodoId);
    ax.addParamTmp("personaId", personaId);
    ax.consumir();
}

function abrirPlan(pdiId) {
    loaderShow();
    ax.setAccion("obtenerDetalle");
    ax.addParamTmp("pdiId", pdiId);
    ax.consumir();
}

function exportarExcel() {
    mxBotonCargando('#btnExportar', true);
    ax.setAccion("exportarExcel");
    ax.addParamTmp("periodoId", panel.periodoId);
    ax.consumir();
}

/** Formato del PDI abierto (datos, modelo 70-20-10, plan de acción, seguimientos y aprobaciones) en PDF o Excel. */
function descargarFormato(formato) {
    if (!detalle) {
        return;
    }
    mxBotonCargando(formato === 'PDF' ? '#btnFormatoPdf' : '#btnFormatoExcel', true);
    ax.setAccion("descargarFormato");
    ax.addParamTmp("pdiId", detalle.pdi.id);
    ax.addParamTmp("formato", formato);
    ax.consumir();
}

/* 4. Plan: mostrar ------------------------------------------------------------------------------ */
function mostrarPlan(data, desplazar) {
    var otro = !detalle || String(detalle.pdi.id) !== String(data.pdi.id);
    detalle = data;
    var p = data.pdi;
    var permisos = data.permisos;

    $('#espacioPlan').show();
    $('#lblEstadoPlan').html(' ' + pdChipEstado(p.estado));
    $('#lblAvance').text(pdNumero(data.avance.general) + '%');
    $('#barraAvance').css('width', Math.min(100, data.avance.general) + '%');
    // Flujo JEFE: el líder envía el plan y Talento Humano lo aprueba; CONSENSUADO: lo aprueban el colaborador y el líder
    var jefe = data.flujo === 'JEFE';
    var aprobadoTh = ['VIGENTE', 'CERRADO'].indexOf(p.estado) !== -1 ? p.fecha_revision_th : null;
    $('#aprobaciones').html(jefe
        ? aprobacion('Envío del líder', p.lider || 'Sin líder', p.fecha_aprobacion_lider, 'fa-user', 'Enviado el ') +
            aprobacion('Aprobación de Talento Humano', p.revisor_th || 'Talento Humano', aprobadoTh, 'fa-check-circle-o', 'Aprobado el ')
        : aprobacion('Aprobación del colaborador', p.nombres, p.fecha_aprobacion_colaborador, 'fa-user') +
            aprobacion('Aprobación del líder', p.lider || 'Sin líder', p.fecha_aprobacion_lider, 'fa-user'));
    $('#btnRegistrar').html('<i class="fa fa-paper-plane"></i> ' + (jefe ? 'Enviar a Talento Humano' : 'Registrar'));
    $('#avisoFlujo').html(avisoFlujo(data));
    $('#datosColaborador').html(datosColaborador(p, data.resultado));
    $('#listaCompetencias').html($.map(panel.competencias || [], function (c) {
        return '<option value="' + escaparHtml(c.descripcion) + '"></option>';
    }).join(''));
    dibujarDimensiones(data, permisos.editar);

    $('#btnEliminar').toggle(permisos.eliminar);
    $('#btnReabrir').toggle(permisos.reabrir);
    $('#btnCerrarPdi').toggle(permisos.cerrar);
    $('#btnGuardarBorrador, #btnRegistrar').toggle(permisos.editar);
    dibujarLateral(data);
    actualizarBotones();
    if (desplazar && otro) {
        document.getElementById('tarjetaPlan').scrollIntoView({behavior: 'smooth', block: 'start'});
    }
}

/** Vuelve al estado inicial: sin plan abierto y sin su espacio de trabajo. */
function cerrarPlan() {
    detalle = null;
    $('#espacioPlan').hide();
    $('#dimensiones, #graficoAvance, #listaHistorial, #listaRecordatorios, #listaDocumentos').empty();
    actualizarBotones();
}

/** Cancelar en el plan: lo cierra y vuelve a la lista de colaboradores. */
function cancelarPlan() {
    cerrarPlan();
    document.getElementById('tablaColaboradores').scrollIntoView({behavior: 'smooth', block: 'center'});
}

/** Botones destacados de arriba: activos solo si el plan abierto lo permite. */
function actualizarBotones() {
    var permisos = detalle ? detalle.permisos : {};
    // Flujo JEFE: solo Talento Humano aprueba el plan (el líder lo envía con "Enviar a Talento Humano")
    var soloTalentoHumano = !!panel && panel.flujo === 'JEFE';
    $('#btnAprobar').toggle(!soloTalentoHumano || !!panel.administracion).prop('disabled', !(permisos.aprobar || permisos.revisar))
        .html('<i class="fa fa-check-circle-o"></i> ' + (permisos.revisar || soloTalentoHumano ? 'Revisar y aprobar plan' : 'Aprobar plan'));
    $('#btnSeguimiento').prop('disabled', !permisos.seguimiento);
    $('#btnFormatoPdf, #btnFormatoExcel').prop('disabled', !detalle);
}

function aprobacion(titulo, nombre, fecha, icono, verbo) {
    return '<div class="pd-aprobacion"><i class="fa ' + icono + '"></i><div><b>' + titulo + '</b>' + escaparHtml(nombre) + '</div>' +
        '<div class="pd-firma">' + (fecha ? (verbo || 'Firmado el ') + escaparHtml(fecha) + '<i class="fa fa-check-circle"></i>' : '<span class="mx-chip">Pendiente</span>') + '</div></div>';
}

/** Explica en qué paso está el plan y qué falta. */
/** Quienes faltan aprobar el plan, en segunda persona para quien está en sesión ("usted y su líder X"). */
function aprobacionesFaltantes(p, rol) {
    var faltan = [];
    if (!p.fecha_aprobacion_colaborador) {
        faltan.push(rol === 'COLABORADOR' ? 'usted' : 'el colaborador ' + p.nombres);
    }
    if (!p.fecha_aprobacion_lider) {
        faltan.push(rol === 'LIDER' ? 'usted' : (rol === 'COLABORADOR' ? 'su líder ' : 'el líder ') + (p.lider || ''));
    }
    return faltan;
}

/**
 * Confirmación al registrar. Flujo JEFE: el plan va a Talento Humano. CONSENSUADO: quien registra también debe aprobar
 * el plan con "Aprobar plan".
 */
function textoRegistrarPlan() {
    if (detalle.flujo === 'JEFE') {
        return 'Talento Humano revisará el plan: al aprobarlo queda vigente y el colaborador lo inicia; si lo rechaza, vuelve a usted con el motivo para corregirlo.';
    }
    var p = detalle.pdi;
    var faltan = aprobacionesFaltantes({nombres: p.nombres, lider: p.lider}, detalle.rol);
    return 'El plan pasa a aprobación: ' + faltan.join(' y ') + ' deben aprobarlo con el botón "Aprobar plan". ' +
        'Con ambas aprobaciones se envía a revisión de Talento Humano.';
}

function avisoFlujo(data) {
    var p = data.pdi;
    var jefe = data.flujo === 'JEFE';
    var textos = {
        BORRADOR: ['', jefe ? 'Plan en borrador: el líder lo completa y lo envía a Talento Humano para su aprobación.'
            : 'Plan en borrador: el líder y el colaborador lo completan y lo registran para aprobación.'],
        PENDIENTE_APROBACION: ['', jefe ? 'Plan registrado con el flujo anterior el ' + (p.fecha_registro || '') + ': el líder lo revisa y lo envía con <b>Enviar a Talento Humano</b>.'
            : 'Plan registrado el ' + (p.fecha_registro || '') + '. Falta la aprobación de: ' + escaparHtml(aprobacionesFaltantes(p, data.rol).join(' y ')) + '.' +
            (data.permisos.aprobar ? ' Use <b>Aprobar plan</b> para dar la suya.' : '')],
        EN_REVISION_TH: ['', (jefe ? 'Enviado por el líder' : 'Aprobado por el colaborador y el líder') + '; en revisión de Talento Humano desde el ' + (p.fecha_envio_th || '') + '.' +
            (data.permisos.revisar ? ' Use "Revisar y aprobar plan" para aprobarlo o rechazarlo.' : '') +
            (data.permisos.reabrir ? ' Puede retirarlo con "Volver a editar" mientras Talento Humano no lo revise.' : '')],
        OBSERVADO: ['ambar', '<b>Rechazado por Talento Humano el ' + escaparHtml(p.fecha_revision_th || '') + ':</b> ' + escaparHtml(p.observacion_th || '') +
            ' Corrija el plan y vuelva a ' + (jefe ? 'enviarlo.' : 'registrarlo.')],
        VIGENTE: ['', 'Plan vigente: aprobado por Talento Humano el ' + (p.fecha_revision_th || '') + (jefe ? '; el colaborador lo inicia.' : '.') +
            ' Registre el seguimiento al menos cada ' + data.diasSeguimiento +
            ' días con el avance de cada actividad, y cargue las evidencias con el clip <i class="fa fa-paperclip"></i> de cada actividad o al registrar el seguimiento.'],
        CERRADO: ['', 'Plan cerrado el ' + (p.fecha_cierre || '') + (p.comentario_cierre ? ': ' + escaparHtml(p.comentario_cierre) : '.')]
    }[p.estado];
    if (textos && ['BORRADOR', 'PENDIENTE_APROBACION', 'EN_REVISION_TH', 'OBSERVADO'].indexOf(p.estado) !== -1) {
        textos[1] += ' <span class="pd-aviso-evidencias"><i class="fa fa-paperclip"></i> Las evidencias se cargan cuando el plan esté vigente (aprobado por Talento Humano).</span>';
    }
    return textos ? '<div class="mx-aviso pd-aviso-flujo ' + textos[0] + '"><i class="fa fa-info-circle"></i><div>' + textos[1] + '</div></div>' : '';
}

function datosColaborador(p, resultado) {
    var dato = function (etiqueta, valor) {
        return '<div class="pd-dato">' + etiqueta + '<b>' + valor + '</b></div>';
    };
    // Nombre y puesto a la izquierda; los datos en una grilla que se adapta al ancho disponible
    return '<div class="pd-colaborador"><div class="pd-colaborador-nombre"><span class="pd-avatar grande">' + escaparHtml(pdIniciales(p.nombres)) + '</span>' +
        '<div><b>' + escaparHtml(p.nombres) + '</b><small>' + escaparHtml(p.puesto || '-') + '</small></div></div>' +
        '<div class="pd-colaborador-datos">' + dato('Documento', escaparHtml(p.documento_numero || '-')) + dato('Área', escaparHtml(p.area || '-')) +
        dato('Líder directo', escaparHtml(p.lider || '-')) + dato('Período', escaparHtml(p.periodo)) +
        dato('Resultado de evaluación', pdChipResultado(resultado.texto, resultado.color)) + '</div></div>';
}

/* 5. Plan: actividades (edición) --------------------------------------------------------------------- */
function dibujarDimensiones(data, editable) {
    $('#dimensiones').html($.map(data.dimensiones, function (d) {
        var actividades = $.grep(data.actividades, function (a) {
            return String(a.pdi_dimension_id) === String(d.id);
        });
        var color = '#' + d.color;
        var cabecera = '<div class="pd-dimension-cabecera"><span class="pd-dimension-icono"><i class="' + escaparHtml(d.icono) + '"></i></span>' +
            '<span class="pd-dimension-porcentaje">' + pdNumero(d.peso) + '%</span>' +
            '<div><b>' + escaparHtml(d.nombre) + '</b><small>' + escaparHtml(d.descripcion || '') + '</small></div>' +
            '<div class="pd-dimension-peso">Peso: ' + pdNumero(d.peso) + '%<small class="pd-asignado"></small></div></div>';
        var contenido = editable
            // Llenado: una tarjeta por actividad con sus campos etiquetados
            ? '<div class="pd-dimension-barra" aria-hidden="true"><span></span></div>' +
              '<div class="pd-lista-actividades">' + $.map(actividades, function (a) {
                  return tarjetaEditable(a, d.codigo);
              }).join('') + '</div>' +
              '<div class="pd-sin-actividades"' + (actividades.length ? ' style="display: none;"' : '') + '><i class="fa fa-lightbulb-o"></i> Aún no hay actividades en esta dimensión: agregue la primera.</div>' +
              '<button type="button" class="mx-btn chico pd-agregar" onclick="agregarActividad(' + parseInt(d.id, 10) + ')"><i class="fa fa-plus"></i> Agregar actividad</button>'
            : '<div class="table-responsive"><table class="pd-tabla-actividades"><thead><tr><th>#</th><th>Competencia a desarrollar</th>' +
              '<th>Actividad</th><th>Indicador / Fórmula</th><th>Peso</th><th>Fecha de cumplimiento</th><th>Estado</th><th></th></tr></thead><tbody>' +
              $.map(actividades, filaLectura).join('') + '</tbody></table></div>' +
              (actividades.length === 0 ? '<p class="pd-vacio" style="padding: 10px 14px;">Sin actividades en esta dimensión.</p>' : '');
        return '<section class="pd-dimension' + (editable ? ' editable' : '') + '" data-dimension="' + parseInt(d.id, 10) + '" data-codigo="' + escaparHtml(d.codigo || '') +
            '" data-peso="' + parseFloat(d.peso) + '" style="--pd-color: ' + escaparHtml(color) + '; --pd-color-suave: ' + escaparHtml(color) + '14;">' +
            cabecera + contenido + '</section>';
    }).join(''));
    $('#dimensiones .pd-actividad.pd-tarjeta-actividad').each(function () {
        iniciarTarjeta($(this));
    });
    numerarActividades();
    recalcularPesos();
}

/**
 * Tarjeta de una actividad en edición: arriba la competencia (combo del catálogo que acepta escribir una nueva), el peso,
 * la fecha de cumplimiento y el estado; abajo la actividad y su indicador, con ejemplos según la dimensión.
 */
function tarjetaEditable(a, codigoDimension) {
    a = a || {};
    var ejemplo = PD_EJEMPLOS_DIMENSION[codigoDimension] || PD_EJEMPLO_GENERICO;
    var texto = function (nombre, etiqueta, valor, largo, placeholder) {
        valor = valor || '';
        return '<div class="mx-campo"><label>' + etiqueta + ' <span class="mx-requerido">*</span></label>' +
            '<textarea class="mx-control pd-campo-' + nombre + '" rows="3" maxlength="' + largo + '" placeholder="' + escaparHtml(placeholder) + '" aria-label="' + etiqueta + '">' +
            escaparHtml(valor) + '</textarea><div class="mx-ayuda"><span>&nbsp;</span><span class="pd-contador">' + valor.length + '/' + largo + '</span></div></div>';
    };
    return '<div class="pd-actividad pd-tarjeta-actividad" data-id="' + (a.id ? parseInt(a.id, 10) : '') + '">' +
        '<div class="pd-tarjeta-cabecera">' +
        '<span class="pd-num"></span>' +
        '<div class="mx-campo pd-campo-grupo-competencia"><label>Competencia a desarrollar <span class="mx-requerido">*</span></label>' +
        '<select class="pd-campo-competencia" aria-label="Competencia a desarrollar" data-valor="' + escaparHtml(a.competencia || '') + '"></select></div>' +
        '<div class="mx-campo pd-campo-grupo-peso"><label>Peso <span class="mx-requerido">*</span></label>' +
        '<div class="pd-con-sufijo"><input type="number" class="mx-control pd-campo-peso" min="0" max="100" step="0.5" placeholder="0" value="' + (a.peso !== undefined ? pdNumero(a.peso) : '') + '" aria-label="Peso (%)"><span>%</span></div></div>' +
        '<div class="mx-campo pd-campo-grupo-fecha"><label>Fecha de cumplimiento <span class="mx-requerido">*</span></label>' +
        '<div class="pd-con-icono"><i class="fa fa-calendar"></i><input type="text" class="mx-control pd-campo-fecha" value="' + escaparHtml(a.fecha_cumplimiento || '') + '" placeholder="dd/mm/aaaa" autocomplete="off" aria-label="Fecha de cumplimiento"></div></div>' +
        '<div class="pd-tarjeta-estado">' + pdChipActividad(a.estado || 'PLANIFICADO') + '</div>' +
        '<button type="button" class="mx-btn-icono peligro pd-quitar" data-tip="Quitar actividad" aria-label="Quitar actividad"><i class="fa fa-trash-o"></i></button>' +
        '</div>' +
        '<div class="pd-tarjeta-cuerpo">' +
        texto('actividad', 'Actividad', a.actividad, 500, ejemplo.actividad) +
        texto('indicador', 'Indicador / Fórmula', a.indicador, 300, ejemplo.indicador) +
        '</div></div>';
}

/** Combo de competencias (catálogo + texto libre) y calendario de la tarjeta. */
function iniciarTarjeta($tarjeta) {
    var $combo = $tarjeta.find('.pd-campo-competencia');
    var valor = $combo.attr('data-valor') || '';
    var opciones = $.map(panel.competencias || [], function (c) {
        return {value: c.descripcion, text: c.descripcion};
    });
    if (valor && !$.grep(opciones, function (o) { return o.value === valor; }).length) {
        opciones.push({value: valor, text: valor});
    }
    mxSelect($combo[0], {
        options: opciones, items: valor ? [valor] : [], create: true, createOnBlur: true, maxItems: 1,
        placeholder: 'Busque o escriba la competencia',
        render: {
            option_create: function (data, escape) {
                return '<div class="create">Usar <b>' + escape(data.input) + '</b></div>';
            },
            no_results: function () {
                return '<div class="no-results">Sin resultados: escriba la competencia</div>';
            }
        }
    });
    mxFecha($tarjeta.find('.pd-campo-fecha')[0]);
}

function filaLectura(a) {
    var celda = function (etiqueta, contenido) {
        return '<td data-label="' + etiqueta + '">' + contenido + '</td>';
    };
    var evidencias = parseInt(a.evidencias, 10) || 0;
    return '<tr class="pd-actividad" data-id="' + parseInt(a.id, 10) + '"><td class="pd-num" data-label="#"></td>' +
        celda('Competencia a desarrollar', escaparHtml(a.competencia)) +
        celda('Actividad', escaparHtml(a.actividad)) + celda('Indicador / Fórmula', escaparHtml(a.indicador || '-')) +
        celda('Peso', '<b>' + pdNumero(a.peso) + '%</b>') + celda('Fecha de cumplimiento', escaparHtml(a.fecha_cumplimiento || '-')) +
        celda('Estado', pdChipActividad(a.estado) + (a.estado === 'EN_PROGRESO' ? '<br><small class="mx-texto-tenue">' + parseInt(a.avance, 10) + '%</small>' : '')) +
        '<td class="pd-acciones"><button type="button" class="mx-btn-icono" data-tip="Evidencias (' + evidencias + ')" aria-label="Evidencias" onclick="abrirEvidencias(' + parseInt(a.id, 10) + ')">' +
        '<i class="fa fa-paperclip"></i>' + (evidencias ? '<small>' + evidencias + '</small>' : '') + '</button></td></tr>';
}

function agregarActividad(dimensionId) {
    var $dimension = $('.pd-dimension[data-dimension=' + dimensionId + ']');
    var $tarjeta = $(tarjetaEditable({}, $dimension.data('codigo')));
    $dimension.find('.pd-lista-actividades').append($tarjeta);
    $dimension.find('.pd-sin-actividades').hide();
    iniciarTarjeta($tarjeta);
    numerarActividades();
    recalcularPesos();
    var combo = $tarjeta.find('.pd-campo-competencia')[0];
    if (combo && combo.tomselect) {
        combo.tomselect.focus();
    }
}

function numerarActividades() {
    $('.pd-dimension').each(function () {
        $(this).find('.pd-actividad .pd-num').each(function (i) {
            $(this).text(i + 1);
        });
    });
}

/** Peso asignado en cada dimensión frente a su peso y total del plan. */
function recalcularPesos() {
    var total = 0;
    $('.pd-dimension').each(function () {
        var asignado = 0;
        $(this).find('.pd-actividad').each(function () {
            var $peso = $(this).find('.pd-campo-peso');
            asignado += $peso.length ? (parseFloat($peso.val()) || 0) : (parseFloat(actividadPorId($(this).data('id')).peso) || 0);
        });
        asignado = Math.round(asignado * 100) / 100;
        total += asignado;
        var esperado = parseFloat($(this).data('peso'));
        var diferencia = Math.round((esperado - asignado) * 100) / 100;
        $(this).find('.pd-dimension-peso').toggleClass('mal', asignado !== esperado)
            .find('.pd-asignado').text('Asignado: ' + asignado + '%' + (diferencia > 0 ? ' · faltan ' + diferencia + '%' : (diferencia < 0 ? ' · excede ' + (-diferencia) + '%' : '')));
        $(this).find('.pd-dimension-barra').toggleClass('completa', diferencia === 0).toggleClass('excede', diferencia < 0)
            .find('span').css('width', (esperado > 0 ? Math.min(100, asignado * 100 / esperado) : 0) + '%');
    });
    total = Math.round(total * 100) / 100;
    $('#lblPesoTotal').text(total + '%').toggleClass('mal', total !== 100);
}

function actividadPorId(id) {
    return $.grep(detalle ? detalle.actividades : [], function (a) {
        return String(a.id) === String(id);
    })[0] || {};
}

function leerActividades() {
    var competencias = {};
    $.each(panel.competencias || [], function (i, c) {
        competencias[mxNormalizar(c.descripcion)] = c.id;
    });
    return $('.pd-dimension').map(function () {
        var dimension = $(this).data('dimension');
        return $(this).find('.pd-actividad').map(function () {
            var $f = $(this);
            var competencia = $.trim($f.find('.pd-campo-competencia').val());
            return {id: $f.data('id') || '', dimension: dimension, competencia: competencia, competenciaId: competencias[mxNormalizar(competencia)] || '',
                actividad: $f.find('.pd-campo-actividad').val(),
                indicador: $f.find('.pd-campo-indicador').val(), peso: $f.find('.pd-campo-peso').val(), fecha: $f.find('.pd-campo-fecha').val()};
        }).get();
    }).get();
}

/* 6. Panel lateral: avance, historial, recordatorios y documentos ----------------------------------- */
/**
 * Avance general = suma de (peso x avance) de cada actividad. El anillo muestra cuánto aporta cada grupo al 100% del plan:
 * completadas (su peso entero), en progreso (peso x avance) y lo que falta; la leyenda, cuántas actividades hay en cada estado.
 */
function dibujarLateral(data) {
    var e = data.avance.estados;
    var total = data.avance.total || 0;
    var aporte = {COMPLETADO: 0, EN_PROGRESO: 0};
    $.each(data.actividades, function (i, a) {
        if (aporte[a.estado] !== undefined) {
            aporte[a.estado] += (parseFloat(a.peso) || 0) * (parseInt(a.avance, 10) || 0) / 100;
        }
    });
    var verde = Math.min(100, aporte.COMPLETADO) * 3.6;
    var azul = Math.min(100 - aporte.COMPLETADO, aporte.EN_PROGRESO) * 3.6;
    var fondo = total ? 'conic-gradient(#2e9e6a 0 ' + verde + 'deg, #1f6feb ' + verde + 'deg ' + (verde + azul) + 'deg, #cdd5e1 ' + (verde + azul) + 'deg 360deg)' : '#eef1f6';
    var falta = Math.max(0, 100 - aporte.COMPLETADO - aporte.EN_PROGRESO);
    var fila = function (color, texto, cantidad, porcentaje, ayuda) {
        return '<li data-tip="' + ayuda + '"><span class="pd-punto" style="background: ' + color + ';"></span>' + texto +
            '<small class="pd-aporte">' + pdNumero(porcentaje) + '%</small><span>' + cantidad + '</span></li>';
    };
    $('#graficoAvance').html('<div class="pd-dona"><div class="pd-dona-grafico" style="background: ' + fondo + ';"><div class="pd-dona-centro"><b>' + pdNumero(data.avance.general) +
        '%</b><small>Avance general</small></div></div><ul class="pd-leyenda">' +
        fila('#2e9e6a', 'Completadas', e.COMPLETADO, aporte.COMPLETADO, 'Aportan su peso completo al avance') +
        fila('#1f6feb', 'En progreso', e.EN_PROGRESO, aporte.EN_PROGRESO, 'Aportan su peso por el avance registrado') +
        fila('#cdd5e1', 'Sin iniciar', e.PENDIENTE, falta, 'Lo que falta para el 100% del plan') +
        '<li class="total">Total de actividades<span>' + total + '</span></li></ul></div>' +
        '<p class="pd-nota-avance">Avance = suma de peso × avance de cada actividad. El % de cada fila es su aporte al plan.</p>');

    dibujarHistorial(data.historial);
    dibujarSeguimientos(data);

    var iconos = {seguimiento: 'fa-clock-o', evidencia: 'fa-paperclip', aprobacion: 'fa-pencil', revision: 'fa-user', observacion: 'fa-exclamation-triangle', actividad: 'fa-calendar'};
    $('#listaRecordatorios').html(data.recordatorios.length === 0 ? '<p class="pd-vacio">Sin recordatorios pendientes.</p>'
        : $.map(data.recordatorios, function (r) {
            return '<div class="pd-recordatorio"><i class="fa ' + (iconos[r.tipo] || 'fa-bell-o') + '"></i><div><b>' + escaparHtml(r.titulo) + '</b>' + escaparHtml(r.detalle) + '</div>' +
                (r.fecha ? '<span class="pd-fecha-recordatorio' + (r.vencido ? ' vencido' : '') + '">' + escaparHtml(r.fecha) + '</span>' : '') + '</div>';
        }).join(''));

    $('#listaDocumentos').html(data.documentos.length === 0 ? '<p class="pd-vacio">Talento Humano aún no publica documentos de apoyo.</p>'
        : $.map(data.documentos, function (d) {
            return '<div class="pd-documento">' + pdIconoArchivo(d.nombre) + '<div><a onclick="descargarDocumento(' + parseInt(d.id, 10) + ')">' + escaparHtml(d.nombre) + '</a>' +
                pdTamano(d.tamano) + ' · ' + escaparHtml(d.fecha) + '</div></div>';
        }).join(''));
}

/** Seguimientos registrados con el avance de cada actividad y sus evidencias (pdi_comun.js). */
function dibujarSeguimientos(data) {
    var seguimientos = data.seguimientos || [];
    $('#lblTotalSeguimientos').html(seguimientos.length ? '<span class="mx-chip">' + seguimientos.length + '</span>' : '');
    $('#listaSeguimientos').html(pdSeguimientosHtml(seguimientos, data.evidenciasSueltas));
}

/** Historial del PDI: cada acción (lo más reciente arriba) con el cambio de estado, el detalle, quién y cuándo. */
function dibujarHistorial(historial) {
    $('#lblTotalHistorial').html(historial.length ? '<span class="mx-chip">' + historial.length + '</span>' : '');
    $('#listaHistorial').html(historial.length === 0 ? '<li class="pd-vacio" style="padding-left: 0;">Sin acciones registradas.</li>'
        : $.map(historial, function (h) {
            var a = PD_ACCIONES_HISTORIAL[h.accion] || {icono: 'fa-circle', color: '#8a94a6'};
            var estados = h.estado_nuevo && h.estado_anterior !== h.estado_nuevo
                ? '<div class="pd-historial-estados">' + (h.estado_anterior ? pdChipEstado(h.estado_anterior) + '<i class="fa fa-long-arrow-right"></i>' : '') + pdChipEstado(h.estado_nuevo) + '</div>' : '';
            var avance = h.accion === 'SEGUIMIENTO' && h.avance !== null ? '<div class="pd-historial-avance">' + pdProgreso(h.avance) + '</div>' : '';
            return '<li style="--pd-marca: ' + a.color + ';"><span class="pd-historial-marca"><i class="fa ' + a.icono + '"></i></span>' +
                '<b>' + escaparHtml(h.accion_nombre) + '</b>' + estados +
                (h.detalle ? '<div class="pd-historial-detalle">' + escaparHtml(h.detalle) + '</div>' : '') + avance +
                '<small>' + escaparHtml(h.usuario_nombre || h.usuario || 'Sistema') + ' · ' + escaparHtml(h.fecha) + '</small></li>';
        }).join(''));
}

function descargarDocumento(id) {
    ax.setAccion("descargarDocumento");
    ax.addParamTmp("documentoId", id);
    ax.consumir();
}

/* 7. Flujo: guardar, registrar, aprobar, revisar, reabrir, cerrar y eliminar ------------------------------ */
function guardarPlan(registrar) {
    if (!validarActividadesPantalla()) {
        return;
    }
    var enviar = function () {
        planEnviado = !!registrar;
        mxBotonCargando(registrar ? '#btnRegistrar' : '#btnGuardarBorrador', true);
        ax.setAccion("guardarPdi");
        ax.addParamTmp("pdiId", detalle.pdi.id);
        ax.addParamTmp("actividades", leerActividades());
        ax.addParamTmp("registrar", registrar ? 1 : 0);
        ax.consumir();
    };
    if (!registrar) {
        enviar();
        return;
    }
    var jefe = detalle.flujo === 'JEFE';
    mxConfirmar({titulo: jefe ? '¿Enviar el plan a Talento Humano?' : '¿Registrar el plan?', texto: textoRegistrarPlan(),
        boton: jefe ? 'Sí, enviar' : 'Sí, registrar'}).then(function (ok) {
        if (ok) {
            enviar();
        }
    });
}

/**
 * Antes de guardar (borrador o registro): cada actividad indica la competencia a desarrollar y describe la actividad,
 * las mismas reglas de PdiNegocio::validarActividad. Marca en rojo los campos vacíos y enfoca el primero.
 */
function validarActividadesPantalla() {
    $('.pd-campo-con-error').removeClass('pd-campo-con-error');
    var primero = null;
    $('.pd-dimension').each(function () {
        var dimension = nombreDimension($(this).data('dimension'));
        $(this).find('.pd-tarjeta-actividad').each(function (i) {
            var $t = $(this);
            var faltantes = [
                {campo: $t.find('.pd-campo-competencia'), texto: 'la competencia a desarrollar'},
                {campo: $t.find('.pd-campo-actividad'), texto: 'la descripción'}
            ];
            $.each(faltantes, function (j, f) {
                if ($.trim(f.campo.val()) !== '') {
                    return;
                }
                f.campo.closest('.mx-campo').addClass('pd-campo-con-error');
                if (!primero) {
                    primero = {campo: f.campo, mensaje: 'Indique ' + f.texto + ' de la actividad ' + (i + 1) + (dimension ? ' de ' + dimension : '') + '.'};
                }
            });
        });
    });
    if (!primero) {
        return true;
    }
    mostrarAdvertencia(primero.mensaje);
    var combo = primero.campo[0].tomselect;
    if (combo) {
        combo.focus();
    } else {
        primero.campo.trigger('focus');
    }
    return false;
}

function aprobarPlan() {
    if (!detalle) {
        mostrarAdvertencia('Abra un plan de la lista de colaboradores elegibles.');
        return;
    }
    if (detalle.permisos.revisar) {
        abrirModalTexto('<i class="fa fa-check-circle-o"></i> Revisión de Talento Humano', detalle.flujo === 'JEFE'
            ? 'Apruébelo para que quede vigente y el colaborador lo inicie, o rechácelo para que el líder lo corrija.'
            : 'Apruébelo para que quede vigente, o rechácelo para que el líder y el colaborador lo corrijan.',
            'Motivo del rechazo (obligatorio para rechazar)', '<button type="button" class="mx-btn neutro" data-dismiss="modal">Cancelar</button>' +
            '<button type="button" class="mx-btn peligro" id="btnModalAccion2" onclick="revisarPlan(false)"><i class="fa fa-times"></i> Rechazar</button>' +
            '<button type="button" class="mx-btn primario" id="btnModalAccion" onclick="revisarPlan(true)"><i class="fa fa-check"></i> Aprobar plan</button>');
        return;
    }
    if (!detalle.permisos.aprobar) {
        mostrarAdvertencia('El plan no tiene una aprobación pendiente suya.');
        return;
    }
    var como = detalle.rol === 'COLABORADOR' ? 'colaborador' : 'líder';
    mxConfirmar({titulo: '¿Aprobar el plan como ' + como + '?', texto: 'Quedará firmado con la fecha de hoy.', boton: 'Sí, aprobar'}).then(function (ok) {
        if (ok) {
            loaderShow();
            ax.setAccion("aprobarPdi");
            ax.addParamTmp("pdiId", detalle.pdi.id);
            ax.consumir();
        }
    });
}

function revisarPlan(aprobar) {
    mxBotonCargando(aprobar ? '#btnModalAccion' : '#btnModalAccion2', true);
    ax.setAccion("revisarPdi");
    ax.addParamTmp("pdiId", detalle.pdi.id);
    ax.addParamTmp("aprobar", aprobar ? 1 : 0);
    ax.addParamTmp("observacion", $('#txtModalTexto').val());
    ax.consumir();
}

function abrirCierre() {
    abrirModalTexto('<i class="fa fa-flag-checkered"></i> Cerrar PDI', 'El plan queda cerrado con su avance actual (' + pdNumero(detalle.avance.general) + '%).',
        'Comentario de cierre', '<button type="button" class="mx-btn neutro" data-dismiss="modal">Cancelar</button>' +
        '<button type="button" class="mx-btn primario" id="btnModalAccion" onclick="cerrarPdi()"><i class="fa fa-flag-checkered"></i> Cerrar PDI</button>');
}

function cerrarPdi() {
    mxBotonCargando('#btnModalAccion', true);
    ax.setAccion("cerrarPdi");
    ax.addParamTmp("pdiId", detalle.pdi.id);
    ax.addParamTmp("comentario", $('#txtModalTexto').val());
    ax.consumir();
}

function abrirModalTexto(titulo, texto, etiqueta, botones) {
    $('#tituloModalTexto').html(titulo);
    $('#lblModalTexto').text(texto);
    $('#lblCampoTexto').text(etiqueta);
    $('#txtModalTexto').val('');
    $('#pieModalTexto').html(botones);
    $('#modalTexto').modal('show');
}

function reabrirPlan() {
    var texto = detalle.flujo === 'JEFE' ? 'El plan sale de la revisión de Talento Humano y vuelve a borrador; deberá enviarlo otra vez.'
        : 'Las aprobaciones registradas se anulan y deberán aprobarlo otra vez.';
    mxConfirmar({titulo: '¿Volver a editar el plan?', texto: texto, boton: 'Sí, volver a editar', peligro: true}).then(function (ok) {
        if (ok) {
            loaderShow();
            ax.setAccion("reabrirPdi");
            ax.addParamTmp("pdiId", detalle.pdi.id);
            ax.consumir();
        }
    });
}

function eliminarBorrador() {
    mxConfirmar({titulo: '¿Eliminar el borrador?', texto: 'Se perderán las actividades registradas.', boton: 'Sí, eliminar', peligro: true}).then(function (ok) {
        if (ok) {
            ax.setAccion("eliminarBorrador");
            ax.addParamTmp("pdiId", detalle.pdi.id);
            ax.consumir();
        }
    });
}

/* 8. Seguimiento y evidencias ---------------------------------------------------------------------------- */
function abrirSeguimiento() {
    if (!detalle || !detalle.permisos.seguimiento) {
        mostrarAdvertencia('El seguimiento se registra en un plan vigente, por el líder o el colaborador.');
        return;
    }
    var plazo = detalle.plazoSeguimiento;
    $('#lblPlazoSeguimiento').html((plazo ? (plazo.pendiente ? '<span class="mx-chip rojo">Venció el ' + escaparHtml(plazo.fecha) + '</span>'
        : '<span class="mx-chip azul">Antes del ' + escaparHtml(plazo.fecha) + '</span>') : '') +
        '<small>Un seguimiento cada ' + detalle.diasSeguimiento + ' días como máximo.</small>');
    var hoy = new Date();
    var fecha = ('0' + hoy.getDate()).slice(-2) + '/' + ('0' + (hoy.getMonth() + 1)).slice(-2) + '/' + hoy.getFullYear();
    var campo = $('#txtFechaSeguimiento')[0];
    campo._flatpickr ? campo._flatpickr.setDate(fecha, false, 'd/m/Y') : $(campo).val(fecha);
    $('#txtComentarioSeguimiento').val('');
    $('#seguimientoActividades').html($.map(detalle.actividades, filaSeguimiento).join(''));
    $('#seguimientoActividades .pd-seg-estado').each(function () {
        mxSelect(this, {dropdownParent: 'body'});
    });
    $('#seguimientoActividades').off('.avance')
        .on('change.avance', '.pd-seg-estado', function () {
            sincronizarAvance($(this).closest('.pd-seguimiento-fila'), 'estado');
        })
        .on('change.avance', '.pd-seg-avance', function () {
            sincronizarAvance($(this).closest('.pd-seguimiento-fila'), 'avance');
        });
    mxSelectOpciones('#cboEvidenciaActividad', $.map(detalle.actividades, function (a) {
        return {value: String(parseInt(a.id, 10)), text: a.actividad};
    }), '', 'Evidencia general del plan');
    $('#lblFormatosEvidencia').text('Formatos: .' + PD_EXTENSIONES.join(', .'));
    archivosSeguimiento = [];
    dibujarArchivosSeguimiento();
    $('#modalSeguimiento').modal('show');
}

/**
 * Fila de una actividad en el seguimiento. Sin retrocesos (PdiNegocio::validarRetroceso): una actividad completada
 * queda bloqueada en 100% y, con avanceSoloAumenta, el avance no baja del último registrado ni vuelve a "sin iniciar".
 */
function filaSeguimiento(a) {
    var avance = parseInt(a.avance, 10) || 0;
    var completada = a.estado === 'COMPLETADO';
    var minimo = completada ? 100 : (detalle.avanceSoloAumenta ? avance : 0);
    var opciones = $.map(PD_ESTADOS_ACTIVIDAD, function (e, clave) {
        var sinAvance = clave === 'PLANIFICADO' || clave === 'SIN_INICIAR';
        var bloqueada = completada ? clave !== 'COMPLETADO' : (sinAvance && minimo > 0);
        return '<option value="' + clave + '"' + (clave === a.estado ? ' selected' : '') + (bloqueada ? ' disabled' : '') + '>' + e.texto + '</option>';
    }).join('');
    var nota = completada ? '<span class="mx-chip verde pd-seg-nota" data-tip="Una actividad completada no cambia de estado ni baja su avance.">'
        + '<i class="fa fa-lock"></i> Completada</span>'
        : (minimo > 0 ? '<span class="mx-texto-tenue pd-seg-nota">Avance mínimo: ' + minimo + '% (último registrado)</span>' : '');
    return '<div class="pd-seguimiento-fila" data-id="' + parseInt(a.id, 10) + '" data-minimo="' + minimo + '"><div><b>' + escaparHtml(a.actividad) + '</b><small>' + escaparHtml(nombreDimension(a.pdi_dimension_id)) +
        ' · ' + escaparHtml(a.competencia || '') + ' · ' + pdNumero(a.peso) + '%' + (a.fecha_cumplimiento ? ' · vence ' + escaparHtml(a.fecha_cumplimiento) : '') + '</small>' + nota + '</div>' +
        '<select class="mx-control pd-seg-estado" aria-label="Estado"' + (completada ? ' disabled' : '') + '>' + opciones + '</select>' +
        '<input type="number" class="mx-control pd-seg-avance" min="' + minimo + '" max="100" step="5" value="' + avance + '" aria-label="Avance (%)"' + (completada ? ' readonly' : '') + '>' +
        '<input type="text" class="mx-control pd-seg-comentario" maxlength="500" placeholder="Comentario (opcional)" aria-label="Comentario"></div>';
}

/** Estado y avance coherentes, como en el servidor: completado = 100%; 100% = completado; sin iniciar = 0%. */
function sincronizarAvance(fila, origen) {
    var estado = fila.find('.pd-seg-estado');
    var campo = fila.find('.pd-seg-avance');
    var minimo = parseInt(fila.data('minimo'), 10) || 0;
    var avance = Math.min(100, Math.max(0, parseInt(campo.val(), 10) || 0));
    if (origen === 'estado') {
        avance = estado.val() === 'COMPLETADO' ? 100 : (estado.val() === 'PLANIFICADO' || estado.val() === 'SIN_INICIAR' ? 0 : Math.min(avance, 99));
    }
    if (avance < minimo) {
        mostrarAdvertencia('El avance no puede ser menor al último registrado (' + minimo + '%).');
        avance = minimo;
    }
    campo.val(avance);
    var nuevo = avance === 100 ? 'COMPLETADO' : (avance > 0 ? 'EN_PROGRESO' : (estado.val() === 'COMPLETADO' ? 'SIN_INICIAR' : estado.val()));
    if (nuevo !== estado.val()) {
        estado[0].tomselect ? estado[0].tomselect.setValue(nuevo, true) : estado.val(nuevo);
    }
}

function nombreDimension(id) {
    var d = $.grep(detalle.dimensiones, function (x) {
        return String(x.id) === String(id);
    })[0];
    return d ? d.nombre : '';
}

function adjuntarEvidencia(archivo) {
    if (!validarArchivo(archivo)) {
        return;
    }
    var actividadId = $('#cboEvidenciaActividad').val();
    mxLeerBase64(archivo, function (base64) {
        archivosSeguimiento.push({actividadId: actividadId, name: archivo.name, base64: base64, tamano: archivo.size});
        dibujarArchivosSeguimiento();
    });
}

function validarArchivo(archivo) {
    if (!archivo) {
        return false;
    }
    var extension = String(archivo.name.split('.').pop()).toLowerCase();
    if (PD_EXTENSIONES.indexOf(extension) === -1) {
        mostrarAdvertencia('Tipo de archivo no permitido. Use: .' + PD_EXTENSIONES.join(', .'));
        return false;
    }
    return true;
}

function dibujarArchivosSeguimiento() {
    $('#evidenciasSeguimiento').html(archivosSeguimiento.length === 0 ? '<p class="pd-vacio">Sin evidencias adjuntas.</p>'
        : $.map(archivosSeguimiento, function (a, i) {
            var actividad = a.actividadId ? actividadPorId(a.actividadId).actividad : 'Evidencia general del plan';
            return '<div class="pd-documento">' + pdIconoArchivo(a.name) + '<div><b>' + escaparHtml(a.name) + '</b>' + escaparHtml(actividad) + ' · ' + pdTamano(a.tamano) + '</div>' +
                '<button type="button" class="mx-btn-icono peligro" aria-label="Quitar" onclick="archivosSeguimiento.splice(' + i + ', 1); dibujarArchivosSeguimiento();"><i class="fa fa-times"></i></button></div>';
        }).join(''));
}

function guardarSeguimiento() {
    var detalles = $('#seguimientoActividades .pd-seguimiento-fila').map(function () {
        return {actividadId: $(this).data('id'), estado: $(this).find('.pd-seg-estado').val(), avance: $(this).find('.pd-seg-avance').val(),
            comentario: $(this).find('.pd-seg-comentario').val()};
    }).get();
    mxBotonCargando('#btnGuardarSeguimiento', true);
    ax.setAccion("registrarSeguimiento");
    ax.addParamTmp("pdiId", detalle.pdi.id);
    ax.addParamTmp("fecha", $('#txtFechaSeguimiento').val());
    ax.addParamTmp("comentario", $('#txtComentarioSeguimiento').val());
    ax.addParamTmp("detalles", detalles);
    ax.addParamTmp("archivos", $.map(archivosSeguimiento, function (a) {
        return {actividadId: a.actividadId, name: a.name, base64: a.base64};
    }));
    ax.consumir();
}

/** Evidencias de una actividad: descargar, quitar y cargar (plan vigente). */
function abrirEvidencias(actividadId) {
    actividadEvidencias = actividadId;
    dibujarEvidenciasActividad();
    $('#modalEvidencias').modal('show');
}

function dibujarEvidenciasActividad() {
    var a = actividadPorId(actividadEvidencias);
    var puede = detalle.permisos.seguimiento;
    var lista = $.grep(detalle.evidencias, function (e) {
        return String(e.pdi_actividad_id) === String(actividadEvidencias);
    });
    $('#lblActividadEvidencias').text(a.actividad || '');
    $('#btnAdjuntarEvidencia').toggle(puede);
    $('#avisoEvidencias').html(puede ? '' : '<div class="mx-aviso"><i class="fa fa-info-circle"></i><div>' + (detalle.pdi.estado === 'CERRADO'
        ? 'El plan está cerrado: las evidencias solo se consultan.'
        : (detalle.rol === 'ADMIN' ? 'Las evidencias las cargan el líder y el colaborador.' : 'Las evidencias se cargan cuando el plan esté vigente (aprobado por Talento Humano).')) + '</div></div>');
    $('#listaEvidencias').html(lista.length === 0 ? '<p class="pd-vacio">Sin evidencias cargadas.</p>'
        : $.map(lista, function (e) {
            return '<div class="pd-documento">' + pdIconoArchivo(e.nombre) + '<div><a onclick="descargarEvidencia(' + parseInt(e.id, 10) + ')">' + escaparHtml(e.nombre) + '</a>' +
                pdTamano(e.tamano) + ' · ' + escaparHtml(e.fecha) + ' · ' + escaparHtml(e.usuario || '') + '</div>' +
                (puede ? '<button type="button" class="mx-btn-icono peligro" aria-label="Quitar evidencia" onclick="eliminarEvidencia(' + parseInt(e.id, 10) + ')"><i class="fa fa-trash-o"></i></button>' : '') + '</div>';
        }).join(''));
}

function subirEvidenciaSuelta(archivo) {
    if (!validarArchivo(archivo)) {
        return;
    }
    mxLeerBase64(archivo, function (base64) {
        loaderShow();
        ax.setAccion("subirEvidencias");
        ax.addParamTmp("pdiId", detalle.pdi.id);
        ax.addParamTmp("archivos", [{actividadId: actividadEvidencias, name: archivo.name, base64: base64}]);
        ax.consumir();
    });
}

function descargarEvidencia(id) {
    ax.setAccion("descargarEvidencia");
    ax.addParamTmp("evidenciaId", id);
    ax.consumir();
}

function eliminarEvidencia(id) {
    mxConfirmar({titulo: '¿Quitar la evidencia?', texto: 'Se eliminará el archivo.', boton: 'Sí, quitar', peligro: true}).then(function (ok) {
        if (ok) {
            ax.setAccion("eliminarEvidencia");
            ax.addParamTmp("evidenciaId", id);
            ax.consumir();
        }
    });
}
