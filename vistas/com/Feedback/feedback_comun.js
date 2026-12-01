/*
 * Piezas compartidas de las pantallas de Feedback: estados, pasos del flujo, estrellas, preguntas, resultado del
 * 9Box y el detalle tal como lo ve el colaborador (Mi feedback y la vista previa del Proceso de feedback).
 */

var FB_LARGO_TEXTO = 1000;

var FB_ESTADOS = {
    SIN_REGISTRAR: {texto: 'Sin registrar', clase: ''},
    BORRADOR: {texto: 'Borrador', clase: 'ambar'},
    ENVIADO: {texto: 'Enviado', clase: 'azul'},
    VISTO: {texto: 'Visto', clase: 'violeta'},
    CONFIRMADO: {texto: 'Lectura confirmada', clase: 'verde'}
};

var FB_PASOS = [
    {estado: 'BORRADOR', texto: 'Borrador', fecha: 'fecha_creacion'},
    {estado: 'ENVIADO', texto: 'Enviado al colaborador', fecha: 'fecha_envio'},
    {estado: 'VISTO', texto: 'Visto por el colaborador', fecha: 'fecha_visto'},
    {estado: 'CONFIRMADO', texto: 'Lectura confirmada', fecha: 'fecha_confirmacion'}
];

function fbChipEstado(estado) {
    var e = FB_ESTADOS[estado] || {texto: estado, clase: ''};
    return '<span class="mx-chip ' + e.clase + '">' + escaparHtml(e.texto) + '</span>';
}

/**
 * Línea de pasos Borrador → Enviado → Visto → Confirmado, con la fecha de cada paso cumplido.
 * cantidad: pasos a mostrar (por defecto todos); el Proceso de feedback muestra 3 y la confirmación aparte.
 */
function fbPasos(feedback, cantidad) {
    var alcanzado = $.map(FB_PASOS, function (p) {
        return p.estado;
    }).indexOf(feedback.estado);
    return '<div class="fb-pasos">' + $.map(FB_PASOS.slice(0, cantidad || FB_PASOS.length), function (p, i) {
        var hecho = i <= alcanzado;
        var fecha = feedback[p.fecha];
        return (i > 0 ? '<span class="fb-paso-linea"></span>' : '') +
            '<span class="fb-paso' + (hecho ? ' hecho' : '') + '"' + (hecho && fecha ? ' data-tip="' + escaparHtml(fecha) + '"' : '') + '>' +
            '<span class="fb-punto"></span>' + escaparHtml(p.texto) + '</span>';
    }).join('') + '</div>';
}

function fbIniciales(nombre) {
    return $.map(String(nombre || '').split(' ').slice(0, 2), function (parte) {
        return parte.charAt(0);
    }).join('');
}

/** Estrellas de 1 a 5. Si es editable, cada estrella es un botón y el valor queda en data-valor del contenedor. */
function fbEstrellas(valor, editable, minima, maxima) {
    var html = '<div class="fb-estrellas' + (editable ? '' : ' solo-lectura') + '" data-valor="' + (valor || '') + '"' +
        (editable ? ' role="radiogroup" aria-label="Calificación de 1 a 5"' : ' aria-label="Calificación ' + (valor || 'sin responder') + ' de 5"') + '>';
    for (var i = 1; i <= 5; i++) {
        html += editable
            ? '<button type="button" class="fb-estrella' + (valor >= i ? ' activa' : '') + '" data-valor="' + i + '" role="radio" aria-checked="' + (String(valor) === String(i)) + '" aria-label="' + i + ' de 5"><i class="fa fa-star"></i></button>'
            : '<span class="fb-estrella' + (valor >= i ? ' activa' : '') + '"><i class="fa fa-star"></i></span>';
    }
    html += '</div>';
    if (minima || maxima) {
        html += '<div class="fb-estrellas-etiquetas"><span>' + escaparHtml(minima || '') + '</span><span>' + escaparHtml(maxima || '') + '</span></div>';
    }
    return html;
}

/** Activa la selección de estrellas dentro del contenedor (una sola vez por contenedor). */
function fbIniciarEstrellas(contenedor) {
    $(contenedor).off('click.fbEstrellas').on('click.fbEstrellas', '.fb-estrellas:not(.solo-lectura) .fb-estrella', function () {
        var $grupo = $(this).closest('.fb-estrellas');
        var valor = parseInt($(this).data('valor'), 10);
        $grupo.attr('data-valor', valor).find('.fb-estrella').each(function () {
            var activa = parseInt($(this).data('valor'), 10) <= valor;
            $(this).toggleClass('activa', activa).attr('aria-checked', String(parseInt($(this).data('valor'), 10) === valor));
        });
    });
}

/**
 * Una pregunta con su respuesta.
 * p: {id, numero, texto, tipo, obligatoria, ayuda, etiqueta_minima, etiqueta_maxima, respuesta_texto, respuesta_valor}
 */
function fbPregunta(p, editable) {
    var enunciado = '<div class="fb-enunciado">' + escaparHtml(p.texto) + (p.obligatoria == 1 && editable ? ' <span class="mx-requerido">*</span>' : '') +
        (p.ayuda && !editable ? '<small>' + escaparHtml(p.ayuda) + '</small>' : '') + '</div>';
    var respuesta;
    if (p.tipo === 'OPCIONES') {
        respuesta = fbOpciones(p, editable);
    } else if (p.tipo === 'ESCALA') {
        respuesta = fbEstrellas(p.respuesta_valor, editable, p.etiqueta_minima, p.etiqueta_maxima);
    } else if (editable) {
        var texto = p.respuesta_texto || '';
        respuesta = '<textarea class="mx-control fb-texto-respuesta" maxlength="' + FB_LARGO_TEXTO + '" rows="3" placeholder="' + escaparHtml(p.ayuda || '') + '" aria-label="Respuesta ' + p.numero + '">' +
            escaparHtml(texto) + '</textarea><div class="fb-contador">' + texto.length + '/' + FB_LARGO_TEXTO + '</div>';
    } else {
        respuesta = '<div class="fb-respuesta-texto">' + (isEmpty(p.respuesta_texto) ? '<span class="mx-texto-tenue">Sin respuesta.</span>' : escaparHtml(p.respuesta_texto)) + '</div>';
    }
    return '<div class="fb-pregunta" data-id="' + parseInt(p.id, 10) + '" data-tipo="' + escaparHtml(p.tipo) + '">' +
        '<span class="fb-numero">' + p.numero + '</span>' + enunciado + '<div class="fb-respuesta">' + respuesta + '</div></div>';
}

/**
 * Pregunta de opción múltiple: casillas con las opciones (una por línea en p.opciones) y, si p.permite_otra, "Otras"
 * con texto libre. La respuesta guardada tiene una opción por línea y "Otras: ..." para el texto libre.
 */
function fbOpciones(p, editable) {
    var opciones = $.grep(String(p.opciones || '').split(/\r?\n/), function (o) {
        return $.trim(o) !== '';
    });
    var marcadas = $.map(String(p.respuesta_texto || '').split(/\r?\n/), function (l) {
        return $.trim(l);
    });
    var otra = $.grep(marcadas, function (l) {
        return /^otras\s*:/i.test(l);
    })[0];
    var otraTexto = otra ? $.trim(otra.replace(/^otras\s*:/i, '')) : '';
    if (!editable) {
        var elegidas = $.grep(marcadas, function (l) {
            return l !== '';
        });
        return elegidas.length === 0 ? '<div class="fb-respuesta-texto"><span class="mx-texto-tenue">Sin respuesta.</span></div>'
            : '<ul class="fb-opciones-elegidas">' + $.map(elegidas, function (l) {
                return '<li><i class="fa fa-check-square-o"></i> ' + escaparHtml(l) + '</li>';
            }).join('') + '</ul>';
    }
    return '<div class="fb-opciones">' + $.map(opciones, function (o) {
        var activa = marcadas.indexOf($.trim(o)) !== -1;
        return '<label class="mx-casilla fb-opcion"><input type="checkbox" class="fb-opcion-valor" value="' + escaparHtml($.trim(o)) + '"' + (activa ? ' checked' : '') + '> ' + escaparHtml(o) + '</label>';
    }).join('') + (p.permite_otra == 1
        ? '<div class="fb-opcion-otra"><label class="mx-casilla fb-opcion"><input type="checkbox" class="fb-opcion-otra-marca"' + (otra ? ' checked' : '') + '> Otras</label>' +
          '<input type="text" class="mx-control fb-opcion-otra-texto" maxlength="300" placeholder="Otras" aria-label="Otras" value="' + escaparHtml(otraTexto) + '"' + (otra ? '' : ' disabled') + '></div>'
        : '') + '</div>';
}

/** Habilita el texto de "Otras" al marcarlo (una sola vez por contenedor). */
function fbIniciarOpciones(contenedor) {
    $(contenedor).off('change.fbOpciones').on('change.fbOpciones', '.fb-opcion-otra-marca', function () {
        var $texto = $(this).closest('.fb-opcion-otra').find('.fb-opcion-otra-texto').prop('disabled', !this.checked);
        if (this.checked) {
            $texto.focus();
        }
    });
}

/** Contador de caracteres de las respuestas abiertas dentro del contenedor (una sola vez por contenedor). */
function fbIniciarContadores(contenedor) {
    $(contenedor).off('input.fbContador').on('input.fbContador', '.fb-texto-respuesta', function () {
        $(this).next('.fb-contador').text($(this).val().length + '/' + FB_LARGO_TEXTO);
    });
}

/** Chip del cuadrante 9Box del colaborador en el período (resultado: {codigo, titulo, color}). */
function fbChipResultado(resultado) {
    if (!resultado) {
        return '<span class="mx-chip" data-tip="El resultado aparece cuando las evaluaciones del período están completas">Pendiente</span>';
    }
    if (resultado.no_aplica) {
        return '<span class="mx-chip" data-tip="No se le evalúan competencias en el período (regla del período): su resultado es solo de desempeño y no se ubica en la matriz 9Box">No aplica</span>';
    }
    return '<span class="mx-chip fb-chip-resultado" style="background: #' + escaparHtml(resultado.color) + ';" data-tip="' +
        escaparHtml(resultado.codigo) + '">' + escaparHtml(resultado.titulo) + '</span>';
}

/**
 * Detalle del feedback tal como lo ve el colaborador: pasos, reunión y respuestas a las preguntas (los acuerdos son
 * una pregunta más). Los compromisos y acciones escritos aparte solo existen en feedback antiguos.
 * data: {feedback, respuestas}
 */
function fbDetalleColaborador(data) {
    var f = data.feedback;
    var bloque = function (titulo, texto) {
        return isEmpty(texto) ? '' : '<div class="mf-bloque"><b>' + titulo + '</b><p>' + escaparHtml(texto) + '</p></div>';
    };
    // Acciones de desarrollo: una por línea
    var acciones = $.grep(String(f.acciones_desarrollo || '').split(/\r?\n/), function (linea) {
        return $.trim(linea) !== '';
    });
    var bloqueAcciones = acciones.length === 0 ? '' : '<div class="mf-bloque"><b>Acciones de desarrollo acordadas</b><ul class="fb-lista-acciones">' +
        $.map(acciones, function (linea) {
            return '<li>' + escaparHtml(linea) + '</li>';
        }).join('') + '</ul></div>';
    return '<div class="mx-tarjeta-titulo"><i class="fa fa-comment-o"></i> Feedback ' + escaparHtml(f.periodo) +
        '<span class="mx-derecha">' + fbChipEstado(f.estado) + '</span></div>' +
        '<div class="mx-mt">' + fbPasos(f) + '</div>' +
        '<p class="mx-texto-tenue mx-mt">Reunión del ' + escaparHtml(f.fecha_reunion || '-') + ' con ' + escaparHtml(f.lider || 'tu líder') +
        ' · seguimiento el ' + escaparHtml(f.fecha_seguimiento || '-') + '</p>' +
        (f.compromisos || acciones.length ? '<div class="fb-seccion">Resumen de la reunión</div>' + bloque('Compromisos asumidos', f.compromisos) + bloqueAcciones : '') +
        (data.respuestas.length ? '<div class="fb-seccion">Preguntas del período</div>' : '') +
        $.map(data.respuestas, function (r, i) {
            return fbPregunta($.extend({}, r, {numero: i + 1, texto: r.texto_pregunta}), false);
        }).join('');
}

/** Lee las respuestas de las preguntas editables dentro del contenedor. */
function fbLeerRespuestas(contenedor) {
    return $(contenedor).find('.fb-pregunta').map(function () {
        var $p = $(this);
        if ($p.data('tipo') === 'OPCIONES') {
            var lineas = $p.find('.fb-opcion-valor:checked').map(function () {
                return this.value;
            }).get();
            var otra = $.trim($p.find('.fb-opcion-otra-texto').val() || '');
            if ($p.find('.fb-opcion-otra-marca').is(':checked') && otra !== '') {
                lineas.push('Otras: ' + otra);
            }
            return {id: $p.data('id'), texto: lineas.join('\n')};
        }
        return $p.data('tipo') === 'ESCALA'
            ? {id: $p.data('id'), valor: $p.find('.fb-estrellas').attr('data-valor') || ''}
            : {id: $p.data('id'), texto: $p.find('.fb-texto-respuesta').val()};
    }).get();
}

function fbNombrePeriodo(p) {
    return p.anio + (parseInt(p.numero, 10) > 1 ? '-' + p.numero : '');
}
