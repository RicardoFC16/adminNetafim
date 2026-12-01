/*
 * Funciones por puesto (Configuración > Funciones por puesto).
 */
var funciones = [];
var puestos = [];
var limiteFunciones = 0;
var idFuncionEditar = null;
var archivoImportar = null;
var tablaFunciones = null;

$(document).ready(function () {
    ax.setSuccess("successFuncion");
    mxContador('#txtDescripcion', '#cntDescripcion', 1000);
    mxContador('#txtDetalle', '#cntDetalle', 4000);
    mxIniciarZonaCarga('#zonaCarga', '#archivoElegido', function (archivo) {
        archivoImportar = archivo;
        $('#btnImportar').prop('disabled', false);
    });

    $('#txtBuscar').on('input', mxRetrasar(aplicarFiltros, 200));
    $('#cboFiltroEmpresa, #cboFiltroPuesto, #cboFiltroEstado, #cboFiltroLimite').on('change', aplicarFiltros);
    $('#cboPuesto').on('change', mostrarCupoPuesto);
    mxSelect('#cboPuesto', {placeholder: 'Busque el puesto...'});
    mxSelect('#cboFiltroEmpresa');
    mxSelect('#cboFiltroPuesto', {placeholder: 'Buscar puesto...'});
    mxTooltips('#tablaFunciones');
    mxTooltips('.mx-acciones');
    mxTooltips('#modalEscala');
    $('#tablaEscala').on('input change', 'input', revisarEscala);

    $('#tablaFunciones').on('click', '.fn-toggle', function () {
        var $fila = $(this).closest('tr');
        var fila = tablaFunciones.row($fila);
        if (fila.child.isShown()) {
            fila.child.hide();
            $fila.removeClass('shown');
        } else {
            var dato = fila.data();
            fila.child('<div class="fn-detalle-completo">' + (isEmpty(dato.detalle) ? '<span class="mx-texto-tenue">Sin detalle registrado.</span>' : escaparHtml(dato.detalle)) + '</div>').show();
            $fila.addClass('shown');
        }
    });

    cargarResumen();
    cargarPuestos();
    listarFunciones();
});

function successFuncion(response) {
    var accion = response[PARAM_ACCION_NAME];
    if (response.status !== 'ok') {
        loaderClose();
        mxBotonCargando('#btnGuardarFuncion', false);
        mxBotonCargando('#btnGuardarLimite', false);
        mxBotonCargando('#btnImportar', false);
        mxBotonCargando('#btnExportar', false);
        mxBotonCargando('#btnGuardarEscala', false);
        return;
    }
    switch (accion) {
        case 'listarEscala':
            loaderClose();
            dibujarEscala(response.data);
            $('#modalEscala').modal('show');
            break;
        case 'guardarEscala':
            mxBotonCargando('#btnGuardarEscala', false);
            $('#modalEscala').modal('hide');
            var fueraDeRango = nivelesFueraDeRango(response.data);
            mxToast(fueraDeRango.length ? 'Escala guardada. Revise: ' + fueraDeRango.join(', ') + ' (porcentaje fuera de su rango).' : 'Escala guardada.',
                fueraDeRango.length ? 'warning' : 'success');
            break;
        case 'obtenerResumen':
            dibujarResumen(response.data);
            break;
        case 'obtenerPuestos':
            puestos = response.data || [];
            llenarPuestos();
            break;
        case 'listarFunciones':
            funciones = response.data || [];
            prepararFunciones();
            llenarEmpresas();
            aplicarFiltros();
            loaderClose();
            break;
        case 'obtenerFuncion':
            mostrarFormulario(response.data[0]);
            break;
        case 'guardarFuncion':
            mxBotonCargando('#btnGuardarFuncion', false);
            $('#modalFuncion').modal('hide');
            mxToast(response.data[0].vout_mensaje);
            refrescar();
            break;
        case 'cambiarEstadoFuncion':
            mxToast(response.data[0].vout_mensaje);
            refrescar();
            break;
        case 'guardarMaximo':
            mxBotonCargando('#btnGuardarLimite', false);
            $('#modalLimite').modal('hide');
            mxToast('Límite actualizado.');
            dibujarResumen(response.data);
            prepararFunciones();
            aplicarFiltros();
            break;
        case 'exportarExcel':
        case 'descargarFormato':
        case 'descargarErroresImportacion':
            mxBotonCargando('#btnExportar', false);
            descargarArchivoBase64(response.data.nombre, response.data.base64);
            break;
        case 'importarExcel':
            mxBotonCargando('#btnImportar', false);
            mostrarResultadoImportacion(response.data);
            quitarArchivo();
            refrescar();
            break;
        case 'listarImportaciones':
            dibujarHistorial(response.data || []);
            break;
    }
}

function refrescar() {
    cargarResumen();
    cargarPuestos();
    listarFunciones();
}

function cargarResumen() {
    ax.setAccion("obtenerResumen");
    ax.consumir();
}

function cargarPuestos() {
    ax.setAccion("obtenerPuestos");
    ax.consumir();
}

function listarFunciones() {
    loaderShow();
    ax.setAccion("listarFunciones");
    ax.consumir();
}

/* Indicadores y panel lateral ---------------------------------------------- */
function dibujarResumen(data) {
    limiteFunciones = parseInt(data.maximo, 10) || 0;
    $('#lblLimite').text(limiteFunciones > 0 ? limiteFunciones : 'sin límite');
    $('#lblSubtitulo').text(limiteFunciones > 0
        ? 'Cada puesto puede tener hasta ' + limiteFunciones + ' funciones activas; los colaboradores las toman de su puesto.'
        : 'Registra las funciones de cada puesto; los colaboradores las toman de su puesto.');

    var r = data.resumen || {};
    var puestosTotal = parseInt(r.puestos, 10) || 0;
    var conFunciones = parseInt(r.puestos_con_funciones, 10) || 0;
    $('#indPuestosConFunciones').text(mxNumero(conFunciones));
    $('#indPuestos').text(mxNumero(puestosTotal));
    $('#indPuestosPorcentaje').text(mxPorcentaje(conFunciones, puestosTotal) + '%');
    $('#indFunciones').text(mxNumero(r.funciones));
    $('#indPromedio').text(conFunciones > 0 ? (r.funciones / conFunciones).toFixed(1) : '0');
    $('#indPendientes').text(mxNumero(puestosTotal - conFunciones));
    if (parseInt(r.puestos_exceden, 10) > 0) {
        $('#indExceden').removeClass('mx-oculto').text(r.puestos_exceden + ' exceden el límite');
    } else {
        $('#indExceden').addClass('mx-oculto');
    }

    var ultima = (data.importaciones || [])[0];
    if (!ultima) {
        $('#indUltimaFecha').text('Sin cargas');
        $('#indUltimaEstado').empty();
        $('#indUltimaDetalle').html('&nbsp;');
        return;
    }
    var procesadas = parseInt(ultima.nuevas, 10) + parseInt(ultima.actualizadas, 10) + parseInt(ultima.sin_cambios, 10);
    var conErrores = parseInt(ultima.errores, 10) > 0;
    $('#indUltimaFecha').text(ultima.fecha);
    $('#indUltimaEstado').html(conErrores ? '<span class="mx-chip ambar">Con observaciones</span>' : '<span class="mx-chip verde">Completada</span>');
    $('#indUltimaDetalle').text(mxNumero(procesadas) + ' funciones procesadas');

    $('#ultimaCarga').html(
        '<div class="mx-flex" style="margin-bottom: 6px;"><i class="fa fa-file-excel-o mx-texto-verde" style="font-size: 18px;"></i>' +
        '<div style="flex: 1; min-width: 0;"><div class="mx-negrita" style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">' + escaparHtml(ultima.archivo) + '</div>' +
        '<small class="mx-texto-tenue">' + escaparHtml(ultima.fecha) + (ultima.usuario ? ' · ' + escaparHtml(ultima.usuario) : '') + '</small></div></div>' +
        '<ul class="mx-lista">' +
        '<li><i class="fa fa-check-circle"></i><b class="mx-negrita">' + mxNumero(ultima.nuevas) + '</b> Funciones nuevas</li>' +
        '<li><i class="fa fa-refresh"></i><b class="mx-negrita">' + mxNumero(ultima.actualizadas) + '</b> Detalles actualizados</li>' +
        (parseInt(ultima.puestos_creados, 10) > 0 ? '<li><i class="fa fa-briefcase"></i><b class="mx-negrita">' + mxNumero(ultima.puestos_creados) + '</b> Puestos creados</li>' : '') +
        '<li><i class="fa fa-times-circle"></i><b class="mx-negrita">' + mxNumero(ultima.errores) + '</b> Filas con error' +
        (conErrores ? '<span class="mx-valor"><button type="button" class="mx-enlace" onclick="descargarErroresImportacion(' + parseInt(ultima.id, 10) + ')">Ver errores</button></span>' : '') +
        '</li></ul>');
}

function enfocarCargaMasiva() {
    var panel = document.getElementById('panelCargaMasiva');
    panel.scrollIntoView({behavior: 'smooth', block: 'center'});
    $('#zonaCarga').focus();
}

/* Listado ------------------------------------------------------------------- */
function prepararFunciones() {
    var posicion = {};
    var activas = {};
    $.each(funciones, function (i, f) {
        posicion[f.cargo_id] = (posicion[f.cargo_id] || 0) + 1;
        f.numero = posicion[f.cargo_id];
        if (f.estado == 1) {
            activas[f.cargo_id] = (activas[f.cargo_id] || 0) + 1;
        }
    });
    $.each(funciones, function (i, f) {
        f.activas_puesto = activas[f.cargo_id] || 0;
        f.excede = limiteFunciones > 0 && f.activas_puesto > limiteFunciones;
        f.busqueda = mxNormalizar([f.cargo, f.empresa, f.descripcion, f.detalle].join(' '));
    });
}

function llenarEmpresas() {
    var empresas = {};
    $.each(funciones, function (i, f) {
        if (!isEmpty(f.empresa)) {
            empresas[f.empresa] = true;
        }
    });
    var opciones = $.map(Object.keys(empresas).sort(), function (empresa) {
        return {value: empresa, text: empresa};
    });
    mxSelectOpciones('#cboFiltroEmpresa', opciones, undefined, 'Todas las empresas');
}

function aplicarFiltros() {
    var texto = mxNormalizar($.trim($('#txtBuscar').val()));
    var empresa = $('#cboFiltroEmpresa').val();
    var puesto = $('#cboFiltroPuesto').val();
    var estado = $('#cboFiltroEstado').val();
    var limite = $('#cboFiltroLimite').val();
    var datos = $.grep(funciones, function (f) {
        return (texto === '' || f.busqueda.indexOf(texto) !== -1)
            && (empresa === '' || f.empresa === empresa)
            && (isEmpty(puesto) || String(f.cargo_id) === puesto)
            && (estado === '' || String(f.estado) === estado)
            && (limite === '' || f.excede);
    });
    dibujarTabla(datos);
}

function dibujarTabla(datos) {
    if (tablaFunciones) {
        tablaFunciones.clear().rows.add(datos).draw();
        return;
    }
    tablaFunciones = mxTabla('#tablaFunciones', {
        "data": datos,
        "ordering": false,
        "language": $.extend({}, MX_IDIOMA_TABLA, {"sInfo": "Mostrando _START_ a _END_ de _TOTAL_ funciones", "sEmptyTable": "No hay funciones registradas"}),
        "columns": [
            {"data": null, "render": function () {
                return '<button type="button" class="mx-btn-icono fn-toggle" data-tip="Ver detalle completo" aria-label="Ver detalle completo"><i class="fa fa-angle-right fn-expandir"></i></button>';
            }},
            {"data": "cargo", "render": function (data, type, row) {
                return '<div class="mx-celda-principal">' + escaparHtml(data) + '</div>' +
                    '<small class="mx-texto-tenue">' + escaparHtml(row.empresa || 'Sin empresa') + '</small>' +
                    (row.excede ? ' <span class="mx-chip ambar" title="Supera el límite de funciones activas">' + row.activas_puesto + '/' + limiteFunciones + '</span>' : '');
            }},
            {"data": "descripcion", "render": function (data, type, row) {
                return '<span class="fn-numero">' + row.numero + '.</span><span class="fn-funcion">' + escaparHtml(data) + '</span>';
            }},
            {"data": "detalle", "render": function (data) {
                return isEmpty(data) ? '<span class="mx-texto-tenue">-</span>' : '<div class="mx-celda-detalle">' + escaparHtml(data) + '</div>';
            }},
            {"data": "estado", "render": function (data) {
                return data == 1 ? '<span class="mx-chip verde">Activa</span>' : '<span class="mx-chip">Inactiva</span>';
            }},
            {"data": "id", "render": function (data, type, row) {
                var id = parseInt(data, 10);
                return '<button type="button" class="mx-btn-icono" data-tip="Editar" aria-label="Editar" onclick="editarFuncion(' + id + ')"><i class="fa fa-pencil"></i></button>' +
                    (row.estado == 1
                        ? '<button type="button" class="mx-btn-icono" data-tip="Desactivar" aria-label="Desactivar" onclick="cambiarEstado(' + id + ', 0)"><i class="fa fa-toggle-on mx-texto-verde"></i></button>'
                        : '<button type="button" class="mx-btn-icono" data-tip="Activar" aria-label="Activar" onclick="cambiarEstado(' + id + ', 1)"><i class="fa fa-toggle-off"></i></button>') +
                    '<button type="button" class="mx-btn-icono peligro" data-tip="Eliminar" aria-label="Eliminar" onclick="cambiarEstado(' + id + ', 2)"><i class="fa fa-trash-o"></i></button>';
            }}
        ]
    });
}

/* Formulario --------------------------------------------------------------- */
/** Llena el combo del formulario y el filtro de puesto (ambos con buscador). */
function llenarPuestos() {
    var opciones = $.map(puestos, function (p) {
        return {value: String(p.id), text: p.descripcion + (p.empresa ? ' — ' + p.empresa : '') + ' (' + p.funciones + ')'};
    });
    mxSelectOpciones('#cboPuesto', opciones, undefined, '');
    mxSelectOpciones('#cboFiltroPuesto', opciones, undefined, 'Todos los puestos');
}

function mostrarCupoPuesto() {
    var id = $('#cboPuesto').val();
    var puesto = $.grep(puestos, function (p) {
        return String(p.id) === String(id);
    })[0];
    if (!puesto) {
        $('#lblCupoPuesto').html('&nbsp;');
        return;
    }
    var actuales = parseInt(puesto.funciones, 10) || 0;
    var texto = 'Funciones activas en el puesto: ' + actuales + (limiteFunciones > 0 ? ' de ' + limiteFunciones : '');
    var lleno = limiteFunciones > 0 && actuales >= limiteFunciones && isEmpty(idFuncionEditar);
    $('#lblCupoPuesto').html(lleno ? '<span class="mx-texto-rojo"><i class="fa fa-exclamation-circle"></i> ' + texto + ': el puesto ya llegó al límite.</span>' : escaparHtml(texto));
}

function nuevaFuncion() {
    idFuncionEditar = null;
    $('#tituloModalFuncion span').text('Nueva función');
    mxSelectValor('#cboPuesto', '');
    $('#txtDescripcion, #txtDetalle').val('').trigger('input');
    mostrarCupoPuesto();
    $('#modalFuncion').modal('show');
}

function editarFuncion(id) {
    loaderShow();
    ax.setAccion("obtenerFuncion");
    ax.addParamTmp("id", id);
    ax.consumir();
}

function mostrarFormulario(funcion) {
    idFuncionEditar = funcion.id;
    $('#tituloModalFuncion span').text('Editar función');
    mxSelectValor('#cboPuesto', funcion.cargo_id);
    $('#txtDescripcion').val(funcion.descripcion).trigger('input');
    $('#txtDetalle').val(funcion.detalle || '').trigger('input');
    mostrarCupoPuesto();
    $('#modalFuncion').modal('show');
}

function guardarFuncion() {
    if (isEmpty($('#cboPuesto').val())) {
        mostrarAdvertencia('Seleccione el puesto.');
        return;
    }
    if (isEmpty($.trim($('#txtDescripcion').val()))) {
        mostrarAdvertencia('Ingrese la función.');
        return;
    }
    mxBotonCargando('#btnGuardarFuncion', true);
    ax.setAccion("guardarFuncion");
    ax.addParamTmp("idEditar", idFuncionEditar);
    ax.addParamTmp("cargoId", $('#cboPuesto').val());
    ax.addParamTmp("descripcion", $('#txtDescripcion').val());
    ax.addParamTmp("detalle", $('#txtDetalle').val());
    ax.consumir();
}

function cambiarEstado(id, estado) {
    var textos = {
        0: ['¿Desactivar la función?', 'Dejará de considerarse en el puesto hasta que la active.', 'Sí, desactivar'],
        1: ['¿Activar la función?', 'Se volverá a considerar en el puesto.', 'Sí, activar'],
        2: ['¿Eliminar la función?', 'Esta acción no se puede deshacer.', 'Sí, eliminar']
    };
    mxConfirmar({titulo: textos[estado][0], texto: textos[estado][1], boton: textos[estado][2], peligro: estado == 2}).then(function (confirmado) {
        if (confirmado) {
            loaderShow();
            ax.setAccion("cambiarEstadoFuncion");
            ax.addParamTmp("id", id);
            ax.addParamTmp("estado", estado);
            ax.consumir();
        }
    });
}

/* Límite --------------------------------------------------------------------- */
function abrirLimite() {
    $('#txtLimite').val(limiteFunciones);
    $('#modalLimite').modal('show');
}

function guardarLimite() {
    var valor = $.trim($('#txtLimite').val());
    if (!/^\d{1,2}$/.test(valor)) {
        mostrarAdvertencia('Ingrese un número entre 0 y 99 (0 = sin límite).');
        return;
    }
    mxBotonCargando('#btnGuardarLimite', true);
    ax.setAccion("guardarMaximo");
    ax.addParamTmp("maximo", valor);
    ax.consumir();
}

/* Excel ------------------------------------------------------------------------ */
function exportarExcel() {
    mxBotonCargando('#btnExportar', true);
    ax.setAccion("exportarExcel");
    ax.consumir();
}

function descargarFormato() {
    ax.setAccion("descargarFormato");
    ax.consumir();
}

function quitarArchivo() {
    archivoImportar = null;
    $('#fileImportar').val('');
    $('#archivoElegido').hide();
    $('#btnImportar').prop('disabled', true);
}

function importarExcel() {
    if (!archivoImportar) {
        mostrarAdvertencia('Seleccione un archivo Excel.');
        return;
    }
    var nombre = archivoImportar.name;
    mxBotonCargando('#btnImportar', true);
    mxLeerBase64(archivoImportar, function (base64) {
        ax.setAccion("importarExcel");
        ax.addParamTmp("fileData", [{name: nombre, base64: base64}]);
        ax.addParamTmp("crearPuestos", $('#chkCrearPuestos').is(':checked') ? 1 : 0);
        ax.addParamTmp("reemplazar", $('#chkReemplazar').is(':checked') ? 1 : 0);
        ax.consumir();
    });
}

function mostrarResultadoImportacion(data) {
    var html = '<ul class="mx-lista">' +
        '<li><i class="fa fa-plus-circle mx-texto-verde"></i> Funciones nuevas<span class="mx-valor">' + mxNumero(data.nuevas) + '</span></li>' +
        '<li><i class="fa fa-refresh"></i> Detalles actualizados<span class="mx-valor">' + mxNumero(data.actualizadas) + '</span></li>' +
        '<li><i class="fa fa-check"></i> Ya existían sin cambios<span class="mx-valor">' + mxNumero(data.sinCambios) + '</span></li>' +
        '<li><i class="fa fa-copy"></i> Repetidas en el archivo (registradas una vez)<span class="mx-valor">' + mxNumero(data.repetidas) + '</span></li>' +
        (data.reemplazadas > 0 ? '<li><i class="fa fa-exchange"></i> Funciones anteriores reemplazadas<span class="mx-valor">' + mxNumero(data.reemplazadas) + '</span></li>' : '') +
        (data.puestosCreados > 0 ? '<li><i class="fa fa-briefcase"></i> Puestos creados<span class="mx-valor">' + mxNumero(data.puestosCreados) + '</span></li>' : '') +
        '<li><i class="fa fa-times-circle mx-texto-rojo"></i> Filas con error<span class="mx-valor">' + mxNumero(data.filasConError) + '</span></li>' +
        '</ul>';
    if (data.filasConError > 0 && data.archivoErrores) {
        archivoErroresImportacion = data.archivoErrores;
        html += '<div class="mx-aviso ambar"><i class="fa fa-exclamation-triangle"></i><div><b>Algunas filas no se importaron</b>' +
            'Revise el detalle (puestos no registrados, textos muy largos o puestos que superan el límite).' +
            '<div style="margin-top: 8px;"><button type="button" class="mx-btn chico" onclick="descargarArchivoBase64(archivoErroresImportacion.nombre, archivoErroresImportacion.base64)"><i class="fa fa-file-excel-o"></i> Descargar errores</button></div></div></div>';
    }
    if (data.puestosCreados > 0) {
        html += '<div class="mx-aviso"><i class="fa fa-info-circle"></i><div><b>Falta sincronizar con SAP</b>' +
            'Sincroniza en Configuración &gt; Colaboradores: pasan a los puestos creados los colaboradores de esa empresa que en SAP tengan exactamente ese nombre.</div></div>';
    }
    $('#resultadoImportacion').html(html);
    $('#modalResultado').modal('show');
}
var archivoErroresImportacion = null;

function descargarErroresImportacion(id) {
    ax.setAccion("descargarErroresImportacion");
    ax.addParamTmp("id", id);
    ax.consumir();
}

function abrirHistorial() {
    $('#tablaHistorial tbody').html('<tr><td colspan="7" class="mx-vacio"><i class="fa fa-circle-o-notch fa-spin"></i>Cargando...</td></tr>');
    $('#modalHistorial').modal('show');
    ax.setAccion("listarImportaciones");
    ax.consumir();
}

function dibujarHistorial(datos) {
    if (datos.length === 0) {
        $('#tablaHistorial tbody').html('<tr><td colspan="7" class="mx-vacio"><i class="fa fa-inbox"></i>Aún no se han importado funciones.</td></tr>');
        return;
    }
    var html = '';
    $.each(datos, function (i, d) {
        html += '<tr><td>' + escaparHtml(d.fecha) + '</td><td class="mx-celda-principal">' + escaparHtml(d.archivo) + '</td><td>' + escaparHtml(d.usuario || '-') + '</td>' +
            '<td>' + mxNumero(d.nuevas) + '</td><td>' + mxNumero(d.actualizadas) + '</td><td>' + mxNumero(d.puestos_creados) + '</td><td>' +
            (parseInt(d.errores, 10) > 0
                ? '<button type="button" class="mx-enlace" onclick="descargarErroresImportacion(' + parseInt(d.id, 10) + ')">' + mxNumero(d.errores) + ' · Descargar</button>'
                : '<span class="mx-chip verde">0</span>') + '</td></tr>';
    });
    $('#tablaHistorial tbody').html(html);
}

/* Escala de evaluación de funciones ------------------------------------------------------------- */
function abrirEscala() {
    loaderShow();
    ax.setAccion("listarEscala");
    ax.consumir();
}

function dibujarEscala(niveles) {
    $('#tablaEscala tbody').html($.map(niveles, function (n) {
        var valor = parseInt(n.valor, 10);
        var numero = function (campo, etiqueta) {
            return '<input type="number" class="mx-control" data-campo="' + campo + '" min="0" max="100" step="0.01" value="' +
                (n[campo] === null || n[campo] === undefined ? '' : parseFloat(n[campo])) + '" aria-label="' + etiqueta + ' del nivel ' + valor + '">';
        };
        return '<tr data-valor="' + valor + '">' +
            '<td><span class="mx-chip cuadrado">' + valor + '</span></td>' +
            '<td><input type="text" class="mx-control" data-campo="nombre" maxlength="60" value="' + escaparHtml(n.nombre) + '" aria-label="Nombre del nivel ' + valor + '"></td>' +
            '<td><input type="text" class="mx-control" data-campo="descripcion" maxlength="300" value="' + escaparHtml(n.descripcion || '') + '" aria-label="Descripción del nivel ' + valor + '"></td>' +
            '<td>' + numero('porcentaje', 'Porcentaje') + '</td>' +
            '<td><div class="fn-rango">' + numero('rango_minimo', 'Rango desde') + '<span>a</span>' + numero('rango_maximo', 'Rango hasta') + '</div></td>' +
            '<td><input type="text" class="mx-control" data-campo="letra" maxlength="1" value="' + escaparHtml(n.letra || '') + '" style="text-transform: uppercase; text-align: center;" aria-label="Letra del nivel ' + valor + '"></td>' +
            '<td><input type="color" class="mx-control" data-campo="color" value="#' + escaparHtml(String(n.color).toLowerCase()) + '" style="padding: 2px; height: 34px;" aria-label="Color del nivel ' + valor + '"></td></tr>';
    }).join(''));
    revisarEscala();
}

/** Niveles cuyo porcentaje queda fuera de su propio rango: una función con ese nivel daría otro nivel alcanzado. */
function nivelesFueraDeRango(niveles) {
    return $.map(niveles, function (n) {
        var porcentaje = parseFloat(n.porcentaje);
        var minimo = parseFloat(n.rango_minimo);
        var maximo = parseFloat(n.rango_maximo);
        return isNaN(porcentaje) || isNaN(minimo) || isNaN(maximo) || (porcentaje >= minimo && porcentaje <= maximo) ? null : n.nombre;
    });
}

/** Advierte (sin bloquear) los niveles cuyo porcentaje no está dentro de su rango. */
function revisarEscala() {
    var niveles = $('#tablaEscala tbody tr').map(function () {
        var nivel = {};
        $(this).find('[data-campo]').each(function () {
            nivel[$(this).data('campo')] = $.trim($(this).val());
        });
        return nivel;
    }).get();
    var fuera = nivelesFueraDeRango(niveles);
    $('#tablaEscala tbody tr').each(function (i) {
        $(this).find('[data-campo="porcentaje"]').toggleClass('fn-fuera-rango', fuera.indexOf(niveles[i].nombre) !== -1);
    });
    $('#avisoEscala').html(fuera.length === 0 ? '' :
        '<div class="mx-aviso ambar"><i class="fa fa-exclamation-triangle"></i><div>El porcentaje de <b>' + escaparHtml(fuera.join(', ')) + '</b> está fuera de su rango: ' +
        'si todas las funciones se califican con ese nivel, el promedio mostraría otro nivel alcanzado. Ajuste el porcentaje o el rango ' +
        '(también conviene revisar los cortes del eje de desempeño en Configuración por período).</div></div>');
}

function guardarEscala() {
    var niveles = $('#tablaEscala tbody tr').map(function () {
        var nivel = {valor: $(this).data('valor')};
        $(this).find('[data-campo]').each(function () {
            nivel[$(this).data('campo')] = $.trim($(this).val());
        });
        return nivel;
    }).get();
    mxBotonCargando('#btnGuardarEscala', true);
    ax.setAccion("guardarEscala");
    ax.addParamTmp("niveles", niveles);
    ax.consumir();
}
