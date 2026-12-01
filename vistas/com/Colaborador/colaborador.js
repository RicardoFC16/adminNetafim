/*
 * Colaboradores y sincronización (Configuración > Colaboradores).
 *
 * Secciones:
 *   1. Estado y arranque
 *   2. Respuestas del servidor
 *   3. Indicadores y sincronización con SAP
 *   4. Listado y filtros
 *   5. Formulario del colaborador (alta y edición)
 *   6. Estado del colaborador y exportación
 *   7. Segundo evaluador (N+1): uno a uno y con Excel
 *
 * El nivel de competencias se muestra desde el puesto; se asigna en Competencias > Asignación por puesto.
 * El segundo evaluador lo registra Talento Humano: se guarda aparte (guardarSegundoEvaluador), sin marcar al
 * colaborador como manual, y la evaluación de competencias nace con él.
 */

/* 1. Estado y arranque ---------------------------------------------------------------- */
var catalogos = {empresas: [], areas: [], subAreas: [], cargos: []};
var colaboradores = [];
var niveles = [];
var idColaboradorEditar = null;
var tablaColaboradores = null;
/** Historial de sincronización: se pagina en el servidor (crece con la tarea diaria). */
var paginaSync = 0;
var tamanioSync = 20;
var filtrosSyncIniciados = false;

var ESTADOS_DATOS = {
    COMPLETO: {texto: 'Completo', clase: 'verde', icono: 'fa-check-circle'},
    PENDIENTE: {texto: 'Pendiente', clase: 'ambar', icono: 'fa-clock-o'},
    OBSERVADO: {texto: 'Observado', clase: 'rojo', icono: 'fa-exclamation-circle'}
};

/**
 * De dónde sale el jefe directo (vw_persona_lider.lider_origen): quién evalúa al colaborador. Primero su jefe directo
 * de SAP; si SAP no lo indica, lo asignado en Estructura organizacional (jefe de su sub-área o gerente del área).
 */
var ORIGENES_JEFE = {
    JEFE_DIRECTO: 'Jefe directo según SAP',
    SUB_AREA: 'SAP no indica su jefe directo: lo evalúa el jefe de su sub-área (Estructura organizacional)',
    GERENTE: 'SAP no indica su jefe directo y es jefe de su sub-área: lo evalúa el gerente del área'
};
/** Por qué no tiene jefe directo (sp_colaborador_listar.jefe_falta; ES_JEFE_MANUAL se distingue en la pantalla). */
var FALTAS_JEFE = {
    SIN_SUB_AREA: 'SAP no indica su jefe directo y no tiene sub-área: nadie lo evalúa.',
    SUB_AREA_SIN_JEFE: 'SAP no indica su jefe directo (o no se ubicó) y su sub-área no tiene jefe: asígnelo en Estructura organizacional.',
    ES_JEFE_SIN_LIDER: 'Es el jefe de su sub-área y no tiene a quién reportar: SAP no indica su jefe directo (o no se ubicó) y su área no tiene otro gerente (asígnelo en Estructura organizacional).',
    ES_JEFE_MANUAL: 'Es el jefe de su sub-área y no tiene a quién reportar: es un registro manual (no toma su jefe directo de SAP) y su área no tiene otro gerente (asígnelo en Estructura organizacional).'
};
/** Valor del filtro de jefe para los que no tienen (no es un nombre posible). */
var SIN_JEFE = '__sin_jefe__';

/** Filtro del segundo evaluador: sin él o con uno al que hoy no se le asignaría la evaluación (no son nombres posibles). */
var SIN_SEGUNDO = '__sin_segundo__';
var SEGUNDO_POR_REVISAR = '__segundo_revisar__';
/** Por qué no se le asignaría hoy la evaluación al segundo evaluador (sp_colaborador_listar.segundo_evaluador_alerta). */
var ALERTAS_SEGUNDO = {
    INACTIVO: 'Está inactivo: no se le asignarán evaluaciones nuevas. Cambie el segundo evaluador.',
    ES_JEFE: 'Ahora es su jefe directo (ya lo evalúa como jefe): no se le asignarán evaluaciones nuevas. Cambie el segundo evaluador.',
    SIN_USUARIO: 'No tiene usuario de acceso activo: no podría ingresar a evaluar. Cambie el segundo evaluador o cree su usuario.'
};
var idColaboradorSegundo = null;
/** Excel con el detalle de la última importación del segundo evaluador (cambios y errores). */
var archivoDetalleSegundo = null;
/** El Excel del segundo evaluador también acepta DNI o código SAP (SEGUNDO_EVALUADOR_IMPORTAR_CODIGO = 1); si no, solo el nombre completo. */
var segundoPorCodigo = false;

$(document).ready(function () {
    ax.setSuccess("successColaborador");
    iniciarFormulario();
    iniciarFiltros();
    mxTooltips('.mx-page');

    cargarResumen();
    obtenerConfiguracionesIniciales();
});

function iniciarFormulario() {
    mxSelect('#cboEmpresa', {placeholder: 'Seleccione la empresa'});
    mxSelect('#cboCargo', {placeholder: 'Busque el puesto...'});
    mxSelect('#cboArea', {placeholder: 'Busque el área...'});
    mxSelect('#cboSubArea', {placeholder: 'Seleccione la sub-área'});
    mxFecha('#txtFechaIngreso');

    $('#cboArea').on('change', function () {
        llenarSubAreas($(this).val(), null);
        mostrarResponsables();
    });
    $('#cboSubArea').on('change', mostrarResponsables);
    $('#txtCorreo').on('blur', sugerirUsuario);
    $('#btnGuardarColaborador').off('click').on('click', guardarColaborador);

    mxSelect('#cboSegundoEvaluador', {placeholder: 'Busque al evaluador por nombre, documento o puesto...'});
    $('#btnGuardarSegundo').off('click').on('click', guardarSegundoEvaluador);
    $('#btnQuitarSegundo').off('click').on('click', quitarSegundoEvaluador);
    $('#fileSegundo').on('change', function () {
        importarSegundoEvaluador(this.files[0]);
    });
}

function iniciarFiltros() {
    $.each(['#cboFiltroEmpresa', '#cboFiltroArea', '#cboFiltroPuesto', '#cboFiltroJefe', '#cboFiltroSegundo', '#cboFiltroNivel'], function (i, selector) {
        mxSelect(selector);
    });
    $('#txtBuscar').on('input', mxRetrasar(aplicarFiltros, 200));
    $('#cboFiltroEmpresa, #cboFiltroArea, #cboFiltroPuesto, #cboFiltroJefe, #cboFiltroSegundo, #cboFiltroEstado, #cboFiltroDatos, #cboFiltroNivel, #cboFiltroOrigen')
        .on('change', aplicarFiltros);
}

/* 2. Respuestas del servidor ------------------------------------------------------------ */
function successColaborador(response) {
    if (response.status !== 'ok') {
        loaderClose();
        $.each(['#btnGuardarColaborador', '#btnSincronizar', '#btnExportar', '#btnGuardarSegundo', '#btnQuitarSegundo', '#btnImportarSegundo'], function (i, boton) {
            mxBotonCargando(boton, false);
        });
        $('#fileSegundo').val('');
        return;
    }
    switch (response[PARAM_ACCION_NAME]) {
        case 'obtenerResumen':
            dibujarResumen(response.data);
            break;
        case 'obtenerConfiguracionesIniciales':
            catalogos.empresas = response.data.empresas || [];
            catalogos.areas = response.data.areas || [];
            catalogos.subAreas = response.data.subAreas || [];
            catalogos.cargos = response.data.cargos || [];
            segundoPorCodigo = response.data.segundoEvaluadorPorCodigo === true;
            $('#btnImportarSegundo').attr('data-tip', 'Carga el segundo evaluador desde el Excel exportado: complete la columna «Segundo evaluador ' +
                '(nombres y apellidos)» con sus nombres, apellido paterno y apellido materno, sin comas' +
                (segundoPorCodigo ? ' (o «Segundo evaluador (DNI o código SAP)»)' : '') +
                '. Una celda vacía le quita el segundo evaluador.');
            llenarCatalogos();
            cargarColaboradores(response.data.colaboradores || []);
            loaderClose();
            break;
        case 'listarColaboradores':
            cargarColaboradores(response.data || []);
            loaderClose();
            break;
        case 'obtenerColaborador':
            loaderClose();
            mostrarFormulario(response.data[0]);
            break;
        case 'guardarColaborador':
            mxBotonCargando('#btnGuardarColaborador', false);
            $('#modalColaborador').modal('hide');
            mxToast(response.data[0].vout_mensaje);
            refrescar();
            break;
        case 'cambiarEstadoColaborador':
            mxToast(response.data[0].vout_mensaje);
            refrescar();
            break;
        case 'sincronizarSap':
            mxBotonCargando('#btnSincronizar', false);
            loaderClose();
            mostrarResultadoSincronizacion(response.data);
            break;
        case 'listarHistorialSincronizacion':
            dibujarHistorialSincronizacion(response.data);
            break;
        case 'exportarExcel':
            mxBotonCargando('#btnExportar', false);
            descargarArchivoBase64(response.data.nombre, response.data.base64);
            break;
        case 'guardarSegundoEvaluador':
            mxBotonCargando('#btnGuardarSegundo', false);
            mxBotonCargando('#btnQuitarSegundo', false);
            $('#modalSegundoEvaluador').modal('hide');
            mxToast(response.data[0].vout_mensaje);
            listarColaboradores();
            break;
        case 'importarSegundoEvaluador':
            mxBotonCargando('#btnImportarSegundo', false);
            $('#fileSegundo').val('');
            mostrarResultadoSegundo(response.data);
            listarColaboradores();
            break;
    }
}

function refrescar() {
    cargarResumen();
    listarColaboradores();
}

function cargarResumen() {
    ax.setAccion("obtenerResumen");
    ax.consumir();
}

function obtenerConfiguracionesIniciales() {
    loaderShow();
    ax.setAccion("obtenerConfiguracionesIniciales");
    ax.consumir();
}

function listarColaboradores() {
    loaderShow();
    ax.setAccion("listarColaboradores");
    ax.consumir();
}

/* 3. Indicadores y sincronización con SAP ---------------------------------------------- */
function dibujarResumen(data) {
    var r = data.resumen || {};
    niveles = data.niveles || [];

    $('#indActivos').text(mxNumero(r.activos));
    $('#indTotal').text(mxNumero(r.total));
    $('#indActivosSap').text(mxPorcentaje(r.activos_sap, r.activos) + '% SAP');
    $('#indPorCompletar').text(mxNumero((parseInt(r.observados, 10) || 0) + (parseInt(r.pendientes, 10) || 0)));
    $('#indObservados').text(mxNumero(r.observados));
    $('#indPendientes').text(mxNumero(r.pendientes));
    $('#indConNivel').text(mxNumero(r.con_nivel));
    $('#indConNivelPct').text(mxPorcentaje(r.con_nivel, r.activos) + '%');

    mxSelectOpciones('#cboFiltroNivel', $.map(niveles, function (n) {
        return {value: String(n.id), text: 'Nivel ' + n.numero + ' - ' + n.grado};
    }).concat([{value: 'ninguno', text: 'Sin nivel'}]), undefined, 'Todos los niveles');

    dibujarSincronizacion(data.sincronizacion || {});
    if (tablaColaboradores) {
        tablaColaboradores.rows().invalidate().draw(false);
    }
}

function dibujarSincronizacion(s) {
    var disponible = s.fuente_disponible == 1;
    var ejecutada = !isEmpty(s.fecha);
    var exitosa = s.estado === 'COMPLETADA';

    $('#indUltimaSync').text(ejecutada ? s.fecha : 'Sin ejecuciones');
    $('#indUltimaSyncEstado').html(!ejecutada ? '' : (exitosa ? '<span class="mx-chip verde">Completada</span>' : '<span class="mx-chip rojo">Con error</span>'));
    $('#indUltimaSyncDetalle').text(!ejecutada ? ' ' : (exitosa
        ? mxNumero(s.personas_nuevas) + ' nuevos · ' + mxNumero(s.personas_actualizadas) + ' actualizados · ' + (s.origen === 'PROGRAMADA' ? 'tarea diaria' : 'manual')
        : (s.mensaje || 'Revise el historial')));

    var html = itemLista('fa-database', 'Fuente de datos', escaparHtml(s.fuente || 'data_sap.empleado_ssff')) +
        itemLista('fa-plug', 'Estado de la fuente', disponible ? '<span class="mx-chip verde">Disponible</span>' : '<span class="mx-chip rojo" data-tip="No existe la tabla de SAP en este servidor">No disponible</span>');
    if (ejecutada) {
        html += itemLista('fa-file-text-o', 'Registros SAP procesados', s.registros_sap === null ? '-' : mxNumero(s.registros_sap)) +
            itemLista('fa-user-plus', 'Colaboradores nuevos', mxNumero(s.personas_nuevas)) +
            itemLista('fa-pencil', 'Colaboradores actualizados', mxNumero(s.personas_actualizadas)) +
            itemLista('fa-user-times', 'Bajas', mxNumero(s.personas_bajas)) +
            itemLista('fa-sitemap', 'Áreas / sub-áreas / puestos nuevos', textoEstructura(s)) +
            itemLista('fa-clock-o', 'Última ejecución', escaparHtml(s.fecha) + ' ' + (exitosa ? '<i class="fa fa-check-circle mx-texto-verde"></i>' : '<i class="fa fa-times-circle mx-texto-rojo" data-tip="' + escaparHtml(s.mensaje) + '"></i>'));
        if (exitosa && !isEmpty(s.observaciones)) {
            html += itemLista('fa-exclamation-triangle', 'Observaciones', '<span class="mx-texto-tenue">' + escaparHtml(s.observaciones) + '</span>', 'bloque');
        }
    } else {
        html += itemLista('fa-clock-o', 'Última ejecución', '<span class="mx-texto-tenue">Sin ejecuciones registradas</span>');
    }
    $('#listaSincronizacion').html(html);
}

/** Fila del panel; clase 'bloque' pone el valor debajo de la etiqueta (textos largos, p. ej. observaciones). */
function itemLista(icono, etiqueta, valorHtml, clase) {
    return '<li' + (clase ? ' class="' + clase + '"' : '') + '><i class="fa ' + icono + '"></i>' + etiqueta + '<span class="mx-valor">' + valorHtml + '</span></li>';
}

function textoEstructura(s) {
    return mxNumero(s.areas_nuevas) + ' / ' + mxNumero(s.sub_areas_nuevas) + ' / ' + mxNumero(s.puestos_nuevos);
}

function sincronizarSap() {
    mxConfirmar({
        titulo: '¿Sincronizar con SAP?',
        texto: 'Se registrarán los colaboradores nuevos y se actualizarán los datos, la empresa, el área, la sub-área y el puesto de los existentes según SAP (salvo los registrados manualmente). También se crearán las áreas, sub-áreas y puestos que falten y se desactivará a quienes SAP marque como baja o ya no figuren en SAP. Los registrados manualmente no se modifican ni se desactivan.',
        boton: 'Sí, sincronizar'
    }).then(function (confirmado) {
        if (confirmado) {
            mxBotonCargando('#btnSincronizar', true);
            loaderShow();
            ax.setAccion("sincronizarSap");
            ax.consumir();
        }
    });
}

function mostrarResultadoSincronizacion(data) {
    dibujarResumen(data.resumen);
    if (data.exito) {
        mxToast(data.mensaje);
        listarColaboradores();
    } else {
        mxToast(data.mensaje, 'error');
    }
}

/* Historial de sincronización: filtros, página del servidor y detalle de observaciones por fila */
function abrirHistorialSync() {
    iniciarFiltrosSync();
    $('#modalHistorialSync').modal('show');
    consultarHistorialSync();
}

function iniciarFiltrosSync() {
    if (filtrosSyncIniciados) {
        return;
    }
    filtrosSyncIniciados = true;
    mxFecha('#txtSyncDesde', {onChange: filtrarHistorialSync});
    mxFecha('#txtSyncHasta', {onChange: filtrarHistorialSync});
    $('#cboSyncEstado, #cboSyncOrigen, #chkSyncCambios').on('change', filtrarHistorialSync);
    $('#tablaHistorialSync').on('click', '.cb-sync-ver', function () {
        var fila = $(this).closest('tr');
        fila.next('.cb-sync-detalle').toggle();
        $(this).find('i').toggleClass('fa-chevron-down fa-chevron-up');
    });
    mxTooltips('#modalHistorialSync');
}

function filtrarHistorialSync() {
    paginaSync = 0;
    consultarHistorialSync();
}

function limpiarFiltrosSync() {
    $.each(['#txtSyncDesde', '#txtSyncHasta'], function (i, campo) {
        var calendario = $(campo)[0]._flatpickr;
        if (calendario) {
            calendario.clear(false);
        } else {
            $(campo).val('');
        }
    });
    $('#cboSyncEstado, #cboSyncOrigen').val('');
    $('#chkSyncCambios').prop('checked', false);
    filtrarHistorialSync();
}

function consultarHistorialSync() {
    $('#tablaHistorialSync tbody').html('<tr><td colspan="10" class="mx-vacio"><i class="fa fa-circle-o-notch fa-spin"></i>Cargando...</td></tr>');
    ax.setAccion("listarHistorialSincronizacion");
    ax.addParamTmp("desde", $('#txtSyncDesde').val());
    ax.addParamTmp("hasta", $('#txtSyncHasta').val());
    ax.addParamTmp("estado", $('#cboSyncEstado').val());
    ax.addParamTmp("origen", $('#cboSyncOrigen').val());
    ax.addParamTmp("soloCambios", $('#chkSyncCambios').is(':checked') ? 1 : 0);
    ax.addParamTmp("pagina", paginaSync);
    ax.addParamTmp("tamanio", tamanioSync);
    ax.consumir();
}

function dibujarHistorialSincronizacion(data) {
    var filas = (data && data.filas) || [];
    var total = parseInt(data && data.total, 10) || 0;
    $('#tablaHistorialSync tbody').html(filas.length === 0
        ? '<tr><td colspan="10" class="mx-vacio"><i class="fa fa-inbox"></i>' +
            (total === 0 && !hayFiltrosSync() ? 'Aún no hay sincronizaciones registradas.' : 'Ninguna sincronización cumple los filtros.') + '</td></tr>'
        : $.map(filas, filaHistorialSync).join(''));
    paginaSync = mxPaginador('#paginadorHistorialSync', total, paginaSync, tamanioSync, function (pagina, tamanio) {
        paginaSync = pagina;
        tamanioSync = tamanio;
        consultarHistorialSync();
    }, [10, 20, 50, 100]);
}

function hayFiltrosSync() {
    return !isEmpty($('#txtSyncDesde').val()) || !isEmpty($('#txtSyncHasta').val()) || !isEmpty($('#cboSyncEstado').val()) ||
        !isEmpty($('#cboSyncOrigen').val()) || $('#chkSyncCambios').is(':checked');
}

/** Fila de una ejecución y, si tiene observaciones o error, su fila de detalle (oculta hasta pulsar "Ver"). */
function filaHistorialSync(d) {
    var exitosa = d.estado === 'COMPLETADA';
    var cambios = ['personas_nuevas', 'personas_actualizadas', 'personas_bajas', 'usuarios_nuevos', 'perfiles_nuevos',
        'areas_nuevas', 'sub_areas_nuevas', 'puestos_nuevos'].some(function (campo) {
        return parseInt(d[campo], 10) > 0;
    });
    var observaciones = exitosa
        ? $.grep(String(d.observaciones || '').split('; '), function (o) {
            return !isEmpty(o);
        })
        : [d.mensaje || 'Error sin detalle'];
    var resumen = exitosa
        ? (cambios ? '' : '<span class="mx-texto-tenue">Sin cambios</span> ') + (d.segundos !== null ? '<span class="mx-texto-tenue">' + d.segundos + ' s</span>' : '')
        : '<span class="mx-texto-rojo">Con error</span>';
    var ver = observaciones.length === 0 ? '' :
        ' <button type="button" class="mx-enlace cb-sync-ver">' + (exitosa ? observaciones.length + (observaciones.length === 1 ? ' observación' : ' observaciones') : 'Ver error') +
        ' <i class="fa fa-chevron-down"></i></button>';
    var fila = '<tr class="' + (exitosa && !cambios ? 'cb-sync-sin-cambios' : '') + '"><td>' + escaparHtml(d.fecha) + '</td>' +
        '<td>' + (d.origen === 'PROGRAMADA' ? 'Tarea diaria' : 'Manual' + (d.usuario ? ' · ' + escaparHtml(d.usuario) : '')) + '</td>' +
        '<td>' + (exitosa ? '<span class="mx-chip verde">Completada</span>' : '<span class="mx-chip rojo">Error</span>') + '</td>' +
        '<td class="text-right">' + (d.registros_sap === null ? '-' : mxNumero(d.registros_sap)) + '</td>' +
        '<td class="text-right">' + mxNumero(d.personas_nuevas) + '</td><td class="text-right">' + mxNumero(d.personas_actualizadas) + '</td>' +
        '<td class="text-right">' + mxNumero(d.personas_bajas) + '</td>' +
        '<td data-tip="Áreas / sub-áreas / puestos nuevos">' + textoEstructura(d) + '</td>' +
        '<td data-tip="Usuarios / perfiles nuevos">' + mxNumero(d.usuarios_nuevos) + ' / ' + mxNumero(d.perfiles_nuevos) + '</td>' +
        '<td>' + resumen + ver + '</td></tr>';
    if (observaciones.length === 0) {
        return fila;
    }
    return fila + '<tr class="cb-sync-detalle" style="display: none;"><td colspan="10"><ul class="cb-sync-obs' + (exitosa ? '' : ' mx-texto-rojo') + '">' +
        $.map(observaciones, function (o) {
            return '<li>' + escaparHtml(o) + '</li>';
        }).join('') + '</ul></td></tr>';
}

/* 4. Listado y filtros ----------------------------------------------------------------------- */
function cargarColaboradores(datos) {
    colaboradores = datos;
    $.each(colaboradores, function (i, c) {
        c.faltantes = datosFaltantes(c);
        c.busqueda = mxNormalizar([c.documento_numero, c.nombres, c.puesto, c.area, c.sub_area, c.empresa, c.codigo_sap, c.correo_electronico, c.jefe, c.segundo_evaluador].join(' '));
    });
    llenarFiltros();
    aplicarFiltros();
}

/** Campos que faltan para que los datos del colaborador estén completos. */
function datosFaltantes(c) {
    var faltantes = [];
    if (isEmpty(c.cargo_id)) {
        faltantes.push('puesto');
    }
    if (isEmpty(c.area_id)) {
        faltantes.push('área');
    }
    if (isEmpty(c.sub_area_id)) {
        faltantes.push('sub-área');
    }
    if (isEmpty(c.correo_electronico)) {
        faltantes.push('correo');
    }
    if (isEmpty(c.usuario)) {
        faltantes.push('usuario de acceso');
    }
    if (isEmpty(c.fecha_ingreso)) {
        faltantes.push('fecha de ingreso');
    }
    return faltantes;
}

function llenarFiltros() {
    mxSelectOpciones('#cboFiltroEmpresa', opcionesUnicas('empresa'), undefined, 'Todas las empresas');
    mxSelectOpciones('#cboFiltroArea', opcionesUnicas('area'), undefined, 'Todas las áreas');
    mxSelectOpciones('#cboFiltroPuesto', opcionesUnicas('puesto'), undefined, 'Todos los puestos');
    mxSelectOpciones('#cboFiltroJefe', [{value: SIN_JEFE, text: 'Sin jefe (nadie lo evalúa)'}].concat(opcionesUnicas('jefe')), undefined, 'Todos los jefes');
    mxSelectOpciones('#cboFiltroSegundo', [
        {value: SIN_SEGUNDO, text: 'Sin segundo evaluador'},
        {value: SEGUNDO_POR_REVISAR, text: 'Segundo evaluador por revisar'}
    ].concat(opcionesUnicas('segundo_evaluador')), undefined, 'Todos los 2.º evaluadores');
}

/** Filtro del segundo evaluador: por nombre, sin él o por revisar (no se le asignaría hoy la evaluación). */
function cumpleFiltroSegundo(c, filtro) {
    if (isEmpty(filtro)) {
        return true;
    }
    if (filtro === SIN_SEGUNDO) {
        return isEmpty(c.segundo_evaluador);
    }
    if (filtro === SEGUNDO_POR_REVISAR) {
        return !isEmpty(c.segundo_evaluador_alerta);
    }
    return c.segundo_evaluador === filtro;
}

/** Opciones de un filtro a partir de los valores distintos de un campo del listado. */
function opcionesUnicas(campo) {
    var valores = {};
    $.each(colaboradores, function (i, c) {
        if (!isEmpty(c[campo])) {
            valores[c[campo]] = true;
        }
    });
    return $.map(Object.keys(valores).sort(), function (valor) {
        return {value: valor, text: valor};
    });
}

function aplicarFiltros() {
    var filtro = {
        texto: mxNormalizar($.trim($('#txtBuscar').val())),
        empresa: $('#cboFiltroEmpresa').val(),
        area: $('#cboFiltroArea').val(),
        puesto: $('#cboFiltroPuesto').val(),
        jefe: $('#cboFiltroJefe').val(),
        segundo: $('#cboFiltroSegundo').val(),
        estado: $('#cboFiltroEstado').val(),
        datos: $('#cboFiltroDatos').val(),
        nivel: $('#cboFiltroNivel').val(),
        origen: $('#cboFiltroOrigen').val()
    };
    var visibles = $.grep(colaboradores, function (c) {
        return (filtro.texto === '' || c.busqueda.indexOf(filtro.texto) !== -1)
            && (isEmpty(filtro.empresa) || c.empresa === filtro.empresa)
            && (isEmpty(filtro.area) || c.area === filtro.area)
            && (isEmpty(filtro.puesto) || c.puesto === filtro.puesto)
            && (isEmpty(filtro.jefe) || (filtro.jefe === SIN_JEFE ? isEmpty(c.jefe) : c.jefe === filtro.jefe))
            && cumpleFiltroSegundo(c, filtro.segundo)
            && (isEmpty(filtro.estado) || String(c.estado) === filtro.estado)
            && (isEmpty(filtro.datos) || c.estado_datos === filtro.datos)
            && (isEmpty(filtro.origen) || c.origen === filtro.origen)
            && (isEmpty(filtro.nivel) || (filtro.nivel === 'ninguno' ? isEmpty(c.nivel_id) : String(c.nivel_id) === filtro.nivel));
    });
    dibujarTabla(visibles);
}

function dibujarTabla(datos) {
    if (tablaColaboradores) {
        tablaColaboradores.clear().rows.add(datos).draw();
        return;
    }
    tablaColaboradores = mxTabla('#tablaColaboradores', {
        "data": datos,
        "ordering": false,
        "language": $.extend({}, MX_IDIOMA_TABLA, {"sInfo": "Mostrando _START_ a _END_ de _TOTAL_ colaboradores"}),
        "columns": [
            {"data": "documento_numero", "render": function (data, type, row) {
                return '<div class="mx-celda-principal">' + escaparHtml(data) + '</div><small class="mx-texto-tenue">' + (row.tipo_documento === 'CE_' ? 'C.E.' : 'DNI') + '</small>';
            }},
            {"data": "nombres", "render": function (data, type, row) {
                return '<div class="mx-celda-principal">' + escaparHtml(data) + '</div><small class="mx-texto-tenue">' + escaparHtml(row.correo_electronico || 'Sin correo') + '</small>';
            }},
            {"data": "area", "render": function (data, type, row) {
                return isEmpty(data) ? '<span class="mx-texto-tenue">-</span>' : escaparHtml(data) + (row.sub_area ? '<br><small class="mx-texto-tenue">' + escaparHtml(row.sub_area) + '</small>' : '');
            }},
            {"data": "jefe", "render": renderJefe},
            {"data": "segundo_evaluador", "render": renderSegundoEvaluador},
            {"data": "puesto", "render": function (data, type, row) {
                return isEmpty(data) ? '<span class="mx-texto-tenue">-</span>' : escaparHtml(data) + '<br><small class="mx-texto-tenue">' + escaparHtml(row.empresa || '') + '</small>';
            }},
            {"data": "nivel_id", "render": renderNivel},
            {"data": "funciones", "className": "text-center", "render": function (data, type, row) {
                return isEmpty(row.cargo_id) ? '<span class="mx-texto-tenue">-</span>' : mxNumero(data);
            }},
            {"data": "estado_datos", "render": renderEstadoDatos},
            {"data": "fecha_actualizacion", "render": function (data, type, row) {
                return '<small>' + escaparHtml(data || '') + '</small><br><span class="mx-chip cuadrado">' + (row.origen === 'MANUAL' ? 'Manual' : 'SAP') + '</span>';
            }},
            {"data": "id", "render": renderAcciones}
        ]
    });
}

/** Jefe directo (quien lo evalúa) y de dónde sale; los jefes de sub-área lo indican debajo. */
function renderJefe(data, type, row) {
    if (isEmpty(data)) {
        var falta = row.jefe_falta === 'ES_JEFE_SIN_LIDER' && row.origen === 'MANUAL' ? 'ES_JEFE_MANUAL' : row.jefe_falta;
        return '<span class="mx-texto-tenue" data-tip="' + escaparHtml(FALTAS_JEFE[falta] || 'Nadie lo evalúa.') + '">Sin jefe</span>';
    }
    var origen = ORIGENES_JEFE[row.jefe_origen] || '';
    return '<span data-tip="' + escaparHtml(origen) + '">' + escaparHtml(data) + '</span>' +
        (row.jefe_origen && row.jefe_origen !== 'JEFE_DIRECTO'
            ? '<br><small class="mx-texto-tenue">' + (row.jefe_origen === 'GERENTE' ? 'Gerente del área' : 'Jefe de su sub-área') + '</small>'
            : '');
}

/** Segundo evaluador (N+1), quién y cuándo lo registró y, si hoy no se le asignaría la evaluación, por qué. */
function renderSegundoEvaluador(data, type, row) {
    if (isEmpty(data)) {
        return '<span class="mx-texto-tenue">Sin asignar</span>';
    }
    var registro = row.segundo_evaluador_fecha
        ? 'Registrado el ' + row.segundo_evaluador_fecha + (row.segundo_evaluador_cambio_usuario ? ' por ' + row.segundo_evaluador_cambio_usuario : '')
        : '';
    var alerta = ALERTAS_SEGUNDO[row.segundo_evaluador_alerta];
    return '<span data-tip="' + escaparHtml(registro) + '">' + escaparHtml(data) + '</span>' +
        (alerta ? '<br><span class="mx-chip ambar" data-tip="' + escaparHtml(alerta) + '"><i class="fa fa-exclamation-triangle"></i> Revisar</span>' : '');
}

function renderNivel(data, type, row) {
    var nivel = nivelPorId(data);
    if (!nivel) {
        return '<span class="mx-texto-tenue">Sin nivel</span>';
    }
    return '<span class="cb-nivel cb-nivel-' + nivel.numero + '" data-tip="' + escaparHtml(nivel.nombre + ' (' + nivel.grado + ')') + '">' +
        '<span class="mx-chip">Nivel ' + nivel.numero + '</span></span>';
}

function renderEstadoDatos(data, type, row) {
    var estado = ESTADOS_DATOS[data] || ESTADOS_DATOS.PENDIENTE;
    var detalle = row.faltantes.length ? 'Falta: ' + row.faltantes.join(', ') : 'Datos completos';
    return '<span class="mx-chip ' + estado.clase + '" data-tip="' + escaparHtml(detalle) + '"><i class="fa ' + estado.icono + '"></i> ' + estado.texto + '</span>' +
        (row.estado == 2 ? '<br><span class="mx-chip" style="margin-top: 3px;">Inactivo</span>' : '');
}

function renderAcciones(data, type, row) {
    var id = parseInt(data, 10);
    return '<button type="button" class="mx-btn-icono" data-tip="Editar" aria-label="Editar" onclick="editarColaborador(' + id + ')"><i class="fa fa-pencil"></i></button>' +
        '<button type="button" class="mx-btn-icono" data-tip="Segundo evaluador (N+1)" aria-label="Segundo evaluador" onclick="abrirSegundoEvaluador(' + id + ')"><i class="fa fa-user-plus"></i></button>' +
        (row.estado == 1
            ? '<button type="button" class="mx-btn-icono peligro" data-tip="Desactivar" aria-label="Desactivar" onclick="cambiarEstado(' + id + ', 2)"><i class="fa fa-ban"></i></button>'
            : '<button type="button" class="mx-btn-icono" data-tip="Activar" aria-label="Activar" onclick="cambiarEstado(' + id + ', 1)"><i class="fa fa-power-off mx-texto-verde"></i></button>');
}

function nivelPorId(id) {
    return $.grep(niveles, function (n) {
        return String(n.id) === String(id);
    })[0];
}

function colaboradorPorId(id) {
    return $.grep(colaboradores, function (c) {
        return String(c.id) === String(id);
    })[0];
}

/* 5. Formulario del colaborador (alta y edición) ------------------------------------------ */
function llenarCatalogos() {
    var conEmpresa = function (item) {
        return {value: String(item.id), text: item.descripcion + (item.empresa ? ' (' + item.empresa + ')' : '')};
    };
    mxSelectOpciones('#cboEmpresa', $.map(catalogos.empresas, function (item) {
        return {value: String(item.id), text: item.descripcion};
    }), '', '');
    mxSelectOpciones('#cboArea', $.map(catalogos.areas, conEmpresa), '', '');
    mxSelectOpciones('#cboCargo', $.map(catalogos.cargos, conEmpresa), '', '');
}

function llenarSubAreas(areaId, valor) {
    var opciones = $.map($.grep(catalogos.subAreas, function (item) {
        return String(item.area_id) === String(areaId);
    }), function (item) {
        return {value: String(item.id), text: item.descripcion};
    });
    mxSelectOpciones('#cboSubArea', opciones, valor || '', '');
}

function buscarEnCatalogo(lista, id) {
    return $.grep(lista, function (item) {
        return String(item.id) === String(id);
    })[0] || null;
}

function mostrarResponsables() {
    var area = buscarEnCatalogo(catalogos.areas, $('#cboArea').val());
    var subArea = buscarEnCatalogo(catalogos.subAreas, $('#cboSubArea').val());
    $('#lblGerente').text(area && area.gerente ? 'Gerente del área: ' + area.gerente : '');
    $('#lblJefe').text(subArea && subArea.jefe ? 'Jefe de la sub-área: ' + subArea.jefe : '');
}

function sugerirUsuario() {
    var correo = $.trim($('#txtCorreo').val());
    if (isEmpty($.trim($('#txtUsuario').val())) && correo.indexOf('@') > 0) {
        $('#txtUsuario').val(correo.substring(0, correo.indexOf('@')).toLowerCase());
    }
}

function nuevoColaborador() {
    idColaboradorEditar = null;
    $('#tituloModalColaborador').text('Nuevo colaborador');
    limpiarFormulario();
    $('#modalColaborador').modal('show');
}

function editarColaborador(id) {
    loaderShow();
    ax.setAccion("obtenerColaborador");
    ax.addParamTmp("id", id);
    ax.consumir();
}

function mostrarFormulario(colaborador) {
    idColaboradorEditar = colaborador.id;
    $('#tituloModalColaborador').text('Editar colaborador');
    limpiarFormulario();

    $('#cboTipoDocumento').val(colaborador.tipo_documento === 'CE_' ? 'CE_' : 'DNI');
    $('#txtDocumento').val(colaborador.documento_numero);
    $('#txtCodigoSap').val(colaborador.codigo_sap);
    $('#txtNombres').val(colaborador.nombres);
    $('#cboSexo').val(colaborador.sexo || '');
    $('#txtFechaIngreso').val(colaborador.fecha_ingreso || '');
    $('#txtCorreo').val(colaborador.correo_electronico);
    $('#txtUsuario').val(colaborador.usuario);
    $('#txtCelular').val(colaborador.celular);

    mxSelectValor('#cboEmpresa', colaborador.empresa_id || '');
    mxSelectValor('#cboCargo', colaborador.cargo_id || '');
    mxSelectValor('#cboArea', colaborador.area_id || '');
    llenarSubAreas(colaborador.area_id, colaborador.sub_area_id);
    mostrarResponsables();

    $('#modalColaborador').modal('show');
}

function limpiarFormulario() {
    mxBotonCargando('#btnGuardarColaborador', false);
    $('#cboTipoDocumento').val('DNI');
    $('#txtDocumento, #txtCodigoSap, #txtNombres, #txtFechaIngreso, #txtCorreo, #txtUsuario, #txtCelular').val('');
    $('#cboSexo').val('');
    mxSelectValor('#cboEmpresa', '');
    mxSelectValor('#cboCargo', '');
    mxSelectValor('#cboArea', '');
    llenarSubAreas(null, null);
    mostrarResponsables();
}

function leerFormulario() {
    return {
        tipoDocumento: $('#cboTipoDocumento').val(),
        documento: $.trim($('#txtDocumento').val()),
        nombres: $.trim($('#txtNombres').val()),
        codigoSap: $.trim($('#txtCodigoSap').val()),
        sexo: $('#cboSexo').val(),
        fechaIngreso: $.trim($('#txtFechaIngreso').val()),
        correo: $.trim($('#txtCorreo').val()),
        usuario: $.trim($('#txtUsuario').val()),
        celular: $.trim($('#txtCelular').val()),
        empresaId: $('#cboEmpresa').val(),
        cargoId: $('#cboCargo').val(),
        areaId: $('#cboArea').val(),
        subAreaId: $('#cboSubArea').val()
    };
}

/** Validación rápida en pantalla; el servidor repite todas las validaciones. */
function validarFormulario(datos) {
    if (isEmpty(datos.documento)) {
        return 'Ingrese el número de documento.';
    }
    if (datos.tipoDocumento === 'DNI' && !/^\d{8}$/.test(datos.documento)) {
        return 'El DNI debe tener 8 dígitos.';
    }
    if (isEmpty(datos.nombres)) {
        return 'Ingrese los apellidos y nombres.';
    }
    if (isEmpty(datos.empresaId) || isEmpty(datos.cargoId) || isEmpty(datos.areaId)) {
        return 'Seleccione la empresa, el puesto y el área.';
    }
    return null;
}

function guardarColaborador() {
    var datos = leerFormulario();
    var error = validarFormulario(datos);
    if (error) {
        mostrarAdvertencia(error);
        return;
    }
    mxBotonCargando('#btnGuardarColaborador', true);
    ax.setAccion("guardarColaborador");
    ax.addParamTmp("idEditar", idColaboradorEditar);
    $.each(datos, function (clave, valor) {
        ax.addParamTmp(clave, valor);
    });
    ax.consumir();
}

/* 6. Estado del colaborador y exportación --------------------------------------------------- */
function cambiarEstado(id, estado) {
    var colaborador = colaboradorPorId(id);
    var activar = estado == 1;
    mxConfirmar({
        titulo: activar ? '¿Activar al colaborador?' : '¿Desactivar al colaborador?',
        texto: colaborador.nombres + (activar ? ' podrá volver a ingresar al sistema.' : ' ya no podrá ingresar al sistema.'),
        boton: activar ? 'Sí, activar' : 'Sí, desactivar',
        peligro: !activar
    }).then(function (confirmado) {
        if (confirmado) {
            loaderShow();
            ax.setAccion("cambiarEstadoColaborador");
            ax.addParamTmp("id", id);
            ax.addParamTmp("estado", estado);
            ax.consumir();
        }
    });
}

function exportarExcel() {
    mxBotonCargando('#btnExportar', true);
    ax.setAccion("exportarExcel");
    ax.consumir();
}

/* 7. Segundo evaluador (N+1): uno a uno y con Excel ------------------------------------------------------------- */
function abrirSegundoEvaluador(id) {
    var colaborador = colaboradorPorId(id);
    idColaboradorSegundo = colaborador.id;
    var alerta = ALERTAS_SEGUNDO[colaborador.segundo_evaluador_alerta];
    $('#lblSegundoColaborador').html('Colaborador: <b>' + escaparHtml(colaborador.nombres) + '</b>' +
        (colaborador.jefe ? ' · Jefe directo: ' + escaparHtml(colaborador.jefe) : '') +
        (colaborador.segundo_evaluador ? '<br>Segundo evaluador actual: <b>' + escaparHtml(colaborador.segundo_evaluador) + '</b>' : '') +
        (alerta ? '<br><span class="mx-texto-rojo">' + escaparHtml(alerta) + '</span>' : ''));
    // Activos con usuario de acceso, salvo él mismo y su jefe directo (el servidor valida lo mismo)
    var opciones = $.map($.grep(colaboradores, function (c) {
        return c.estado == 1 && !isEmpty(c.usuario) && String(c.id) !== String(colaborador.id) && String(c.id) !== String(colaborador.jefe_id);
    }), function (c) {
        return {value: String(c.id), text: c.nombres + (c.puesto ? ' · ' + c.puesto : '') + ' (' + (c.documento_numero || c.codigo_sap || '-') + ')'};
    });
    mxSelectOpciones('#cboSegundoEvaluador', opciones, isEmpty(colaborador.segundo_evaluador_id) ? '' : String(colaborador.segundo_evaluador_id), '');
    $('#btnQuitarSegundo').toggle(!isEmpty(colaborador.segundo_evaluador_id));
    mxBotonCargando('#btnGuardarSegundo', false);
    mxBotonCargando('#btnQuitarSegundo', false);
    $('#modalSegundoEvaluador').modal('show');
}

function guardarSegundoEvaluador() {
    var evaluadorId = $('#cboSegundoEvaluador').val();
    if (isEmpty(evaluadorId)) {
        mostrarAdvertencia('Seleccione al segundo evaluador.');
        return;
    }
    enviarSegundoEvaluador(evaluadorId, '#btnGuardarSegundo');
}

function quitarSegundoEvaluador() {
    var colaborador = colaboradorPorId(idColaboradorSegundo);
    mxConfirmar({
        titulo: '¿Quitar el segundo evaluador?',
        texto: colaborador.nombres + ' quedará sin segundo evaluador. Si su evaluación de competencias del período abierto la tenía ' +
            colaborador.segundo_evaluador + ' y aún no calificó, quedará sin evaluador asignado (su jefe podrá asignarle uno).',
        boton: 'Sí, quitar',
        peligro: true
    }).then(function (confirmado) {
        if (confirmado) {
            enviarSegundoEvaluador('', '#btnQuitarSegundo');
        }
    });
}

function enviarSegundoEvaluador(evaluadorId, boton) {
    mxBotonCargando(boton, true);
    ax.setAccion("guardarSegundoEvaluador");
    ax.addParamTmp("id", idColaboradorSegundo);
    ax.addParamTmp("evaluadorId", evaluadorId);
    ax.consumir();
}

function elegirArchivoSegundo() {
    $('#fileSegundo').val('').trigger('click');
}

/** Importa el Excel del segundo evaluador. Una celda vacía le quita el segundo evaluador al colaborador de esa fila. */
function importarSegundoEvaluador(archivo) {
    if (!archivo) {
        return;
    }
    mxConfirmar({
        titulo: '¿Importar el segundo evaluador?',
        texto: archivo.name + ': a cada colaborador del archivo (ubicado por su documento o código SAP) se le registra el segundo evaluador de la columna ' +
            '«Segundo evaluador (nombres y apellidos)»: nombres, apellido paterno y apellido materno, sin comas' +
            (segundoPorCodigo ? ', o de la columna «Segundo evaluador (DNI o código SAP)»' : '') + '. Una celda vacía le quita el segundo evaluador; ' +
            'los colaboradores que no están en el archivo no cambian. Con el período abierto, su evaluación de competencias pasa al nuevo evaluador ' +
            'si el anterior aún no calificó, y cada evaluador recibe un correo con sus colaboradores.',
        boton: 'Sí, importar'
    }).then(function (confirmado) {
        if (!confirmado) {
            $('#fileSegundo').val('');
            return;
        }
        mxBotonCargando('#btnImportarSegundo', true);
        mxLeerBase64(archivo, function (base64) {
            ax.setAccion("importarSegundoEvaluador");
            ax.addParamTmp("fileData", [{name: archivo.name, base64: base64}]);
            ax.consumir();
        });
    });
}

function mostrarResultadoSegundo(data) {
    archivoDetalleSegundo = data.archivoDetalle;
    var html = '<ul class="mx-lista" style="text-align: left;">' +
        itemLista('fa-user-plus', 'Asignados (no tenían)', mxNumero(data.asignados)) +
        itemLista('fa-exchange', 'Cambiados', mxNumero(data.cambiados)) +
        itemLista('fa-user-times', 'Quitados (celda vacía)', mxNumero(data.quitados)) +
        itemLista('fa-check', 'Sin cambios', mxNumero(data.sinCambios)) +
        itemLista('fa-clipboard', 'Evaluaciones del período abierto actualizadas', mxNumero(data.evaluaciones)) +
        (data.conservadas > 0 ? itemLista('fa-lock', 'Conservan al evaluador anterior (ya calificó)', mxNumero(data.conservadas)) : '') +
        itemLista('fa-envelope-o', 'Correos a evaluadores', mxNumero(data.correos)) +
        itemLista('fa-exclamation-triangle', 'Filas con error', mxNumero(data.filasConError)) +
        '</ul>';
    if (data.filasConError > 0) {
        html += '<ul class="cb-aviso-lista mx-texto-rojo" style="text-align: left; margin-top: 10px;">' + $.map(data.errores || [], function (e) {
            return '<li>Fila ' + escaparHtml(e[0]) + (e[1] ? ' · ' + escaparHtml(e[1]) : '') + ': ' + escaparHtml(e[3]) + '</li>';
        }).join('') + '</ul>' +
            (data.filasConError > (data.errores || []).length ? '<p class="mx-texto-tenue" style="text-align: left;">Se muestran los primeros ' +
                (data.errores || []).length + ' errores; todos están en el Excel.</p>' : '');
    }
    if (archivoDetalleSegundo) {
        html += '<div style="margin-top: 10px; text-align: left;"><button type="button" class="mx-btn chico" ' +
            'onclick="descargarArchivoBase64(archivoDetalleSegundo.nombre, archivoDetalleSegundo.base64)">' +
            '<i class="fa fa-file-excel-o"></i> Descargar detalle (' + (data.totalCambios > 0 ? 'cambios' : '') +
            (data.totalCambios > 0 && data.filasConError > 0 ? ' y ' : '') + (data.filasConError > 0 ? 'errores' : '') + ')</button></div>';
    }
    mxMensaje({titulo: 'Importación terminada', html: html, tipo: data.filasConError > 0 ? 'warning' : 'success', ancho: 640});
}
