/*
 * Estructura organizacional (Configuración > Estructura organizacional): áreas y sub-áreas.
 * El gerente del área y el jefe de la sub-área definen el líder directo de cada colaborador. La sincronización con SAP
 * los asigna según el organigrama de SAP, salvo los marcados "Lo define Talento Humano" (gerente_manual / jefe_manual);
 * lo que SAP no permite determinar se marca "Revisar" con el motivo (gerente_observacion / jefe_observacion), hasta que
 * SAP lo determina o Talento Humano lo fija (el formulario muestra el motivo y cómo quitarlo).
 *
 * Secciones:
 *   1. Estado y arranque
 *   2. Respuestas del servidor
 *   3. Indicadores y catálogos
 *   4. Áreas: listado y formulario
 *   5. Sub-áreas: listado y formulario
 *   6. Activar y desactivar
 */

/* 1. Estado y arranque ------------------------------------------------------------------ */
var areas = [];
var subAreas = [];
var tablaAreas = null;
var tablaSubAreas = null;
var areaEditar = null;
var subAreaEditar = null;

$(document).ready(function () {
    ax.setSuccess("successEstructura");
    mxIniciarPestanas('#pestanasEstructura');
    mxTooltips('.mx-page');

    mxSelect('#cboFiltroEmpresa');
    mxSelect('#cboFiltroArea', {placeholder: 'Todas las áreas'});
    mxSelect('#cboEmpresaArea', {placeholder: 'Seleccione la empresa'});
    mxSelect('#cboGerente', {placeholder: 'Busque al gerente...'});
    mxSelect('#cboAreaSubArea', {placeholder: 'Busque el área...'});
    mxSelect('#cboJefe', {placeholder: 'Busque al jefe...'});

    $('#txtBuscarArea').on('input', mxRetrasar(filtrarAreas, 200));
    $('#cboFiltroEmpresa, #cboFiltroGerente, #cboFiltroEstadoArea').on('change', filtrarAreas);
    $('#txtBuscarSubArea').on('input', mxRetrasar(filtrarSubAreas, 200));
    $('#cboFiltroArea, #cboFiltroJefe, #cboFiltroEstadoSubArea').on('change', filtrarSubAreas);
    $('#cboAreaSubArea').on('change', avisarCambioDeArea);
    // Elegir a mano otro gerente o jefe lo deja fijado por Talento Humano (se puede desmarcar)
    $('#cboGerente').on('change', function () {
        $('#chkGerenteManual').prop('checked', true);
    });
    $('#cboJefe').on('change', function () {
        $('#chkJefeManual').prop('checked', true);
    });

    cargarPanel();
});

/* 2. Respuestas del servidor --------------------------------------------------------------- */
function successEstructura(response) {
    if (response.status !== 'ok') {
        loaderClose();
        mxBotonCargando('#btnGuardarArea', false);
        mxBotonCargando('#btnGuardarSubArea', false);
        return;
    }
    switch (response[PARAM_ACCION_NAME]) {
        case 'obtenerPanel':
            cargarDatos(response.data);
            loaderClose();
            break;
        case 'guardarArea':
        case 'guardarSubArea':
            mxBotonCargando('#btnGuardarArea', false);
            mxBotonCargando('#btnGuardarSubArea', false);
            $('#modalArea, #modalSubArea').modal('hide');
            mxToast(response.data[0].vout_mensaje);
            cargarPanel();
            break;
        case 'cambiarEstadoArea':
        case 'cambiarEstadoSubArea':
            mxToast(response.data[0].vout_mensaje);
            cargarPanel();
            break;
    }
}

function cargarPanel() {
    loaderShow();
    ax.setAccion("obtenerPanel");
    ax.consumir();
}

/* 3. Indicadores y catálogos -------------------------------------------------------------------- */
function cargarDatos(data) {
    areas = data.areas || [];
    subAreas = data.subAreas || [];
    $.each(areas, function (i, a) {
        a.busqueda = mxNormalizar([a.descripcion, a.empresa, a.gerente].join(' '));
    });
    $.each(subAreas, function (i, s) {
        s.busqueda = mxNormalizar([s.descripcion, s.area, s.empresa, s.jefe].join(' '));
    });

    dibujarIndicadores();
    llenarCatalogos(data.empresas || [], data.personas || []);
    filtrarAreas();
    filtrarSubAreas();
}

function dibujarIndicadores() {
    var activas = $.grep(areas, esActiva);
    var subActivas = $.grep(subAreas, esActiva);
    $('#indAreas').text(activas.length);
    $('#indAreasSinGerente').text($.grep(activas, function (a) {
        return isEmpty(a.gerente_id);
    }).length);
    $('#indAreasRevisar').text($.grep(activas, function (a) {
        return !isEmpty(a.gerente_observacion);
    }).length);
    $('#indSubAreas').text(subActivas.length);
    $('#indSubAreasSinJefe').text($.grep(subActivas, function (s) {
        return isEmpty(s.jefe_id);
    }).length);
    $('#indSubAreasRevisar').text($.grep(subActivas, function (s) {
        return !isEmpty(s.jefe_observacion);
    }).length);
    $('#indColaboradores').text(mxNumero(sumar(activas, 'colaboradores')));
    $('#indAreasVacias').text($.grep(activas, function (a) {
        return parseInt(a.colaboradores, 10) === 0;
    }).length);
    $('#cntAreas').text(areas.length);
    $('#cntSubAreas').text(subAreas.length);
}

function llenarCatalogos(empresas, personas) {
    var opcionesEmpresa = $.map(empresas, function (e) {
        return {value: String(e.id), text: e.descripcion};
    });
    mxSelectOpciones('#cboFiltroEmpresa', $.map(empresas, function (e) {
        return {value: e.descripcion, text: e.descripcion};
    }), undefined, 'Todas las empresas');
    mxSelectOpciones('#cboEmpresaArea', opcionesEmpresa, undefined, '');

    var opcionesPersona = $.map(personas, function (p) {
        return {value: String(p.id), text: p.nombres + (p.puesto ? ' · ' + p.puesto : '')};
    });
    mxSelectOpciones('#cboGerente', opcionesPersona, undefined, 'Sin gerente');
    mxSelectOpciones('#cboJefe', opcionesPersona, undefined, 'Sin jefe');

    mxSelectOpciones('#cboFiltroArea', $.map(areas, function (a) {
        return {value: String(a.id), text: a.descripcion + (a.empresa ? ' (' + a.empresa + ')' : '')};
    }), undefined, 'Todas las áreas');
    mxSelectOpciones('#cboAreaSubArea', $.map($.grep(areas, esActiva), function (a) {
        return {value: String(a.id), text: a.descripcion + (a.empresa ? ' (' + a.empresa + ')' : '')};
    }), undefined, '');
}

function esActiva(registro) {
    return String(registro.estado) === '1';
}

function sumar(lista, campo) {
    var total = 0;
    $.each(lista, function (i, item) {
        total += parseInt(item[campo], 10) || 0;
    });
    return total;
}

function registroPorId(lista, id) {
    return $.grep(lista, function (r) {
        return String(r.id) === String(id);
    })[0];
}

function renderEstado(data) {
    return String(data) === '1' ? '<span class="mx-chip verde">Activa</span>' : '<span class="mx-chip">Inactiva</span>';
}

/** Gerente o jefe: fijado por Talento Humano, o "Revisar" con el motivo si la sincronización con SAP no pudo determinarlo. */
function renderPersona(nombre, faltante, manual, observacion) {
    // Enfocable y con el motivo como texto accesible: se lee con teclado o lector de pantalla, no solo al pasar el mouse
    var revisar = isEmpty(observacion) ? ''
        : ' <span class="mx-chip ambar" tabindex="0" data-tip="' + escaparHtml(observacion) + '"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Revisar' +
          '<span class="sr-only">: ' + escaparHtml(observacion) + '</span></span>';
    if (isEmpty(nombre)) {
        return '<span class="mx-chip ambar">' + faltante + '</span>' + revisar;
    }
    return escaparHtml(nombre) + (String(manual) === '1'
        ? ' <span class="mx-chip" data-tip="Lo definió Talento Humano: la sincronización con SAP no lo cambia">Fijado</span>' : '') + revisar;
}

/** En el formulario: el motivo por el que SAP no determinó al gerente o jefe y cómo quitar el "Revisar". */
function mostrarRevisar(selector, observacion, responsable) {
    // display '' (no toggle): el aviso vuelve al display: flex de .mx-aviso
    $(selector).css('display', isEmpty(observacion) ? 'none' : '').find('span').text(isEmpty(observacion) ? ''
        : observacion + ' Para quitar «Revisar», elija al ' + responsable + ' y marque «Lo define Talento Humano».');
}

/** Filtro de gerente o jefe: '' todos, 'sin' sin asignar, 'revisar' con observación de la sincronización con SAP. */
function cumpleFiltroResponsable(filtro, responsableId, observacion) {
    return filtro === '' || (filtro === 'sin' ? isEmpty(responsableId) : !isEmpty(observacion));
}

function renderAcciones(tipo, row) {
    var id = parseInt(row.id, 10);
    var activa = esActiva(row);
    return '<button type="button" class="mx-btn-icono" data-tip="Editar" aria-label="Editar" onclick="editar' + tipo + '(' + id + ')"><i class="fa fa-pencil"></i></button>' +
        (activa
            ? '<button type="button" class="mx-btn-icono" data-tip="Desactivar" aria-label="Desactivar" onclick="cambiarEstado(\'' + tipo + '\', ' + id + ', 2)"><i class="fa fa-toggle-on mx-texto-verde"></i></button>'
            : '<button type="button" class="mx-btn-icono" data-tip="Activar" aria-label="Activar" onclick="cambiarEstado(\'' + tipo + '\', ' + id + ', 1)"><i class="fa fa-toggle-off"></i></button>');
}

/* 4. Áreas: listado y formulario ------------------------------------------------------------------- */
function filtrarAreas() {
    var texto = mxNormalizar($.trim($('#txtBuscarArea').val()));
    var empresa = $('#cboFiltroEmpresa').val();
    var gerente = $('#cboFiltroGerente').val();
    var estado = $('#cboFiltroEstadoArea').val();
    dibujarAreas($.grep(areas, function (a) {
        return (texto === '' || a.busqueda.indexOf(texto) !== -1)
            && (isEmpty(empresa) || a.empresa === empresa)
            && cumpleFiltroResponsable(gerente, a.gerente_id, a.gerente_observacion)
            && (estado === '' || String(a.estado) === estado);
    }));
}

function dibujarAreas(datos) {
    if (tablaAreas) {
        tablaAreas.clear().rows.add(datos).draw(false);
        return;
    }
    tablaAreas = mxTabla('#tablaAreas', {
        "data": datos,
        "ordering": false,
        "language": $.extend({}, MX_IDIOMA_TABLA, {"sInfo": "Mostrando _START_ a _END_ de _TOTAL_ áreas"}),
        "columns": [
            {"data": "descripcion", "render": function (data, type, row) {
                return '<div class="mx-celda-principal">' + escaparHtml(data) + '</div><small class="mx-texto-tenue">' + escaparHtml(row.empresa || 'Sin empresa') + '</small>';
            }},
            {"data": "gerente", "render": function (data, type, row) {
                return renderPersona(data, 'Sin gerente', row.gerente_manual, row.gerente_observacion);
            }},
            {"data": "sub_areas", "render": function (data, type, row) {
                return mxNumero(data) + (parseInt(row.sub_areas_sin_jefe, 10) > 0
                    ? ' <span class="mx-chip ambar" data-tip="Sub-áreas sin jefe">' + row.sub_areas_sin_jefe + ' sin jefe</span>' : '');
            }},
            {"data": "colaboradores", "render": mxNumero},
            {"data": "estado", "render": renderEstado},
            {"data": "id", "render": function (data, type, row) {
                return renderAcciones('Area', row);
            }}
        ]
    });
}

function nuevaArea() {
    abrirArea(null);
}

function editarArea(id) {
    abrirArea(registroPorId(areas, id));
}

function abrirArea(area) {
    areaEditar = area ? area.id : null;
    $('#tituloModalArea span').text(area ? 'Editar área' : 'Nueva área');
    $('#txtNombreArea').val(area ? area.descripcion : '');
    mxSelectValor('#cboEmpresaArea', area ? area.empresa_id : '');
    mxSelectValor('#cboGerente', area ? area.gerente_id : '');
    $('#chkGerenteManual').prop('checked', area ? String(area.gerente_manual) === '1' : false);
    mostrarRevisar('#avisoRevisarArea', area ? area.gerente_observacion : null, 'gerente');
    $('#modalArea').modal('show');
}

function guardarArea() {
    if (isEmpty($.trim($('#txtNombreArea').val())) || isEmpty($('#cboEmpresaArea').val())) {
        mostrarAdvertencia('Ingrese el nombre y seleccione la empresa.');
        return;
    }
    mxBotonCargando('#btnGuardarArea', true);
    ax.setAccion("guardarArea");
    ax.addParamTmp("id", areaEditar);
    ax.addParamTmp("descripcion", $('#txtNombreArea').val());
    ax.addParamTmp("empresaId", $('#cboEmpresaArea').val());
    ax.addParamTmp("gerenteId", $('#cboGerente').val());
    ax.addParamTmp("gerenteManual", $('#chkGerenteManual').is(':checked') ? 1 : 0);
    ax.consumir();
}

/* 5. Sub-áreas: listado y formulario ------------------------------------------------------------------ */
function filtrarSubAreas() {
    var texto = mxNormalizar($.trim($('#txtBuscarSubArea').val()));
    var area = $('#cboFiltroArea').val();
    var jefe = $('#cboFiltroJefe').val();
    var estado = $('#cboFiltroEstadoSubArea').val();
    dibujarSubAreas($.grep(subAreas, function (s) {
        return (texto === '' || s.busqueda.indexOf(texto) !== -1)
            && (isEmpty(area) || String(s.area_id) === area)
            && cumpleFiltroResponsable(jefe, s.jefe_id, s.jefe_observacion)
            && (estado === '' || String(s.estado) === estado);
    }));
}

function dibujarSubAreas(datos) {
    if (tablaSubAreas) {
        tablaSubAreas.clear().rows.add(datos).draw(false);
        return;
    }
    tablaSubAreas = mxTabla('#tablaSubAreas', {
        "data": datos,
        "ordering": false,
        "language": $.extend({}, MX_IDIOMA_TABLA, {"sInfo": "Mostrando _START_ a _END_ de _TOTAL_ sub-áreas"}),
        "columns": [
            {"data": "descripcion", "render": function (data) {
                return '<div class="mx-celda-principal">' + escaparHtml(data) + '</div>';
            }},
            {"data": "area", "render": function (data, type, row) {
                return escaparHtml(data) + '<br><small class="mx-texto-tenue">' + escaparHtml(row.empresa || '') +
                    (String(row.area_estado) === '1' ? '' : ' · área inactiva') + '</small>';
            }},
            {"data": "jefe", "render": function (data, type, row) {
                return renderPersona(data, 'Sin jefe', row.jefe_manual, row.jefe_observacion);
            }},
            {"data": "colaboradores", "render": mxNumero},
            {"data": "estado", "render": renderEstado},
            {"data": "id", "render": function (data, type, row) {
                return renderAcciones('SubArea', row);
            }}
        ]
    });
}

function nuevaSubArea() {
    abrirSubArea(null);
}

function editarSubArea(id) {
    abrirSubArea(registroPorId(subAreas, id));
}

function abrirSubArea(subArea) {
    subAreaEditar = subArea;
    $('#tituloModalSubArea span').text(subArea ? 'Editar sub-área' : 'Nueva sub-área');
    $('#txtNombreSubArea').val(subArea ? subArea.descripcion : '');
    mxSelectValor('#cboAreaSubArea', subArea ? subArea.area_id : (isEmpty($('#cboFiltroArea').val()) ? '' : $('#cboFiltroArea').val()));
    mxSelectValor('#cboJefe', subArea ? subArea.jefe_id : '');
    $('#chkJefeManual').prop('checked', subArea ? String(subArea.jefe_manual) === '1' : false);
    mostrarRevisar('#avisoRevisarSubArea', subArea ? subArea.jefe_observacion : null, 'jefe');
    avisarCambioDeArea();
    $('#modalSubArea').modal('show');
}

/** Al mover una sub-área a otra área, sus colaboradores pasan con ella: se avisa antes de guardar. */
function avisarCambioDeArea() {
    var cambia = subAreaEditar && String($('#cboAreaSubArea').val()) !== String(subAreaEditar.area_id) && parseInt(subAreaEditar.colaboradores, 10) > 0;
    $('#lblCambioArea').html(cambia
        ? '<span class="mx-texto-rojo"><i class="fa fa-exclamation-circle"></i> Sus ' + subAreaEditar.colaboradores + ' colaboradores pasarán también a la nueva área.</span>'
        : '&nbsp;');
}

function guardarSubArea() {
    if (isEmpty($.trim($('#txtNombreSubArea').val())) || isEmpty($('#cboAreaSubArea').val())) {
        mostrarAdvertencia('Ingrese el nombre y seleccione el área.');
        return;
    }
    mxBotonCargando('#btnGuardarSubArea', true);
    ax.setAccion("guardarSubArea");
    ax.addParamTmp("id", subAreaEditar ? subAreaEditar.id : null);
    ax.addParamTmp("descripcion", $('#txtNombreSubArea').val());
    ax.addParamTmp("areaId", $('#cboAreaSubArea').val());
    ax.addParamTmp("jefeId", $('#cboJefe').val());
    ax.addParamTmp("jefeManual", $('#chkJefeManual').is(':checked') ? 1 : 0);
    ax.consumir();
}

/* 6. Activar y desactivar -------------------------------------------------------------------------------- */
function cambiarEstado(tipo, id, estado) {
    var esArea = tipo === 'Area';
    var registro = registroPorId(esArea ? areas : subAreas, id);
    // El título de la confirmación se dibuja como HTML: el nombre (de SAP o de Talento Humano) va escapado
    var nombre = (esArea ? 'el área ' : 'la sub-área ') + escaparHtml(registro.descripcion);
    mxConfirmar({
        titulo: estado === 1 ? '¿Activar ' + nombre + '?' : '¿Desactivar ' + nombre + '?',
        texto: estado === 1 ? 'Volverá a estar disponible para los colaboradores.' : 'Solo se puede desactivar si no tiene colaboradores activos' + (esArea ? ' ni sub-áreas activas.' : '.'),
        boton: estado === 1 ? 'Sí, activar' : 'Sí, desactivar',
        peligro: estado !== 1
    }).then(function (confirmado) {
        if (confirmado) {
            ax.setAccion(esArea ? "cambiarEstadoArea" : "cambiarEstadoSubArea");
            ax.addParamTmp("id", id);
            ax.addParamTmp("estado", estado);
            ax.consumir();
        }
    });
}
