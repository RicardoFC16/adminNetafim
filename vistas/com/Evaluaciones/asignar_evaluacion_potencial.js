/*
 * Evaluación de competencias personales (Ev. Desempeño > Ev. Comp. personales).
 * El jefe evalúa las competencias de sus colaboradores y puede asignarles un evaluador; el evaluador asignado
 * evalúa a quienes le asignaron. Cada competencia se califica con la escala del catálogo competencia_escala.
 *
 * Acciones del servidor (AsignarEvaluacionControlador): obtenerConfiguracionesIniciales, obtenerEvaluacionesXPeriodo,
 * obtenerConfiguracionesAutoevaluacion (calificar), obtenerConfiguracionesVisualizar (ver), guardarPreguntas (enviar,
 * con el comentario de cada competencia y los archivos de sustento), guardarEvaluadorAsignado y
 * descargarArchivoEvaluacion. Cada competencia muestra su definición y, en cada nivel, lo que significa en ella
 * (funciones de apoyo vc* de visor_competencias.js, compartidas con el visor de los reportes).
 *
 * Calibración de Talento Humano (perfiles de COMPETENCIAS_CALIBRACION_PERFILES; como en la evaluación de funciones):
 * con la evaluación finalizada y el período abierto, ajusta el nivel de cada competencia, con el sustento de cada ajuste
 * (obtenerConfiguracionesCalibracion, calibrarCompetencias, quitarCalibracionCompetencias). Qué calificación se calibra
 * lo decide COMPETENCIAS_CALIBRACION_EVALUADOR: ASIGNADO (por defecto, el N+1), JEFE o AMBOS (un grupo por evaluador).
 * La calificación original se conserva y el resultado del período usa la calibrada. Talento Humano ve, además de su
 * lista, las evaluaciones finalizadas del período (solo_calibracion).
 *
 * Secciones:
 *   1. Estado y arranque
 *   2. Respuestas del servidor
 *   3. Período, indicadores y filtros
 *   4. Listado
 *   5. Evaluación: abrir y mostrar
 *   6. Evaluación: calificar, capacitar, enviar y calibrar por Talento Humano
 *   7. Asignar evaluador
 */

/* 1. Estado y arranque ------------------------------------------------------------------- */
var TIPO_EVALUACION = 2;
var LARGO_COMENTARIO = 500;
var LARGO_CAPACITACION = {nombre: 200, descripcion: 250, justificacion: 500};
var ESTADO_FINALIZADO = 12;
var CALIBRADA = 'CALIBRADA';
var LARGO_SUSTENTO_CALIBRACION = 500;
var LARGO_COMENTARIO_CALIBRACION = 1000;

/**
 * Calificaciones que calibra Talento Humano (COMPETENCIAS_CALIBRACION_EVALUADOR) y cada grupo de la calibración:
 * respuestas (campo de la evaluación), comentario general y evaluador_tipo de sus archivos.
 */
var EVALUADORES_CALIBRACION = {ASIGNADO: ['ASIGNADO'], JEFE: ['JEFE'], AMBOS: ['JEFE', 'ASIGNADO']};
var GRUPOS_CALIBRACION = {
    JEFE: {titulo: 'Jefe directo', respuestas: 'preguntas', comentario: 'comentario_jefe', persona: 'jefe', tipo: 1},
    ASIGNADO: {titulo: 'Evaluador asignado (N+1)', respuestas: 'preguntasAsignado', comentario: 'comentario_asignado', persona: 'usuarioAsignadoNombre', tipo: 2}
};

/** Acciones que permite cada estado de la evaluación (evaluacion_estado); las demás reglas en accionesDisponibles. */
var ACCIONES_POR_ESTADO = {
    1: ['evaluar', 'asignar', 'ver'],
    2: ['ver'],
    3: ['ver', 'asignar'],
    9: ['evaluar', 'asignar', 'ver'],
    10: ['evaluar', 'asignar', 'ver'],
    11: ['evaluar', 'asignar', 'ver'],
    12: ['ver']
};

/** Color del chip de cada estado. */
var COLOR_ESTADO = {1: 'ambar', 2: 'ambar', 3: 'rojo', 9: 'ambar', 10: 'azul', 11: 'azul', 12: 'verde'};

var configuracion = null;
var evaluaciones = [];
var tablaEvaluaciones = null;
var detalle = null;
var evaluacionActual = null;
var evaluacionPorAsignar = null;

/** Comentario por competencia y archivos de sustento (parametro_sistema; llegan al abrir una evaluación para calificar). */
var reglas = {comentarioObligatorio: false, largoComentario: 500, adjuntos: {extensiones: [], maximoMb: 0, maximoArchivos: 0}};
var archivosAdjuntos = [];
var zonaArchivoIniciada = false;

$(document).ready(function () {
    ax.setSuccess("successEvaluacionCompetencias");
    mxTooltips('.mx-page');
    mxSelect('#cboPeriodo', {placeholder: 'Período'});
    mxSelect('#cboUsuario', {placeholder: 'Busque al evaluador por nombre'});

    $('#cboPeriodo').on('change', function () {
        if (!isEmpty($(this).val())) {
            dibujarLeyenda();
            cargarEvaluaciones();
        }
    });
    $('#txtBuscar').on('input', mxRetrasar(aplicarFiltros, 200));
    $('#cboFiltroEstado, #cboFiltroRelacion, #cboFiltroCalibracion').on('change', aplicarFiltros);
    $('#listaCompetencias').on('click', '.ec-nivel:not([disabled])', function () {
        elegirNivel($(this));
    }).on('input', '.ec-comentario', function () {
        $(this).removeClass('invalido');
    }).on('input', '.ec-sustento-calibracion', function () {
        $(this).removeClass('invalido');
    });
    $('#listaCapacitaciones').on('input', '.mx-control', function () {
        $(this).removeClass('invalido');
    });

    loaderShow();
    ax.setAccion('obtenerConfiguracionesIniciales');
    ax.addParamTmp('tipoEvaluacion', TIPO_EVALUACION);
    ax.consumir();
});

/* 2. Respuestas del servidor ---------------------------------------------------------------- */
function successEvaluacionCompetencias(response) {
    if (response.status !== 'ok') {
        loaderClose();
        mxBotonCargando('#btnEnviar', false);
        mxBotonCargando('#btnAsignar', false);
        mxBotonCargando('#btnCalibrarCompetencias, #btnQuitarCalibracionCompetencias', false);
        return;
    }
    var data = response.data === null ? [] : response.data;
    switch (response[PARAM_ACCION_NAME]) {
        case 'obtenerConfiguracionesIniciales':
            cargarConfiguracion(data);
            break;
        case 'obtenerEvaluacionesXPeriodo':
            loaderClose();
            cargarListado(data);
            break;
        case 'obtenerConfiguracionesAutoevaluacion':
            loaderClose();
            mostrarEvaluacion(data, true);
            break;
        case 'obtenerConfiguracionesVisualizar':
            loaderClose();
            mostrarEvaluacion(data, false);
            break;
        case 'obtenerConfiguracionesCalibracion':
            loaderClose();
            mostrarEvaluacion(data, false, true);
            break;
        case 'guardarPreguntas':
            mxBotonCargando('#btnEnviar', false);
            respuestaEnvio(data);
            break;
        case 'calibrarCompetencias':
            mxBotonCargando('#btnCalibrarCompetencias', false);
            $('#modalEvaluacion').modal('hide');
            mxToast('Calibración guardada.');
            cargarEvaluaciones();
            break;
        case 'quitarCalibracionCompetencias':
            mxBotonCargando('#btnQuitarCalibracionCompetencias', false);
            mxToast('Se quitó la calibración.');
            mostrarEvaluacion(data, false, true);
            cargarEvaluaciones();
            break;
        case 'guardarEvaluadorAsignado':
            mxBotonCargando('#btnAsignar', false);
            respuestaAsignacion(data);
            break;
    }
}

/* 3. Período, indicadores y filtros ------------------------------------------------------------- */
function cargarConfiguracion(data) {
    configuracion = data;
    configuracion.calibracion = !!data.calibracion;
    $('#cboFiltroCalibracion, #indicadorCalibracion').toggle(configuracion.calibracion);
    if (configuracion.calibracion) {
        $('#lblSubtitulo').text('Evalúa las competencias de tus colaboradores y de quienes te asignaron como evaluador, y calibra las evaluaciones finalizadas.');
        $('#indicadorCalibracion').attr('data-tip', 'Evaluaciones de competencias finalizadas (jefe y evaluador asignado) que Talento Humano ya calibró. ' +
            'Se calibra la calificación ' + textoCalibradas(configuracion.calibracionEvaluador) + ' y el resultado del período usa la calibrada.');
    }
    var periodos = data.periodo || [];
    if (periodos.length === 0) {
        loaderClose();
        mostrarAdvertencia('No hay períodos configurados.');
        return;
    }
    var abierto = $.grep(periodos, function (p) {
        return p.estado == 1;
    })[0] || periodos[0];
    mxSelectOpciones('#cboPeriodo', $.map(periodos, function (p) {
        return {value: String(p.periodo_id), text: 'Período ' + p.periodo + (p.estado == 1 ? ' · Abierto' : '')};
    }), String(abierto.periodo_id));
    mxSelectOpciones('#cboUsuario', $.map(data.usuarios || [], function (u) {
        return {value: String(u.id), text: u.descripcion};
    }), '', '');
    dibujarLeyenda();
    cargarEvaluaciones();
}

function periodoActual() {
    var id = String($('#cboPeriodo').val());
    return $.grep(configuracion.periodo, function (p) {
        return String(p.periodo_id) === id;
    })[0] || {};
}

function cargarEvaluaciones() {
    var p = periodoActual();
    $('#lblComposicion').html(p.composicion_potencial
        ? '<i class="fa fa-pie-chart"></i> ' + escaparHtml(p.titulo_potencial || 'Potencial') + ' del período: <b>' + escaparHtml(p.composicion_potencial) + '</b>' : '');
    loaderShow();
    ax.setAccion('obtenerEvaluacionesXPeriodo');
    ax.addParamTmp('periodoId', p.periodo_id);
    ax.addParamTmp('tipoEvaluacion', TIPO_EVALUACION);
    ax.consumir();
}

function cargarListado(data) {
    evaluaciones = $.isArray(data) ? data : [];
    $.each(evaluaciones, function (i, e) {
        e.acciones = accionesDisponibles(e);
        e.relacion = relacion(e);
        e.busqueda = mxNormalizar([e.usuario, e.cargo, e.area, e.sub_area, e.codigo].join(' '));
    });
    dibujarIndicadores();
    cargarFiltro('#cboFiltroEstado', 'estado_evaluacion', 'Todos los estados');
    cargarFiltro('#cboFiltroRelacion', 'relacion', 'Todas las relaciones');
    aplicarFiltros();
}

function dibujarIndicadores() {
    var contar = function (condicion) {
        return $.grep(evaluaciones, condicion).length;
    };
    var finalizadas = contar(function (e) {
        return e.estado_evaluacion_id == ESTADO_FINALIZADO;
    });
    $('#indTotal').text(mxNumero(evaluaciones.length));
    $('#indPorEvaluar').text(mxNumero(contar(function (e) {
        return e.acciones.indexOf('evaluar') !== -1;
    })));
    // Sin evaluador asignado: el jefe puede asignar uno (respaldo) o, con COMPETENCIAS_JEFE_ASIGNA_EVALUADOR = 0, lo registra TH
    $('#indSinAsignado').text(mxNumero(contar(function (e) {
        return e.solo_calibracion != 1 && e.usuario_AsignadoId === null && e.perfil_id != 14 &&
            (ACCIONES_POR_ESTADO[e.estado_evaluacion_id] || []).indexOf('asignar') !== -1;
    })));
    $('#indSinAsignadoPie').text(configuracion.jefeAsignaEvaluador !== false ? 'puedes asignar uno' : 'lo registra Talento Humano');
    $('#indFinalizadas').text(mxNumero(finalizadas));
    $('#indFinalizadasPct').text(mxPorcentaje(finalizadas, evaluaciones.length) + '%');
    if (configuracion.calibracion) {
        var calibradas = contar(function (e) {
            return estadoCalibracion(e) === CALIBRADA;
        });
        $('#indCalibradas').text(mxNumero(calibradas));
        $('#indCalibradasPct').text(mxPorcentaje(calibradas, finalizadas) + '%');
        $('#indPorCalibrar').text(mxNumero(finalizadas - calibradas));
    }
}

/** Opciones de un filtro a partir de los valores presentes en el listado. */
function cargarFiltro(selector, campo, textoTodos) {
    var valores = [];
    $.each(evaluaciones, function (i, e) {
        if (e[campo] && valores.indexOf(e[campo]) === -1) {
            valores.push(e[campo]);
        }
    });
    var actual = $(selector).val();
    $(selector).empty().append($('<option>').val('').text(textoTodos));
    $.each(valores.sort(), function (i, v) {
        $(selector).append($('<option>').val(v).text(textoFrase(v)));
    });
    $(selector).val(valores.indexOf(actual) !== -1 ? actual : '');
}

function aplicarFiltros() {
    var texto = mxNormalizar($.trim($('#txtBuscar').val()));
    var estado = $('#cboFiltroEstado').val();
    var relacionElegida = $('#cboFiltroRelacion').val();
    var calibracion = $('#cboFiltroCalibracion').val();
    dibujarTabla($.grep(evaluaciones, function (e) {
        return (texto === '' || e.busqueda.indexOf(texto) !== -1)
            && (!estado || e.estado_evaluacion === estado)
            && (!relacionElegida || e.relacion === relacionElegida)
            && (!calibracion || estadoCalibracion(e) === calibracion);
    }));
}

/** CALIBRADA, POR_CALIBRAR (finalizada sin calibrar) o vacío; solo lo ve Talento Humano. */
function estadoCalibracion(e) {
    if (!configuracion.calibracion || parseInt(e.estado_evaluacion_id, 10) !== ESTADO_FINALIZADO) {
        return '';
    }
    return e.calibracion_estado === CALIBRADA ? CALIBRADA : 'POR_CALIBRAR';
}

/* 4. Listado -------------------------------------------------------------------------------------- */
/**
 * Acciones del usuario sobre la evaluación: las del estado, sin "evaluar" si ya evaluó y sin "asignar" si ya tiene
 * evaluador; Talento Humano, además, "calibrar" las finalizadas del período abierto (solo esa en las que no evalúa).
 */
function accionesDisponibles(e) {
    var calibrar = configuracion.calibracion && periodoActual().estado == 1 && parseInt(e.estado_evaluacion_id, 10) === ESTADO_FINALIZADO;
    if (e.solo_calibracion == 1) {
        return calibrar ? ['calibrar'] : [];
    }
    var acciones = $.grep(ACCIONES_POR_ESTADO[e.estado_evaluacion_id] || [], function (accion) {
        if (accion === 'evaluar') {
            // El líder no vuelve a evaluar si la evaluación de jefe ya está completa (la hizo su jefe anterior): la ve con "Ver"
            return e.evaluado_por_usuario != 1 && !(e.es_lider == 1 && e.evaluacion_finalizada_jefe == 1);
        }
        if (accion === 'asignar') {
            // Respaldo del segundo evaluador que registra Talento Humano: solo si la evaluación no tiene uno
            return configuracion.jefeAsignaEvaluador !== false && e.usuario_AsignadoId === null && e.perfil_id != 14;
        }
        return true;
    });
    return calibrar ? ['calibrar'].concat(acciones) : acciones;
}

/** Relación del usuario con el colaborador: su líder directo lo evalúa como jefe (es_lider); si no, según la jerarquía de evaluación de ambos (categoria_nueva). */
function relacion(e) {
    if (e.solo_calibracion == 1) {
        return 'Calibración';
    }
    if (e.categoria_nueva === 'Asignado') {
        return 'Evaluador asignado';
    }
    var propia = parseInt(configuracion.usuario[0].categoria_nueva, 10);
    var otra = parseInt(e.categoria_nueva, 10);
    if (otra === 4) {
        return 'A operario';
    }
    if (e.es_lider == 1 || otra < propia) {
        return 'A subordinado';
    }
    return otra === propia ? 'Autoevaluación' : 'A jefe';
}

function dibujarTabla(datos) {
    if (tablaEvaluaciones) {
        tablaEvaluaciones.clear().rows.add(datos).draw();
        return;
    }
    tablaEvaluaciones = mxTabla('#tablaEvaluaciones', {
        "data": datos,
        "order": [[0, 'asc']],
        "language": $.extend({}, MX_IDIOMA_TABLA, {"sInfo": "Mostrando _START_ a _END_ de _TOTAL_ evaluaciones", "sEmptyTable": "No hay evaluaciones de competencias en este período"}),
        "columns": [
            {"data": "usuario", "render": function (data, type, row) {
                if (type !== 'display') {
                    return data;
                }
                return '<div class="ec-persona"><span class="ec-avatar">' + escaparHtml(iniciales(data)) + '</span>' +
                    '<div><div class="mx-celda-principal">' + escaparHtml(data) + '</div><small>' + escaparHtml(row.codigo || '') + '</small></div></div>';
            }},
            {"data": "cargo", "render": function (data, type, row) {
                return escaparHtml(data || '-') + '<br><small class="mx-texto-tenue">' + escaparHtml(row.sub_area || row.area || '') + '</small>';
            }},
            {"data": "relacion", "render": function (data) {
                var clase = {'A subordinado': 'azul', 'Evaluador asignado': 'violeta', 'A jefe': 'ambar', 'Calibración': 'verde'}[data] || '';
                return '<span class="mx-chip ' + clase + '">' + escaparHtml(data) + '</span>';
            }},
            {"data": "estado_evaluacion", "render": function (data, type, row) {
                var calibracion = estadoCalibracion(row);
                return chipEstado(row) + (calibracion === '' ? '' : '<br>' + (calibracion === CALIBRADA
                    ? '<span class="mx-chip violeta" data-tip="El resultado del período usa la calificación calibrada por Talento Humano."><i class="fa fa-balance-scale"></i> Calibrada</span>'
                    : '<span class="mx-chip"><i class="fa fa-balance-scale"></i> Por calibrar</span>'));
            }},
            {"data": "id", "orderable": false, "render": renderAcciones}
        ]
    });
}

function renderAcciones(data, type, row) {
    var id = parseInt(data, 10);
    var botones = '';
    if (row.acciones.indexOf('calibrar') !== -1) {
        var calibrada = row.calibracion_estado === CALIBRADA;
        botones += '<button type="button" class="mx-btn chico' + (calibrada ? ' neutro' : ' primario') + '" onclick="abrirCalibracion(' + id + ')">' +
            '<i class="fa fa-balance-scale"></i> ' + (calibrada ? 'Recalibrar' : 'Calibrar') + '</button>';
    }
    if (row.acciones.indexOf('evaluar') !== -1) {
        botones += '<button type="button" class="mx-btn chico primario" onclick="iniciarEvaluacion(' + id + ')"><i class="fa fa-play"></i> Evaluar</button>';
    }
    if (row.acciones.indexOf('asignar') !== -1) {
        botones += '<button type="button" class="mx-btn-icono" data-tip="Asignar evaluador" aria-label="Asignar evaluador" onclick="abrirAsignacion(' + id + ')"><i class="fa fa-user-plus"></i></button>';
    }
    if (row.acciones.indexOf('ver') !== -1) {
        botones += '<button type="button" class="mx-btn-icono" data-tip="Ver evaluación" aria-label="Ver evaluación" onclick="verEvaluacion(' + id + ')"><i class="fa fa-eye"></i></button>';
    }
    return '<div class="ec-acciones">' + (botones || '<span class="mx-texto-tenue">-</span>') + '</div>';
}

function chipEstado(e) {
    return '<span class="mx-chip ' + (COLOR_ESTADO[e.estado_evaluacion_id] || '') + '">' + escaparHtml(textoFrase(e.estado_evaluacion || '')) + '</span>';
}

/* 5. Evaluación: abrir y mostrar ---------------------------------------------------------------------- */
function buscarEvaluacion(id) {
    return $.grep(evaluaciones, function (e) {
        return parseInt(e.id, 10) === id;
    })[0] || null;
}

function iniciarEvaluacion(id) {
    var e = buscarEvaluacion(id);
    mxConfirmar({
        titulo: '¿Evaluar a ' + e.usuario + '?',
        texto: 'Después de enviar la evaluación, no podrá modificarse.',
        boton: 'Sí, evaluar'
    }).then(function (confirmado) {
        if (confirmado) {
            evaluacionActual = e;
            loaderShow();
            ax.setAccion('obtenerConfiguracionesAutoevaluacion');
            ax.addParamTmp('id', id);
            ax.consumir();
        }
    });
}

function verEvaluacion(id) {
    evaluacionActual = buscarEvaluacion(id);
    loaderShow();
    ax.setAccion('obtenerConfiguracionesVisualizar');
    ax.addParamTmp('id', id);
    ax.addParamTmp('tipoEvaluacion', TIPO_EVALUACION);
    ax.consumir();
}

function abrirCalibracion(id) {
    evaluacionActual = buscarEvaluacion(id);
    loaderShow();
    ax.setAccion('obtenerConfiguracionesCalibracion');
    ax.addParamTmp('id', id);
    ax.consumir();
}

/** Guarda la calibración: un nivel por cada respuesta que se calibra y el sustento de las que cambian respecto de la original. */
function guardarCalibracionCompetencias() {
    var calibraciones = [];
    var sinSustento = 0;
    var ajustadas = 0;
    $('#listaCompetencias .ec-competencia').each(function () {
        var $competencia = $(this);
        var $sustento = $competencia.find('.ec-sustento-calibracion');
        var sustento = $.trim($sustento.val() || '');
        var ajustada = $competencia.hasClass('ajustada');
        ajustadas += ajustada ? 1 : 0;
        if (ajustada && sustento === '') {
            sinSustento++;
            $sustento.addClass('invalido');
        }
        calibraciones.push({id: $competencia.data('id'), valor: $competencia.attr('data-valor'), comentario: sustento});
    });
    if (sinSustento > 0) {
        mostrarAdvertencia('Sustente cada competencia cuyo nivel cambie respecto de la calificación original (faltan ' + sinSustento + ').');
        return;
    }
    var calibradas = textoCalibradas((detalle.calibracion || {}).evaluador);
    mxConfirmar({
        titulo: '¿Guardar la calibración de ' + evaluacionActual.usuario + '?',
        texto: (ajustadas === 0 ? 'Confirma la calificación ' + calibradas + ' sin ajustes.'
            : 'Ajusta ' + ajustadas + (ajustadas === 1 ? ' competencia' : ' competencias') + ' de la calificación ' + calibradas + '.') +
            ' El resultado del período usará la calibrada; la calificación original se conserva.',
        boton: 'Sí, guardar calibración'
    }).then(function (confirmado) {
        if (confirmado) {
            mxBotonCargando('#btnCalibrarCompetencias', true);
            ax.setAccion('calibrarCompetencias');
            ax.addParamTmp('idEvaluacion', evaluacionActual.id);
            ax.addParamTmp('calibraciones', calibraciones);
            ax.addParamTmp('comentario', $.trim($('#txtComentarioCalibracion').val() || ''));
            ax.consumir();
        }
    });
}

function quitarCalibracionCompetencias() {
    mxConfirmar({
        titulo: '¿Quitar la calibración?',
        texto: 'El resultado del período vuelve a las calificaciones originales.',
        boton: 'Sí, quitar calibración'
    }).then(function (confirmado) {
        if (confirmado) {
            mxBotonCargando('#btnQuitarCalibracionCompetencias', true);
            ax.setAccion('quitarCalibracionCompetencias');
            ax.addParamTmp('idEvaluacion', evaluacionActual.id);
            ax.consumir();
        }
    });
}

/**
 * Modal de la evaluación: calificar (editable), ver (solo lectura) o calibrar (Talento Humano, un grupo por cada
 * calificación que se calibra: data.preguntas del jefe y/o data.preguntasAsignado del evaluador asignado;
 * data.calibracion = {calibrada, comentario, fecha, usuario, puede, evaluador}).
 */
function mostrarEvaluacion(data, editable, calibrar) {
    calibrar = !!calibrar;
    detalle = data;
    reglas = data.reglas || reglas;
    var cabecera = (data.cabecera || [])[0] || {};
    var preguntas = enLista(data.preguntas);
    var grupos = calibrar ? gruposCalibracion(data, cabecera) : [];
    var evaluador = preguntas.length > 0 ? parseInt(preguntas[0].evaluador_tipo, 10) : 0;
    var comentario = editable ? '' : (evaluador === 1 ? cabecera.comentario_jefe : (evaluador === 2 ? cabecera.comentario_asignado : ''));
    var capacitaciones = editable ? [] : (evaluador === 1 ? data.capacitacionesJefe : (evaluador === 2 ? data.capacitacionesAsignado : []));

    $('#tituloModalEvaluacion').html(calibrar ? '<i class="fa fa-balance-scale"></i> Calibrar competencias'
        : '<i class="fa fa-star-half-o"></i> ' + (editable ? 'Evaluar competencias' : 'Evaluación de competencias'));
    $('#datosColaborador').html(datosColaborador(cabecera, editable, calibrar ? 'calibracion' : evaluador));
    $('#avisoEvaluacion').html(avisoEvaluacion(data, editable, calibrar));
    $('#lblIndicacion').text(editable ? 'Elija el nivel que mejor describe a la persona en cada competencia.'
        : (calibrar ? 'Revise cada competencia y ajuste el nivel que corresponda.' : ''));
    if (calibrar) {
        $('#listaCompetencias').html($.map(grupos, grupoCalibracion).join(''));
    } else {
        $('#listaCompetencias').html(preguntas.length === 0
            ? '<div class="mx-vacio"><i class="fa fa-list-alt"></i>La evaluación no tiene competencias registradas.</div>'
            : $.map(preguntas, function (p, i) {
                return tarjetaCompetencia(p, i + 1, editable);
            }).join(''));
    }

    if (editable) {
        $('#contenedorComentario').html('<div class="mx-campo"><textarea class="mx-control" id="txtComentario" rows="3" maxlength="' + LARGO_COMENTARIO + '" ' +
            'placeholder="Fortalezas, aspectos a mejorar y acuerdos con el colaborador" aria-label="Comentario"></textarea>' +
            '<div class="mx-ayuda"><span>Obligatorio.</span><span id="cntComentario">0/' + LARGO_COMENTARIO + '</span></div></div>');
        mxContador('#txtComentario', '#cntComentario', LARGO_COMENTARIO);
        $('#txtComentario').on('input', function () {
            $(this).removeClass('invalido');
        });
    } else if (calibrar) {
        // Comentario de cada evaluador que se calibra (referencia) y comentario de la calibración
        $('#contenedorComentario').html($.map(grupos, function (g) {
            return '<small class="mx-texto-tenue">' + escaparHtml(g.titulo) + '</small>' + textoLibre(g.comentario, 'Sin comentario.');
        }).join('') +
            '<div class="mx-campo mx-mt"><label for="txtComentarioCalibracion">Comentario de la calibración</label>' +
            '<textarea class="mx-control" id="txtComentarioCalibracion" rows="2" maxlength="' + LARGO_COMENTARIO_CALIBRACION + '" ' +
            'placeholder="Acuerdos de la revisión (opcional)">' + escaparHtml((data.calibracion || {}).comentario || '') + '</textarea>' +
            '<div class="mx-ayuda"><span>&nbsp;</span><span id="cntComentarioCalibracion">0/' + LARGO_COMENTARIO_CALIBRACION + '</span></div></div>');
        mxContador('#txtComentarioCalibracion', '#cntComentarioCalibracion', LARGO_COMENTARIO_CALIBRACION);
    } else {
        $('#contenedorComentario').html(textoLibre(comentario, 'Sin comentario.'));
    }

    archivosAdjuntos = [];
    if (calibrar) {
        // Solo los archivos de sustento de los evaluadores que se calibran
        var tipos = $.map(grupos, function (g) {
            return g.tipo;
        });
        detalle.archivos = $.grep(data.archivos || [], function (a) {
            return tipos.indexOf(parseInt(a.evaluador_tipo, 10)) !== -1;
        });
    }
    prepararArchivos(editable);

    $('#seccionCapacitaciones').toggle(!calibrar);
    $('#listaCapacitaciones').html(editable ? '' : (capacitaciones && capacitaciones.length > 0
        ? $.map(capacitaciones, tarjetaCapacitacionLectura).join('')
        : '<div class="ec-texto-libre vacio">Sin capacitaciones registradas.</div>'));
    $('#lblCapacitaciones').text(editable ? 'Opcional: capacitaciones que fortalecerían sus competencias.' : '');
    $('#btnAgregarCapacitacion').toggle(editable);
    $('#btnEnviar').toggle(editable);
    $('#btnCalibrarCompetencias').toggle(calibrar);
    $('#btnQuitarCalibracionCompetencias').toggle(calibrar && !!(data.calibracion && data.calibracion.calibrada));
    $('#btnCerrarEvaluacion').text(editable || calibrar ? 'Cancelar' : 'Cerrar');

    recalcular();
    mxTooltips('#modalEvaluacion');
    $('#modalEvaluacion').modal('show');
}

/** Aviso del modal: al calificar, que no se modifica después de enviarla; al calibrar, el estado de la calibración. */
function avisoEvaluacion(data, editable, calibrar) {
    if (editable) {
        return '<div class="mx-aviso ambar"><i class="fa fa-exclamation-triangle"></i><div>Revise sus respuestas antes de enviar: ' +
            '<b>después de enviar la evaluación, no podrá modificarse.</b></div></div>';
    }
    if (!calibrar) {
        // El jefe cambió en el período: la evaluación de jefe la registró el anterior y se conserva
        return data.evaluadoPor
            ? '<div class="mx-aviso"><i class="fa fa-user"></i><div>Evaluación de jefe registrada por <b>' + escaparHtml(data.evaluadoPor.nombre) +
              '</b> el <b>' + escaparHtml(data.evaluadoPor.fecha) + '</b>, cuando era su jefe directo. Se conserva tal como la envió.</div></div>'
            : '';
    }
    var c = data.calibracion || {};
    var calibradas = textoCalibradas(c.evaluador);
    return c.calibrada
        ? '<div class="mx-aviso"><i class="fa fa-balance-scale"></i><div>Calibrada el <b>' + escaparHtml(c.fecha || '') + '</b>' +
          (c.usuario ? ' por ' + escaparHtml(c.usuario) : '') + '. El resultado del período usa esta calificación; la original se conserva.</div></div>'
        : '<div class="mx-aviso ambar"><i class="fa fa-balance-scale"></i><div>Aún no se calibra: el resultado del período usa la calificación original. ' +
          'Se calibra la calificación ' + escaparHtml(calibradas) + '; cada competencia inicia con su nivel y cada ajuste requiere sustento.</div></div>';
}

function textoLibre(texto, vacio) {
    return texto ? '<div class="ec-texto-libre">' + escaparHtml(texto) + '</div>' : '<div class="ec-texto-libre vacio">' + escaparHtml(vacio) + '</div>';
}

/** Grupos de la calibración que trae la evaluación: [{clave, titulo, persona, comentario, tipo, respuestas}]. */
function gruposCalibracion(data, cabecera) {
    return $.grep($.map(['JEFE', 'ASIGNADO'], function (clave) {
        var g = GRUPOS_CALIBRACION[clave];
        return {clave: clave, titulo: g.titulo, persona: cabecera[g.persona], comentario: cabecera[g.comentario], tipo: g.tipo, respuestas: enLista(data[g.respuestas])};
    }), function (g) {
        return g.respuestas.length > 0;
    });
}

/** Un evaluador de la calibración: su nombre, su resultado frente al calibrado (recalcular) y sus competencias. */
function grupoCalibracion(g) {
    return '<div class="ec-grupo-calibracion" data-grupo="' + g.clave + '"><div class="ec-grupo-titulo"><i class="fa fa-user"></i> ' + escaparHtml(g.titulo) +
        (g.persona ? ': <b>' + escaparHtml(g.persona) + '</b>' : '') + '<span class="ec-grupo-resultado"></span></div>' +
        $.map(g.respuestas, function (p, i) {
            return tarjetaCalibracion(p, i + 1, g.titulo);
        }).join('') + '</div>';
}

/** "del evaluador asignado (N+1)", "del jefe directo" o "del jefe directo y del evaluador asignado (N+1)". */
function textoCalibradas(evaluador) {
    return $.map(EVALUADORES_CALIBRACION[evaluador] || EVALUADORES_CALIBRACION.ASIGNADO, function (clave) {
        return 'del ' + GRUPOS_CALIBRACION[clave].titulo.charAt(0).toLowerCase() + GRUPOS_CALIBRACION[clave].titulo.slice(1);
    }).join(' y ');
}

/** El servidor puede enviar las respuestas con índices no consecutivos (objeto JSON): se pasan a lista. */
function enLista(respuestas) {
    return $.map(respuestas || [], function (p) {
        return p;
    });
}

/** evaluador: 1 jefe, 2 evaluador asignado o 'calibracion' (Talento Humano sobre las calificaciones que se calibran). */
function datosColaborador(cabecera, editable, evaluador) {
    var e = evaluacionActual || {};
    var nombre = cabecera.nombres || e.usuario || '';
    var quien = editable ? '' : ({1: 'Respuestas del jefe', 2: 'Respuestas del evaluador asignado',
        calibracion: 'Calibración de la calificación ' + textoCalibradas((detalle && detalle.calibracion || {}).evaluador)}[evaluador] || 'Sin respuestas');
    return '<div class="ec-colaborador"><span class="ec-avatar">' + escaparHtml(iniciales(nombre)) + '</span>' +
        '<div><b>' + escaparHtml(nombre) + '</b><small>' + escaparHtml(e.codigo || '') + (e.cargo ? ' · ' + escaparHtml(e.cargo) : '') + '</small><br>' +
        '<small>' + escaparHtml(e.sub_area || e.area || '') + (cabecera.usuarioAsignadoNombre ? ' · Evaluador asignado: ' + escaparHtml(cabecera.usuarioAsignadoNombre) : '') + '</small></div>' +
        '<div class="ec-dato">' + escaparHtml(cabecera.descripcion || 'Competencias') + (e.periodo ? ' · <b>' + escaparHtml(e.periodo) + '</b>' : '') + '<br>' +
        (e.estado_evaluacion_id ? chipEstado(e) : '') + (quien ? '<br><small>' + quien + '</small>' : '') + '</div></div>';
}

/** Escala del período elegido: niveles del mantenedor de competencias (o la fijada al cerrarse el período). */
function escalaPeriodo() {
    return periodoActual().escala_competencias || [];
}

/**
 * Competencia con su definición, sus niveles (la ayuda de cada nivel es lo que significa en esta competencia), el
 * texto del nivel elegido y el comentario de la competencia (campo al calificar; texto al ver).
 */
function tarjetaCompetencia(p, numero, editable) {
    var elegido = null;
    var niveles = botonesNivel(p, p.valor, editable, function (n) {
        elegido = n;
    });
    var calificada = elegido !== null && !isEmpty(p.valor);
    return '<div class="ec-competencia' + (calificada ? ' calificada' : '') + '" data-id="' + parseInt(p.id, 10) + '" data-valor="' + (calificada ? parseInt(p.valor, 10) : '') + '">' +
        tituloCompetencia(p, numero) + vcDefinicion(p) + niveles +
        '<div class="vc-nivel-detalle ec-nivel-detalle">' + (calificada ? textoNivelElegido(elegido.nombre, vcTextoNivel(p, elegido)) : '') + '</div>' +
        comentarioCompetencia(p, editable) + '</div>';
}

/**
 * Tarjeta de calibración: el nivel original de quien calificó (titulo) y su comentario como referencia, el nivel
 * calibrado (inicia con el calibrado o, si no, con el original) y el sustento, obligatorio si el nivel cambia.
 */
function tarjetaCalibracion(p, numero, titulo) {
    var valor = isEmpty(p.valor_calibrado) ? p.valor : p.valor_calibrado;
    var elegido = null;
    var niveles = botonesNivel(p, valor, true, function (n) {
        elegido = n;
    });
    var original = $.grep(escalaPeriodo(), function (n) {
        return String(n.valor) === String(p.valor);
    })[0];
    var referencia = '<div class="ec-referencia-evaluador"><i class="fa fa-user"></i> ' + escaparHtml(titulo) + ': ' +
        (original ? '<span class="ec-punto" style="background: #' + escaparHtml(original.color) + ';"></span><b>' + escaparHtml(original.nombre) + '</b>' : '<b>-</b>') +
        '<span class="mx-chip violeta ec-chip-ajustada">Ajustada</span></div>' +
        (p.comentario ? '<div class="vc-comentario-competencia" data-tip="' + escaparHtml('Comentario: ' + titulo) + '"><i class="fa fa-comment-o"></i> ' + escaparHtml(p.comentario) + '</div>' : '');
    var ajustada = String(valor) !== String(p.valor);
    return '<div class="ec-competencia calificada' + (ajustada ? ' ajustada' : '') + '" data-id="' + parseInt(p.id, 10) + '" data-valor="' + parseInt(valor, 10) + '"' +
        ' data-valor-evaluador="' + parseInt(p.valor, 10) + '">' +
        tituloCompetencia(p, numero) + vcDefinicion(p) + referencia + niveles +
        '<div class="vc-nivel-detalle ec-nivel-detalle">' + (elegido ? textoNivelElegido(elegido.nombre, vcTextoNivel(p, elegido)) : '') + '</div>' +
        '<textarea class="mx-control ec-sustento-calibracion" rows="1" maxlength="' + LARGO_SUSTENTO_CALIBRACION + '" aria-label="Sustento de la calibración de la competencia ' + numero + '"' +
        ' placeholder="Sustento del ajuste (obligatorio si cambia el nivel original)">' + escaparHtml(p.comentario_calibracion || '') + '</textarea></div>';
}

function tituloCompetencia(p, numero) {
    var competencia = p.competencia_descripcion && p.competencia_descripcion !== p.descripcion
        ? '<span class="mx-chip">' + escaparHtml(p.competencia_descripcion) + '</span>' : '';
    return '<div class="ec-competencia-titulo"><span class="ec-numero">' + numero + '</span><b>' + escaparHtml(p.descripcion) + '</b>' + competencia + '</div>';
}

/** Botones de los niveles de la escala del período; alElegir(nivel) recibe el nivel del valor indicado. */
function botonesNivel(p, valor, editable, alElegir) {
    return '<div class="ec-niveles" role="group" aria-label="Nivel de la competencia">' + $.map(escalaPeriodo(), function (n) {
        var activo = String(valor) === String(n.valor);
        var color = '#' + n.color;
        if (activo) {
            alElegir(n);
        }
        return '<button type="button" class="ec-nivel' + (activo ? ' activo' : '') + '" data-valor="' + parseInt(n.valor, 10) + '" data-color="' + escaparHtml(color) + '"' +
            ' style="' + (activo ? 'background: ' + color + '; border-color: ' + color + ';' : '') + '"' +
            ' data-nombre="' + escaparHtml(n.nombre) + '" data-tip="' + escaparHtml(vcTextoNivel(p, n)) + '"' + (editable ? '' : ' disabled') + ' aria-pressed="' + activo + '">' +
            '<span class="ec-punto" style="background: ' + escaparHtml(color) + ';"></span>' + escaparHtml(n.nombre) + '</button>';
    }).join('') + '</div>';
}

/** "Básico: lo que significa en la competencia" (vacío si el nivel no tiene más texto que su nombre). */
function textoNivelElegido(nombre, texto) {
    return texto && texto !== nombre ? '<b>' + escaparHtml(nombre) + ':</b> ' + escaparHtml(texto) : '';
}

function comentarioCompetencia(p, editable) {
    if (!editable) {
        return p.comentario ? '<div class="vc-comentario-competencia"><i class="fa fa-comment-o"></i> ' + escaparHtml(p.comentario) + '</div>' : '';
    }
    return '<textarea class="mx-control ec-comentario" rows="2" maxlength="' + parseInt(reglas.largoComentario, 10) + '" aria-label="Comentario de la competencia"' +
        ' placeholder="Comentario sobre esta competencia (' + (reglas.comentarioObligatorio ? 'obligatorio' : 'opcional') + ')"></textarea>';
}

function tarjetaCapacitacionLectura(c, i) {
    return '<div class="ec-capacitacion"><div class="ec-capacitacion-titulo"><i class="fa fa-graduation-cap"></i> ' + escaparHtml(c.nombre) + '</div>' +
        '<dl><dt>Temas</dt><dd>' + escaparHtml(c.descripcion) + '</dd><dt>Justificación</dt><dd>' + escaparHtml(c.justificacion) + '</dd></dl></div>';
}

function dibujarLeyenda() {
    $('#leyendaEscala').html($.map(escalaPeriodo(), function (n) {
        return '<li data-tip="' + escaparHtml(n.descripcion || '') + '"><span class="ec-punto" style="background: #' + escaparHtml(n.color) + ';"></span>' +
            escaparHtml(n.nombre) + '<span>' + parseInt(n.valor, 10) + '</span></li>';
    }).join(''));
}

/* 6. Evaluación: calificar, capacitaciones y enviar ---------------------------------------------------- */
function elegirNivel($boton) {
    var $tarjeta = $boton.closest('.ec-competencia');
    $tarjeta.find('.ec-nivel').removeClass('activo').attr('aria-pressed', 'false').css({background: '', borderColor: ''});
    $boton.addClass('activo').attr('aria-pressed', 'true').css({background: $boton.data('color'), borderColor: $boton.data('color')});
    $tarjeta.addClass('calificada').removeClass('falta').attr('data-valor', $boton.data('valor'));
    $tarjeta.find('.ec-nivel-detalle').html(textoNivelElegido(String($boton.data('nombre')), $boton.attr('data-tip')));
    if ($tarjeta.is('[data-valor-evaluador]')) {
        $tarjeta.toggleClass('ajustada', String($boton.data('valor')) !== $tarjeta.attr('data-valor-evaluador'));
    }
    recalcular();
}

/**
 * Avance al calificar o ver. Al calibrar: competencias ajustadas y, en cada evaluador, su resultado original frente al
 * calibrado (sobre el máximo de la escala).
 */
function recalcular() {
    var $tarjetas = $('#listaCompetencias .ec-competencia');
    if ($tarjetas.is('[data-valor-evaluador]')) {
        var ajustadas = $tarjetas.filter('.ajustada').length;
        $('#lblAvance').text(ajustadas + ' / ' + $tarjetas.length);
        $('#lblAvanceDetalle').text('competencias ajustadas');
        $('#barraAvance').css('width', mxPorcentaje(ajustadas, $tarjetas.length) + '%');
        $('#listaCompetencias .ec-grupo-calibracion').each(function () {
            var $grupo = $(this).find('.ec-competencia');
            $(this).find('.ec-grupo-resultado').text(porcentajeEscala($grupo, 'data-valor-evaluador') + '% → ' + porcentajeEscala($grupo, 'data-valor') + '% calibrado');
        });
        return;
    }
    var calificadas = $tarjetas.filter(function () {
        return $(this).attr('data-valor') !== '';
    }).length;
    $('#lblAvance').text(calificadas + ' / ' + $tarjetas.length);
    $('#lblAvanceDetalle').text('competencias calificadas');
    $('#barraAvance').css('width', mxPorcentaje(calificadas, $tarjetas.length) + '%');
}

/** Suma de los niveles (atributo de cada tarjeta) sobre el máximo posible de la escala del período, en %. */
function porcentajeEscala($tarjetas, atributo) {
    var maximo = 0;
    $.each(escalaPeriodo(), function (i, n) {
        maximo = Math.max(maximo, parseInt(n.valor, 10) || 0);
    });
    var suma = 0;
    $tarjetas.each(function () {
        suma += parseInt($(this).attr(atributo), 10) || 0;
    });
    return maximo > 0 && $tarjetas.length > 0 ? Math.round(suma * 10000 / ($tarjetas.length * maximo)) / 100 : 0;
}

function agregarCapacitacion() {
    var campo = function (nombre, etiqueta, placeholder, filas) {
        var atributos = ' class="mx-control" data-campo="' + nombre + '" maxlength="' + LARGO_CAPACITACION[nombre] + '" placeholder="' + placeholder + '"';
        return '<div class="mx-campo"><label>' + etiqueta + ' <span class="mx-requerido">*</span></label>' +
            (filas === 1 ? '<input type="text"' + atributos + '>' : '<textarea rows="' + filas + '"' + atributos + '></textarea>') + '</div>';
    };
    var $tarjeta = $('<div class="ec-capacitacion">' +
        '<div class="ec-capacitacion-titulo"><i class="fa fa-graduation-cap"></i> Capacitación' +
        '<button type="button" class="mx-btn-icono peligro" data-tip="Quitar" aria-label="Quitar capacitación"><i class="fa fa-trash-o"></i></button></div>' +
        campo('nombre', 'Nombre', 'Nombre de la capacitación', 1) +
        '<div class="mx-columnas-2">' +
        campo('descripcion', 'Temas', 'Descripción de los temas', 2) +
        campo('justificacion', 'Justificación', 'Competencia técnica o personal que atendería', 2) +
        '</div></div>');
    $tarjeta.find('.mx-btn-icono').on('click', function () {
        $tarjeta.remove();
    });
    $('#listaCapacitaciones').append($tarjeta);
    mxTooltips($tarjeta[0]);
    $tarjeta.find('[data-campo]').first().focus();
}

/** Capacitaciones completas, o null si alguna tiene campos vacíos (los marca). */
function leerCapacitaciones() {
    var lista = [];
    var completas = true;
    $('#listaCapacitaciones .ec-capacitacion').each(function () {
        var valores = {};
        $(this).find('[data-campo]').each(function () {
            var valor = $.trim($(this).val());
            $(this).toggleClass('invalido', valor === '');
            completas = completas && valor !== '';
            valores[$(this).data('campo')] = valor;
        });
        lista.push({nombreCapacitacion: valores.nombre, descripcion: valores.descripcion, justificacion: valores.justificacion});
    });
    return completas ? lista : null;
}

function enviarEvaluacion() {
    var respuestas = [];
    var faltantes = 0;
    var sinComentario = 0;
    $('#listaCompetencias .ec-competencia').each(function () {
        var valor = $(this).attr('data-valor');
        var $comentario = $(this).find('.ec-comentario');
        var textoComentario = $.trim($comentario.val() || '');
        if (reglas.comentarioObligatorio && textoComentario === '') {
            sinComentario++;
            $comentario.addClass('invalido');
        }
        if (valor === '') {
            faltantes++;
            $(this).addClass('falta');
        } else {
            respuestas.push({idPregunta: $(this).data('id'), valor: valor, comentario: textoComentario});
        }
    });
    if (faltantes > 0) {
        mostrarAdvertencia('Califique todas las competencias antes de enviar (faltan ' + faltantes + ').');
        return;
    }
    if (sinComentario > 0) {
        mostrarAdvertencia('Escriba el comentario de cada competencia (faltan ' + sinComentario + ').');
        return;
    }
    var comentario = $.trim($('#txtComentario').val());
    if (comentario === '') {
        $('#txtComentario').addClass('invalido').focus();
        mostrarAdvertencia('Escriba un comentario para el colaborador.');
        return;
    }
    var capacitaciones = leerCapacitaciones();
    if (capacitaciones === null) {
        mostrarAdvertencia('Complete los campos de cada capacitación o quite las que no use.');
        return;
    }

    mxConfirmar(capacitaciones.length === 0
        ? {titulo: '¿Enviar sin plan de capacitaciones?', texto: 'No agregó capacitaciones. Después de enviar la evaluación, no podrá modificarse.', boton: 'Sí, enviar'}
        : {titulo: '¿Enviar la evaluación?', texto: 'Después de enviar la evaluación, no podrá modificarse.', boton: 'Sí, enviar'}
    ).then(function (confirmado) {
        if (!confirmado) {
            return;
        }
        var cabecera = (detalle.cabecera || [])[0] || {};
        mxBotonCargando('#btnEnviar', true);
        ax.setAccion('guardarPreguntas');
        ax.addParamTmp('listaPregunta', respuestas);
        ax.addParamTmp('idEvaluacion', detalle.preguntas[0].evaluacion_asignada_id);
        ax.addParamTmp('estadoEvaluacion', 1);
        ax.addParamTmp('categoriaIdUsuario', configuracion.usuario[0].categoria_nueva);
        ax.addParamTmp('categoriaIdEvaluacion', cabecera.categoria_nueva);
        ax.addParamTmp('usuarioIdAsignado', evaluacionActual.usuario_asignado_id);
        ax.addParamTmp('txtComentario', comentario);
        ax.addParamTmp('tipoEvaluacion', TIPO_EVALUACION);
        ax.addParamTmp('arrayCapacitaciones', capacitaciones);
        ax.addParamTmp('periodoId', periodoActual().periodo_id);
        ax.addParamTmp('archivos', $.map(archivosAdjuntos, function (a) {
            return {name: a.nombre, base64: a.base64};
        }));
        ax.consumir();
    });
}

/* Archivos de sustento: se adjuntan antes de enviar y viajan con la evaluación ------------------------------ */
function prepararArchivos(editable) {
    var limites = reglas.adjuntos;
    var permite = editable && limites.maximoArchivos > 0;
    if (permite && !zonaArchivoIniciada) {
        mxIniciarZonaCarga('#zonaArchivo', '#archivoElegido', adjuntarArchivo, {extensiones: limites.extensiones, maximoMb: limites.maximoMb});
        zonaArchivoIniciada = true;
    }
    $('#lblFormatosArchivo').text(permite ? 'Formatos: .' + limites.extensiones.join(', .') : '');
    $('#lblArchivos').text(permite ? 'Opcional: hasta ' + limites.maximoArchivos + ' archivo(s), ' + limites.maximoMb + ' MB en total.' : '');
    $('#seccionArchivos').toggle(permite || !editable);
    dibujarArchivos(editable);
}

function dibujarArchivos(editable) {
    var archivos = editable ? archivosAdjuntos : (detalle.archivos || []);
    $('#listaArchivos').html(archivos.length > 0
        ? vcListaArchivos(archivos, editable ? 'quitarArchivo' : null)
        : '<div class="ec-texto-libre vacio">' + (editable ? 'Sin archivos adjuntos.' : 'Sin archivos de sustento.') + '</div>');
    $('#zonaArchivo').toggle(editable && archivosAdjuntos.length < reglas.adjuntos.maximoArchivos);
    $('#archivoElegido').hide();
}

function adjuntarArchivo(archivo) {
    var limites = reglas.adjuntos;
    var total = archivo.size;
    $.each(archivosAdjuntos, function (i, a) {
        total += a.tamano;
    });
    $('#fileArchivo').val('');
    if (archivosAdjuntos.length >= limites.maximoArchivos) {
        mostrarAdvertencia('Puede adjuntar hasta ' + limites.maximoArchivos + ' archivo(s).');
    } else if (total > limites.maximoMb * 1024 * 1024) {
        mostrarAdvertencia('Los archivos superan el tamaño máximo de ' + limites.maximoMb + ' MB en total.');
    } else {
        mxLeerBase64(archivo, function (base64) {
            archivosAdjuntos.push({nombre: archivo.name, tamano: archivo.size, base64: base64});
            dibujarArchivos(true);
        });
        return;
    }
    dibujarArchivos(true);
}

function quitarArchivo(indice) {
    archivosAdjuntos.splice(indice, 1);
    dibujarArchivos(true);
}

function respuestaEnvio(data) {
    var resultado = (data || [])[0] || {};
    if (resultado.vout_exito * 1 !== 1) {
        mostrarAdvertencia(resultado.vout_mensaje || 'No se pudo enviar la evaluación.');
        return;
    }
    $('#modalEvaluacion').modal('hide');
    mxToast('Evaluación enviada.');
    cargarEvaluaciones();
}

/* 7. Asignar evaluador ------------------------------------------------------------------------------------- */
function abrirAsignacion(id) {
    evaluacionPorAsignar = buscarEvaluacion(id);
    $('#lblAsignarEvaluador').html('Colaborador: <b>' + escaparHtml(evaluacionPorAsignar.usuario) + '</b>');
    mxSelectValor('#cboUsuario', '');
    $('#modalAsignarEvaluador').modal('show');
}

function guardarEvaluador() {
    var usuarioId = $('#cboUsuario').val();
    if (isEmpty(usuarioId)) {
        mostrarAdvertencia('Seleccione al evaluador.');
        return;
    }
    var nombre = $('#cboUsuario')[0].tomselect ? $('#cboUsuario')[0].tomselect.getItem(usuarioId).textContent : $('#cboUsuario option:selected').text();
    mxConfirmar({
        titulo: '¿Asignar a ' + nombre + ' como evaluador?',
        texto: 'Evaluará las competencias de ' + evaluacionPorAsignar.usuario + '.',
        boton: 'Sí, asignar'
    }).then(function (confirmado) {
        if (confirmado) {
            mxBotonCargando('#btnAsignar', true);
            ax.setAccion('guardarEvaluadorAsignado');
            ax.addParamTmp('idUsuarioAsignado', usuarioId);
            ax.addParamTmp('idEvaluacionCabecera', evaluacionPorAsignar.id);
            ax.consumir();
        }
    });
}

function respuestaAsignacion(data) {
    var resultado = (data || [])[0] || {};
    $('#modalAsignarEvaluador').modal('hide');
    if (resultado.vout_exito * 1 === 1) {
        mxToast(resultado.vout_mensaje || 'Evaluador asignado.');
    } else {
        mostrarAdvertencia(resultado.vout_mensaje || 'No se pudo asignar el evaluador.');
    }
    cargarEvaluaciones();
}

/* Apoyo ------------------------------------------------------------------------------------------------------ */
function iniciales(nombre) {
    return $.map(String(nombre || '').split(' ').slice(0, 2), function (parte) {
        return parte.charAt(0);
    }).join('');
}

/** "PENDIENTE DE ENVÍO" -> "Pendiente de envío". */
function textoFrase(texto) {
    texto = String(texto || '');
    return texto === texto.toUpperCase() ? texto.charAt(0) + texto.slice(1).toLowerCase() : texto;
}
