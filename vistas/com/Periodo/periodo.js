/*
 * Configuración por período y Matriz 9Box (Configuración > Configuración por período).
 *
 * Secciones:
 *   1. Estado y arranque
 *   2. Respuestas del servidor
 *   3. Indicadores y tarjetas de períodos
 *   4. Período seleccionado: datos, estado y eliminación
 *   5. Nuevo período, publicación y duplicado
 *   6. Ejes del 9Box y su composición
 *   7. Reglas del período
 *   8. Matriz 9Box
 *   9. Comparativo entre períodos
 *  10. Historial
 */

/* 1. Estado y arranque --------------------------------------------------------------------- */
var periodos = [];
var modelos = [];
var periodoId = null;
var configuraciones = {};
var cuadranteEditar = null;

var ESTADOS_PERIODO = {
    1: {texto: 'Abierto', clase: 'verde'},
    3: {texto: 'Cerrado', clase: ''},
    4: {texto: 'Programado', clase: 'azul'}
};

var DESCRIPCION_MODELO = {
    OBJETIVOS: {
        texto: 'La evaluación considera el cumplimiento de objetivos individuales y el nivel de competencias.',
        componentes: '<i class="fa fa-bullseye" style="color: #d97706;"></i> Objetivos + <i class="fa fa-users mx-texto-tenue"></i> Competencias'
    },
    FUNCIONES: {
        texto: 'La evaluación considera el desempeño en las funciones del puesto y el nivel de competencias.',
        componentes: '<i class="fa fa-file-text-o" style="color: #1d6ae5;"></i> Funciones + <i class="fa fa-users mx-texto-tenue"></i> Competencias'
    }
};

var NIVELES_EJE = {1: 'Bajo', 2: 'Medio', 3: 'Alto'};

$(document).ready(function () {
    ax.setSuccess("successPeriodo");
    mxTooltips('.mx-page');
    mxFecha('#txtFechaInicio');
    mxFecha('#txtFechaFin');
    mxFecha('#txtNuevoInicio');
    mxFecha('#txtNuevoFin');
    mxSelect('#cboPeriodo', {placeholder: 'Seleccione el período'});
    mxSelect('#cboModeloEvaluacion');
    mxSelect('#cboComparaA');
    mxSelect('#cboComparaB');

    $('#cboPeriodo').on('change', function () {
        if (!isEmpty($(this).val())) {
            seleccionarPeriodo($(this).val());
        }
    });
    $('#listaPeriodos').on('click', '.pe-periodo', function () {
        seleccionarPeriodo($(this).data('id'));
    });
    $('#ejes').on('input', '.pe-peso', function () {
        actualizarSumas();
    });
    $('#reglas').on('change', 'input[type=checkbox]', function () {
        guardarRegla($(this).data('id'), this.checked);
    });
    $('#matriz').on('click keydown', '.pe-celda', function (e) {
        if (e.type === 'click' || e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            editarCuadrante($(this).data('codigo'));
        }
    });
    $('#cboOrientacion').on('change', guardarOrientacion);
    $('#cboComparaA, #cboComparaB').on('change', dibujarComparativo);
    $('#modalPeriodo').on('change', 'input[type=radio]', function () {
        $('#modalPeriodo input[name="' + this.name + '"]').closest('.pe-opcion').removeClass('seleccionado');
        $(this).closest('.pe-opcion').addClass('seleccionado');
    });

    cargarPanel();
});

/* 2. Respuestas del servidor -------------------------------------------------------------- */
function successPeriodo(response) {
    if (response.status !== 'ok') {
        loaderClose();
        $.each(['#btnGuardarPeriodo', '#btnCrearPeriodo', '#btnGuardarEjes', '#btnGuardarCuadrante', '#btnConteo', '#btnPublicar', '#btnDuplicar'], function (i, boton) {
            mxBotonCargando(boton, false);
        });
        if (response[PARAM_ACCION_NAME] === 'guardarReglaPeriodo') {
            dibujarReglas();
        }
        return;
    }
    var data = response.data;
    switch (response[PARAM_ACCION_NAME]) {
        case 'obtenerPanelConfiguracion':
            cargarPeriodos(data);
            loaderClose();
            break;
        case 'obtenerConfiguracionPeriodo':
            guardarEnCache(data);
            dibujarConfiguracion();
            loaderClose();
            break;
        case 'obtenerConfiguracionComparar':
            guardarEnCache(data);
            dibujarComparativo();
            break;
        case 'guardarPeriodo':
            mxBotonCargando('#btnGuardarPeriodo', false);
            mxBotonCargando('#btnCrearPeriodo', false);
            $('#modalPeriodo').modal('hide');
            mxToast('Período guardado.');
            periodoId = String(data[0].vout_id);
            configuraciones = {};
            cargarPanel();
            break;
        case 'guardarEjesPeriodo':
            // Los ejes se guardan junto con su composición
            guardarComponentes();
            break;
        case 'guardarComponentesPeriodo':
        case 'guardarCuadrantePeriodo':
        case 'guardarReglaPeriodo':
        case 'guardarOrientacionMatriz':
            mxBotonCargando('#btnGuardarEjes', false);
            mxBotonCargando('#btnGuardarCuadrante', false);
            $('#modalCuadrante').modal('hide');
            // aviso: lo que hizo una regla al cambiar (p. ej. evaluaciones de competencias de operarios inactivadas)
            mxToast((data.aviso ? data.aviso + '. ' : 'Cambio guardado. ') + 'Recuerde publicar la configuración.');
            guardarEnCache(data);
            dibujarConfiguracion();
            cargarPanel();
            break;
        case 'actualizarConteoMatriz':
            mxBotonCargando('#btnConteo', false);
            loaderClose();
            mxToast('Conteo actualizado.');
            guardarEnCache(data);
            dibujarMatriz();
            break;
        case 'publicarConfiguracion':
            mxBotonCargando('#btnPublicar', false);
            mxToast('Configuración publicada.');
            cargarPeriodos(data);
            break;
        case 'duplicarPeriodo':
            mxBotonCargando('#btnDuplicar', false);
            mxToast('Período duplicado como programado.');
            periodoId = String(data.periodoId);
            cargarPeriodos(data.panel);
            break;
        case 'activarPeriodo':
        case 'desactivarPeriodo':
        case 'eliminarPeriodo':
            loaderClose();
            mxToast({activarPeriodo: 'Período abierto.', desactivarPeriodo: 'Período cerrado.', eliminarPeriodo: 'Período eliminado.'}[response[PARAM_ACCION_NAME]]);
            if (response[PARAM_ACCION_NAME] === 'eliminarPeriodo') {
                periodoId = null;
            }
            cargarPanel();
            break;
        case 'listarHistorialConfiguracion':
            dibujarHistorial(data || []);
            break;
    }
}

function cargarPanel() {
    loaderShow();
    ax.setAccion("obtenerPanelConfiguracion");
    ax.consumir();
}

function cargarConfiguracion(id) {
    loaderShow();
    ax.setAccion("obtenerConfiguracionPeriodo");
    ax.addParamTmp("periodoId", id);
    ax.consumir();
}

function guardarEnCache(configuracion) {
    configuraciones[String(configuracion.periodoId)] = configuracion;
}

function periodoPorId(id) {
    return $.grep(periodos, function (p) {
        return String(p.id) === String(id);
    })[0];
}

function nombrePeriodo(p) {
    return p.anio + (parseInt(p.numero, 10) > 1 ? '-' + p.numero : '');
}

/* 3. Indicadores y tarjetas de períodos -------------------------------------------------------- */
function cargarPeriodos(data) {
    periodos = data.periodos || [];
    modelos = data.modelos || [];

    var abierto = $.grep(periodos, function (p) {
        return p.estado == 1;
    })[0];
    if (!periodoPorId(periodoId)) {
        periodoId = abierto ? String(abierto.id) : (periodos[0] ? String(periodos[0].id) : null);
    }

    dibujarIndicadoresPanel(abierto);
    llenarCombos();
    dibujarTarjetasPeriodos();
    if (periodoId) {
        seleccionarPeriodo(periodoId);
    }
}

function dibujarIndicadoresPanel(abierto) {
    $('#indPeriodos').text(periodos.length);
    $('#indAnios').text($.map(periodos.slice().reverse(), nombrePeriodo).join(', ') || ' ');
    $('#indModeloActivo').text(abierto ? abierto.modelo_evaluacion : 'Sin período abierto');
    $('#indPeriodoActivo').html(abierto ? 'Período ' + escaparHtml(nombrePeriodo(abierto)) + ' <span class="mx-chip verde">Activo</span>' : '&nbsp;');
}

function llenarCombos() {
    var opciones = $.map(periodos, function (p) {
        return {value: String(p.id), text: nombrePeriodo(p) + ' · ' + p.modelo_evaluacion + ' (' + (ESTADOS_PERIODO[p.estado] || {}).texto + ')'};
    });
    mxSelectOpciones('#cboPeriodo', opciones, periodoId || '');
    mxSelectOpciones('#cboModeloEvaluacion', $.map(modelos, function (m) {
        return {value: String(m.id), text: m.descripcion};
    }), undefined);

    var cortas = $.map(periodos, function (p) {
        return {value: String(p.id), text: nombrePeriodo(p)};
    });
    var otro = $.grep(periodos, function (p) {
        return String(p.id) !== String(periodoId);
    })[0];
    mxSelectOpciones('#cboComparaA', cortas, $('#cboComparaA').val() || periodoId || '');
    mxSelectOpciones('#cboComparaB', cortas, $('#cboComparaB').val() || (otro ? String(otro.id) : ''));
}

function dibujarTarjetasPeriodos() {
    if (periodos.length === 0) {
        $('#listaPeriodos').html('<div class="mx-vacio" style="grid-column: 1 / -1;"><i class="fa fa-calendar-o"></i>Aún no hay períodos. Cree el primero con "Nuevo período".</div>');
        return;
    }
    $('#listaPeriodos').html($.map(periodos, function (p) {
        var estado = ESTADOS_PERIODO[p.estado] || {texto: p.estado_periodo, clase: ''};
        var modelo = DESCRIPCION_MODELO[p.componente_desempenio] || {texto: '', componentes: ''};
        return '<button type="button" class="pe-periodo' + (String(p.id) === String(periodoId) ? ' seleccionado' : '') + '" data-id="' + parseInt(p.id, 10) + '">' +
            '<div class="mx-flex"><span class="pe-anio">' + escaparHtml(nombrePeriodo(p)) + '</span>' +
            '<span class="mx-chip ' + estado.clase + '" style="margin-left: auto;">' + escaparHtml(estado.texto) + '</span></div>' +
            '<div class="pe-modelo">' + escaparHtml(p.modelo_evaluacion) + '</div>' +
            '<small class="mx-texto-tenue">' + escaparHtml(modelo.texto) + '</small>' +
            '<div class="pe-componentes">' + modelo.componentes + '</div></button>';
    }).join(''));
}

/* 4. Período seleccionado: datos, estado y eliminación ------------------------------------------------ */
function seleccionarPeriodo(id) {
    periodoId = String(id);
    var p = periodoPorId(periodoId);
    if (!p) {
        return;
    }
    mxSelectValor('#cboPeriodo', periodoId);
    $('#listaPeriodos .pe-periodo').removeClass('seleccionado').filter('[data-id="' + parseInt(periodoId, 10) + '"]').addClass('seleccionado');

    setFecha('#txtFechaInicio', p.fecha_inicio);
    setFecha('#txtFechaFin', p.fecha_fin);
    mxSelectValor('#cboModeloEvaluacion', p.modelo_evaluacion_id);
    dibujarEstado(p);
    dibujarPublicacion(p);
    $('#btnEliminarPeriodo').toggle(p.estado != 1);
    $('#tituloMatriz').text('Vista previa: Matriz 9Box ' + nombrePeriodo(p));
    mxSelectValor('#cboComparaA', periodoId);

    if (configuraciones[periodoId]) {
        dibujarConfiguracion();
    } else {
        cargarConfiguracion(periodoId);
    }
}

/** Fecha aaaa-mm-dd del servidor a dd/mm/aaaa en el campo (y en su calendario). */
function setFecha(selector, fechaIso) {
    var texto = String(fechaIso || '').replace(/^(\d{4})-(\d{2})-(\d{2}).*$/, '$3/$2/$1');
    var campo = $(selector)[0];
    if (campo && campo._flatpickr) {
        campo._flatpickr.setDate(texto, false, 'd/m/Y');
    } else {
        $(selector).val(texto);
    }
}

function dibujarEstado(p) {
    var estado = ESTADOS_PERIODO[p.estado] || {texto: p.estado_periodo, clase: ''};
    var accion = {
        1: '<button type="button" class="mx-enlace" onclick="cambiarEstadoPeriodo(\'desactivar\')">Cerrar período</button>',
        3: '<button type="button" class="mx-enlace" onclick="cambiarEstadoPeriodo(\'activar\')">Reabrir</button>',
        4: '<button type="button" class="mx-enlace" onclick="cambiarEstadoPeriodo(\'activar\')">Abrir ahora</button>'
    }[p.estado] || '';
    $('#estadoPeriodo').html('<span class="mx-chip ' + estado.clase + '">● ' + escaparHtml(estado.texto) + '</span>' + accion);
}

function dibujarPublicacion(p) {
    var publicada = p.configuracion_estado === 'PUBLICADA';
    var huboPublicacion = !isEmpty(p.fecha_publicacion);
    $('#indPublicacion').text(huboPublicacion ? p.fecha_publicacion : 'Sin publicar');
    $('#indPublicacionEstado').html(publicada ? '<span class="mx-chip verde">Publicada</span>'
        : (huboPublicacion ? '<span class="mx-chip ambar">Cambios sin publicar</span>' : '<span class="mx-chip">Borrador</span>'));
    $('#indPublicacionUsuario').text(huboPublicacion && p.usuario_publicacion ? 'Por ' + p.usuario_publicacion + ' · período ' + nombrePeriodo(p) : 'Período ' + nombrePeriodo(p));
}

function guardarPeriodoSeleccionado() {
    var p = periodoPorId(periodoId);
    if (!p) {
        return;
    }
    mxBotonCargando('#btnGuardarPeriodo', true);
    ax.setAccion("guardarPeriodo");
    ax.addParamTmp("idEditar", p.id);
    ax.addParamTmp("fecha_inicio", $.trim($('#txtFechaInicio').val()));
    ax.addParamTmp("fecha_fin", $.trim($('#txtFechaFin').val()));
    ax.addParamTmp("modeloEvaluacionId", $('#cboModeloEvaluacion').val());
    ax.consumir();
}

/** Usa las acciones anteriores activarPeriodo (abre y cierra el abierto) y desactivarPeriodo (cierra). */
function cambiarEstadoPeriodo(accion) {
    var p = periodoPorId(periodoId);
    var abierto = $.grep(periodos, function (x) {
        return x.estado == 1 && String(x.id) !== String(p.id);
    })[0];
    var texto = accion === 'activar'
        ? 'El período ' + nombrePeriodo(p) + ' quedará abierto' + (abierto ? ' y se cerrará el período ' + nombrePeriodo(abierto) : '') + '.'
        : 'El período ' + nombrePeriodo(p) + ' quedará cerrado.';
    mxConfirmar({titulo: accion === 'activar' ? '¿Abrir el período?' : '¿Cerrar el período?', texto: texto, boton: 'Sí, continuar'}).then(function (confirmado) {
        if (confirmado) {
            loaderShow();
            ax.setAccion(accion + "Periodo");
            ax.addParamTmp("id", p.id);
            ax.consumir();
        }
    });
}

function eliminarPeriodo() {
    var p = periodoPorId(periodoId);
    mxConfirmar({
        titulo: '¿Eliminar el período ' + nombrePeriodo(p) + '?',
        texto: 'Solo se puede eliminar si no tiene participantes ni evaluaciones.',
        boton: 'Sí, eliminar',
        peligro: true
    }).then(function (confirmado) {
        if (confirmado) {
            loaderShow();
            ax.setAccion("eliminarPeriodo");
            ax.addParamTmp("id", p.id);
            ax.consumir();
        }
    });
}

/* 5. Nuevo período, publicación y duplicado -------------------------------------------------------- */
function nuevoPeriodo() {
    $('#txtNuevoInicio, #txtNuevoFin').each(function () {
        if (this._flatpickr) {
            this._flatpickr.clear();
        }
    }).val('');
    $('#opcionesModeloNuevo').html($.map(modelos, function (m, i) {
        var modelo = DESCRIPCION_MODELO[m.componente_desempenio] || {texto: ''};
        return '<label class="pe-opcion' + (i === 0 ? ' seleccionado' : '') + '"><input type="radio" name="modeloNuevo" value="' + parseInt(m.id, 10) + '"' + (i === 0 ? ' checked' : '') + '>' +
            '<span><b>' + escaparHtml(m.descripcion) + '</b><small>' + escaparHtml(modelo.texto) + '</small></span></label>';
    }).join(''));
    $('#modalPeriodo input[name=estadoNuevo][value=0]').prop('checked', true).trigger('change');
    $('#modalPeriodo').modal('show');
}

function crearPeriodo() {
    var inicio = $.trim($('#txtNuevoInicio').val());
    var fin = $.trim($('#txtNuevoFin').val());
    if (isEmpty(inicio) || isEmpty(fin)) {
        mostrarAdvertencia('Ingrese la fecha de inicio y de fin.');
        return;
    }
    mxBotonCargando('#btnCrearPeriodo', true);
    ax.setAccion("guardarPeriodo");
    ax.addParamTmp("idEditar", null);
    ax.addParamTmp("fecha_inicio", inicio);
    ax.addParamTmp("fecha_fin", fin);
    ax.addParamTmp("modeloEvaluacionId", $('#opcionesModeloNuevo input:checked').val());
    ax.addParamTmp("abrir", $('#modalPeriodo input[name=estadoNuevo]:checked').val());
    ax.consumir();
}

function publicarConfiguracion() {
    var p = periodoPorId(periodoId);
    if (!p) {
        return;
    }
    mxConfirmar({
        titulo: '¿Publicar la configuración de ' + nombrePeriodo(p) + '?',
        texto: 'Quedará como la configuración vigente del período. Podrá seguir ajustándola y volver a publicarla.',
        boton: 'Sí, publicar'
    }).then(function (confirmado) {
        if (confirmado) {
            mxBotonCargando('#btnPublicar', true);
            ax.setAccion("publicarConfiguracion");
            ax.addParamTmp("periodoId", p.id);
            ax.consumir();
        }
    });
}

function duplicarPeriodo() {
    var p = periodoPorId(periodoId);
    if (!p) {
        return;
    }
    mxConfirmar({
        titulo: '¿Duplicar el período ' + nombrePeriodo(p) + '?',
        texto: 'Se creará el período del año siguiente como programado, con el mismo modelo, ejes, cuadrantes y reglas.',
        boton: 'Sí, duplicar'
    }).then(function (confirmado) {
        if (confirmado) {
            mxBotonCargando('#btnDuplicar', true);
            ax.setAccion("duplicarPeriodo");
            ax.addParamTmp("periodoId", p.id);
            ax.consumir();
        }
    });
}

/* 6. Ejes del 9Box y su composición --------------------------------------------------------------------- */
function dibujarConfiguracion() {
    var config = configuraciones[periodoId];
    if (!config) {
        return;
    }
    dibujarEjes(config.ejes, config.componentes || []);
    dibujarReglas();
    dibujarMatriz();
    dibujarComparativo();
    $('#indEjes').text(config.ejes.length);
    $('#indEjesNombres').text($.map(config.ejes, function (e) {
        return e.nombre;
    }).join(' y ') || ' ');
}

function dibujarEjes(ejes, componentes) {
    var iconos = {X: '<i class="fa fa-bar-chart" style="color: #d97706;"></i>', Y: '<i class="fa fa-users" style="color: #7c3aed;"></i>'};
    $('#ejes').html($.map(ejes, function (e) {
        var id = 'Eje' + e.eje;
        return '<div class="pe-eje" data-eje="' + escaparHtml(e.eje) + '">' +
            '<div class="pe-eje-titulo">' + (iconos[e.eje] || '') + 'Eje ' + escaparHtml(e.eje) + '</div>' +
            '<div class="mx-campo"><label for="txtNombre' + id + '">Nombre</label><input type="text" class="mx-control" id="txtNombre' + id + '" data-campo="nombre" maxlength="80" value="' + escaparHtml(e.nombre) + '"></div>' +
            '<div class="mx-campo"><label for="txtDescripcion' + id + '">Descripción</label><input type="text" class="mx-control" id="txtDescripcion' + id + '" data-campo="descripcion" maxlength="300" value="' + escaparHtml(e.descripcion || '') + '"></div>' +
            '<div class="pe-cortes">' +
            campoNumero(id, 'limite_medio', 'Medio desde', e.limite_medio) +
            campoNumero(id, 'limite_alto', 'Alto desde', e.limite_alto) +
            campoNumero(id, 'maximo', 'Máximo', e.maximo) +
            '</div>' + composicionEje(e.eje, componentes) + '</div>';
    }).join(''));
    actualizarSumas();
}

/**
 * Componentes del eje con su peso y si son obligatorios. Obligatorio: si falta su evaluación cuenta 0 y el resultado
 * queda pendiente. Opcional: si falta, su peso se reparte entre los demás componentes del eje.
 */
function composicionEje(eje, componentes) {
    var delEje = $.grep(componentes, function (c) {
        return c.eje === eje;
    });
    if (delEje.length === 0) {
        return '';
    }
    return '<div class="pe-composicion"><div class="pe-composicion-titulo">Composición <span class="pe-suma" data-eje="' + escaparHtml(eje) + '"></span></div>' +
        $.map(delEje, function (c) {
            var id = 'Componente' + parseInt(c.id, 10);
            return '<div class="pe-componente" data-id="' + parseInt(c.id, 10) + '">' +
                '<span data-tip="' + escaparHtml(c.descripcion || '') + '">' + escaparHtml(c.nombre) + '</span>' +
                '<input type="number" step="0.01" min="0" max="100" class="mx-control pe-peso" id="txtPeso' + id + '" data-eje="' + escaparHtml(eje) + '" value="' + parseFloat(c.peso) + '" aria-label="Peso % de ' + escaparHtml(c.nombre) + '">' +
                '<label class="mx-casilla" data-tip="Obligatorio: si falta su evaluación cuenta 0 y el resultado queda pendiente. Opcional: su peso se reparte entre los demás componentes.">' +
                '<input type="checkbox" class="pe-obligatorio"' + (c.obligatorio == 1 ? ' checked' : '') + '> Obligatorio</label></div>';
        }).join('') + '</div>';
}

/** Suma de pesos por eje; debe ser 100%. */
function actualizarSumas() {
    $('#ejes .pe-suma').each(function () {
        var suma = sumaPesos($(this).data('eje'));
        $(this).text('Suma: ' + suma + '%').toggleClass('error', Math.abs(suma - 100) > 0.001);
    });
}

function sumaPesos(eje) {
    var suma = 0;
    $('#ejes .pe-peso[data-eje="' + eje + '"]').each(function () {
        suma += parseFloat($(this).val()) || 0;
    });
    return Math.round(suma * 100) / 100;
}

function campoNumero(id, campo, etiqueta, valor) {
    return '<div class="mx-campo"><label for="txt' + campo + id + '">' + etiqueta + '</label>' +
        '<input type="number" step="0.01" min="0" class="mx-control" id="txt' + campo + id + '" data-campo="' + campo + '" value="' + parseFloat(valor) + '"></div>';
}

function guardarEjes() {
    var ejes = $('#ejes .pe-eje').map(function () {
        var eje = {eje: $(this).data('eje')};
        $(this).find('[data-campo]').each(function () {
            eje[$(this).data('campo')] = $.trim($(this).val());
        });
        return eje;
    }).get();
    var ejeInvalido = $.grep(['X', 'Y'], function (eje) {
        return $('#ejes .pe-peso[data-eje="' + eje + '"]').length > 0 && Math.abs(sumaPesos(eje) - 100) > 0.001;
    })[0];
    if (ejeInvalido) {
        mostrarAdvertencia('Los pesos de la composición del eje ' + ejeInvalido + ' deben sumar 100% (suman ' + sumaPesos(ejeInvalido) + '%).');
        return;
    }
    mxBotonCargando('#btnGuardarEjes', true);
    ax.setAccion("guardarEjesPeriodo");
    ax.addParamTmp("periodoId", periodoId);
    ax.addParamTmp("ejes", ejes);
    ax.consumir();
}

function guardarComponentes() {
    var componentes = $('#ejes .pe-componente').map(function () {
        return {id: $(this).data('id'), peso: $.trim($(this).find('.pe-peso').val()), obligatorio: $(this).find('.pe-obligatorio').is(':checked') ? 1 : 0};
    }).get();
    ax.setAccion("guardarComponentesPeriodo");
    ax.addParamTmp("periodoId", periodoId);
    ax.addParamTmp("componentes", componentes);
    ax.consumir();
}

/* 7. Reglas del período ------------------------------------------------------------------------------- */
function dibujarReglas() {
    var config = configuraciones[periodoId];
    if (!config || config.reglas.length === 0) {
        $('#reglas').html('<div class="mx-vacio"><i class="fa fa-list-alt"></i>No hay reglas configurables.</div>');
        return;
    }
    $('#reglas').html($.map(config.reglas, function (r) {
        var id = parseInt(r.id, 10);
        return '<div class="pe-regla"><span class="pe-regla-icono"><i class="fa ' + escaparHtml(r.icono || 'fa-check') + '"></i></span>' +
            '<span><b>' + escaparHtml(r.nombre) + '</b><small>' + escaparHtml(r.descripcion || '') + '</small></span>' +
            '<label class="mx-interruptor" aria-label="' + escaparHtml(r.nombre) + '"><input type="checkbox" data-id="' + id + '"' + (r.activo == 1 ? ' checked' : '') + '><span></span></label></div>';
    }).join(''));
}

function guardarRegla(reglaId, activo) {
    ax.setAccion("guardarReglaPeriodo");
    ax.addParamTmp("periodoId", periodoId);
    ax.addParamTmp("reglaId", reglaId);
    ax.addParamTmp("activo", activo ? 1 : 0);
    ax.consumir();
}

/* 8. Matriz 9Box ------------------------------------------------------------------------------------------ */
/**
 * Matriz con la orientación del período (nbFilas, vistas/com/util/nine_box.js): el eje vertical de alto (arriba) a
 * bajo y el horizontal de bajo (izquierda) a alto. Talento Humano: desempeño en vertical y potencial en horizontal.
 */
function dibujarMatriz() {
    var config = configuraciones[periodoId];
    if (!config) {
        return;
    }
    var html = '<div class="pe-eje-y">' + escaparHtml(nbEjeVertical(config).nombre) + '</div>';
    $.each(nbFilas(config), function (i, fila) {
        html += '<div class="pe-nivel-y" style="grid-row: ' + (i + 1) + ';">' + NIVELES_EJE[fila.nivel] + '</div>';
        $.each(fila.celdas, function (j, celda) {
            html += celdaMatriz(celda.cuadrante, i + 1, j + 3);
        });
    });
    for (var nivel = 1; nivel <= 3; nivel++) {
        html += '<div class="pe-nivel-x" style="grid-column: ' + (nivel + 2) + ';">' + NIVELES_EJE[nivel] + '</div>';
    }
    html += '<div class="pe-eje-x">' + escaparHtml(nbEjeHorizontal(config).nombre) + ' →</div>';
    $('#matriz').html(html);
    $('#cboOrientacion').val(nbCodigoVertical(config));

    var conConteo = config.cuadrantes.length && config.cuadrantes[0].fecha_calculo;
    $('#lblConteo').text(conConteo ? 'Conteo del ' + config.cuadrantes[0].fecha_calculo + '.' : 'Aún no se cuenta a los evaluados de este período.');
}

function celdaMatriz(c, fila, columna) {
    if (!c) {
        return '<div style="grid-row: ' + fila + '; grid-column: ' + columna + ';"></div>';
    }
    var color = '#' + c.color;
    return '<div class="pe-celda" tabindex="0" role="button" data-codigo="' + escaparHtml(c.codigo) + '" data-tip="' + escaparHtml(c.recomendacion || c.titulo) + '"' +
        ' style="grid-row: ' + fila + '; grid-column: ' + columna + '; background: ' + color + '55; border-top: 4px solid ' + color + ';">' +
        '<span>' + escaparHtml(nbEtiqueta(c)) + '</span>' +
        '<span class="pe-total"><i class="fa fa-users mx-texto-tenue"></i> ' + (c.total === null ? '–' : mxNumero(c.total)) + '</span>' +
        '<small>' + escaparHtml(c.codigo) + '</small></div>';
}

function editarCuadrante(codigo) {
    var c = $.grep(configuraciones[periodoId].cuadrantes, function (x) {
        return x.codigo === codigo;
    })[0];
    cuadranteEditar = c.codigo;
    $('#tituloModalCuadrante span').text('Cuadrante ' + c.codigo + ' · desempeño ' + NIVELES_EJE[c.nivel_desempenio].toLowerCase() + ', potencial ' + NIVELES_EJE[c.nivel_potencial].toLowerCase());
    $('#txtCuadranteTitulo').val(c.titulo);
    $('#txtCuadranteRecomendacion').val(c.recomendacion || '');
    $('#txtCuadranteColor').val('#' + c.color.toLowerCase());
    $('#modalCuadrante').modal('show');
}

function guardarCuadrante() {
    mxBotonCargando('#btnGuardarCuadrante', true);
    ax.setAccion("guardarCuadrantePeriodo");
    ax.addParamTmp("periodoId", periodoId);
    ax.addParamTmp("codigo", cuadranteEditar);
    ax.addParamTmp("titulo", $('#txtCuadranteTitulo').val());
    ax.addParamTmp("recomendacion", $('#txtCuadranteRecomendacion').val());
    ax.addParamTmp("color", $('#txtCuadranteColor').val());
    ax.consumir();
}

/** Eje que va en vertical en la matriz del período ('X' desempeño, como la matriz de Talento Humano, o 'Y' potencial). */
function guardarOrientacion() {
    ax.setAccion("guardarOrientacionMatriz");
    ax.addParamTmp("periodoId", periodoId);
    ax.addParamTmp("ejeVertical", $('#cboOrientacion').val());
    ax.consumir();
}

function actualizarConteo() {
    mxBotonCargando('#btnConteo', true);
    loaderShow();
    ax.setAccion("actualizarConteoMatriz");
    ax.addParamTmp("periodoId", periodoId);
    ax.consumir();
}

/* 9. Comparativo entre períodos ---------------------------------------------------------------------------- */
function dibujarComparativo() {
    var ids = [$('#cboComparaA').val(), $('#cboComparaB').val()];
    var faltante = $.grep(ids, function (id) {
        return !isEmpty(id) && !configuraciones[id];
    })[0];
    if (faltante) {
        ax.setAccion("obtenerConfiguracionComparar");
        ax.addParamTmp("periodoId", faltante);
        ax.consumir();
        return;
    }
    var columnas = $.map(ids, function (id) {
        var p = periodoPorId(id);
        return p ? {periodo: p, config: configuraciones[id]} : null;
    });
    if (columnas.length === 0) {
        $('#tablaComparativo').html('<tbody><tr><td class="mx-vacio">Seleccione dos períodos.</td></tr></tbody>');
        return;
    }

    var filas = [
        ['Modelo de evaluación', function (c) {
            return escaparHtml(c.periodo.modelo_evaluacion);
        }],
        ['Estado', function (c) {
            var e = ESTADOS_PERIODO[c.periodo.estado] || {texto: c.periodo.estado_periodo, clase: ''};
            return '<span class="mx-chip ' + e.clase + '">' + escaparHtml(e.texto) + '</span>';
        }],
        ['Eje X', function (c) {
            return describirEje(c.config, 'X');
        }],
        ['Eje Y', function (c) {
            return describirEje(c.config, 'Y');
        }],
        ['Eje vertical de la matriz', function (c) {
            return escaparHtml(nbEjeVertical(c.config).nombre);
        }]
    ];
    $.each(columnas[0].config.reglas, function (i, regla) {
        filas.push([escaparHtml(regla.nombre), function (c) {
            var r = $.grep(c.config.reglas, function (x) {
                return x.id === regla.id;
            })[0];
            return r && r.activo == 1 ? '<i class="fa fa-check-circle mx-texto-verde"></i>' : '<i class="fa fa-times-circle mx-texto-tenue"></i>';
        }]);
    });
    filas.push(['Configuración', function (c) {
        return c.periodo.configuracion_estado === 'PUBLICADA' ? '<span class="mx-chip verde">Publicada</span>' : '<span class="mx-chip">Borrador</span>';
    }]);

    var html = '<thead><tr><th>Aspecto</th>' + $.map(columnas, function (c) {
        return '<th>' + escaparHtml(nombrePeriodo(c.periodo)) + '</th>';
    }).join('') + '</tr></thead><tbody>';
    $.each(filas, function (i, fila) {
        html += '<tr><td>' + fila[0] + '</td>' + $.map(columnas, function (c) {
            return '<td>' + fila[1](c) + '</td>';
        }).join('') + '</tr>';
    });
    $('#tablaComparativo').html(html + '</tbody>');
}

function describirEje(config, eje) {
    var e = $.grep(config.ejes, function (x) {
        return x.eje === eje;
    })[0];
    if (!e) {
        return '-';
    }
    var composicion = $.map($.grep(config.componentes || [], function (c) {
        return c.eje === eje && parseFloat(c.peso) > 0;
    }), function (c) {
        return escaparHtml(c.nombre) + ' ' + parseFloat(c.peso) + '%';
    }).join(' + ');
    return escaparHtml(e.nombre) + '<br><small class="mx-texto-tenue">' + (composicion ? composicion + ' · ' : '') + 'cortes ' +
        parseFloat(e.limite_medio) + ' / ' + parseFloat(e.limite_alto) + ' / ' + parseFloat(e.maximo) + '</small>';
}

/* 10. Historial ------------------------------------------------------------------------------------------------ */
function abrirHistorial() {
    $('#tablaHistorial tbody').html('<tr><td colspan="5" class="mx-vacio"><i class="fa fa-circle-o-notch fa-spin"></i>Cargando...</td></tr>');
    $('#modalHistorial').modal('show');
    ax.setAccion("listarHistorialConfiguracion");
    ax.consumir();
}

function dibujarHistorial(datos) {
    var acciones = {CREADO: 'Período creado', EDITADO: 'Período editado', EJES: 'Ejes', COMPOSICION: 'Composición', CUADRANTE: 'Cuadrante', REGLA: 'Regla',
        MATRIZ: 'Orientación de la matriz', PUBLICADO: 'Publicación', DUPLICADO: 'Duplicado'};
    if (datos.length === 0) {
        $('#tablaHistorial tbody').html('<tr><td colspan="5" class="mx-vacio"><i class="fa fa-inbox"></i>Aún no hay cambios registrados.</td></tr>');
        return;
    }
    $('#tablaHistorial tbody').html($.map(datos, function (h) {
        return '<tr><td style="white-space: nowrap;">' + escaparHtml(h.fecha) + '</td><td>' + escaparHtml(h.periodo) + '</td>' +
            '<td><span class="mx-chip azul">' + escaparHtml(acciones[h.accion] || h.accion) + '</span></td>' +
            '<td>' + escaparHtml(h.detalle || '') + '</td><td>' + escaparHtml(h.usuario || '-') + '</td></tr>';
    }).join(''));
}
