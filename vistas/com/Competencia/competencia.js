/*
 * Competencias y niveles (Configuración > Competencias).
 *
 * Secciones:
 *   1. Estado y arranque
 *   2. Respuestas del servidor
 *   3. Indicadores y catálogo de niveles
 *   4. Diccionario: filtros, paginación y tabla
 *   5. Diccionario: panel de detalle
 *   6. Competencia: alta, edición y estado
 *   7. Niveles
 *   8. Categorías de puesto (definen el nivel)
 *   9. Asignación de categoría por puesto
 *   9b. Posiciones estratégicas de los puestos (solo Talento Humano)
 *  10. Historial de cambios (pestaña general y modal de un elemento)
 */

/* 1. Estado y arranque ----------------------------------------------------------------- */
var competencias = null;
var niveles = null;
var competenciasVisibles = [];
var competenciaSeleccionada = null;
var paginaDiccionario = 0;
var tamanioDiccionario = 5;
var idCompetenciaEditar = null;
var idNivelEditar = null;
var puestosNivel = [];
var puestosSeleccionados = {};
var tablaPuestos = null;
var puestosCargados = false;
/** Posiciones estratégicas: si el usuario las ve y marca (POSICIONES_ESTRATEGICAS_PERFILES; lo decide el servidor). */
var puedeMarcarPosiciones = false;
/** Interruptor que se está guardando ({input, valor}): si el servidor rechaza la marca, vuelve atrás. */
var marcaPendiente = null;
var archivoErroresPosiciones = null;
/** Columna de la marca en la tabla de puestos. */
var COLUMNA_POSICION = 5;
var categorias = [];
var idCategoriaEditar = null;
/** Jerarquías de evaluación (catálogo jerarquia_evaluacion de la base de datos). */
var jerarquias = [];
var tablaCategorias = null;
/** Historial: página y tamaño de la pestaña general y del modal de un elemento ({entidad, id, nombre}). */
var historialCargado = false;
var paginaHistorial = 0;
var tamanioHistorial = 10;
var elementoHistorial = null;
var paginaHistorialElemento = 0;
var tamanioHistorialElemento = 10;
/* Catálogos del historial: definidos antes del arranque, que los usa (iniciarHistorial). */
var HISTORIAL_ENTIDADES = {
    COMPETENCIA: {texto: 'Competencia', plural: 'Competencias', icono: 'fa-book'},
    NIVEL: {texto: 'Nivel de competencias', plural: 'Niveles de competencias', icono: 'fa-signal'},
    CATEGORIA: {texto: 'Nivel', plural: 'Niveles', icono: 'fa-tags'},
    PUESTO: {texto: 'Puesto', plural: 'Puestos (nivel y posición estratégica)', icono: 'fa-briefcase'}
};
var HISTORIAL_ACCIONES = {
    CREAR: {texto: 'Registró', color: 'verde', icono: 'fa-plus'},
    EDITAR: {texto: 'Editó', color: 'azul', icono: 'fa-pencil'},
    ACTIVAR: {texto: 'Activó', color: 'verde', icono: 'fa-toggle-on'},
    DESACTIVAR: {texto: 'Desactivó', color: 'ambar', icono: 'fa-toggle-off'},
    ELIMINAR: {texto: 'Eliminó', color: 'rojo', icono: 'fa-trash-o'},
    ASIGNAR: {texto: 'Cambió el nivel', color: 'violeta', icono: 'fa-exchange'}
};
/** Valores más largos que esto (definiciones, descripciones de nivel) se comparan en dos bloques: antes y después. */
var HISTORIAL_TEXTO_LARGO = 60;

$(document).ready(function () {
    ax.setSuccess("successCompetencia");
    mxIniciarPestanas('#pestanasCompetencia', function (panel) {
        if (panel === 'panelAsignacion' && !puestosCargados) {
            listarPuestosNivel();
        }
        if (panel === 'panelHistorial' && !historialCargado) {
            cargarHistorial();
        }
    });
    mxTooltips('.mx-page');
    mxTooltips('#modalHistorialElemento');
    mxContador('#txtDefinicion', '#cntDefinicion', 800);
    iniciarDiccionario();
    iniciarAsignacion();
    iniciarHistorial();

    cargarResumen();
    listarDiccionario();
});

function iniciarDiccionario() {
    mxSelect('#cboFiltroCategoria');
    mxSelect('#cboCategoria', {
        create: true,
        createOnBlur: true,
        placeholder: 'Seleccione o escriba un tipo de competencia',
        render: {option_create: function (data, escapar) {
            return '<div class="create">Agregar <b>' + escapar(data.input) + '</b></div>';
        }}
    });
    $('#txtBuscarCompetencia').on('input', mxRetrasar(filtrarDiccionario, 200));
    $('#cboFiltroCategoria, #cboFiltroEstadoCompetencia').on('change', filtrarDiccionario);
    $('#tablaDiccionario').on('click', 'tbody tr[data-id]', function () {
        seleccionarCompetencia($(this).data('id'));
    });
}

function iniciarAsignacion() {
    mxSelect('#cboFiltroNivelPuesto');
    mxSelect('#cboCategoriaNivel', {placeholder: 'Seleccione el nivel de competencias'});
    mxSelect('#cboCategoriaJerarquia', {placeholder: 'Seleccione la jerarquía'});
    mxSelect('#cboFiltroCategoriaPuesto');
    mxSelect('#cboFiltroEmpresaPuesto');
    mxSelect('#cboCategoriaMasiva');
    mxSelect('#cboFiltroPosicionPuesto');
    $('#txtBuscarPuesto').on('input', mxRetrasar(function () {
        filtrarPuestos(false);
    }, 200));
    $('#cboFiltroNivelPuesto, #cboFiltroCategoriaPuesto, #cboFiltroEmpresaPuesto, #cboFiltroPosicionPuesto').on('change', function () {
        filtrarPuestos(false);
    });
    $('#tablaPuestos').on('change', '.cp-marca input', function () {
        marcarPosicion($(this));
    });
    $('#filePosiciones').on('change', function () {
        importarPosiciones(this.files[0]);
    });
    $('#tablaPuestos').on('change', '.cp-check-puesto', function () {
        marcarPuesto($(this).val(), this.checked);
        actualizarBarraMasiva();
    }).on('change', 'select.cp-select-categoria', function () {
        // Solo el select real (Tom Select copia la clase a su contenedor)
        var puesto = tablaPuestos.row($(this).closest('tr')).data();
        if (!isEmpty($(this).val()) && String($(this).val()) !== String(puesto.categoria_id)) {
            asignarCategoria([$(this).data('id')], $(this).val());
        }
    });
    $('#chkTodosPuestos').on('change', function () {
        var marcar = this.checked;
        $.each(tablaPuestos ? tablaPuestos.rows().data().toArray() : [], function (i, p) {
            marcarPuesto(p.id, marcar);
        });
        $('#tablaPuestos .cp-check-puesto').prop('checked', marcar);
        actualizarBarraMasiva();
    });
}

/* 2. Respuestas del servidor -------------------------------------------------------------- */
function successCompetencia(response) {
    if (response.status !== 'ok') {
        loaderClose();
        $.each(['#btnGuardarCompetencia', '#btnGuardarNivel', '#btnGuardarCategoria', '#btnAsignarCategoriaMasivo', '#btnExportar',
            '#btnExportarPosiciones', '#btnImportarPosiciones', '#btnMarcarPosiciones', '#btnDesmarcarPosiciones'], function (i, boton) {
            mxBotonCargando(boton, false);
        });
        $('.cp-hist-cargando').replaceWith(vacioHistorial('No se pudo cargar el historial.'));
        $('#filePosiciones').val('');
        revertirMarcaPendiente();
        return;
    }
    var accion = response[PARAM_ACCION_NAME];
    switch (accion) {
        case 'obtenerResumen':
            dibujarResumen(response.data);
            break;
        case 'listarDiccionario':
            cargarCompetencias(response.data || []);
            loaderClose();
            break;
        case 'guardarDiccionario':
            mxBotonCargando('#btnGuardarCompetencia', false);
            $('#modalCompetencia').modal('hide');
            mxToast(response.data[0].vout_mensaje);
            competenciaSeleccionada = parseInt(response.data[0].vout_id, 10);
            refrescar();
            break;
        case 'activarCompetencia':
        case 'desactivarCompetencia':
        case 'eliminarCompetencia':
            loaderClose();
            mxToast({activarCompetencia: 'Competencia activada.', desactivarCompetencia: 'Competencia desactivada.',
                eliminarCompetencia: 'Competencia eliminada.'}[accion]);
            if (accion === 'eliminarCompetencia') {
                competenciaSeleccionada = null;
            }
            refrescar();
            break;
        case 'guardarNivel':
            mxBotonCargando('#btnGuardarNivel', false);
            $('#modalNivel').modal('hide');
            mxToast(response.data[0].vout_mensaje);
            refrescar();
            break;
        case 'listarPuestosNivel':
            cargarPuestos(response.data || {});
            loaderClose();
            break;
        case 'marcarPosicionEstrategica':
            confirmarMarcas(response.data);
            break;
        case 'exportarPosicionesEstrategicas':
            mxBotonCargando('#btnExportarPosiciones', false);
            descargarArchivoBase64(response.data.nombre, response.data.base64);
            break;
        case 'importarPosicionesEstrategicas':
            mxBotonCargando('#btnImportarPosiciones', false);
            $('#filePosiciones').val('');
            mostrarResultadoPosiciones(response.data);
            actualizarTrasMarcar();
            break;
        case 'guardarCategoria':
            mxBotonCargando('#btnGuardarCategoria', false);
            $('#modalCategoria').modal('hide');
            mxToast(response.data[0].vout_mensaje);
            refrescar();
            break;
        case 'cambiarEstadoCategoria':
            mxToast(response.data[0].vout_mensaje);
            refrescar();
            break;
        case 'asignarCategoriaPuestos':
            mxBotonCargando('#btnAsignarCategoriaMasivo', false);
            loaderClose();
            mxToast('Nivel asignado a ' + response.data[0].vout_filas + ' puesto(s).');
            limpiarSeleccion();
            cargarResumen();
            listarPuestosNivel();
            break;
        case 'exportarDiccionario':
            mxBotonCargando('#btnExportar', false);
            descargarArchivoBase64(response.data.nombre, response.data.base64);
            break;
        case 'listarUsuariosHistorial':
            cargarUsuariosHistorial(response.data || []);
            break;
        case 'listarHistorial':
            dibujarHistorial(response.data);
            break;
        case 'listarHistorialElemento':
            dibujarHistorialElemento(response.data);
            break;
    }
}

function refrescar() {
    cargarResumen();
    listarDiccionario();
    if (puestosCargados) {
        listarPuestosNivel();
    }
    if (historialCargado) {
        cargarHistorial();
    }
}

function cargarResumen() {
    ax.setAccion("obtenerResumen");
    ax.consumir();
}

function listarDiccionario() {
    loaderShow();
    ax.setAccion("listarDiccionario");
    ax.consumir();
}

function listarPuestosNivel() {
    loaderShow();
    ax.setAccion("listarPuestosNivel");
    ax.consumir();
}

/* 3. Indicadores y catálogo de niveles ------------------------------------------------------ */
function dibujarResumen(data) {
    var r = data.resumen || {};
    niveles = data.niveles || [];

    $('#indActivas').text(mxNumero(r.activas));
    $('#indTotal').text(mxNumero(r.total));
    $('#indNiveles').text(mxNumero(r.niveles));
    $('#indPuestosConNivel').text(mxNumero(r.puestos_con_nivel));
    $('#indPuestos').text(mxNumero(r.puestos));
    $('#indConNivel').text(mxNumero(r.colaboradores_con_nivel));
    $('#indColaboradores').text(mxNumero(r.colaboradores));
    $('#indConNivelPct').text(mxPorcentaje(r.colaboradores_con_nivel, r.colaboradores) + '%');
    $('#indUltima').text(r.ultima_actualizacion || 'Sin cambios');
    $('#indUltimoUsuario').text(r.ultimo_usuario ? 'Realizada por ' + r.ultimo_usuario : ' ');

    var opcionesNivel = $.map(niveles, function (n) {
        return {value: String(n.id), text: 'Nivel ' + n.numero + ' - ' + n.nombre + ' (' + n.grado + ')'};
    });
    mxSelectOpciones('#cboFiltroNivelPuesto', opcionesNivel.concat([{value: 'ninguno', text: 'Sin nivel de competencias'}]), undefined, 'Todos los niveles de competencias');
    mxSelectOpciones('#cboCategoriaNivel', opcionesNivel, undefined, '');
    jerarquias = data.jerarquias || [];
    mxSelectOpciones('#cboCategoriaJerarquia', $.map(jerarquias, function (j) {
        return {value: String(j.valor), text: j.nombre};
    }), undefined, '');
    cargarCategorias(data.categorias || []);

    dibujarNiveles();
    dibujarCategorias();
    dibujarDiccionario();
    if (puestosCargados) {
        filtrarPuestos(true);
    }
}

/** Categorías de puesto: las activas alimentan el filtro, la asignación masiva y el combo de cada fila. */
function cargarCategorias(lista) {
    categorias = lista;
    var opciones = $.map(categoriasActivas(), function (c) {
        return {value: String(c.id), text: c.descripcion};
    });
    mxSelectOpciones('#cboCategoriaMasiva', opciones, undefined, 'Seleccione el nivel');
    mxSelectOpciones('#cboFiltroCategoriaPuesto', opciones.concat([{value: 'ninguna', text: 'Sin nivel'}]), undefined, 'Todos los niveles');
}

function categoriasActivas() {
    return $.grep(categorias, function (c) {
        return String(c.estado) === '1';
    });
}

function nivelPorId(id) {
    return $.grep(niveles || [], function (n) {
        return String(n.id) === String(id);
    })[0];
}

/* 4. Diccionario: filtros, paginación y tabla ---------------------------------------------------- */
function cargarCompetencias(datos) {
    competencias = datos;
    var categorias = {};
    $.each(competencias, function (i, c) {
        c.busqueda = mxNormalizar([c.descripcion, c.definicion, c.categoria, c.valor1, c.valor2, c.valor3, c.valor4, c.valor5].join(' '));
        if (!isEmpty(c.categoria)) {
            categorias[c.categoria] = true;
        }
    });
    var opciones = $.map(Object.keys(categorias).sort(), function (c) {
        return {value: c, text: c};
    });
    mxSelectOpciones('#cboFiltroCategoria', opciones.concat([{value: 'ninguna', text: 'Sin tipo'}]), undefined, 'Todos los tipos');
    mxSelectOpciones('#cboCategoria', opciones, undefined, '');
    aplicarFiltrosDiccionario();
    irAPaginaDeSeleccion();
    dibujarDiccionario();
}

/** Cambio de filtros: vuelve a la primera página. */
function filtrarDiccionario() {
    aplicarFiltrosDiccionario();
    paginaDiccionario = 0;
    dibujarDiccionario();
}

function aplicarFiltrosDiccionario() {
    var texto = mxNormalizar($.trim($('#txtBuscarCompetencia').val()));
    var categoria = $('#cboFiltroCategoria').val();
    var estado = $('#cboFiltroEstadoCompetencia').val();
    competenciasVisibles = $.grep(competencias || [], function (c) {
        return (texto === '' || c.busqueda.indexOf(texto) !== -1)
            && (isEmpty(categoria) || (categoria === 'ninguna' ? isEmpty(c.categoria) : c.categoria === categoria))
            && (estado === '' || String(c.estado) === estado);
    });
}

function dibujarDiccionario() {
    if (competencias === null || niveles === null) {
        return;
    }
    dibujarCabeceraDiccionario();

    var inicio = paginaDiccionario * tamanioDiccionario;
    var pagina = competenciasVisibles.slice(inicio, inicio + tamanioDiccionario);
    if (pagina.length === 0) {
        $('#tablaDiccionario tbody').html('<tr><td colspan="' + (2 + niveles.length) + '"><div class="mx-vacio"><i class="fa fa-search"></i>No hay competencias con esos filtros.</div></td></tr>');
    } else {
        $('#tablaDiccionario tbody').html($.map(pagina, function (c, i) {
            return filaDiccionario(c, inicio + i + 1);
        }).join(''));
    }

    paginaDiccionario = mxPaginador('#paginadorDiccionario', competenciasVisibles.length, paginaDiccionario, tamanioDiccionario,
        function (paginaNueva, tamanioNuevo) {
            paginaDiccionario = paginaNueva;
            tamanioDiccionario = tamanioNuevo;
            seleccionarPrimeraDePagina();
            dibujarDiccionario();
        });

    if (!competenciaEnPagina()) {
        seleccionarPrimeraDePagina();
    }
    marcarFilaSeleccionada();
    dibujarDetalle();
}

function dibujarCabeceraDiccionario() {
    var cabecera = '<tr><th style="width: 34px;">#</th><th>Competencia</th>';
    $.each(niveles, function (i, n) {
        cabecera += '<th class="cp-col-nivel cp-nivel-' + n.numero + '">Nivel ' + n.numero +
            '<small>' + escaparHtml(n.nombre) + '</small><small>(' + escaparHtml(n.grado) + ')</small>' +
            (n.verbo ? '<span class="mx-chip">' + escaparHtml(n.verbo) + '</span>' : '') + '</th>';
    });
    $('#tablaDiccionario thead').html(cabecera + '</tr>');
}

function filaDiccionario(c, numero) {
    var html = '<tr data-id="' + parseInt(c.id, 10) + '">' +
        '<td>' + numero + '</td>' +
        '<td><div class="mx-celda-principal"' + (c.definicion ? ' data-tip="' + escaparHtml(c.definicion) + '"' : '') + '>' + escaparHtml(c.descripcion) + '</div>' +
        (c.categoria ? '<small class="mx-texto-tenue">' + escaparHtml(c.categoria) + '</small>' : '') +
        (c.estado == 1 ? '' : ' <span class="mx-chip">Inactiva</span>') + '</td>';
    $.each(niveles, function (j, n) {
        var valor = c['valor' + n.numero];
        html += '<td><div class="cp-texto">' + (isEmpty(valor) ? '<span class="mx-texto-tenue">-</span>' : escaparHtml(valor)) + '</div></td>';
    });
    return html + '</tr>';
}

function indiceSeleccion() {
    for (var i = 0; i < competenciasVisibles.length; i++) {
        if (String(competenciasVisibles[i].id) === String(competenciaSeleccionada)) {
            return i;
        }
    }
    return -1;
}

/** Indica si la competencia seleccionada está en la página que se muestra. */
function competenciaEnPagina() {
    var indice = indiceSeleccion();
    return indice >= paginaDiccionario * tamanioDiccionario && indice < (paginaDiccionario + 1) * tamanioDiccionario;
}

function seleccionarPrimeraDePagina() {
    var primera = competenciasVisibles[paginaDiccionario * tamanioDiccionario];
    competenciaSeleccionada = primera ? primera.id : null;
}

/** Tras recargar, muestra la página donde está la competencia seleccionada (ej. la recién guardada). */
function irAPaginaDeSeleccion() {
    var indice = indiceSeleccion();
    if (indice >= 0) {
        paginaDiccionario = Math.floor(indice / tamanioDiccionario);
    }
}

function marcarFilaSeleccionada() {
    $('#tablaDiccionario tbody tr').removeClass('seleccionada');
    $('#tablaDiccionario tbody tr[data-id="' + parseInt(competenciaSeleccionada, 10) + '"]').addClass('seleccionada');
}

function seleccionarCompetencia(id) {
    competenciaSeleccionada = id;
    marcarFilaSeleccionada();
    dibujarDetalle();
}

/** Anterior / siguiente del panel de detalle; cambia de página si hace falta. */
function moverSeleccion(paso) {
    var nuevo = indiceSeleccion() + paso;
    if (nuevo < 0 || nuevo >= competenciasVisibles.length) {
        return;
    }
    competenciaSeleccionada = competenciasVisibles[nuevo].id;
    var pagina = Math.floor(nuevo / tamanioDiccionario);
    if (pagina !== paginaDiccionario) {
        paginaDiccionario = pagina;
        dibujarDiccionario();
    } else {
        marcarFilaSeleccionada();
        dibujarDetalle();
    }
}

function competenciaPorId(id) {
    return $.grep(competencias || [], function (c) {
        return String(c.id) === String(id);
    })[0];
}

/* 5. Diccionario: panel de detalle ---------------------------------------------------------- */
function dibujarDetalle() {
    var c = competenciaPorId(competenciaSeleccionada);
    if (!c) {
        $('#panelDetalle').html('<div class="mx-vacio"><i class="fa fa-info-circle"></i>Seleccione una competencia para ver su detalle.</div>');
        return;
    }
    $('#panelDetalle').html(detalleNavegacion() + detalleCabecera(c) + detalleDefinicion(c) + detalleNiveles(c));
}

function detalleNavegacion() {
    var indice = indiceSeleccion();
    return '<div class="cp-detalle-nav">' +
        '<button type="button" class="mx-btn-icono" data-tip="Anterior" aria-label="Anterior" onclick="moverSeleccion(-1)"' + (indice <= 0 ? ' disabled' : '') + '><i class="fa fa-angle-left"></i></button>' +
        '<span>Competencia ' + (indice + 1) + ' de ' + competenciasVisibles.length + '</span>' +
        '<button type="button" class="mx-btn-icono" data-tip="Siguiente" aria-label="Siguiente" onclick="moverSeleccion(1)"' + (indice >= competenciasVisibles.length - 1 ? ' disabled' : '') + '><i class="fa fa-angle-right"></i></button>' +
        '</div>';
}

function detalleCabecera(c) {
    var id = parseInt(c.id, 10);
    var activa = c.estado == 1;
    return '<div class="mx-flex" style="align-items: flex-start;"><h3 style="flex: 1;">' + escaparHtml(c.descripcion) + '</h3>' +
        (activa ? '<span class="mx-chip verde">● Activa</span>' : '<span class="mx-chip">Inactiva</span>') + '</div>' +
        '<div class="mx-flex" style="margin: 8px 0 4px; flex-wrap: wrap;">' +
        '<button type="button" class="mx-btn chico" onclick="editarCompetencia(' + id + ')"><i class="fa fa-pencil"></i> Editar</button>' +
        '<button type="button" class="mx-btn chico neutro" onclick="abrirHistorialElemento(\'COMPETENCIA\', ' + id + ')"><i class="fa fa-history"></i> Historial</button>' +
        (activa
            ? '<button type="button" class="mx-btn chico neutro" onclick="cambiarEstadoCompetencia(' + id + ', \'desactivar\')"><i class="fa fa-toggle-off"></i> Desactivar</button>'
            : '<button type="button" class="mx-btn chico neutro" onclick="cambiarEstadoCompetencia(' + id + ', \'activar\')"><i class="fa fa-toggle-on"></i> Activar</button>') +
        '<button type="button" class="mx-btn-icono peligro" data-tip="Eliminar" aria-label="Eliminar" onclick="cambiarEstadoCompetencia(' + id + ', \'eliminar\')"><i class="fa fa-trash-o"></i></button>' +
        '</div>';
}

function detalleDefinicion(c) {
    return '<div class="cp-seccion">Definición</div>' +
        '<div style="font-size: 12.5px; color: var(--mx-texto-2); line-height: 1.5;">' +
        (escaparHtml(c.definicion) || '<span class="mx-texto-tenue">Sin definición.</span>') + '</div>';
}

function detalleNiveles(c) {
    var html = '<div class="cp-seccion">Niveles de desarrollo</div>';
    $.each(niveles, function (i, n) {
        var valor = c['valor' + n.numero];
        html += '<details class="cp-nivel-item cp-nivel-' + n.numero + '"' + (i === 0 ? ' open' : '') + '><summary>' +
            '<span class="cp-numero">' + n.numero + '</span><span><b class="mx-negrita">Nivel ' + n.numero + '</b><br>' +
            '<small class="mx-texto-tenue">' + escaparHtml(n.nombre) + ' (' + escaparHtml(n.grado) + ')</small></span>' +
            '<i class="fa fa-angle-right"></i></summary><p>' +
            (isEmpty(valor) ? '<span class="mx-texto-tenue">Sin descripción para este nivel.</span>' : escaparHtml(valor)) + '</p></details>';
    });
    return html;
}

/* 6. Competencia: alta, edición y estado ------------------------------------------------------ */
function dibujarCamposNiveles() {
    $('#camposNiveles').html($.map(niveles || [], function (n) {
        return '<div class="col-md-6 mx-campo cp-nivel-' + n.numero + '"><label for="txtValor' + n.numero + '">' +
            '<span class="cp-numero">' + n.numero + '</span>Nivel ' + n.numero + ' - ' + escaparHtml(n.nombre) + ' (' + escaparHtml(n.grado) + ')</label>' +
            '<textarea class="mx-control" id="txtValor' + n.numero + '" maxlength="800" rows="3"></textarea></div>';
    }).join(''));
}

function nuevaCompetencia() {
    abrirCompetencia(null);
}

function editarCompetencia(id) {
    abrirCompetencia(competenciaPorId(id));
}

function abrirCompetencia(c) {
    dibujarCamposNiveles();
    idCompetenciaEditar = c ? c.id : null;
    $('#tituloModalCompetencia span').text(c ? 'Editar competencia' : 'Nueva competencia');
    $('#txtNombreCompetencia').val(c ? c.descripcion : '');
    $('#txtPuntos').val(c && c.puntos !== null ? parseFloat(c.puntos) : '');
    $('#txtDefinicion').val(c ? (c.definicion || '') : '').trigger('input');

    var categoria = $('#cboCategoria')[0].tomselect;
    if (categoria && c && !isEmpty(c.categoria)) {
        categoria.addOption({value: c.categoria, text: c.categoria});
    }
    mxSelectValor('#cboCategoria', c ? (c.categoria || '') : '');

    $.each(niveles || [], function (i, n) {
        $('#txtValor' + n.numero).val(c ? (c['valor' + n.numero] || '') : '');
    });
    $('#modalCompetencia').modal('show');
}

function guardarCompetencia() {
    if (isEmpty($.trim($('#txtNombreCompetencia').val()))) {
        mostrarAdvertencia('Ingrese el nombre de la competencia.');
        return;
    }
    var valores = [];
    for (var i = 1; i <= 5; i++) {
        valores.push($('#txtValor' + i).length ? $('#txtValor' + i).val() : '');
    }
    mxBotonCargando('#btnGuardarCompetencia', true);
    ax.setAccion("guardarDiccionario");
    ax.addParamTmp("idEditar", idCompetenciaEditar);
    ax.addParamTmp("descripcion", $('#txtNombreCompetencia').val());
    ax.addParamTmp("categoria", $('#cboCategoria').val());
    ax.addParamTmp("definicion", $('#txtDefinicion').val());
    ax.addParamTmp("puntos", $('#txtPuntos').val());
    ax.addParamTmp("valores", valores);
    ax.consumir();
}

/** Usa las acciones anteriores del mantenedor: activarCompetencia, desactivarCompetencia y eliminarCompetencia. */
function cambiarEstadoCompetencia(id, accion) {
    var textos = {
        activar: ['¿Activar la competencia?', 'Volverá a estar disponible para las evaluaciones.', 'Sí, activar'],
        desactivar: ['¿Desactivar la competencia?', 'No se podrá elegir en nuevas evaluaciones; las ya registradas se conservan.', 'Sí, desactivar'],
        eliminar: ['¿Eliminar la competencia?', 'Dejará de mostrarse en el diccionario. Las evaluaciones ya registradas se conservan.', 'Sí, eliminar']
    };
    mxConfirmar({titulo: textos[accion][0], texto: textos[accion][1], boton: textos[accion][2], peligro: accion === 'eliminar'}).then(function (confirmado) {
        if (confirmado) {
            loaderShow();
            ax.setAccion(accion + "Competencia");
            ax.addParamTmp("id", id);
            ax.consumir();
        }
    });
}

function exportarDiccionario() {
    mxBotonCargando('#btnExportar', true);
    ax.setAccion("exportarDiccionario");
    ax.consumir();
}

/* 7. Niveles ------------------------------------------------------------------------------------ */
function dibujarNiveles() {
    $('#listaNiveles').html($.map(niveles || [], function (n) {
        return '<div class="cp-tarjeta cp-nivel-' + n.numero + '">' +
            '<div class="mx-flex"><span class="cp-numero">' + n.numero + '</span><h4 style="flex: 1;">' + escaparHtml(n.nombre) + '</h4></div>' +
            '<div class="mx-flex" style="flex-wrap: wrap;"><span class="mx-chip" style="background: var(--cp-suave); color: var(--cp-color);">' + escaparHtml(n.grado) + '</span>' +
            (n.verbo ? '<span class="mx-texto-tenue">Verbo clave: <b>' + escaparHtml(n.verbo) + '</b></span>' : '') +
            '<span class="mx-texto-tenue" data-tip="Color en la evaluación de competencias"><i class="fa fa-circle" style="color: #' + escaparHtml(n.color) + ';"></i> Valor ' + n.numero + ' en la evaluación</span></div>' +
            (n.descripcion ? '<div style="font-size: 12.5px; color: var(--mx-texto-2);">' + escaparHtml(n.descripcion) + '</div>' : '') +
            '<div style="font-size: 12px;" class="mx-texto-tenue">Niveles: <b>' + escaparHtml(nombresCategoriasDeNivel(n.id) || 'ninguna') + '</b></div>' +
            '<div class="cp-pie"><span><i class="fa fa-briefcase"></i> ' + mxNumero(n.puestos) + ' puestos</span>' +
            '<span><i class="fa fa-users"></i> ' + mxNumero(n.colaboradores) + ' colaboradores</span>' +
            '<span class="mx-derecha"><button type="button" class="mx-btn-icono" data-tip="Historial de cambios" aria-label="Historial de cambios" onclick="abrirHistorialElemento(\'NIVEL\', ' + parseInt(n.id, 10) + ')"><i class="fa fa-history"></i></button>' +
            '<button type="button" class="mx-btn-icono" data-tip="Editar nivel" aria-label="Editar nivel" onclick="editarNivel(' + parseInt(n.id, 10) + ')"><i class="fa fa-pencil"></i></button></span></div>' +
            '</div>';
    }).join(''));
}

function nombresCategoriasDeNivel(nivelId) {
    return $.map($.grep(categoriasActivas(), function (c) {
        return String(c.nivel_competencia_id) === String(nivelId);
    }), function (c) {
        return c.descripcion;
    }).join(', ');
}

function editarNivel(id) {
    var n = nivelPorId(id);
    idNivelEditar = n.id;
    $('#tituloModalNivel span').text('Editar nivel ' + n.numero);
    $('#txtNivelNombre').val(n.nombre);
    $('#txtNivelGrado').val(n.grado);
    $('#txtNivelVerbo').val(n.verbo || '');
    $('#txtNivelDescripcion').val(n.descripcion || '');
    $('#txtNivelColor').val('#' + (n.color || '5B8DEF'));
    $('#modalNivel').modal('show');
}

function guardarNivel() {
    mxBotonCargando('#btnGuardarNivel', true);
    ax.setAccion("guardarNivel");
    ax.addParamTmp("id", idNivelEditar);
    ax.addParamTmp("nombre", $('#txtNivelNombre').val());
    ax.addParamTmp("grado", $('#txtNivelGrado').val());
    ax.addParamTmp("verbo", $('#txtNivelVerbo').val());
    ax.addParamTmp("descripcion", $('#txtNivelDescripcion').val());
    ax.addParamTmp("color", $('#txtNivelColor').val());
    ax.consumir();
}

/* 8. Categorías de puesto (definen el nivel) ---------------------------------------------------- */
function dibujarCategorias() {
    if (tablaCategorias) {
        tablaCategorias.clear().rows.add(categorias).draw(false);
        return;
    }
    tablaCategorias = mxTabla('#tablaCategorias', {
        "data": categorias,
        "ordering": false,
        "language": $.extend({}, MX_IDIOMA_TABLA, {"sInfo": "Mostrando _START_ a _END_ de _TOTAL_ niveles"}),
        "columns": [
            {"data": "descripcion", "render": function (data) {
                return '<div class="mx-celda-principal">' + escaparHtml(data) + '</div>';
            }},
            {"data": "nivel_competencia_id", "render": renderNivel},
            {"data": "jerarquia_nombre", "render": function (data) {
                return data ? escaparHtml(data) : '<span class="mx-texto-rojo">Sin definir</span>';
            }},
            {"data": "puestos", "render": mxNumero},
            {"data": "colaboradores", "render": mxNumero},
            {"data": "evaluaciones", "render": mxNumero},
            {"data": "estado", "render": function (data) {
                return String(data) === '1' ? '<span class="mx-chip verde">Activo</span>' : '<span class="mx-chip">Inactivo</span>';
            }},
            {"data": "id", "render": function (data, type, row) {
                var id = parseInt(data, 10);
                return '<button type="button" class="mx-btn-icono" data-tip="Editar" aria-label="Editar" onclick="editarCategoria(' + id + ')"><i class="fa fa-pencil"></i></button>' +
                    '<button type="button" class="mx-btn-icono" data-tip="Historial de cambios" aria-label="Historial de cambios" onclick="abrirHistorialElemento(\'CATEGORIA\', ' + id + ')"><i class="fa fa-history"></i></button>' +
                    (String(row.estado) === '1'
                        ? '<button type="button" class="mx-btn-icono" data-tip="Desactivar" aria-label="Desactivar" onclick="cambiarEstadoCategoria(' + id + ', 2)"><i class="fa fa-toggle-on mx-texto-verde"></i></button>'
                        : '<button type="button" class="mx-btn-icono" data-tip="Activar" aria-label="Activar" onclick="cambiarEstadoCategoria(' + id + ', 1)"><i class="fa fa-toggle-off"></i></button>');
            }}
        ]
    });
}

/** Chip del nivel de competencias (del nivel del puesto, tabla categoria). */
function renderNivel(nivelId) {
    var n = nivelPorId(nivelId);
    return n
        ? '<span class="mx-chip cp-nivel-' + n.numero + '" style="background: var(--cp-suave); color: var(--cp-color);" data-tip="' + escaparHtml(n.nombre) + '">Nivel ' + n.numero + ' - ' + escaparHtml(n.grado) + '</span>'
        : '<span class="mx-chip ambar">Sin nivel de competencias</span>';
}

function categoriaPorId(id) {
    return $.grep(categorias, function (c) {
        return String(c.id) === String(id);
    })[0];
}

function nuevaCategoria() {
    abrirCategoria(null);
}

function editarCategoria(id) {
    abrirCategoria(categoriaPorId(id));
}

function abrirCategoria(categoria) {
    idCategoriaEditar = categoria ? categoria.id : null;
    $('#tituloModalCategoria span').text(categoria ? 'Editar nivel' : 'Nuevo nivel');
    $('#txtCategoriaNombre').val(categoria ? categoria.descripcion : '');
    mxSelectValor('#cboCategoriaNivel', categoria ? categoria.nivel_competencia_id : '');
    mxSelectValor('#cboCategoriaJerarquia', categoria ? categoria.jerarquia : '');
    $('#lblCategoriaImpacto').text(categoria && parseInt(categoria.puestos, 10) > 0
        ? 'Al cambiar el nivel de competencias, sus ' + categoria.puestos + ' puestos y ' + categoria.colaboradores + ' colaboradores toman el nuevo nivel de competencias.'
        : '\u00a0');
    $('#modalCategoria').modal('show');
}

function guardarCategoria() {
    if (isEmpty($.trim($('#txtCategoriaNombre').val())) || isEmpty($('#cboCategoriaNivel').val()) || isEmpty($('#cboCategoriaJerarquia').val())) {
        mostrarAdvertencia('Ingrese el nombre y seleccione el nivel de competencias y la jerarquía.');
        return;
    }
    mxBotonCargando('#btnGuardarCategoria', true);
    ax.setAccion("guardarCategoria");
    ax.addParamTmp("idEditar", idCategoriaEditar);
    ax.addParamTmp("descripcion", $('#txtCategoriaNombre').val());
    ax.addParamTmp("nivelId", $('#cboCategoriaNivel').val());
    ax.addParamTmp("jerarquia", $('#cboCategoriaJerarquia').val());
    ax.consumir();
}

function cambiarEstadoCategoria(id, estado) {
    var categoria = categoriaPorId(id);
    mxConfirmar({
        titulo: (estado === 1 ? '¿Activar' : '¿Desactivar') + ' el nivel ' + categoria.descripcion + '?',
        texto: estado === 1 ? 'Volverá a estar disponible para los puestos.' : 'Solo se puede desactivar si no tiene puestos activos.',
        boton: estado === 1 ? 'Sí, activar' : 'Sí, desactivar',
        peligro: estado !== 1
    }).then(function (confirmado) {
        if (confirmado) {
            ax.setAccion("cambiarEstadoCategoria");
            ax.addParamTmp("id", id);
            ax.addParamTmp("estado", estado);
            ax.consumir();
        }
    });
}

/* 9. Asignación de categoría por puesto --------------------------------------------------------- */
/** Datos recargados tras asignar: se conserva la página para seguir editando en el mismo lugar. */
/** data: {puestos, posicionesEstrategicas (si el usuario ve y marca las posiciones estratégicas)}. */
function cargarPuestos(data) {
    var recarga = puestosCargados;
    puestosNivel = data.puestos || [];
    puestosCargados = true;
    mostrarPosiciones(data.posicionesEstrategicas === true);
    contarPosiciones();
    var empresas = {};
    $.each(puestosNivel, function (i, p) {
        p.busqueda = mxNormalizar(p.descripcion + ' ' + (p.empresa || ''));
        if (!isEmpty(p.empresa)) {
            empresas[p.empresa] = true;
        }
    });
    mxSelectOpciones('#cboFiltroEmpresaPuesto', $.map(Object.keys(empresas).sort(), function (e) {
        return {value: e, text: e};
    }), undefined, 'Todas las empresas');
    filtrarPuestos(recarga);
}

function filtrarPuestos(conservarPagina) {
    if (!puestosCargados) {
        return;
    }
    var texto = mxNormalizar($.trim($('#txtBuscarPuesto').val()));
    var nivel = $('#cboFiltroNivelPuesto').val();
    var categoria = $('#cboFiltroCategoriaPuesto').val();
    var empresa = $('#cboFiltroEmpresaPuesto').val();
    var posicion = puedeMarcarPosiciones ? String($('#cboFiltroPosicionPuesto').val() || '') : '';
    var datos = $.grep(puestosNivel, function (p) {
        return (texto === '' || p.busqueda.indexOf(texto) !== -1)
            && (isEmpty(nivel) || (nivel === 'ninguno' ? isEmpty(p.nivel_competencia_id) : String(p.nivel_competencia_id) === nivel))
            && (isEmpty(categoria) || (categoria === 'ninguna' ? isEmpty(p.categoria_id) : String(p.categoria_id) === categoria))
            && (isEmpty(empresa) || p.empresa === empresa)
            && (posicion === '' || String(parseInt(p.posicion_estrategica, 10) === 1 ? 1 : 0) === posicion);
    });
    $('#chkTodosPuestos').prop('checked', false);
    dibujarTablaPuestos(datos, conservarPagina === true);
}

function dibujarTablaPuestos(datos, conservarPagina) {
    if (tablaPuestos) {
        tablaPuestos.clear().rows.add(datos).draw(!conservarPagina);
        return;
    }
    tablaPuestos = mxTabla('#tablaPuestos', {
        "data": datos,
        "ordering": false,
        // Solo se construyen las filas de la página visible; sus combos se vuelven Tom Select al dibujarse
        "deferRender": true,
        "drawCallback": iniciarCombosCategoria,
        "language": $.extend({}, MX_IDIOMA_TABLA, {"sInfo": "Mostrando _START_ a _END_ de _TOTAL_ puestos"}),
        "columns": [
            {"data": "id", "render": function (data) {
                return '<input type="checkbox" class="cp-check-puesto" value="' + parseInt(data, 10) + '"' + (puestosSeleccionados[String(data)] ? ' checked' : '') + ' aria-label="Seleccionar puesto">';
            }},
            {"data": "descripcion", "render": function (data, type, row) {
                return '<div class="mx-celda-principal">' + escaparHtml(data) + '</div><small class="mx-texto-tenue">' + escaparHtml(row.empresa || 'Sin empresa') + '</small>';
            }},
            {"data": "categoria_id", "render": renderSelectCategoria},
            {"data": "colaboradores", "render": function (data) {
                return mxNumero(data);
            }},
            {"data": "nivel_competencia_id", "render": renderNivel},
            {"data": "posicion_estrategica", "render": renderMarca, "visible": puedeMarcarPosiciones}
        ]
    });
}

/** La categoría es obligatoria (como en la pantalla anterior): "Sin categoría" solo se muestra, no se puede elegir. */
function renderSelectCategoria(data, type, row) {
    var html = '<select class="mx-control cp-select-categoria" data-id="' + parseInt(row.id, 10) + '" aria-label="Nivel del puesto">' +
        (isEmpty(data) ? '<option value="" selected disabled>Sin nivel</option>' : '');
    var encontrada = isEmpty(data);
    $.each(categoriasActivas(), function (i, c) {
        var seleccionada = String(c.id) === String(data);
        encontrada = encontrada || seleccionada;
        html += '<option value="' + parseInt(c.id, 10) + '"' + (seleccionada ? ' selected' : '') + '>' + escaparHtml(c.descripcion) + '</option>';
    });
    if (!encontrada) {
        html += '<option value="' + parseInt(data, 10) + '" selected disabled>' + escaparHtml(row.categoria || 'Nivel inactivo') + '</option>';
    }
    return html + '</select>';
}

/** Convierte en Tom Select los combos de categoría de la página visible (los ya convertidos se conservan). */
function iniciarCombosCategoria() {
    $('#tablaPuestos select.cp-select-categoria').each(function () {
        mxSelect(this, {dropdownParent: 'body', placeholder: 'Sin nivel', maxOptions: null});
    });
}

function marcarPuesto(id, marcado) {
    if (marcado) {
        puestosSeleccionados[String(id)] = true;
    } else {
        delete puestosSeleccionados[String(id)];
    }
}

function actualizarBarraMasiva() {
    var cantidad = Object.keys(puestosSeleccionados).length;
    $('#lblSeleccionados').text(cantidad);
    $('#barraMasiva').toggleClass('visible', cantidad > 0);
}

function limpiarSeleccion() {
    puestosSeleccionados = {};
    $('#tablaPuestos .cp-check-puesto, #chkTodosPuestos').prop('checked', false);
    actualizarBarraMasiva();
}

function asignarCategoriaSeleccionados() {
    var ids = Object.keys(puestosSeleccionados);
    var categoria = $.grep(categoriasActivas(), function (c) {
        return String(c.id) === String($('#cboCategoriaMasiva').val());
    })[0];
    if (!categoria) {
        mostrarAdvertencia('Seleccione el nivel a asignar.');
        return;
    }
    mxConfirmar({titulo: '¿Asignar nivel a ' + ids.length + ' puesto(s)?', texto: categoria.descripcion, boton: 'Sí, asignar'}).then(function (confirmado) {
        if (confirmado) {
            mxBotonCargando('#btnAsignarCategoriaMasivo', true);
            asignarCategoria(ids, categoria.id);
        }
    });
}

function asignarCategoria(ids, categoriaId) {
    loaderShow();
    ax.setAccion("asignarCategoriaPuestos");
    ax.addParamTmp("cargos", ids);
    ax.addParamTmp("categoriaId", categoriaId);
    ax.consumir();
}

/* 9b. Posiciones estratégicas de los puestos (PosicionEstrategicaNegocio) -------------------------------
 * Solo para POSICIONES_ESTRATEGICAS_PERFILES (Talento Humano): la marca del puesto filtra a sus colaboradores en el
 * Tablero de seguimiento, el Reporte y el Gráfico Talento Humano. Se marca con el interruptor de cada puesto, con la
 * selección de varios (barra de selección) o con Excel (exportar, completar SÍ / NO e importar). */

function mostrarPosiciones(visible) {
    puedeMarcarPosiciones = visible;
    $('#seccionPosiciones, #filtroPosicionPuesto, .cp-posicion-masiva').toggleClass('mx-oculto', !visible);
    if (tablaPuestos) {
        tablaPuestos.column(COLUMNA_POSICION).visible(visible, false);
    }
}

function contarPosiciones() {
    var marcadas = $.grep(puestosNivel, function (p) {
        return parseInt(p.posicion_estrategica, 10) === 1;
    }).length;
    $('#lblPosicionesMarcadas').text(mxNumero(marcadas) + (marcadas === 1 ? ' puesto marcado' : ' puestos marcados'));
}

function renderMarca(data, type, row) {
    if (!puedeMarcarPosiciones) {
        return '';
    }
    var marcada = parseInt(data, 10) === 1;
    var ayuda = isEmpty(row.posicion_estrategica_fecha) ? (marcada ? 'Posición estratégica' : 'Marcar como posición estratégica')
        : (marcada ? 'Marcado' : 'Desmarcado') + ' el ' + row.posicion_estrategica_fecha + (row.posicion_estrategica_usuario ? ' por ' + row.posicion_estrategica_usuario : '');
    return '<div class="cp-marca" title="' + escaparHtml(ayuda) + '">' +
        '<label class="mx-interruptor" aria-label="Posición estratégica: ' + escaparHtml(row.descripcion) + '">' +
        '<input type="checkbox" data-id="' + parseInt(row.id, 10) + '"' + (marcada ? ' checked' : '') + '><span></span></label>' +
        (marcada ? '<span class="mx-chip violeta">Estratégica</span>' : '') + '</div>';
}

/** Interruptor de un puesto. */
function marcarPosicion($input) {
    marcaPendiente = {input: $input, valor: $input.is(':checked') ? 1 : 0};
    $input.prop('disabled', true);
    marcarPosiciones([parseInt($input.data('id'), 10)], marcaPendiente.valor);
}

/** Barra de selección: marca o quita la marca de los puestos seleccionados. */
function marcarSeleccionados(valor) {
    var ids = Object.keys(puestosSeleccionados);
    mxConfirmar({
        titulo: valor === 1 ? '¿Marcar ' + ids.length + ' puesto(s) como posición estratégica?' : '¿Quitar la marca de ' + ids.length + ' puesto(s)?',
        texto: valor === 1 ? 'Sus colaboradores entrarán en el filtro "Posiciones estratégicas" de los reportes de Talento Humano.'
            : 'Sus colaboradores dejarán de entrar en el filtro "Posiciones estratégicas".',
        boton: valor === 1 ? 'Sí, marcar' : 'Sí, quitar'
    }).then(function (confirmado) {
        if (confirmado) {
            mxBotonCargando(valor === 1 ? '#btnMarcarPosiciones' : '#btnDesmarcarPosiciones', true);
            marcarPosiciones(ids, valor);
        }
    });
}

function marcarPosiciones(ids, valor) {
    ax.setAccion("marcarPosicionEstrategica");
    ax.addParamTmp("cargos", ids);
    ax.addParamTmp("valor", valor);
    ax.consumir();
}

/** data: {puestos, cambios, valor}. */
function confirmarMarcas(data) {
    var masiva = marcaPendiente === null;
    marcaPendiente = null;
    mxBotonCargando('#btnMarcarPosiciones', false);
    mxBotonCargando('#btnDesmarcarPosiciones', false);
    mxToast(parseInt(data.cambios, 10) === 0 ? 'Los puestos ya tenían esa marca.'
        : (parseInt(data.valor, 10) === 1 ? 'Marcado como posición estratégica: ' : 'Marca quitada: ') + data.cambios + ' puesto(s).');
    if (masiva) {
        limpiarSeleccion();
    }
    actualizarTrasMarcar();
}

/** La lista, el contador, la última actualización y el historial (la marca queda en el historial del puesto). */
function actualizarTrasMarcar() {
    cargarResumen();
    listarPuestosNivel();
    if (historialCargado) {
        cargarHistorial();
    }
}

function revertirMarcaPendiente() {
    if (marcaPendiente) {
        marcaPendiente.input.prop('checked', marcaPendiente.valor !== 1).prop('disabled', false);
        marcaPendiente = null;
    }
}

function exportarPosiciones() {
    mxBotonCargando('#btnExportarPosiciones', true);
    ax.setAccion("exportarPosicionesEstrategicas");
    ax.consumir();
}

function elegirArchivoPosiciones() {
    $('#filePosiciones').val('').trigger('click');
}

function importarPosiciones(archivo) {
    if (!archivo) {
        return;
    }
    mxConfirmar({
        titulo: '¿Importar las posiciones estratégicas?',
        texto: archivo.name + ': se actualiza la marca de los puestos del archivo (SÍ = estratégica; NO o vacío = no estratégica). Los demás puestos no cambian.',
        boton: 'Sí, importar'
    }).then(function (confirmado) {
        if (!confirmado) {
            $('#filePosiciones').val('');
            return;
        }
        mxBotonCargando('#btnImportarPosiciones', true);
        mxLeerBase64(archivo, function (base64) {
            ax.setAccion("importarPosicionesEstrategicas");
            ax.addParamTmp("fileData", [{name: archivo.name, base64: base64}]);
            ax.consumir();
        });
    });
}

function mostrarResultadoPosiciones(data) {
    var html = '<div class="mx-aviso' + (data.filasConError > 0 ? ' ambar' : '') + '" style="margin: 0;"><i class="fa ' + (data.filasConError > 0 ? 'fa-exclamation-triangle' : 'fa-check-circle') + '"></i><div>' +
        '<b>Importación terminada</b>' +
        mxNumero(data.marcados) + ' marcados como estratégicos · ' + mxNumero(data.desmarcados) + ' desmarcados · ' +
        mxNumero(data.sinCambios) + ' sin cambios · ' + mxNumero(data.filasConError) + ' filas con error.';
    if (data.filasConError > 0) {
        archivoErroresPosiciones = data.archivoErrores;
        html += '<ul class="mx-lista" style="margin-top: 6px;">' + $.map(data.errores || [], function (e) {
            return '<li>Fila ' + escaparHtml(e[0]) + ' · ' + escaparHtml(e[1]) + ': ' + escaparHtml(e[3]) + '</li>';
        }).join('') + '</ul>' +
            '<div style="margin-top: 8px;"><button type="button" class="mx-btn chico" onclick="descargarArchivoBase64(archivoErroresPosiciones.nombre, archivoErroresPosiciones.base64)">' +
            '<i class="fa fa-file-excel-o"></i> Descargar errores</button></div>';
    }
    $('#resultadoPosiciones').html(html + '</div></div>');
}

/* 10. Historial de cambios (pestaña general y modal de un elemento) ------------------------------------ */

function iniciarHistorial() {
    mxSelect('#cboHistorialEntidad');
    mxSelect('#cboHistorialUsuario');
    mxSelectOpciones('#cboHistorialEntidad', $.map(HISTORIAL_ENTIDADES, function (e, clave) {
        return {value: clave, text: e.plural};
    }), '', 'Todos los elementos');
    mxSelectOpciones('#cboHistorialUsuario', [], '', 'Todos los usuarios');
    mxFecha('#txtHistorialDesde', {onChange: filtrarHistorial});
    mxFecha('#txtHistorialHasta', {onChange: filtrarHistorial});
    $('#txtBuscarHistorial').on('input', mxRetrasar(filtrarHistorial, 300));
    $('#cboHistorialEntidad, #cboHistorialUsuario').on('change', filtrarHistorial);
}

/** Enlace del indicador "Última actualización". */
function verHistorial() {
    $('#pestanasCompetencia .mx-pestana[data-panel="panelHistorial"]').trigger('click');
}

/** Usuarios del filtro y página actual (se recarga tras cada cambio guardado en la pantalla). */
function cargarHistorial() {
    historialCargado = true;
    ax.setAccion("listarUsuariosHistorial");
    ax.consumir();
    consultarHistorial();
}

function filtrarHistorial() {
    paginaHistorial = 0;
    consultarHistorial();
}

function limpiarFiltrosHistorial() {
    $('#txtBuscarHistorial').val('');
    mxSelectValor('#cboHistorialEntidad', '');
    mxSelectValor('#cboHistorialUsuario', '');
    $.each(['#txtHistorialDesde', '#txtHistorialHasta'], function (i, campo) {
        var calendario = $(campo)[0]._flatpickr;
        if (calendario) {
            calendario.clear(false);
        } else {
            $(campo).val('');
        }
    });
    filtrarHistorial();
}

function consultarHistorial() {
    $('#listaHistorial').html(cargandoHistorial());
    ax.setAccion("listarHistorial");
    ax.addParamTmp("entidad", $('#cboHistorialEntidad').val());
    ax.addParamTmp("usuarioId", $('#cboHistorialUsuario').val());
    ax.addParamTmp("desde", $('#txtHistorialDesde').val());
    ax.addParamTmp("hasta", $('#txtHistorialHasta').val());
    ax.addParamTmp("texto", $.trim($('#txtBuscarHistorial').val()));
    ax.addParamTmp("pagina", paginaHistorial);
    ax.addParamTmp("tamanio", tamanioHistorial);
    ax.consumir();
}

function cargarUsuariosHistorial(lista) {
    mxSelectOpciones('#cboHistorialUsuario', $.map(lista, function (u) {
        return {value: String(u.id), text: u.nombres ? u.nombres + ' (' + u.usuario + ')' : u.usuario};
    }), undefined, 'Todos los usuarios');
}

function dibujarHistorial(data) {
    paginaHistorial = pintarHistorial('#listaHistorial', '#paginadorHistorial', data, paginaHistorial, tamanioHistorial, true,
        function (pagina, tamanio) {
            paginaHistorial = pagina;
            tamanioHistorial = tamanio;
            consultarHistorial();
        });
}

/** Historial de una competencia, un nivel o una categoría. */
function abrirHistorialElemento(entidad, id) {
    elementoHistorial = {entidad: entidad, id: id};
    paginaHistorialElemento = 0;
    $('#tituloModalHistorialElemento span').text('Historial de cambios: ' + nombreElementoHistorial(entidad, id));
    consultarHistorialElemento();
    $('#modalHistorialElemento').modal('show');
}

function nombreElementoHistorial(entidad, id) {
    if (entidad === 'NIVEL') {
        var n = nivelPorId(id);
        return n ? 'Nivel de competencias ' + n.numero + ' - ' + n.grado : 'Nivel de competencias';
    }
    var elemento = entidad === 'COMPETENCIA' ? competenciaPorId(id) : categoriaPorId(id);
    return elemento ? elemento.descripcion : HISTORIAL_ENTIDADES[entidad].texto;
}

function consultarHistorialElemento() {
    $('#listaHistorialElemento').html(cargandoHistorial());
    ax.setAccion("listarHistorialElemento");
    ax.addParamTmp("entidad", elementoHistorial.entidad);
    ax.addParamTmp("entidadId", elementoHistorial.id);
    ax.addParamTmp("pagina", paginaHistorialElemento);
    ax.addParamTmp("tamanio", tamanioHistorialElemento);
    ax.consumir();
}

function dibujarHistorialElemento(data) {
    paginaHistorialElemento = pintarHistorial('#listaHistorialElemento', '#paginadorHistorialElemento', data,
        paginaHistorialElemento, tamanioHistorialElemento, false, function (pagina, tamanio) {
            paginaHistorialElemento = pagina;
            tamanioHistorialElemento = tamanio;
            consultarHistorialElemento();
        });
}

/** Dibuja una página del historial y su paginador; devuelve la página vigente. */
function pintarHistorial(lista, paginador, data, pagina, tamanio, conElemento, alCambiar) {
    var filas = (data && data.filas) || [];
    $(lista).html(filas.length
        ? $.map(filas, function (h) {
            return itemHistorial(h, conElemento);
        }).join('')
        : vacioHistorial(conElemento ? 'No hay cambios registrados con esos filtros.' : 'Aún no hay cambios registrados.'));
    return mxPaginador(paginador, parseInt(data && data.total, 10) || 0, pagina, tamanio, alCambiar, [10, 20, 50]);
}

/** Una acción: quién, qué hizo, sobre qué elemento (en la vista general), cuándo y los campos que cambiaron. */
function itemHistorial(h, conElemento) {
    var accion = HISTORIAL_ACCIONES[h.accion] || {texto: h.accion, color: '', icono: 'fa-circle'};
    var entidad = HISTORIAL_ENTIDADES[h.entidad] || {texto: h.entidad, icono: 'fa-circle'};
    var usuario = h.usuario_nombre || h.usuario || 'Usuario no identificado';
    return '<li class="cp-hist-item ' + accion.color + '">' +
        '<span class="cp-hist-punto"><i class="fa ' + accion.icono + '"></i></span>' +
        '<div class="cp-hist-cuerpo"><div class="cp-hist-cabecera">' +
        '<b' + (h.usuario ? ' data-tip="Usuario: ' + escaparHtml(h.usuario) + '"' : '') + '>' + escaparHtml(usuario) + '</b>' +
        '<span class="mx-chip ' + accion.color + '">' + escaparHtml(accion.texto) + '</span>' +
        (conElemento
            ? '<span class="mx-chip cuadrado"><i class="fa ' + entidad.icono + '"></i> ' + escaparHtml(entidad.texto) + '</span>' +
              '<span class="mx-negrita">' + escaparHtml(h.entidad_nombre) + '</span>'
            : '') +
        '<span class="mx-texto-tenue cp-hist-fecha"><i class="fa fa-clock-o"></i> ' + escaparHtml(h.fecha) + '</span></div>' +
        (h.detalle ? '<div class="cp-hist-nota"><i class="fa fa-info-circle"></i> ' + escaparHtml(h.detalle) + '</div>' : '') +
        (h.cambios && h.cambios.length ? '<ul class="cp-hist-cambios">' + $.map(h.cambios, cambioHistorial).join('') + '</ul>' : '') +
        '</div></li>';
}

/** Campo: antes → después. Al registrar (sin valor anterior) solo se muestra el valor; los textos largos, en bloques. */
function cambioHistorial(c) {
    var campo = '<span class="cp-hist-campo">' + escaparHtml(c.campo) + '</span>';
    var sinAnterior = isEmpty(c.valor_anterior);
    var largo = String(c.valor_anterior || '').length > HISTORIAL_TEXTO_LARGO || String(c.valor_nuevo || '').length > HISTORIAL_TEXTO_LARGO;
    if (largo) {
        return '<li>' + campo + '<div class="cp-hist-comparar"' + (sinAnterior ? ' style="grid-template-columns: minmax(0, 1fr);"' : '') + '>' +
            (sinAnterior ? '' : '<div class="cp-hist-antes"><small>Antes</small>' + valorHistorial(c.valor_anterior) + '</div>') +
            '<div class="cp-hist-despues"><small>' + (sinAnterior ? 'Valor' : 'Después') + '</small>' + valorHistorial(c.valor_nuevo) + '</div></div></li>';
    }
    return '<li>' + campo +
        (sinAnterior ? '' : '<span class="cp-hist-antes">' + valorHistorial(c.valor_anterior) + '</span> <i class="fa fa-long-arrow-right mx-texto-tenue"></i> ') +
        '<span class="cp-hist-despues">' + valorHistorial(c.valor_nuevo) + '</span></li>';
}

function valorHistorial(valor) {
    if (isEmpty(valor)) {
        return '<i class="mx-texto-tenue">(vacío)</i>';
    }
    var muestra = /^#[0-9A-F]{6}$/i.test(valor) ? '<span class="cp-hist-color" style="background: ' + valor + ';"></span>' : '';
    return muestra + escaparHtml(valor);
}

function cargandoHistorial() {
    return '<li class="mx-vacio cp-hist-cargando"><i class="fa fa-circle-o-notch fa-spin"></i>Cargando...</li>';
}

function vacioHistorial(texto) {
    return '<li class="mx-vacio"><i class="fa fa-inbox"></i>' + escaparHtml(texto) + '</li>';
}
