/*
 * Evaluaciones (Configuración > Evaluaciones): pestañas Objetivos, Competencias y Periodo de prueba.
 * Reúne las pantallas anteriores evaluaciones_desempenio.php (tipo 1), evaluaciones_potencial.php (tipo 2)
 * y evaluaciones_periodo_prueba.php (tipo 3) con las mismas acciones de EvaluacionControlador.
 *
 * Secciones:
 *   1. Configuración por tipo de evaluación y arranque
 *   2. Respuestas del servidor
 *   3. Catálogos e indicadores
 *   4. Listados: filtros y tablas
 *   5. Acciones de la lista (activar, desactivar, cerrar, eliminar)
 *   6. Formulario: cabecera y períodos
 *   7. Formulario: preguntas
 *   8. Formulario: generar copia y guardar
 *   9. Copiar las evaluaciones de otro período
 */

/* 1. Configuración por tipo de evaluación y arranque ------------------------------------------------ */
/**
 * Diferencias entre los tipos (las mismas que tenían las pantallas anteriores):
 *   destino: 'categoria' (obligatoria), 'categoriaOCargo' (opcional, por nivel -tabla categoria- o por puesto) o null.
 *   editarInactiva / eliminarInactiva: si se puede editar / eliminar cuando la evaluación está inactiva.
 */
var TIPOS = {
    1: {nombre: 'objetivos', nuevo: 'Nueva evaluación de objetivos', destino: 'categoria', usaPeriodos: true, usaCompetencias: true, permiteCopia: false, editarInactiva: true, eliminarInactiva: true},
    2: {nombre: 'competencias', nuevo: 'Nueva evaluación de competencias', destino: 'categoriaOCargo', usaPeriodos: true, usaCompetencias: true, permiteCopia: true, editarInactiva: true, eliminarInactiva: false},
    3: {nombre: 'periodo de prueba', nuevo: 'Nueva evaluación de periodo de prueba', destino: null, usaPeriodos: false, usaCompetencias: false, permiteCopia: true, editarInactiva: false, eliminarInactiva: false}
};
var ESTADOS = {
    1: '<span class="mx-chip verde">Activa</span>',
    2: '<span class="mx-chip">Inactiva</span>',
    3: '<span class="mx-chip azul"><i class="fa fa-lock"></i> Cerrada</span>'
};
/**
 * Estados del período (abierto o programado) en que se activan, agregan y copian evaluaciones (EvaluacionNegocio::PERIODO_*).
 * Al cerrarse el período sus evaluaciones activas se cierran con él (motivo PERIODO_CERRADO) y vuelven si se reabre.
 */
var ESTADOS_PERIODO_VIGENTE = [1, 4];
var PERIODO_CERRADO = 3;

var catalogos = {categoria: [], competencia: [], cargo: [], periodo: []};
var evaluaciones = {1: [], 2: [], 3: []};
var tablas = {1: null, 2: null, 3: null};
var tipoActivo = 1;

/* Estado del formulario */
var formulario = {tipo: 1, id: null, periodosOriginales: [], preguntasEliminadas: [], anios: [], periodos: []};

$(document).ready(function () {
    ax.setSuccess("successEvaluaciones");
    mxIniciarPestanas('#pestanasEvaluaciones', function (panel) {
        tipoActivo = parseInt(panel.replace('panelTipo', ''), 10);
        $('#btnNuevaEvaluacion span').text(TIPOS[tipoActivo].nuevo);
        $('#btnCopiarPeriodo').toggle(TIPOS[tipoActivo].usaPeriodos);
    });
    mxTooltips('.mx-page');
    mxContador('#txtDescripcionEvaluacion', '#cntDescripcionEvaluacion', 200);
    iniciarFiltros();
    iniciarFormulario();

    loaderShow();
    ax.setAccion("obtenerConfiguracionesIniciales");
    ax.addParamTmp("tipoEvaluacion", 1);
    ax.consumir();
    listar(2);
    listar(3);
});

function iniciarFiltros() {
    $('.ev-filtro-estado').each(function () {
        var tipo = $(this).data('tipo');
        $(this).html('<option value="">Todos los estados</option><option value="1">Activas</option><option value="2">Inactivas</option>' +
            (TIPOS[tipo].usaPeriodos ? '<option value="3">Cerradas</option>' : ''));
    });
    $('.ev-filtro-destino[data-tipo=2]').html('<option value="">Niveles y puestos</option><option value="categoria">Por nivel</option><option value="cargo">Por puesto</option>');
    $('.ev-buscar').on('input', mxRetrasar(function () {
        filtrar($(this).data('tipo'));
    }, 200));
    $('.ev-filtro-periodo, .ev-filtro-destino, .ev-filtro-estado').on('change', function () {
        filtrar($(this).data('tipo'));
    });
}

function iniciarFormulario() {
    mxSelect('#cboCategoriaEvaluacion', {placeholder: 'Seleccione el nivel'});
    mxSelect('#cboCargoEvaluacion', {placeholder: 'Busque el puesto...'});
    $('input[name=rdbDestino]').on('change', mostrarDestino);
    $('#listaPreguntas').on('click', '.ev-quitar', function () {
        quitarPregunta($(this).closest('.ev-pregunta'));
    }).on('change', '.ev-competencia', function () {
        var texto = $(this).val() ? $(this).find('option:selected').text() : '';
        if (texto) {
            $(this).closest('.ev-pregunta').find('.ev-texto').val(texto).trigger('input');
        }
    }).on('input', '.ev-texto', function () {
        $(this).closest('.ev-pregunta').find('.ev-largo').text($(this).val().length + '/512');
    });
    mxOrdenable('#listaPreguntas', numerarPreguntas);
}

/* 2. Respuestas del servidor ------------------------------------------------------------------------- */
function successEvaluaciones(response) {
    if (response.status !== 'ok') {
        loaderClose();
        mxBotonCargando('#btnGuardarEvaluacion', false);
        mxBotonCargando('#btnCopiar', false);
        return;
    }
    var data = response.data || [];
    switch (response[PARAM_ACCION_NAME]) {
        case 'obtenerConfiguracionesIniciales':
            cargarCatalogos(data);
            cargarEvaluaciones(1, data.evaluacion);
            loaderClose();
            break;
        case 'obtenerEvaluacionXPeriodoXCategoria':
            cargarEvaluaciones(parseInt(response.tag, 10), data.evaluacion);
            loaderClose();
            break;
        case 'obtenerConfiguracionesEvaluacion':
            loaderClose();
            abrirFormulario(data);
            break;
        case 'guardarEvaluacion':
            mxBotonCargando('#btnGuardarEvaluacion', false);
            $('#modalEvaluacion').modal('hide');
            mxToast('Evaluación guardada.');
            listar(formulario.tipo);
            break;
        case 'copiarEvaluacionesPeriodo':
            mxBotonCargando('#btnCopiar', false);
            respuestaCopia(data, parseInt(response.tag, 10));
            break;
        case 'eliminarEvaluacion':
            respuestaEliminar(data, parseInt(response.tag, 10));
            break;
        case 'activarEvaluacionPeriodo':
        case 'desactivarEvaluacionPeriodo':
        case 'cerrarEvaluacionPeriodo':
            mxToast({activarEvaluacionPeriodo: 'Evaluación activada.', desactivarEvaluacionPeriodo: 'Evaluación desactivada.',
                cerrarEvaluacionPeriodo: 'Evaluación cerrada.'}[response[PARAM_ACCION_NAME]]);
            listar(parseInt(response.tag, 10));
            break;
    }
}

/** Lista de evaluaciones de un tipo (misma acción que usaban las pantallas anteriores para refrescar). */
function listar(tipo) {
    loaderShow();
    ax.setAccion("obtenerEvaluacionXPeriodoXCategoria");
    ax.addParamTmp("periodoId", null);
    ax.addParamTmp("categoriaId", null);
    ax.addParamTmp("tipoEvaluacion", tipo);
    ax.setTag(String(tipo));
    ax.consumir();
}

/* 3. Catálogos e indicadores -------------------------------------------------------------------------- */
function cargarCatalogos(data) {
    catalogos.categoria = data.categoria || [];
    catalogos.competencia = data.competencia || [];
    catalogos.cargo = data.cargo || [];
    catalogos.periodo = data.periodo || [];

    var categorias = $.map(catalogos.categoria, function (c) {
        return {value: String(c.id), text: c.descripcion};
    });
    mxSelectOpciones('#cboCategoriaEvaluacion', categorias, '');
    mxSelectOpciones('#cboCargoEvaluacion', $.map(catalogos.cargo, function (c) {
        return {value: String(c.id), text: c.descripcion};
    }), '');

    var periodos = '<option value="">Todos los períodos</option>' + $.map(catalogos.periodo, function (p) {
        return '<option value="' + parseInt(p.periodo_id, 10) + '">' + escaparHtml(p.periodo) + (p.estado == 1 ? ' (activo)' : '') + '</option>';
    }).join('');
    $('.ev-filtro-periodo').html(periodos);
    $('.ev-filtro-destino[data-tipo=1]').html('<option value="">Todos los niveles</option>' + $.map(catalogos.categoria, function (c) {
        return '<option value="' + parseInt(c.id, 10) + '">' + escaparHtml(c.descripcion) + '</option>';
    }).join(''));

    var activo = $.grep(catalogos.periodo, function (p) {
        return p.estado == 1;
    })[0];
    $('#indPeriodo').text(activo ? activo.periodo : 'Sin período activo');
    $('#indPeriodoFechas').text(activo ? mxFechaTexto(activo.fecha_inicio) + ' al ' + mxFechaTexto(activo.fecha_fin) : ' ');
}

function cargarEvaluaciones(tipo, datos) {
    evaluaciones[tipo] = datos || [];
    $.each(evaluaciones[tipo], function (i, e) {
        e.busqueda = mxNormalizar([e.codigo, e.descripcion, e.categoria, e.cargo_descripcion, e.periodo].join(' '));
    });
    filtrar(tipo);
    dibujarIndicadores();
}

function dibujarIndicadores() {
    $.each([1, 2], function (i, tipo) {
        var total = {}, activas = {};
        $.each(evaluaciones[tipo], function (j, e) {
            total[e.evaluacion_id] = true;
            if (e.estado == 1) {
                activas[e.evaluacion_id] = true;
            }
        });
        $('#indTipo' + tipo + ', #cntTipo' + tipo).text(mxNumero(Object.keys(total).length));
        $('#indTipo' + tipo + 'Activas').text(mxNumero(Object.keys(activas).length));
    });
    var activa = $.grep(evaluaciones[3], function (e) {
        return e.estado == 1;
    })[0];
    $('#indTipo3, #cntTipo3').text(mxNumero(evaluaciones[3].length));
    $('#indTipo3Activa').text(activa ? 'Activa: ' + activa.codigo : 'Ninguna activa');
}

/* 4. Listados: filtros y tablas ------------------------------------------------------------------------ */
function filtrar(tipo) {
    var $panel = $('#panelTipo' + tipo);
    var texto = mxNormalizar($.trim($panel.find('.ev-buscar').val()));
    var periodo = $panel.find('.ev-filtro-periodo').val() || '';
    var destino = $panel.find('.ev-filtro-destino').val() || '';
    var estado = $panel.find('.ev-filtro-estado').val() || '';
    var datos = $.grep(evaluaciones[tipo], function (e) {
        return (texto === '' || e.busqueda.indexOf(texto) !== -1)
            && (periodo === '' || String(e.periodo_id) === periodo)
            && (destino === '' || cumpleDestino(tipo, e, destino))
            && (estado === '' || String(e.estado) === estado);
    });
    dibujarTabla(tipo, datos);
}

function cumpleDestino(tipo, e, destino) {
    if (tipo === 1) {
        return String(e.categoria_id) === destino;
    }
    return destino === 'cargo' ? !isEmpty(e.cargo_id) : isEmpty(e.cargo_id);
}

function dibujarTabla(tipo, datos) {
    if (tablas[tipo]) {
        tablas[tipo].clear().rows.add(datos).draw(false);
        return;
    }
    tablas[tipo] = mxTabla('#tablaTipo' + tipo, {
        "data": datos,
        "ordering": false,
        "language": $.extend({}, MX_IDIOMA_TABLA, {"sInfo": "Mostrando _START_ a _END_ de _TOTAL_ registros", "sEmptyTable": "No hay evaluaciones registradas"}),
        "columns": columnasTabla(tipo)
    });
}

function columnasTabla(tipo) {
    var columnas = [
        {"data": "codigo", "render": function (data) {
            return '<span class="ev-codigo">' + escaparHtml(data) + '</span>';
        }},
        {"data": "descripcion", "render": function (data) {
            return '<div class="mx-celda-principal">' + escaparHtml(data) + '</div>';
        }}
    ];
    if (TIPOS[tipo].usaPeriodos) {
        columnas.push({"data": "categoria", "render": function (data, type, row) {
            return renderDestino(row);
        }});
        columnas.push({"data": "periodo", "render": function (data) {
            return escaparHtml(data || '-');
        }});
    } else {
        columnas.push({"data": "fecha_creacion", "render": function (data) {
            return escaparHtml(mxFechaTexto(data));
        }});
    }
    columnas.push({"data": "estado", "render": function (data, type, row) {
        // Inactivada por la regla del período "Evaluación de competencias de operarios" (Configuración por período)
        if (parseInt(data, 10) === 2 && row.motivo_inactivo === 'COMPETENCIAS_OPERARIOS') {
            return '<span class="mx-chip" data-tip="Regla del período: a los operarios no se les evalúa competencias. Se reactiva al habilitar la regla en Configuración por período.">Inactiva (regla del período)</span>';
        }
        if (parseInt(data, 10) === 3 && row.motivo_inactivo === 'PERIODO_CERRADO') {
            return '<span class="mx-chip azul" data-tip="Se cerró al cerrarse el período. Si el período se vuelve a abrir, vuelve a quedar activa."><i class="fa fa-lock"></i> Cerrada con el período</span>';
        }
        return ESTADOS[parseInt(data, 10)] || '-';
    }});
    columnas.push({"data": "evaluacion_id", "render": function (data, type, row) {
        return renderAcciones(tipo, row);
    }});
    return columnas;
}

function renderDestino(row) {
    if (!isEmpty(row.cargo_id)) {
        return '<span class="mx-chip violeta">Puesto</span> ' + escaparHtml(row.cargo_descripcion || '-');
    }
    return isEmpty(row.categoria) ? '<span class="mx-texto-tenue">-</span>' : '<span class="mx-chip azul">Nivel</span> ' + escaparHtml(row.categoria);
}

/**
 * Mismas acciones que las pantallas anteriores:
 *   objetivos / competencias (por período): activa -> editar, eliminar, desactivar, cerrar; inactiva -> editar,
 *   eliminar (solo objetivos), activar (solo si el período está abierto o programado); cerrada -> sin acciones.
 *   periodo de prueba (por evaluación): activa -> editar, eliminar, desactivar; inactiva -> activar.
 */
function renderAcciones(tipo, row) {
    var estado = parseInt(row.estado, 10);
    var evaluacionId = parseInt(row.evaluacion_id, 10);
    var fila = tipo + ', ' + (TIPOS[tipo].usaPeriodos ? parseInt(row.id, 10) : evaluacionId);
    var periodoVigente = !TIPOS[tipo].usaPeriodos || ESTADOS_PERIODO_VIGENTE.indexOf(parseInt(row.periodo_estado, 10)) !== -1;
    var html = '';
    if (estado === 3) {
        return '<span class="mx-texto-tenue">-</span>';
    }
    if (estado === 1 || TIPOS[tipo].editarInactiva) {
        html += boton('Editar', 'fa-pencil', 'editarEvaluacion(' + tipo + ', ' + evaluacionId + ')');
    }
    if (estado === 1 || TIPOS[tipo].eliminarInactiva) {
        html += boton('Eliminar', 'fa-trash-o', 'eliminarEvaluacion(' + tipo + ', ' + evaluacionId + ', \'' + escaparHtml(row.codigo) + '\')', 'peligro');
    }
    if (estado === 1) {
        html += boton(TIPOS[tipo].usaPeriodos ? 'Desactivar en el período' : 'Desactivar', 'fa-toggle-on mx-texto-verde', 'cambiarEstadoEvaluacion(' + fila + ', \'desactivar\')');
        if (TIPOS[tipo].usaPeriodos) {
            html += boton('Cerrar evaluación del período', 'fa-lock', 'cambiarEstadoEvaluacion(' + fila + ', \'cerrar\')');
        }
    } else if (periodoVigente) {
        html += boton(TIPOS[tipo].usaPeriodos ? 'Activar en el período' : 'Activar', 'fa-toggle-off', 'cambiarEstadoEvaluacion(' + fila + ', \'activar\')');
    }
    return html || '<span class="mx-texto-tenue">-</span>';
}

function boton(texto, icono, accion, clase) {
    return '<button type="button" class="mx-btn-icono' + (clase ? ' ' + clase : '') + '" data-tip="' + texto + '" aria-label="' + texto + '" onclick="' + accion + '"><i class="fa ' + icono + '"></i></button>';
}

/* 5. Acciones de la lista (activar, desactivar, cerrar, eliminar) ------------------------------------------ */
function filaPorId(tipo, id) {
    return $.grep(evaluaciones[tipo], function (e) {
        return String(TIPOS[tipo].usaPeriodos ? e.id : e.evaluacion_id) === String(id);
    })[0];
}

/** id: evaluación-período (objetivos y competencias) o evaluación (periodo de prueba). */
function cambiarEstadoEvaluacion(tipo, id, operacion) {
    var fila = filaPorId(tipo, id);
    var periodo = TIPOS[tipo].usaPeriodos ? ' en el período ' + fila.periodo : '';
    var textos = {
        activar: ['¿Activar la evaluación' + periodo + '?', TIPOS[tipo].usaPeriodos ? 'Las demás evaluaciones del mismo período y destino se desactivarán.' : 'Solo puede haber una evaluación de periodo de prueba activa.', 'Sí, activar'],
        desactivar: ['¿Desactivar la evaluación' + periodo + '?', 'No se podrá asignar mientras esté inactiva.', 'Sí, desactivar'],
        cerrar: ['¿Cerrar la evaluación' + periodo + '?', 'Se cierra cuando todas las evaluaciones asignadas están finalizadas. Esta acción no se puede deshacer.', 'Sí, cerrar']
    };
    mxConfirmar({titulo: textos[operacion][0], texto: textos[operacion][1], boton: textos[operacion][2], peligro: operacion !== 'activar'}).then(function (confirmado) {
        if (!confirmado) {
            return;
        }
        loaderShow();
        ax.setAccion(operacion + "EvaluacionPeriodo");
        ax.addParamTmp("id", id);
        if (operacion === 'activar' && TIPOS[tipo].usaPeriodos) {
            ax.addParamTmp("periodoId", fila.periodo_id);
            ax.addParamTmp("categoriaId", fila.categoria_id);
            ax.addParamTmp("cargo", fila.cargo_id);
        }
        if (operacion !== 'cerrar') {
            ax.addParamTmp("tipoEvaluacion", tipo);
        }
        ax.setTag(String(tipo));
        ax.consumir();
    });
}

function eliminarEvaluacion(tipo, id, codigo) {
    mxConfirmar({titulo: '¿Eliminar la evaluación ' + codigo + '?', texto: 'No se puede eliminar si ya fue asignada a colaboradores.', boton: 'Sí, eliminar', peligro: true}).then(function (confirmado) {
        if (confirmado) {
            loaderShow();
            ax.setAccion("eliminarEvaluacion");
            ax.addParamTmp("id", id);
            ax.setTag(String(tipo));
            ax.consumir();
        }
    });
}

/** El servidor devuelve un texto cuando la evaluación ya está asignada a colaboradores. */
function respuestaEliminar(data, tipo) {
    loaderClose();
    if (typeof data === 'string') {
        mostrarAdvertencia(data);
        return;
    }
    mxToast('Evaluación eliminada.');
    listar(tipo);
}

/* 6. Formulario: cabecera y períodos ---------------------------------------------------------------------- */
function nuevaEvaluacion() {
    editarEvaluacion(tipoActivo, null);
}

/** Pide años, períodos y (al editar) la evaluación con sus preguntas. */
function editarEvaluacion(tipo, id) {
    formulario.tipo = tipo;
    formulario.id = id;
    loaderShow();
    ax.setAccion("obtenerConfiguracionesEvaluacion");
    ax.addParamTmp("id", id);
    ax.consumir();
}

function abrirFormulario(data) {
    var tipo = formulario.tipo;
    var config = TIPOS[tipo];
    var cabecera = (data.evaluacion || [])[0];
    formulario.preguntasEliminadas = [];
    formulario.anios = data.anio || [];
    formulario.periodos = data.periodo || [];
    formulario.periodosOriginales = $.map(data.evaluacion || [], function (e) {
        return isEmpty(e.periodo_id) ? null : String(e.periodo_id);
    });

    $('#tituloModalEvaluacion span').text(cabecera ? 'Editar evaluación ' + cabecera.codigo : config.nuevo);
    $('#txtDescripcionEvaluacion').val(cabecera ? cabecera.descripcion : '').trigger('input');
    prepararDestino(config, cabecera);
    $('#campoPeriodos').toggle(config.usaPeriodos);
    dibujarPeriodos();
    dibujarPreguntas(data.pregunta || []);
    $('#btnGenerarCopia').toggle(config.permiteCopia && !!cabecera);
    $('#modalEvaluacion').modal('show');
}

/** Objetivos: nivel (categoria) obligatorio. Competencias: nivel o puesto. Periodo de prueba: sin destino. Al editar no se cambia. */
function prepararDestino(config, cabecera) {
    $('#campoDestino').toggle(config.destino !== null);
    $('#campoDescripcion').toggleClass('col-md-6', config.destino !== null).toggleClass('col-md-12', config.destino === null);
    $('#opcionesDestino').toggle(config.destino === 'categoriaOCargo');
    $('#lblDestino').html(config.destino === 'categoria' ? 'Nivel <span class="mx-requerido">*</span>' : 'Aplica a');

    var porCargo = cabecera && !isEmpty(cabecera.cargo_id);
    $('#rdbDestinoCategoria').prop('checked', !porCargo);
    $('#rdbDestinoCargo').prop('checked', porCargo);
    mxSelectValor('#cboCategoriaEvaluacion', cabecera && !isEmpty(cabecera.categoria_id) ? String(cabecera.categoria_id) : '');
    mxSelectValor('#cboCargoEvaluacion', porCargo ? String(cabecera.cargo_id) : '');
    mostrarDestino();
    bloquearDestino(!!cabecera);
}

function mostrarDestino() {
    var porCargo = $('#rdbDestinoCargo').is(':checked') && TIPOS[formulario.tipo].destino === 'categoriaOCargo';
    $('#campoCategoria').toggle(!porCargo);
    $('#campoCargo').toggle(porCargo);
}

function bloquearDestino(bloquear) {
    $('input[name=rdbDestino]').prop('disabled', bloquear);
    $.each(['#cboCategoriaEvaluacion', '#cboCargoEvaluacion'], function (i, selector) {
        var instancia = $(selector)[0].tomselect;
        if (instancia) {
            if (bloquear) {
                instancia.disable();
            } else {
                instancia.enable();
            }
        } else {
            $(selector).prop('disabled', bloquear);
        }
    });
}

/**
 * Períodos agrupados por año; marca los asignados y muestra el estado del período en la evaluación.
 * A un período cerrado no se le agregan evaluaciones: solo se puede quitar una que tenga inactiva (sin usar).
 */
function dibujarPeriodos() {
    var estados = estadosPeriodoEvaluacion();
    var html = $.map(formulario.anios, function (anio) {
        var periodos = $.grep(formulario.periodos, function (p) {
            return String(p.anio_id) === String(anio.id);
        });
        if (periodos.length === 0) {
            return null;
        }
        return '<div class="ev-periodos-anio"><b>' + escaparHtml(anio.nombre) + '</b>' + $.map(periodos, function (p) {
            var id = String(p.periodo_id);
            var estado = estados[id];
            var cerrado = parseInt(p.estado, 10) === PERIODO_CERRADO;
            // En un cerrado solo queda marcado si la evaluación ya lo tiene (en una copia nueva, no)
            var marcado = formulario.periodosOriginales.indexOf(id) !== -1 && (!cerrado || !!estado);
            return '<label class="mx-casilla"><input type="checkbox" class="ev-periodo" value="' + parseInt(id, 10) + '"' +
                (marcado ? ' checked' : '') + (cerrado && estado !== 2 ? ' disabled' : '') + '> ' + escaparHtml(p.periodo) +
                (cerrado ? ' <span class="mx-texto-tenue">(cerrado)</span>' : '') +
                (estado ? ' ' + ESTADOS[estado] : '') + '</label>';
        }).join('') + '</div>';
    }).join('');
    $('#listaPeriodos').html(html || '<div class="mx-texto-tenue">No hay períodos registrados.</div>');
}

function periodosMarcados() {
    return $('#listaPeriodos .ev-periodo:checked').map(function () {
        return String($(this).val());
    }).get();
}

function estadosPeriodoEvaluacion() {
    var estados = {};
    if (!isEmpty(formulario.id)) {
        $.each(evaluaciones[formulario.tipo], function (i, e) {
            if (String(e.evaluacion_id) === String(formulario.id) && !isEmpty(e.periodo_id)) {
                estados[String(e.periodo_id)] = parseInt(e.estado, 10);
            }
        });
    }
    return estados;
}

/* 7. Formulario: preguntas ------------------------------------------------------------------------------- */
function dibujarPreguntas(preguntas) {
    $('#listaPreguntas').empty();
    $.each(preguntas, function (i, p) {
        agregarPregunta(p);
    });
    numerarPreguntas();
}

/** Agrega una pregunta (vacía o existente). data-id vacío = pregunta nueva. */
function agregarPregunta(pregunta) {
    pregunta = pregunta || {};
    var $fila = $('<div class="ev-pregunta">').attr('data-id', isEmpty(pregunta.id) ? '' : pregunta.id).html(
        '<span class="mx-arrastrar" aria-hidden="true"><i class="fa fa-bars"></i></span>' +
        '<span class="ev-numero"></span>' +
        '<div class="ev-pregunta-cuerpo">' +
        (TIPOS[formulario.tipo].usaCompetencias ? opcionesCompetencia(pregunta.competencia_id) : '') +
        '<textarea class="mx-control ev-texto" maxlength="512" rows="2" placeholder="Texto de la pregunta (máximo 512 caracteres)" aria-label="Pregunta"></textarea>' +
        '<div class="ev-pregunta-pie"><span class="ev-largo">0/512</span></div>' +
        '</div>' +
        '<button type="button" class="mx-btn-icono peligro ev-quitar" data-tip="Quitar pregunta" aria-label="Quitar pregunta"><i class="fa fa-trash-o"></i></button>');
    $fila.find('.ev-texto').val(pregunta.descripcion || '');
    $('#listaPreguntas').append($fila);
    $fila.find('.ev-texto').trigger('input');
    numerarPreguntas();
    if (isEmpty(pregunta.id) && isEmpty(pregunta.descripcion)) {
        $fila[0].scrollIntoView({block: 'nearest'});
        $fila.find(TIPOS[formulario.tipo].usaCompetencias ? '.ev-competencia' : '.ev-texto').focus();
    }
}

function opcionesCompetencia(seleccionada) {
    return '<select class="mx-control ev-competencia" aria-label="Competencia"><option value="">Seleccione competencia (opcional)</option>' +
        $.map(catalogos.competencia, function (c) {
            return '<option value="' + parseInt(c.id, 10) + '"' + (String(c.id) === String(seleccionada) ? ' selected' : '') + '>' + escaparHtml(c.descripcion) + '</option>';
        }).join('') + '</select>';
}

function quitarPregunta($fila) {
    var id = $fila.attr('data-id');
    if (!isEmpty(id)) {
        formulario.preguntasEliminadas.push(id);
    }
    $fila.remove();
    numerarPreguntas();
}

function numerarPreguntas() {
    $('#listaPreguntas .ev-pregunta').each(function (i) {
        $(this).find('.ev-numero').text(i + 1);
    });
    $('#cntPreguntas').text($('#listaPreguntas .ev-pregunta').length);
}

/** Preguntas en el formato del servidor: las nuevas llevan id "nuevaPregunta-<número>". */
function preguntasFormulario() {
    return $('#listaPreguntas .ev-pregunta').map(function (i) {
        var numero = i + 1;
        var id = $(this).attr('data-id');
        return {
            id: isEmpty(id) ? 'nuevaPregunta-' + numero : id,
            numero: numero,
            descripcion: $.trim($(this).find('.ev-texto').val()),
            competenciaId: $(this).find('.ev-competencia').val() || ''
        };
    }).get();
}

/* 8. Formulario: generar copia y guardar ------------------------------------------------------------------ */
/** La copia se guarda como evaluación nueva con las mismas preguntas; se puede elegir otro destino. */
function generarCopia() {
    formulario.id = null;
    formulario.preguntasEliminadas = [];
    formulario.periodosOriginales = periodosMarcados();
    dibujarPeriodos();
    formulario.periodosOriginales = [];
    $('#listaPreguntas .ev-pregunta').attr('data-id', '');
    $('#txtDescripcionEvaluacion').val('Copia de ' + $('#txtDescripcionEvaluacion').val()).trigger('input');
    $('#tituloModalEvaluacion span').text('Copia de evaluación');
    $('#btnGenerarCopia').hide();
    bloquearDestino(false);
    mxToast('Copia lista para editar.', 'info');
}

function validarFormulario(config, preguntas) {
    if (isEmpty($.trim($('#txtDescripcionEvaluacion').val()))) {
        return 'Ingrese la descripción de la evaluación.';
    }
    if (config.destino === 'categoria' && isEmpty($('#cboCategoriaEvaluacion').val())) {
        return 'Seleccione el nivel.';
    }
    if (config.usaPeriodos && periodosMarcados().length === 0) {
        return 'Seleccione al menos un período.';
    }
    if (preguntas.length === 0) {
        return 'Ingrese al menos una pregunta.';
    }
    var vacia = $.grep(preguntas, function (p) {
        return p.descripcion === '';
    })[0];
    return vacia ? 'Ingrese el texto de la pregunta N° ' + vacia.numero + '.' : null;
}

function guardarEvaluacion() {
    var tipo = formulario.tipo;
    var config = TIPOS[tipo];
    var preguntas = preguntasFormulario();
    var error = validarFormulario(config, preguntas);
    if (error) {
        mostrarAdvertencia(error);
        return;
    }
    var destino = destinoFormulario(config);
    mxBotonCargando('#btnGuardarEvaluacion', true);
    ax.setAccion("guardarEvaluacion");
    ax.addParamTmp("idEvaluacion", formulario.id);
    ax.addParamTmp("descripcion", $.trim($('#txtDescripcionEvaluacion').val()));
    ax.addParamTmp("tipoEvaluacion", tipo);
    ax.addParamTmp("categoriaId", destino.categoriaId);
    ax.addParamTmp("cargoId", destino.cargoId);
    ax.addParamTmp("listaPregunta", preguntas);
    ax.addParamTmp("listaPreguntaEliminada", formulario.preguntasEliminadas);
    if (config.usaPeriodos) {
        var marcados = periodosMarcados();
        ax.addParamTmp("listaPeriodo", $.map(marcados, function (id) {
            return {id: id};
        }));
        ax.addParamTmp("listaPeriodoEliminado", $.grep(formulario.periodosOriginales, function (id) {
            return marcados.indexOf(id) === -1;
        }));
    }
    ax.consumir();
}

function destinoFormulario(config) {
    if (config.destino === null) {
        return {categoriaId: null, cargoId: null};
    }
    var porCargo = config.destino === 'categoriaOCargo' && $('#rdbDestinoCargo').is(':checked');
    return {
        categoriaId: porCargo ? null : ($('#cboCategoriaEvaluacion').val() || null),
        cargoId: porCargo ? ($('#cboCargoEvaluacion').val() || null) : null
    };
}

/* Utilidades ------------------------------------------------------------------------------------------------ */
/** aaaa-mm-dd[ hh:mm:ss] -> dd/mm/aaaa. */

/* 9. Copiar las evaluaciones de otro período ---------------------------------------------------------------- */
/** Se copia a un período abierto o programado (ESTADOS_PERIODO_VIGENTE). */
var NOMBRE_ESTADO_PERIODO = {1: ' (abierto)', 3: ' (cerrado)', 4: ' (programado)'};

function abrirCopia() {
    var periodos = catalogos.periodo;
    var destinos = $.grep(periodos, function (p) {
        return ESTADOS_PERIODO_VIGENTE.indexOf(parseInt(p.estado, 10)) !== -1;
    });
    if (destinos.length === 0) {
        mostrarAdvertencia('No hay un período abierto ni programado al que copiar evaluaciones.');
        return;
    }
    var opcion = function (p) {
        return '<option value="' + parseInt(p.periodo_id, 10) + '">' + escaparHtml(p.periodo) + (NOMBRE_ESTADO_PERIODO[p.estado] || '') + '</option>';
    };
    var destino = destinos[0];
    var origen = $.grep(periodos, function (p) {
        return p.periodo_id != destino.periodo_id && p.estado == 3;
    })[0] || $.grep(periodos, function (p) {
        return p.periodo_id != destino.periodo_id;
    })[0];
    $('#cboCopiaDestino').html($.map(destinos, opcion).join('')).val(String(destino.periodo_id));
    $('#cboCopiaOrigen').html($.map(periodos, opcion).join('')).val(origen ? String(origen.periodo_id) : '');
    $('#lblCopia').html('Evaluaciones de <b>' + escaparHtml(TIPOS[tipoActivo].nombre) + '</b>.');
    $('#modalCopia').modal('show');
}

function copiarEvaluaciones() {
    var origen = $('#cboCopiaOrigen').val();
    var destino = $('#cboCopiaDestino').val();
    if (isEmpty(origen) || isEmpty(destino) || origen === destino) {
        mostrarAdvertencia('Elija dos períodos distintos.');
        return;
    }
    mxConfirmar({
        titulo: '¿Copiar las evaluaciones de ' + TIPOS[tipoActivo].nombre + '?',
        texto: 'De ' + $('#cboCopiaOrigen option:selected').text() + ' a ' + $('#cboCopiaDestino option:selected').text() + '.',
        boton: 'Sí, copiar'
    }).then(function (confirmado) {
        if (confirmado) {
            mxBotonCargando('#btnCopiar', true);
            ax.setAccion("copiarEvaluacionesPeriodo");
            ax.addParamTmp("origenId", origen);
            ax.addParamTmp("destinoId", destino);
            ax.addParamTmp("tipoEvaluacion", tipoActivo);
            ax.setTag(String(tipoActivo));
            ax.consumir();
        }
    });
}

function respuestaCopia(data, tipo) {
    $('#modalCopia').modal('hide');
    if (data.origen === 0) {
        mostrarAdvertencia('El período de origen no tiene evaluaciones de ' + TIPOS[tipo].nombre + ' activas ni cerradas con el período.');
        return;
    }
    mxToast(data.copiadas === 0
        ? 'El destino ya tenía todas las evaluaciones configuradas.'
        : 'Se copiaron ' + data.copiadas + ' evaluaciones' + (data.omitidas > 0 ? ' (' + data.omitidas + ' ya estaban configuradas).' : '.'));
    listar(tipo);
}
