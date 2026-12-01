/*
 * Visor de la evaluación de competencias en los reportes (General, Inmediato, Total y Talento Humano): modal de solo
 * lectura con el mismo diseño de la pantalla de evaluación (Ev. Desempeño > Ev. Comp. personales). Estilos en
 * visor_competencias.css (prefijo vc-).
 *
 * Datos que recibe (AsignarEvaluacionNegocio::obtenerConfiguracionesAutoevaluacionEvaluadoPorJefe):
 *   {cabecera: [{nombres, descripcion, jefe, usuarioAsignadoNombre, comentario_jefe, comentario_asignado}],
 *    preguntas (respuestas del jefe), preguntasAsignado (del evaluador asignado), escala (niveles del período),
 *    archivos (de sustento, con evaluador_tipo 1 jefe / 2 asignado),
 *    pintaNivel0 (1 = operario: evaluación de objetivos operativos de 0 a 4, sin evaluador asignado),
 *    calibracion {calibrada, comentario, fecha, usuario}: si Talento Humano la calibró, una pestaña "Calibración" (abierta
 *      al inicio) por cada evaluador calibrado (COMPETENCIAS_CALIBRACION_EVALUADOR: el asignado, el jefe o ambos) muestra
 *      el nivel calibrado de cada competencia (valor_calibrado en preguntas / preguntasAsignado) y su sustento
 *      (comentario_calibracion); es la calificación que usa el resultado del período. La original no cambia.}
 *   Cada respuesta trae su comentario, la definición de la competencia (competencia_definicion) y lo que significa
 *   cada nivel en ella (competencia_nivel1..5).
 *
 * Uso: vcMostrarEvaluacion(data, alCerrar)  (alCerrar: opcional, al cerrar el modal; p. ej. volver al reporte).
 * Funciones de apoyo compartidas con la pantalla de evaluación: vcTextoNivel, vcListaArchivos, vcDescargarArchivo.
 * La descarga usa la acción descargarArchivoEvaluacion del controlador de la pantalla que muestra el visor.
 */

/** Escala de la evaluación de objetivos operativos de los operarios (0 a 4), la de siempre. */
var VC_ESCALA_OPERARIOS = [
    {valor: 0, nombre: 'Bajo lo esperado', color: 'EF6461'},
    {valor: 1, nombre: 'Promedio a lo esperado', color: 'F5A623'},
    {valor: 2, nombre: 'Esperado', color: '5B8DEF'},
    {valor: 3, nombre: 'Bueno', color: '2E9E6A'},
    {valor: 4, nombre: 'Sobresaliente', color: '7C5CE6'}
];

/** Quién adjuntó cada archivo de sustento (evaluacion_asignada_archivo.evaluador_tipo). */
var VC_EVALUADOR_TIPO = {jefe: 1, asignado: 2};

var vcAlCerrar = null;

function vcMostrarEvaluacion(data, alCerrar) {
    var cabecera = (data.cabecera || [])[0] || {};
    var operario = parseInt(data.pintaNivel0, 10) === 1;
    var escala = operario ? VC_ESCALA_OPERARIOS : (data.escala || []);
    // Respuestas en lista (el servidor puede enviarlas con índices no consecutivos)
    var enLista = function (respuestas) {
        return $.map(respuestas || [], function (p) {
            return p;
        });
    };
    var evaluadores = [{
        clave: 'jefe', titulo: operario ? 'Jefe directo' : 'Jefe', persona: cabecera.jefe,
        respuestas: enLista(data.preguntas), comentario: cabecera.comentario_jefe,
        pendiente: 'Está pendiente la evaluación del jefe.'
    }];
    if (!operario) {
        evaluadores.push({
            clave: 'asignado', titulo: 'Evaluador asignado', persona: cabecera.usuarioAsignadoNombre,
            respuestas: enLista(data.preguntasAsignado), comentario: cabecera.comentario_asignado,
            pendiente: cabecera.usuarioAsignadoNombre
                ? 'Está pendiente la evaluación del evaluador asignado ' + cabecera.usuarioAsignadoNombre + '.'
                : 'Aún está pendiente la asignación de un evaluador.'
        });
    }
    var calibraciones = vcCalibraciones(data.calibracion || {}, evaluadores);
    evaluadores = evaluadores.concat(calibraciones);
    $.each(evaluadores, function (i, ev) {
        ev.archivos = $.grep(data.archivos || [], function (a) {
            return parseInt(a.evaluador_tipo, 10) === VC_EVALUADOR_TIPO[ev.clave];
        });
    });

    vcCrearModal();
    vcAlCerrar = alCerrar || null;
    // Se abre en la calibración si la hay (es la calificación vigente); si no, en el jefe
    var activa = calibraciones.length > 0 ? calibraciones[0].clave : 'jefe';
    $('#vcModalTitulo').html('<i class="fa fa-star-half-o"></i> ' + (operario ? 'Evaluación de objetivos operativos' : 'Evaluación de competencias'));
    $('#vcContenido').html(
        vcColaborador(cabecera, operario) +
        '<div class="vc-pestanas" role="tablist">' + $.map(evaluadores, function (ev) {
            var completo = ev.respuestas.length > 0;
            var estado = ev.estado || (completo ? {texto: 'Completado', clase: 'verde'} : {texto: 'Pendiente', clase: 'ambar'});
            return '<button type="button" class="vc-pestana' + (ev.clave === activa ? ' activa' : '') + '" data-panel="' + ev.clave + '" role="tab">' +
                escaparHtml(ev.titulo) + ' <span class="mx-chip ' + estado.clase + '">' + escaparHtml(estado.texto) + '</span></button>';
        }).join('') + '</div>' +
        $.map(evaluadores, function (ev) {
            return '<div class="vc-panel" data-panel="' + ev.clave + '"' + (ev.clave === activa ? '' : ' style="display: none;"') + '>' + vcPanel(ev, escala, operario) + '</div>';
        }).join('') +
        '<div class="vc-leyenda"><b>Escala</b>' + $.map(escala, function (n) {
            return '<span' + (n.descripcion ? ' data-tip="' + escaparHtml(n.descripcion) + '"' : '') + '><i class="vc-punto" style="background: #' + escaparHtml(n.color) + ';"></i>' +
                escaparHtml(n.nombre) + ' <small>' + parseInt(n.valor, 10) + '</small></span>';
        }).join('') + '</div>');
    if (typeof mxTooltips === 'function') {
        mxTooltips('#vcModalVisor');
    }
    $('#vcModalVisor').modal('show');
}

/**
 * Pestañas de la calibración de Talento Humano: una por cada evaluador con respuestas calibradas ("Calibración" si es
 * uno solo). Cada respuesta muestra el nivel calibrado, el original (valor_evaluador) y el sustento como comentario.
 */
function vcCalibraciones(calibracion, evaluadores) {
    if (!calibracion.calibrada) {
        return [];
    }
    var calibrados = $.grep(evaluadores, function (ev) {
        return $.grep(ev.respuestas, function (p) {
            return p.valor_calibrado !== null && p.valor_calibrado !== undefined;
        }).length > 0;
    });
    return $.map(calibrados, function (ev) {
        return {
            clave: 'calibracion_' + ev.clave, titulo: calibrados.length > 1 ? 'Calibración ' + ev.titulo.toLowerCase() : 'Calibración',
            persona: 'Talento Humano', estado: {texto: 'Vigente', clase: 'violeta'},
            respuestas: $.map(ev.respuestas, function (p) {
                return $.extend({}, p, {valor: p.valor_calibrado == null ? p.valor : p.valor_calibrado, valor_evaluador: p.valor, etiqueta_evaluador: ev.clave === 'jefe' ? 'Jefe' : 'Evaluador asignado', comentario: p.comentario_calibracion});
            }),
            comentario: calibracion.comentario,
            aviso: 'Calibrada el ' + (calibracion.fecha || '') + (calibracion.usuario ? ' por ' + calibracion.usuario : '') +
                '. El resultado del período usa esta calificación; la ' + (ev.clave === 'jefe' ? 'del jefe' : 'del evaluador asignado') + ' se conserva en su pestaña.'
        };
    });
}

function vcCrearModal() {
    if ($('#vcModalVisor').length) {
        return;
    }
    $('body').append(
        '<div id="vcModalVisor" class="modal fade mx-modal vc-modal" role="dialog" aria-labelledby="vcModalTitulo">' +
        '<div class="modal-dialog" style="width: 900px; max-width: 96%;"><div class="modal-content">' +
        '<div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>' +
        '<h4 class="modal-title" id="vcModalTitulo"></h4></div>' +
        '<div class="modal-body"><div id="vcContenido"></div></div>' +
        '<div class="modal-footer"><button type="button" class="mx-btn neutro" data-dismiss="modal">Cerrar</button></div>' +
        '</div></div></div>');
    $('#vcModalVisor')
        .on('click', '.vc-pestana', function () {
            var panel = $(this).data('panel');
            $('#vcModalVisor .vc-pestana').removeClass('activa');
            $(this).addClass('activa');
            $('#vcModalVisor .vc-panel').hide().filter('[data-panel="' + panel + '"]').show();
        })
        .on('hidden.bs.modal', function () {
            if (typeof vcAlCerrar === 'function') {
                vcAlCerrar();
            }
        });
}

function vcColaborador(cabecera, operario) {
    var nombre = cabecera.nombres || '';
    var iniciales = $.map(String(nombre).split(' ').slice(0, 2), function (parte) {
        return parte.charAt(0);
    }).join('');
    return '<div class="vc-colaborador"><span class="vc-avatar">' + escaparHtml(iniciales) + '</span>' +
        '<div><b>' + escaparHtml(nombre) + '</b>' +
        '<small>' + (cabecera.jefe ? 'Jefe: ' + escaparHtml(cabecera.jefe) : '') +
        (!operario && cabecera.usuarioAsignadoNombre ? (cabecera.jefe ? ' · ' : '') + 'Evaluador asignado: ' + escaparHtml(cabecera.usuarioAsignadoNombre) : '') + '</small></div>' +
        '<div class="vc-dato">' + escaparHtml(cabecera.descripcion || (operario ? 'Objetivos operativos' : 'Competencias')) + '</div></div>';
}

/** Respuestas de un evaluador: resultado, una tarjeta por competencia con su nivel, el comentario y los archivos. */
function vcPanel(ev, escala, operario) {
    if (ev.respuestas.length === 0) {
        return '<div class="vc-pendiente"><i class="fa fa-clock-o"></i> ' + escaparHtml(ev.pendiente) + '</div>';
    }
    var maximo = 0;
    $.each(escala, function (i, n) {
        maximo = Math.max(maximo, parseInt(n.valor, 10) || 0);
    });
    var suma = 0;
    $.each(ev.respuestas, function (i, p) {
        suma += parseInt(p.valor, 10) || 0;
    });
    var porcentaje = maximo > 0 ? Math.round(suma * 10000 / (ev.respuestas.length * maximo)) / 100 : 0;
    var resultado = '<div class="vc-resultado"><div><b>' + escaparHtml(ev.persona || ev.titulo) + '</b><small>' + ev.respuestas.length +
        (operario ? ' objetivos calificados' : ' competencias calificadas') + '</small></div>' +
        '<div class="vc-resultado-valor">' + porcentaje + '%<small>del máximo de la escala</small></div>' +
        '<div class="mx-progreso"><span style="width: ' + Math.min(100, porcentaje) + '%;"></span></div></div>';
    var tarjetas = $.map(ev.respuestas, function (p, i) {
        return vcTarjetaCompetencia(p, i + 1, escala);
    }).join('');
    var comentario = ev.comentario
        ? '<div class="vc-texto-libre">' + escaparHtml(ev.comentario) + '</div>'
        : '<div class="vc-texto-libre vacio">Sin comentario.</div>';
    var archivos = ev.archivos.length > 0
        ? '<div class="vc-seccion"><i class="fa fa-paperclip"></i> Archivos de sustento</div>' + vcListaArchivos(ev.archivos)
        : '';
    var aviso = ev.aviso ? '<div class="mx-aviso" style="margin-bottom: 12px;"><i class="fa fa-balance-scale"></i><div>' + escaparHtml(ev.aviso) + '</div></div>' : '';
    return aviso + resultado + tarjetas + '<div class="vc-seccion">Comentario</div>' + comentario + archivos;
}

/** Competencia con su definición, los niveles (con lo que significa cada uno en ella), el nivel elegido y el comentario. */
function vcTarjetaCompetencia(p, numero, escala) {
    var elegido = null;
    var niveles = $.map(escala, function (n) {
        var activo = String(p.valor) === String(n.valor);
        var color = '#' + n.color;
        elegido = activo ? n : elegido;
        return '<span class="vc-nivel' + (activo ? ' activo' : '') + '" data-tip="' + escaparHtml(vcTextoNivel(p, n)) + '"' +
            (activo ? ' style="background: ' + escaparHtml(color) + '; border-color: ' + escaparHtml(color) + ';"' : '') + '>' +
            '<i class="vc-punto" style="background: ' + escaparHtml(color) + ';"></i>' + escaparHtml(n.nombre) + '</span>';
    }).join('');
    var competencia = p.competencia_descripcion && p.competencia_descripcion !== p.descripcion
        ? '<span class="mx-chip">' + escaparHtml(p.competencia_descripcion) + '</span>' : '';
    var detalle = elegido && vcTextoNivel(p, elegido) !== elegido.nombre
        ? '<div class="vc-nivel-detalle"><b>' + escaparHtml(elegido.nombre) + ':</b> ' + escaparHtml(vcTextoNivel(p, elegido)) + '</div>' : '';
    var comentario = p.comentario
        ? '<div class="vc-comentario-competencia"><i class="fa fa-comment-o"></i> ' + escaparHtml(p.comentario) + '</div>' : '';
    // Calibración: nivel del evaluador asignado cuando Talento Humano lo ajustó
    var evaluador = p.valor_evaluador !== undefined && String(p.valor_evaluador) !== String(p.valor) ? $.grep(escala, function (n) {
        return String(n.valor) === String(p.valor_evaluador);
    })[0] : null;
    var ajuste = evaluador ? '<div class="vc-comentario-competencia"><i class="fa fa-user"></i> ' + escaparHtml(p.etiqueta_evaluador || 'Evaluador asignado') + ': <b>' + escaparHtml(evaluador.nombre) + '</b> ' +
        '<span class="mx-chip violeta">Ajustada</span></div>' : '';
    return '<div class="vc-competencia"><div class="vc-competencia-titulo"><span class="vc-numero">' + numero + '</span><b>' + escaparHtml(p.descripcion) + '</b>' +
        competencia + '</div>' + vcDefinicion(p) + '<div class="vc-niveles">' + niveles + '</div>' + detalle + ajuste + comentario + '</div>';
}

/* Apoyo compartido con la pantalla de evaluación -------------------------------------------------------- */

/** Definición de la competencia en el diccionario (vacío si no tiene). */
function vcDefinicion(p) {
    return p.competencia_definicion ? '<p class="vc-definicion">' + escaparHtml(p.competencia_definicion) + '</p>' : '';
}

/**
 * Lo que significa el nivel en la competencia (competencia.valorN, N = valor del nivel); si la competencia no tiene
 * el texto, la descripción general del nivel y, si tampoco, su nombre.
 */
function vcTextoNivel(pregunta, nivel) {
    var propio = pregunta && pregunta.competencia_id ? pregunta['competencia_nivel' + parseInt(nivel.valor, 10)] : '';
    return $.trim(propio || '') || $.trim(nivel.descripcion || '') || nivel.nombre;
}

/** Lista de archivos de sustento con descarga; quitar(i), si se indica, agrega el botón para quitar (antes de enviar). */
function vcListaArchivos(archivos, quitar) {
    return '<div class="vc-archivos">' + $.map(archivos, function (a, i) {
        var nombre = a.id
            ? '<a role="button" tabindex="0" onclick="vcDescargarArchivo(' + parseInt(a.id, 10) + ')">' + escaparHtml(a.nombre) + '</a>'
            : '<b>' + escaparHtml(a.nombre) + '</b>';
        var datos = [vcTamano(a.tamano), a.fecha || '', a.usuario || ''].filter(Boolean).join(' · ');
        return '<div class="vc-archivo">' + vcIconoArchivo(a.nombre) + '<div>' + nombre + '<small>' + escaparHtml(datos) + '</small></div>' +
            (quitar ? '<button type="button" class="mx-btn-icono peligro" aria-label="Quitar archivo" data-tip="Quitar" onclick="' + quitar + '(' + i + ')"><i class="fa fa-times"></i></button>' : '') +
            '</div>';
    }).join('') + '</div>';
}

/** Descarga un archivo de sustento con la acción descargarArchivoEvaluacion del controlador de la pantalla actual. */
function vcDescargarArchivo(id) {
    var parametros = {};
    parametros[PARAM_OPCION_ID] = ax.getParam()[PARAM_OPCION_ID];
    var peticion = new Ajaxp(URL_EXECUTECONTROLLER, 'POST', 'JSON', function (response) {
        if (response.status === 'ok' && response.data) {
            descargarArchivoBase64(response.data.nombre, response.data.base64, 'application/octet-stream');
        }
    }, parametros);
    loaderShow();
    peticion.setAccion('descargarArchivoEvaluacion');
    peticion.addParamTmp('archivoId', id);
    peticion.consumir();
}

/** Icono y color según la extensión del archivo. */
function vcIconoArchivo(nombre) {
    var extension = String(nombre || '').split('.').pop().toLowerCase();
    var iconos = {pdf: ['fa-file-pdf-o', '#d64541'], xls: ['fa-file-excel-o', '#2e9e6a'], xlsx: ['fa-file-excel-o', '#2e9e6a'],
        doc: ['fa-file-word-o', '#1f6feb'], docx: ['fa-file-word-o', '#1f6feb'], ppt: ['fa-file-powerpoint-o', '#e67e22'],
        pptx: ['fa-file-powerpoint-o', '#e67e22'], png: ['fa-file-image-o', '#7c5ce6'], jpg: ['fa-file-image-o', '#7c5ce6'],
        jpeg: ['fa-file-image-o', '#7c5ce6'], zip: ['fa-file-archive-o', '#8a94a6']};
    var icono = iconos[extension] || ['fa-file-o', '#8a94a6'];
    return '<i class="fa ' + icono[0] + '" style="color: ' + icono[1] + ';"></i>';
}

function vcTamano(bytes) {
    bytes = parseInt(bytes, 10) || 0;
    return bytes >= 1048576 ? (Math.round(bytes / 104857.6) / 10) + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB';
}
