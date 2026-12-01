/*
 * Configuración PDI (Configuración > Configuración PDI): por período, habilitación y elegibilidad (cuadrantes del
 * 9Box o niveles de la evaluación de funciones), pesos de las dimensiones 70-20-10, plazo de seguimiento y documentos.
 * "Guardar configuración" guarda de una vez la habilitación, la elegibilidad, los pesos y los días entre seguimientos;
 * mientras haya cambios sin guardar se muestra el aviso y se confirma antes de cambiar de período. Los documentos se
 * guardan al momento (tienen su propio botón).
 *
 * Secciones:
 *   1. Estado y arranque
 *   2. Respuestas del servidor
 *   3. Elegibilidad y dimensiones
 *   4. Seguimiento del plan: días máximos entre seguimientos
 *   5. Documentos
 */

/* 1. Estado y arranque ------------------------------------------------------------------- */
var datos = null;
var criterio = 'CUADRANTE';
var seleccion = {CUADRANTE: [], FUNCION: []};
var sinGuardar = false;
var documento = null;

$(document).ready(function () {
    ax.setSuccess("successConfiguracionPdi");
    mxTooltips('.mx-page');
    mxSelect('#cboPeriodo', {placeholder: 'Período'});

    $('#cboPeriodo').on('change', function () {
        var elegido = $(this).val();
        if (!datos || isEmpty(elegido) || String(elegido) === String(datos.periodoId)) {
            return;
        }
        if (!sinGuardar) {
            cargar(elegido);
            return;
        }
        mxConfirmar({titulo: '¿Cambiar de período sin guardar?', texto: 'Se perderán los cambios de la configuración que no guardó.', boton: 'Sí, cambiar', peligro: true}).then(function (confirmado) {
            if (confirmado) {
                cargar(elegido);
            } else {
                mxSelectOpciones('#cboPeriodo', $.map(datos.periodos, function (p) {
                    return {value: String(p.id), text: pdNombrePeriodo(p)};
                }), String(datos.periodoId));
            }
        });
    });
    // Cualquier cambio de la configuración (no de documentos, que se guardan al momento) queda pendiente
    $('#chkHabilitado, input[name=criterio]').on('change', marcarSinGuardar);
    $('#txtDiasSeguimiento').on('input', marcarSinGuardar);
    $('#tablaDimensiones').on('input', 'input', marcarSinGuardar);
    $('#listaValores').on('click', '.pd-valor', marcarSinGuardar);
    $('input[name=criterio]').on('change', function () {
        criterio = $(this).val();
        dibujarElegibilidad();
    });
    $('#listaValores').on('click', '.pd-valor', function () {
        var valor = String($(this).data('valor'));
        var lista = seleccion[criterio];
        var posicion = lista.indexOf(valor);
        posicion === -1 ? lista.push(valor) : lista.splice(posicion, 1);
        dibujarElegibilidad();
    });
    $('#tablaDimensiones').on('input', '.pd-peso-dimension', sumarPesos);
    $('#txtDiasSeguimiento').on('input', dibujarEjemploSeguimiento);

    cargar(null);
});

/* 2. Respuestas del servidor ---------------------------------------------------------------- */
function successConfiguracionPdi(response) {
    loaderClose();
    $.each(['#btnGuardar', '#btnSubir'], function (i, boton) {
        mxBotonCargando(boton, false);
    });
    if (response.status !== 'ok') {
        return;
    }
    switch (response[PARAM_ACCION_NAME]) {
        case 'obtenerConfiguracion':
            mostrar(response.data);
            break;
        case 'guardarConfiguracion':
            mxToast(response.data.configuracion.habilitado ? 'Configuración guardada: PDI habilitado en el período.' : 'Configuración guardada: PDI no habilitado en el período.');
            mostrar(response.data);
            break;
        case 'subirDocumento':
        case 'eliminarDocumento':
            mxToast('Documentos actualizados.');
            limpiarDocumento();
            datos.documentos = response.data.documentos;
            dibujarDocumentos(datos.documentos);
            break;
        case 'descargarDocumento':
            descargarArchivoBase64(response.data.nombre, response.data.base64);
            break;
    }
}

function cargar(periodoId) {
    loaderShow();
    ax.setAccion('obtenerConfiguracion');
    ax.addParamTmp('periodoId', periodoId);
    ax.consumir();
}

/** Muestra el aviso de cambios sin guardar. */
function marcarSinGuardar() {
    sinGuardar = true;
    $('#lblSinGuardar').show();
}

function mostrar(data) {
    datos = data;
    sinGuardar = false;
    $('#lblSinGuardar').hide();
    if (!data.periodoId) {
        mostrarAdvertencia('No hay períodos configurados.');
        return;
    }
    mxSelectOpciones('#cboPeriodo', $.map(data.periodos, function (p) {
        return {value: String(p.id), text: pdNombrePeriodo(p)};
    }), String(data.periodoId));
    var c = data.configuracion;
    $('#chkHabilitado').prop('checked', !!c.habilitado);
    criterio = c.criterio;
    seleccion = {CUADRANTE: [], FUNCION: []};
    seleccion[criterio] = c.valores.slice();
    $('input[name=criterio][value=' + criterio + ']').prop('checked', true);
    dibujarElegibilidad();
    dibujarDimensiones(data.dimensiones);
    $('#txtDiasSeguimiento').attr('max', data.diasSeguimientoMaximo).val(c.diasSeguimiento);
    dibujarEjemploSeguimiento();
    dibujarDocumentos(data.documentos);
    $('#lblFormatos').text('.' + PD_EXTENSIONES.join(', .') + ' (máx. ' + data.tamanoMaximoMb + ' MB)');
    mxIniciarZonaCargaUnaVez();
}

/* 3. Elegibilidad y dimensiones -------------------------------------------------------------- */
function opcionesCriterio() {
    if (criterio === 'FUNCION') {
        return $.map(datos.escalaFunciones, function (n) {
            return {valor: String(n.valor), titulo: n.nombre, detalle: 'Desde ' + pdNumero(n.porcentaje) + '%', color: n.color};
        });
    }
    return $.map(datos.cuadrantes, function (c) {
        return {valor: c.codigo, titulo: c.codigo + ' · ' + c.titulo, detalle: '', color: c.color};
    });
}

function dibujarElegibilidad() {
    $('.pd-criterio[data-criterio]').each(function () {
        $(this).toggleClass('seleccionado', $(this).data('criterio') === criterio);
    });
    var opciones = opcionesCriterio();
    $('#lblValores').text(criterio === 'FUNCION' ? 'Niveles de la escala de funciones elegibles' : 'Cuadrantes del 9Box elegibles');
    $('#listaValores').html(opciones.length === 0
        ? '<p class="pd-vacio">' + (criterio === 'FUNCION' ? 'Configure la escala en Funciones por puesto.' : 'Configure el 9Box del período en Configuración por período.') + '</p>'
        : $.map(opciones, function (o) {
            var activo = seleccion[criterio].indexOf(o.valor) !== -1;
            return '<button type="button" class="pd-valor' + (activo ? ' seleccionado' : '') + '" data-valor="' + escaparHtml(o.valor) + '" aria-pressed="' + activo + '"' +
                ' style="background: #' + escaparHtml(o.color) + ';"><b>' + escaparHtml(o.titulo) + '</b>' + escaparHtml(o.detalle) + '</button>';
        }).join(''));
    var nombres = $.map($.grep(opciones, function (o) {
        return seleccion[criterio].indexOf(o.valor) !== -1;
    }), function (o) {
        return o.titulo;
    });
    $('#lblDisponible').html(nombres.length ? 'Disponible para resultados: <b>' + escaparHtml(nombres.join(' / ')) + '</b>' : 'Marque los resultados que habilitan el PDI.');
}

function dibujarDimensiones(dimensiones) {
    $('#tablaDimensiones').html($.map(dimensiones, function (d) {
        return '<tr data-id="' + parseInt(d.id, 10) + '">' +
            '<td><input type="text" class="mx-control pd-nombre-dimension" maxlength="80" value="' + escaparHtml(d.nombre) + '" aria-label="Nombre de la dimensión"></td>' +
            '<td><textarea class="mx-control pd-descripcion-dimension" maxlength="600" rows="3" aria-label="Descripción">' + escaparHtml(d.descripcion || '') + '</textarea></td>' +
            '<td><input type="number" class="mx-control pd-peso-dimension" min="0" max="100" step="0.5" value="' + pdNumero(d.peso) + '" aria-label="Peso"></td></tr>';
    }).join(''));
    sumarPesos();
}

function sumarPesos() {
    var total = 0;
    $('.pd-peso-dimension').each(function () {
        total += parseFloat($(this).val()) || 0;
    });
    total = Math.round(total * 100) / 100;
    $('#lblTotalPesos').text('Total ' + total + '%').toggleClass('mal', total !== 100);
}

function guardarConfiguracion() {
    var dimensiones = $('#tablaDimensiones tr').map(function () {
        return {id: $(this).data('id'), nombre: $(this).find('.pd-nombre-dimension').val(),
            descripcion: $(this).find('.pd-descripcion-dimension').val(), peso: $(this).find('.pd-peso-dimension').val()};
    }).get();
    mxBotonCargando('#btnGuardar', true);
    ax.setAccion('guardarConfiguracion');
    ax.addParamTmp('periodoId', datos.periodoId);
    ax.addParamTmp('habilitado', $('#chkHabilitado').is(':checked') ? 1 : 0);
    ax.addParamTmp('criterio', criterio);
    ax.addParamTmp('valores', seleccion[criterio]);
    ax.addParamTmp('dimensiones', dimensiones);
    ax.addParamTmp('diasSeguimiento', $('#txtDiasSeguimiento').val());
    ax.consumir();
}

/* 4. Seguimiento del plan ------------------------------------------------------------------------ */
/** Ejemplo del plazo: fecha límite del primer seguimiento de un plan aprobado hoy. */
function dibujarEjemploSeguimiento() {
    var dias = parseInt($('#txtDiasSeguimiento').val(), 10);
    if (!(dias >= 1)) {
        $('#lblEjemploSeguimiento').text('Ingrese un número de días entre 1 y ' + datos.diasSeguimientoMaximo + '.');
        return;
    }
    var limite = new Date();
    limite.setDate(limite.getDate() + dias);
    $('#lblEjemploSeguimiento').text('Ejemplo: un plan aprobado hoy debe registrar su primer seguimiento hasta el ' + textoFecha(limite) +
        '; cada seguimiento vuelve a contar ' + dias + ' días.');
}

function textoFecha(f) {
    return ('0' + f.getDate()).slice(-2) + '/' + ('0' + (f.getMonth() + 1)).slice(-2) + '/' + f.getFullYear();
}

/* 5. Documentos ----------------------------------------------------------------------------------- */
var zonaIniciada = false;

function mxIniciarZonaCargaUnaVez() {
    if (zonaIniciada) {
        return;
    }
    zonaIniciada = true;
    mxIniciarZonaCarga('#zonaDocumento', '#documentoElegido', function (archivo) {
        mxLeerBase64(archivo, function (base64) {
            documento = {name: archivo.name, base64: base64};
        });
    }, {extensiones: PD_EXTENSIONES, maximoMb: datos.tamanoMaximoMb});
}

function dibujarDocumentos(documentos) {
    $('#listaDocumentos').html(documentos.length === 0 ? '<p class="pd-vacio">Sin documentos cargados.</p>'
        : $.map(documentos, function (d) {
            return '<div class="pd-documento">' + pdIconoArchivo(d.nombre) + '<div><a onclick="descargarDocumento(' + parseInt(d.id, 10) + ')">' + escaparHtml(d.nombre) + '</a>' +
                pdTamano(d.tamano) + ' · ' + escaparHtml(d.fecha) + (d.periodo_id ? '' : ' · todos los períodos') + '</div>' +
                '<button type="button" class="mx-btn-icono peligro" data-tip="Quitar" aria-label="Quitar documento" onclick="eliminarDocumento(' + parseInt(d.id, 10) + ')"><i class="fa fa-trash-o"></i></button></div>';
        }).join(''));
}

function subirDocumento() {
    if (!documento) {
        mostrarAdvertencia('Seleccione el documento.');
        return;
    }
    mxBotonCargando('#btnSubir', true);
    ax.setAccion('subirDocumento');
    ax.addParamTmp('periodoId', datos.periodoId);
    ax.addParamTmp('archivo', documento);
    ax.addParamTmp('todos', $('#chkTodosPeriodos').is(':checked') ? 1 : 0);
    ax.consumir();
}

function limpiarDocumento() {
    documento = null;
    $('#fileDocumento').val('');
    $('#documentoElegido').hide();
    $('#chkTodosPeriodos').prop('checked', false);
}

function eliminarDocumento(id) {
    mxConfirmar({titulo: '¿Quitar el documento?', texto: 'Dejará de estar disponible en el PDI.', boton: 'Sí, quitar', peligro: true}).then(function (confirmado) {
        if (confirmado) {
            ax.setAccion('eliminarDocumento');
            ax.addParamTmp('periodoId', datos.periodoId);
            ax.addParamTmp('documentoId', id);
            ax.consumir();
        }
    });
}

function descargarDocumento(id) {
    ax.setAccion('descargarDocumento');
    ax.addParamTmp('documentoId', id);
    ax.consumir();
}
