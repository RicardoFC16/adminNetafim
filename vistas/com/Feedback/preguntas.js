/*
 * Preguntas de feedback (Configuración > Preguntas de feedback).
 *
 * Secciones:
 *   1. Estado y arranque
 *   2. Respuestas del servidor
 *   3. Indicadores y períodos
 *   4. Catálogo: filtros, paginación y lista
 *   5. Catálogo: alta, edición y estado
 *   6. Preguntas del período
 *   7. Vista previa
 */

/** Tipos de pregunta: nombre, icono y clase del icono en el catálogo. */
var FB_TIPOS_PREGUNTA = {
    ABIERTA: {texto: 'Abierta', icono: 'fa-align-left', clase: ''},
    ESCALA: {texto: 'Escala de 1 a 5', icono: 'fa-star-o', clase: 'escala'},
    OPCIONES: {texto: 'Opción múltiple', icono: 'fa-check-square-o', clase: 'opciones'}
};

function fbTipoPregunta(tipo) {
    return FB_TIPOS_PREGUNTA[tipo] || {texto: tipo, icono: 'fa-question', clase: ''};
}

/* 1. Estado y arranque ------------------------------------------------------------------ */
var preguntas = [];
var periodos = [];
var preguntasPeriodo = [];
var periodoId = null;
var paginaCatalogo = 0;
var tamanioCatalogo = 8;
var idPreguntaEditar = null;

$(document).ready(function () {
    ax.setSuccess("successPreguntas");
    mxTooltips('.mx-page');
    mxContador('#txtTexto', '#cntTexto', 300);
    mxSelect('#cboPeriodo', {placeholder: 'Seleccione el período'});
    mxSelect('#cboAgregar', {placeholder: 'Busque una pregunta activa...'});

    $('#txtBuscar').on('input', mxRetrasar(filtrarCatalogo, 200));
    mxSelect('#cboFiltroTipo');
    mxSelect('#cboFiltroEstado');
    $('#cboFiltroTipo, #cboFiltroEstado').on('change', filtrarCatalogo);
    $('#cboPeriodo').on('change', function () {
        if (!isEmpty($(this).val())) {
            seleccionarPeriodo($(this).val());
        }
    });
    $('#modalPregunta').on('change', 'input[name=tipoPregunta]', mostrarCamposTipo);
    $('#listaPeriodo').on('change', '.fb-obligatoria input', function () {
        marcarObligatoria($(this).data('id'), this.checked);
    });
    mxOrdenable('#listaPeriodo', guardarOrden);

    cargarPanel();
});

/* 2. Respuestas del servidor ------------------------------------------------------------- */
function successPreguntas(response) {
    if (response.status !== 'ok') {
        loaderClose();
        mxBotonCargando('#btnGuardarPregunta', false);
        if (periodoId) {
            listarPreguntasPeriodo();
        }
        return;
    }
    switch (response[PARAM_ACCION_NAME]) {
        case 'obtenerPanel':
            preguntas = response.data.preguntas || [];
            periodos = response.data.periodos || [];
            llenarPeriodos();
            filtrarCatalogo();
            loaderClose();
            break;
        case 'guardarPregunta':
            mxBotonCargando('#btnGuardarPregunta', false);
            $('#modalPregunta').modal('hide');
            mxToast(response.data[0].vout_mensaje);
            cargarPanel();
            break;
        case 'cambiarEstadoPregunta':
            mxToast(response.data[0].vout_mensaje);
            cargarPanel();
            break;
        case 'listarPreguntasPeriodo':
        case 'agregarPreguntaPeriodo':
        case 'quitarPreguntaPeriodo':
        case 'ordenarPreguntasPeriodo':
        case 'marcarObligatoria':
            loaderClose();
            preguntasPeriodo = response.data || [];
            dibujarPeriodo();
            if (response[PARAM_ACCION_NAME] !== 'listarPreguntasPeriodo') {
                cargarPanel();
            }
            break;
    }
}

function cargarPanel() {
    loaderShow();
    ax.setAccion("obtenerPanel");
    ax.consumir();
}

function listarPreguntasPeriodo() {
    ax.setAccion("listarPreguntasPeriodo");
    ax.addParamTmp("periodoId", periodoId);
    ax.consumir();
}

function preguntaPorId(id) {
    return $.grep(preguntas, function (p) {
        return String(p.id) === String(id);
    })[0];
}

function periodoPorId(id) {
    return $.grep(periodos, function (p) {
        return String(p.id) === String(id);
    })[0];
}

/* 3. Indicadores y períodos ------------------------------------------------------------------ */
function llenarPeriodos() {
    if (!periodoPorId(periodoId)) {
        var abierto = $.grep(periodos, function (p) {
            return p.estado == 1;
        })[0];
        periodoId = abierto ? String(abierto.id) : (periodos[0] ? String(periodos[0].id) : null);
    }
    mxSelectOpciones('#cboPeriodo', $.map(periodos, function (p) {
        return {value: String(p.id), text: fbNombrePeriodo(p) + ' · ' + p.estado_periodo + (p.feedback_habilitado == 1 ? '' : ' (feedback deshabilitado)')};
    }), periodoId || '');

    var activas = $.grep(preguntas, function (p) {
        return p.estado == 1;
    });
    $('#indActivas').text(activas.length);
    $('#indAbiertas').text($.grep(activas, function (p) {
        return p.tipo === 'ABIERTA';
    }).length);
    $('#indEscala').text($.grep(activas, function (p) {
        return p.tipo === 'ESCALA';
    }).length);
    $('#indOpciones').text($.grep(activas, function (p) {
        return p.tipo === 'OPCIONES';
    }).length);

    if (periodoId) {
        seleccionarPeriodo(periodoId);
    }
}

function seleccionarPeriodo(id) {
    periodoId = String(id);
    var p = periodoPorId(periodoId);
    $('#indPeriodo').text(p.preguntas);
    $('#indPeriodoNombre').text('Período ' + fbNombrePeriodo(p));
    $('#indFeedbacks').text(p.feedbacks);
    $('#indFeedbacksNota').text(p.feedbacks > 0 ? 'Conservan sus preguntas aunque cambie el período' : 'Aún sin feedback registrados');
    listarPreguntasPeriodo();
}

/* 4. Catálogo: filtros, paginación y lista ---------------------------------------------------------- */
function filtrarCatalogo() {
    paginaCatalogo = 0;
    dibujarCatalogo();
}

function preguntasFiltradas() {
    var texto = mxNormalizar($.trim($('#txtBuscar').val()));
    var tipo = $('#cboFiltroTipo').val();
    var estado = $('#cboFiltroEstado').val();
    return $.grep(preguntas, function (p) {
        return (texto === '' || mxNormalizar(p.texto + ' ' + (p.ayuda || '')).indexOf(texto) !== -1)
            && (tipo === '' || p.tipo === tipo)
            && (estado === '' || String(p.estado) === estado);
    });
}

function dibujarCatalogo() {
    var lista = preguntasFiltradas();
    var inicio = paginaCatalogo * tamanioCatalogo;
    var pagina = lista.slice(inicio, inicio + tamanioCatalogo);

    $('#listaCatalogo').html(pagina.length === 0
        ? '<div class="mx-vacio"><i class="fa fa-search"></i>No hay preguntas con esos filtros.</div>'
        : $.map(pagina, itemCatalogo).join(''));

    paginaCatalogo = mxPaginador('#paginadorCatalogo', lista.length, paginaCatalogo, tamanioCatalogo, function (pagina, tamanio) {
        paginaCatalogo = pagina;
        tamanioCatalogo = tamanio;
        dibujarCatalogo();
    }, [8, 16, 32]);
}

function itemCatalogo(p) {
    var id = parseInt(p.id, 10);
    var t = fbTipoPregunta(p.tipo);
    var opciones = p.tipo === 'OPCIONES' ? ' (' + $.grep(String(p.opciones || '').split(/\r?\n/), function (o) {
        return $.trim(o) !== '';
    }).length + ' opciones' + (p.permite_otra == 1 ? ' + Otras' : '') + ')' : '';
    return '<div class="fb-item">' +
        '<span class="fb-item-icono ' + t.clase + '" data-tip="' + t.texto + '"><i class="fa ' + t.icono + '"></i></span>' +
        '<div class="fb-item-texto"><b>' + escaparHtml(p.texto) + '</b>' +
        '<small>' + t.texto + opciones + ' · en ' + p.periodos + ' período(s)' + (p.estado == 1 ? '' : ' · <span class="mx-chip">Inactiva</span>') + '</small></div>' +
        '<span class="fb-item-acciones">' +
        '<button type="button" class="mx-btn-icono" data-tip="Editar" aria-label="Editar" onclick="editarPregunta(' + id + ')"><i class="fa fa-pencil"></i></button>' +
        (p.estado == 1
            ? '<button type="button" class="mx-btn-icono" data-tip="Desactivar" aria-label="Desactivar" onclick="cambiarEstadoPregunta(' + id + ', 0)"><i class="fa fa-toggle-on mx-texto-verde"></i></button>'
            : '<button type="button" class="mx-btn-icono" data-tip="Activar" aria-label="Activar" onclick="cambiarEstadoPregunta(' + id + ', 1)"><i class="fa fa-toggle-off"></i></button>') +
        '<button type="button" class="mx-btn-icono peligro" data-tip="Eliminar" aria-label="Eliminar" onclick="cambiarEstadoPregunta(' + id + ', 2)"><i class="fa fa-trash-o"></i></button>' +
        '</span></div>';
}

/* 5. Catálogo: alta, edición y estado ------------------------------------------------------------- */
function nuevaPregunta() {
    abrirPregunta(null);
}

function editarPregunta(id) {
    abrirPregunta(preguntaPorId(id));
}

function abrirPregunta(p) {
    idPreguntaEditar = p ? p.id : null;
    $('#tituloModalPregunta span').text(p ? 'Editar pregunta' : 'Nueva pregunta');
    $('#txtTexto').val(p ? p.texto : '').trigger('input');
    $('#txtAyuda').val(p ? (p.ayuda || '') : '');
    $('#txtEtiquetaMinima').val(p ? (p.etiqueta_minima || '') : '');
    $('#txtEtiquetaMaxima').val(p ? (p.etiqueta_maxima || '') : '');
    $('#txtOpciones').val(p ? (p.opciones || '') : '');
    $('#chkPermiteOtra').prop('checked', p ? p.permite_otra == 1 : true);
    $('#modalPregunta input[name=tipoPregunta][value="' + (p ? p.tipo : 'ABIERTA') + '"]').prop('checked', true);
    $('#avisoEdicion').toggle(!!p);
    mostrarCamposTipo();
    $('#modalPregunta').modal('show');
}

function mostrarCamposTipo() {
    var tipo = $('#modalPregunta input[name=tipoPregunta]:checked').val();
    $('#modalPregunta .fb-tipo').removeClass('seleccionado');
    $('#modalPregunta input[name=tipoPregunta]:checked').closest('.fb-tipo').addClass('seleccionado');
    $('#camposEscala').toggle(tipo === 'ESCALA');
    $('#camposOpciones').toggle(tipo === 'OPCIONES');
}

function guardarPregunta() {
    if (isEmpty($.trim($('#txtTexto').val()))) {
        mostrarAdvertencia('Ingrese la pregunta.');
        return;
    }
    mxBotonCargando('#btnGuardarPregunta', true);
    ax.setAccion("guardarPregunta");
    ax.addParamTmp("idEditar", idPreguntaEditar);
    ax.addParamTmp("texto", $('#txtTexto').val());
    ax.addParamTmp("tipo", $('#modalPregunta input[name=tipoPregunta]:checked').val());
    ax.addParamTmp("ayuda", $('#txtAyuda').val());
    ax.addParamTmp("etiquetaMinima", $('#txtEtiquetaMinima').val());
    ax.addParamTmp("etiquetaMaxima", $('#txtEtiquetaMaxima').val());
    ax.addParamTmp("opciones", $.grep($('#txtOpciones').val().split(/\r?\n/), function (o) {
        return $.trim(o) !== '';
    }));
    ax.addParamTmp("permiteOtra", $('#chkPermiteOtra').is(':checked') ? 1 : 0);
    ax.consumir();
}

function cambiarEstadoPregunta(id, estado) {
    var textos = {
        0: ['¿Desactivar la pregunta?', 'No se podrá agregar a nuevos períodos ni se copiará a nuevos feedback.', 'Sí, desactivar'],
        1: ['¿Activar la pregunta?', 'Volverá a estar disponible para los períodos.', 'Sí, activar'],
        2: ['¿Eliminar la pregunta?', 'Solo se puede eliminar si no está asignada a ningún período.', 'Sí, eliminar']
    };
    mxConfirmar({titulo: textos[estado][0], texto: textos[estado][1], boton: textos[estado][2], peligro: estado == 2}).then(function (confirmado) {
        if (confirmado) {
            ax.setAccion("cambiarEstadoPregunta");
            ax.addParamTmp("id", id);
            ax.addParamTmp("estado", estado);
            ax.consumir();
        }
    });
}

/* 6. Preguntas del período ----------------------------------------------------------------------------- */
function dibujarPeriodo() {
    var p = periodoPorId(periodoId) || {};
    var avisos = '';
    if (p.feedback_habilitado != 1) {
        avisos += '<div class="mx-aviso ambar"><i class="fa fa-exclamation-triangle"></i><div><b>Feedback deshabilitado en este período</b>Actívelo en Configuración por período &gt; Reglas del período.</div></div>';
    }
    if (p.feedbacks > 0) {
        avisos += '<div class="mx-aviso"><i class="fa fa-info-circle"></i><div>El período ya tiene feedback registrados: los cambios en sus preguntas aplican a los nuevos feedback; los registrados conservan las suyas.</div></div>';
    }
    $('#avisoPeriodo').html(avisos);

    $('#listaPeriodo').html(preguntasPeriodo.length === 0
        ? '<div class="mx-vacio"><i class="fa fa-list-ol"></i>El período no tiene preguntas. Agréguelas del catálogo.</div>'
        : $.map(preguntasPeriodo, function (q, i) {
            var id = parseInt(q.id, 10);
            return '<div class="fb-periodo-item" data-id="' + id + '">' +
                '<span class="mx-arrastrar" data-tip="Arrastrar para ordenar"><i class="fa fa-bars"></i></span>' +
                '<span class="fb-numero">' + (i + 1) + '</span>' +
                '<div class="fb-item-texto"><b>' + escaparHtml(q.texto) + '</b><small>' + fbTipoPregunta(q.tipo).texto +
                (q.estado == 1 ? '' : ' · <span class="mx-chip ambar">Inactiva: no se copia</span>') + '</small></div>' +
                '<label class="fb-obligatoria">Obligatoria <span class="mx-interruptor"><input type="checkbox" data-id="' + id + '"' + (q.obligatoria == 1 ? ' checked' : '') + '><span></span></span></label>' +
                '<button type="button" class="mx-btn-icono peligro" data-tip="Quitar del período" aria-label="Quitar del período" onclick="quitarPregunta(' + id + ')"><i class="fa fa-times"></i></button>' +
                '</div>';
        }).join(''));

    var enPeriodo = $.map(preguntasPeriodo, function (q) {
        return String(q.id);
    });
    mxSelectOpciones('#cboAgregar', $.map($.grep(preguntas, function (q) {
        return q.estado == 1 && enPeriodo.indexOf(String(q.id)) === -1;
    }), function (q) {
        return {value: String(q.id), text: q.texto};
    }), '', '');
    dibujarVistaPrevia();
}

function agregarPregunta() {
    var id = $('#cboAgregar').val();
    if (isEmpty(id)) {
        mostrarAdvertencia('Seleccione una pregunta del catálogo.');
        return;
    }
    loaderShow();
    ax.setAccion("agregarPreguntaPeriodo");
    ax.addParamTmp("periodoId", periodoId);
    ax.addParamTmp("preguntaId", id);
    ax.consumir();
}

function quitarPregunta(id) {
    var p = periodoPorId(periodoId) || {};
    mxConfirmar({titulo: '¿Quitar la pregunta del período?', texto: 'Seguirá en el catálogo.' + (p.feedbacks > 0 ? ' Los feedback ya registrados conservan sus preguntas.' : ''),
        boton: 'Sí, quitar'}).then(function (confirmado) {
        if (confirmado) {
            loaderShow();
            ax.setAccion("quitarPreguntaPeriodo");
            ax.addParamTmp("periodoId", periodoId);
            ax.addParamTmp("preguntaId", id);
            ax.consumir();
        }
    });
}

function guardarOrden(ids) {
    ax.setAccion("ordenarPreguntasPeriodo");
    ax.addParamTmp("periodoId", periodoId);
    ax.addParamTmp("preguntas", ids);
    ax.consumir();
}

function marcarObligatoria(id, obligatoria) {
    ax.setAccion("marcarObligatoria");
    ax.addParamTmp("periodoId", periodoId);
    ax.addParamTmp("preguntaId", id);
    ax.addParamTmp("obligatoria", obligatoria ? 1 : 0);
    ax.consumir();
}

/* 7. Vista previa ------------------------------------------------------------------------------------- */
function dibujarVistaPrevia() {
    var activas = $.grep(preguntasPeriodo, function (q) {
        return q.estado == 1;
    });
    $('#vistaPrevia').html(activas.length === 0
        ? '<div class="mx-vacio"><i class="fa fa-eye-slash"></i>Sin preguntas para mostrar.</div>'
        : $.map(activas, function (q, i) {
            return fbPregunta($.extend({}, q, {numero: i + 1}), true);
        }).join(''));
    fbIniciarEstrellas('#vistaPrevia');
    fbIniciarOpciones('#vistaPrevia');
}
