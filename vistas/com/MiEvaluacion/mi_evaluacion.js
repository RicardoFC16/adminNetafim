/*
 * Mi evaluación (Ev. Desempeño > Mi evaluación): el colaborador ve, por período, su evaluación de competencias
 * personales y su evaluación de funciones. Solo lectura. Solo llegan los períodos en los que ya inició su proceso de
 * feedback; en ellos ve qué se le evaluó (sus competencias con su definición y lo que significa cada nivel; las funciones
 * de su puesto), los resultados de cada evaluación finalizada y, cuando finalizan todas, que su evaluación finalizó.
 *
 * Acción del servidor (MiEvaluacionControlador): obtenerMiEvaluacion(periodoId). El servidor solo envía lo propio, de
 * esos períodos y, de cada evaluación, las calificaciones vigentes cuando ya finalizó (MiEvaluacionNegocio).
 * Reutiliza las tarjetas de los visores: vc* (visor_competencias.js) y ef* (visor_funcion.js).
 *
 * Secciones:
 *   1. Estado y arranque
 *   2. Respuesta del servidor
 *   3. Período y estado general
 *   4. Competencias personales
 *   5. Funciones del puesto
 *   6. Apoyo
 */

/* 1. Estado y arranque ------------------------------------------------------------------------------- */
/** Estado de cada evaluación como lo ve el colaborador (MiEvaluacionNegocio). */
var ME_ESTADOS = {
    SIN_GENERAR: {texto: 'Por iniciar', clase: ''},
    SIN_INICIAR: {texto: 'Por iniciar', clase: ''},
    PENDIENTE: {texto: 'Pendiente', clase: 'ambar'},
    EN_PROCESO: {texto: 'En proceso', clase: 'azul'},
    EN_REVISION: {texto: 'En revisión', clase: 'ambar'},
    FINALIZADA: {texto: 'Finalizada', clase: 'verde'}
};

var miEvaluacion = null;

$(document).ready(function () {
    ax.setSuccess('successMiEvaluacion');
    mxTooltips('.mx-page');
    mxSelect('#cboPeriodo', {placeholder: 'Período'});
    $('#cboPeriodo').on('change', function () {
        var periodoId = $(this).val();
        if (!isEmpty(periodoId) && miEvaluacion && String(periodoId) !== String(miEvaluacion.periodoId)) {
            cargarMiEvaluacion(periodoId);
        }
    });
    cargarMiEvaluacion(null);
});

function cargarMiEvaluacion(periodoId) {
    loaderShow();
    ax.setAccion('obtenerMiEvaluacion');
    ax.addParamTmp('periodoId', periodoId);
    ax.consumir();
}

/* 2. Respuesta del servidor -------------------------------------------------------------------------- */
function successMiEvaluacion(response) {
    loaderClose();
    if (response.status !== 'ok') {
        return;
    }
    if (response[PARAM_ACCION_NAME] === 'obtenerMiEvaluacion') {
        mostrarMiEvaluacion(response.data);
    }
}

/* 3. Período y estado general ------------------------------------------------------------------------ */
function mostrarMiEvaluacion(data) {
    miEvaluacion = data;
    $('.me-periodo').toggle(data.periodos.length > 0);
    mxSelectOpciones('#cboPeriodo', $.map(data.periodos, function (p) {
        return {value: String(p.id), text: 'Período ' + p.periodo + (p.estado === 1 ? '' : ' · ' + p.estado_periodo)};
    }), data.periodoId === null ? '' : String(data.periodoId));
    $('#estadoGeneral').html(meEstadoGeneral(data));
    meMostrarTarjeta('#tarjetaCompetencias', '#chipCompetencias', '#contenidoCompetencias', data.competencias, meContenidoCompetencias);
    meMostrarTarjeta('#tarjetaFunciones', '#chipFunciones', '#contenidoFunciones', data.funciones, meContenidoFunciones);
    mxTooltips('.mx-page');
}

/** Finalizada (todas las evaluaciones que le corresponden), en curso o no completada (período cerrado); sin evaluaciones, el aviso vacío. */
function meEstadoGeneral(data) {
    if (data.periodos.length === 0) {
        return '<div class="mx-vacio"><i class="fa fa-comments-o"></i>Tu evaluación estará disponible cuando inicie tu proceso de feedback.</div>';
    }
    if (data.aplican === 0) {
        return '<div class="mx-vacio"><i class="fa fa-calendar"></i>No tienes evaluación de competencias ni de funciones en el período ' + escaparHtml(data.periodo) + '.</div>';
    }
    var evaluaciones = meNombresEvaluaciones(data);
    if (data.finalizada) {
        return '<div class="me-finalizada"><i class="fa fa-check-circle"></i><div><b>Tu evaluación del período ' + escaparHtml(data.periodo) + ' finalizó.</b>' +
            'Ya puedes revisar tus resultados de ' + evaluaciones + '.</div></div>';
    }
    var avance = data.aplican > 1 ? ': <b>' + data.finalizadas + ' de ' + data.aplican + '</b> evaluaciones finalizadas' : '';
    if (mePeriodoCerrado()) {
        return '<div class="mx-aviso ambar"><i class="fa fa-calendar"></i><div>El período <b>' + escaparHtml(data.periodo) + '</b> está cerrado y tu evaluación no se completó' +
            avance + '. Ves los resultados de las evaluaciones que finalizaron.</div></div>';
    }
    return '<div class="mx-aviso"><i class="fa fa-clock-o"></i><div>Tu evaluación del período <b>' + escaparHtml(data.periodo) + '</b> está en curso' + avance +
        '. Verás los resultados de ' + (data.aplican > 1 ? 'cada una' : evaluaciones) + ' cuando finalice.</div></div>';
}

/** El período mostrado ya cerró (sus evaluaciones pendientes ya no se completarán). */
function mePeriodoCerrado() {
    var periodo = $.grep(miEvaluacion ? miEvaluacion.periodos : [], function (p) {
        return p.id === miEvaluacion.periodoId;
    })[0];
    return !!periodo && periodo.estado === 3;
}

/** "competencias personales y funciones del puesto", según las evaluaciones que le corresponden. */
function meNombresEvaluaciones(data) {
    return $.grep([data.competencias ? 'competencias personales' : '', data.funciones ? 'funciones del puesto' : ''], Boolean).join(' y ');
}

function meMostrarTarjeta(tarjeta, chip, contenido, evaluacion, dibujar) {
    $(tarjeta).toggle(!!evaluacion);
    if (evaluacion) {
        $(chip).html(meChipEstado(evaluacion.estado));
        $(contenido).html(dibujar(evaluacion));
    }
}

/* 4. Competencias personales -------------------------------------------------------------------------- */
function meContenidoCompetencias(c) {
    var pasos = [{titulo: 'Jefe directo', nombre: c.jefe.nombre, completo: c.jefe.completo}];
    if (c.asignado.aplica) {
        pasos.push({titulo: 'Evaluador asignado (N+1)', nombre: c.asignado.nombre || 'Por asignar', completo: c.asignado.completo});
    }
    if (c.estado === 'SIN_GENERAR') {
        return mePasos(pasos) + '<div class="mx-vacio"><i class="fa fa-list-alt"></i>Tu evaluación de competencias aún no se genera. Aquí verás las competencias que se te evaluarán.</div>';
    }
    var indicacion = c.finalizada
        ? 'Nivel que te asignó cada evaluador en cada competencia.'
        : (mePeriodoCerrado()
            ? 'Competencias de tu evaluación, con su definición y lo que significa cada nivel. La evaluación no se completó antes del cierre del período.'
            : 'Así se te evaluará: cada competencia con su definición y lo que significa cada nivel. Verás tus resultados cuando ' +
              (c.asignado.aplica ? 'tu jefe directo y tu evaluador asignado terminen.' : 'tu jefe directo termine.'));
    var comentarios = !c.finalizada ? '' : '<div class="vc-seccion">Comentario de tu jefe directo</div>' + meTextoLibre(c.comentarioJefe) +
        (c.asignado.aplica ? '<div class="vc-seccion">Comentario de tu evaluador asignado</div>' + meTextoLibre(c.comentarioAsignado) : '');
    return mePasos(pasos) + '<p class="me-indicacion"><i class="fa fa-info-circle"></i> ' + indicacion + '</p>' +
        $.map(c.competencias, function (p, i) {
            return meTarjetaCompetencia(p, i + 1, c);
        }).join('') + comentarios;
}

/** Competencia con su definición, la calificación de cada evaluador (si ya finalizó) y lo que significa cada nivel. */
function meTarjetaCompetencia(p, numero, c) {
    var competencia = p.competencia_descripcion && p.competencia_descripcion !== p.descripcion
        ? '<span class="mx-chip">' + escaparHtml(p.competencia_descripcion) + '</span>' : '';
    var calificaciones = !c.finalizada ? '' : '<div class="me-calificaciones">' +
        meCalificacion('Jefe directo', p, p.valor_jefe, p.comentario_jefe, c.escala) +
        (c.asignado.aplica ? meCalificacion('Evaluador asignado', p, p.valor_asignado, p.comentario_asignado, c.escala) : '') + '</div>';
    return '<div class="vc-competencia"><div class="vc-competencia-titulo"><span class="vc-numero">' + numero + '</span><b>' + escaparHtml(p.descripcion) + '</b>' +
        competencia + '</div>' + vcDefinicion(p) + calificaciones + meNivelesCompetencia(p, c.escala) + '</div>';
}

function meCalificacion(titulo, p, valor, comentario, escala) {
    var nivel = meNivelPorValor(escala, valor);
    var color = nivel ? '#' + nivel.color : '';
    var significado = nivel ? vcTextoNivel(p, nivel) : '';
    return '<div class="me-calificacion"><span class="me-evaluador">' + escaparHtml(titulo) + '</span>' +
        (nivel
            ? '<span class="vc-nivel activo" style="background: ' + escaparHtml(color) + '; border-color: ' + escaparHtml(color) + ';">' +
              '<i class="vc-punto"></i>' + escaparHtml(nivel.nombre) + '</span>' +
              (significado !== nivel.nombre ? '<div class="me-significado">' + escaparHtml(significado) + '</div>' : '')
            : '<span class="mx-texto-tenue">Sin calificación</span>') +
        (comentario ? '<div class="vc-comentario-competencia"><i class="fa fa-comment-o"></i> ' + escaparHtml(comentario) + '</div>' : '') + '</div>';
}

/** Lo que significa cada nivel de la escala del período en esta competencia (desplegable). */
function meNivelesCompetencia(p, escala) {
    return '<details class="me-niveles"><summary>Qué significa cada nivel</summary><ul>' + $.map(escala, function (n) {
        return '<li><i class="vc-punto" style="background: #' + escaparHtml(n.color) + ';"></i><b>' + escaparHtml(n.nombre) + ':</b> ' +
            escaparHtml(vcTextoNivel(p, n)) + '</li>';
    }).join('') + '</ul></details>';
}

/* 5. Funciones del puesto ----------------------------------------------------------------------------- */
function meContenidoFunciones(f) {
    var pasos = mePasos([{titulo: 'Te evalúa tu líder', nombre: f.lider || 'Sin líder registrado', completo: f.estado === 'FINALIZADA' || f.estado === 'EN_REVISION'}]);
    if (f.funciones.length === 0) {
        return pasos + '<div class="mx-vacio"><i class="fa fa-list-alt"></i>Tu puesto' + (f.puesto ? ' (' + escaparHtml(f.puesto) + ')' : '') +
            ' aún no tiene funciones registradas. Talento Humano las está cargando.</div>';
    }
    if (!f.finalizada) {
        var puesto = 'Funciones de tu puesto' + (f.puesto ? ' (' + escaparHtml(f.puesto) + ')' : '');
        var indicacion = mePeriodoCerrado() ? puesto + '. La evaluación no se completó antes del cierre del período.'
            : (f.estado === 'EN_REVISION'
                ? 'Tu líder finalizó la evaluación y Talento Humano la está revisando. Verás tu resultado cuando termine.'
                : puesto + ' que evaluará tu líder. Verás tu resultado cuando finalice la evaluación.');
        return pasos + '<p class="me-indicacion"><i class="fa fa-info-circle"></i> ' + indicacion + '</p>' +
            $.map(f.funciones, function (funcion, i) {
                return '<div class="ef-funcion">' + efTituloFuncion(funcion, i + 1) + '</div>';
            }).join('') + meEscalaFunciones(f.escala);
    }
    var resumen = '<div class="me-resumen-funciones"><div class="me-cumplimiento">' + efNumeroCorto(f.porcentaje) + '%<small>cumplimiento de tus funciones</small></div>' +
        efEtiquetaNivel(f.porcentaje, f.escala) +
        '<small class="mx-texto-tenue">Evaluada por ' + escaparHtml(f.lider || '-') + (f.fechaFinalizacion ? ' · finalizada el ' + escaparHtml(f.fechaFinalizacion) : '') + '</small></div>';
    return resumen + '<p class="me-indicacion"><i class="fa fa-info-circle"></i> Nivel de cumplimiento de cada función; el cumplimiento es el promedio de sus porcentajes.</p>' +
        $.map(f.funciones, function (funcion, i) {
            return efTarjetaFuncion($.extend({id: i + 1}, funcion), i + 1, f.escala, false);
        }).join('') +
        '<div class="vc-seccion">Comentario de tu líder</div>' + meTextoLibre(f.comentario) + meEscalaFunciones(f.escala);
}

/** Escala de cumplimiento (nivel, rango y porcentaje), desplegable. */
function meEscalaFunciones(escala) {
    return '<details class="me-escala"><summary>Cómo se califica cada función</summary><ul class="mx-lista ef-leyenda">' + efLeyenda(escala) + '</ul></details>';
}

/* 6. Apoyo ------------------------------------------------------------------------------------------- */
function meChipEstado(estado) {
    var e = ME_ESTADOS[estado] || {texto: estado, clase: ''};
    return '<span class="mx-chip ' + e.clase + '">' + escaparHtml(e.texto) + '</span>';
}

/** Avance de cada evaluador: [{titulo, nombre, completo}]. */
function mePasos(pasos) {
    return '<div class="me-pasos">' + $.map(pasos, function (p) {
        return '<div class="me-paso' + (p.completo ? ' hecho' : '') + '"><i class="fa ' + (p.completo ? 'fa-check-circle' : 'fa-clock-o') + '"></i>' +
            '<div><b>' + escaparHtml(p.titulo) + '</b><small>' + escaparHtml(p.nombre || '-') + ' · ' + (p.completo ? 'Completado' : 'Pendiente') + '</small></div></div>';
    }).join('') + '</div>';
}

function meTextoLibre(texto) {
    return texto ? '<div class="vc-texto-libre">' + escaparHtml(texto) + '</div>' : '<div class="vc-texto-libre vacio">Sin comentario.</div>';
}

function meNivelPorValor(escala, valor) {
    return valor === null || valor === undefined ? null : ($.grep(escala || [], function (n) {
        return String(n.valor) === String(valor);
    })[0] || null);
}
