/*
 * Mi feedback (Feedback > Mi feedback): el colaborador revisa su feedback y confirma la lectura.
 *
 * Secciones:
 *   1. Estado y arranque
 *   2. Respuestas del servidor
 *   3. Lista por período
 *   4. Detalle y confirmación de lectura
 */

/* 1. Estado y arranque ------------------------------------------------------------- */
var misFeedback = [];
var feedbackAbierto = null;

$(document).ready(function () {
    ax.setSuccess("successMiFeedback");
    mxTooltips('.mx-page');
    $('#listaFeedback').on('click', '.mf-tarjeta', function () {
        abrirFeedback($(this).data('id'));
    });
    listar();
});

/* 2. Respuestas del servidor ---------------------------------------------------------- */
function successMiFeedback(response) {
    loaderClose();
    if (response.status !== 'ok') {
        mxBotonCargando('#btnConfirmar', false);
        return;
    }
    switch (response[PARAM_ACCION_NAME]) {
        case 'listarMisFeedback':
            misFeedback = response.data || [];
            dibujarLista();
            break;
        case 'verMiFeedback':
            mostrarDetalle(response.data);
            listar();
            break;
        case 'confirmarLectura':
            mxToast('Gracias, confirmaste la lectura de tu feedback.' +
                (response.data.avisoLider ? ' Le avisamos por correo a tu líder, ' + response.data.avisoLider + '.' : ''));
            mostrarDetalle(response.data);
            listar();
            break;
    }
}

function listar() {
    ax.setAccion("listarMisFeedback");
    ax.consumir();
}

/* 3. Lista por período ------------------------------------------------------------------ */
function dibujarLista() {
    if (misFeedback.length === 0) {
        $('#listaFeedback').html('<div class="mx-vacio" style="grid-column: 1 / -1;"><i class="fa fa-comments-o"></i>Aún no tienes feedback compartidos.</div>');
        return;
    }
    $('#listaFeedback').html($.map(misFeedback, function (f) {
        return '<button type="button" class="mf-tarjeta' + (String(f.id) === String(feedbackAbierto) ? ' seleccionado' : '') + '" data-id="' + parseInt(f.id, 10) + '">' +
            '<div class="mx-flex"><span class="mf-periodo">' + escaparHtml(f.periodo) + '</span><span style="margin-left: auto;">' + fbChipEstado(f.estado) + '</span></div>' +
            '<div class="mx-texto-tenue" style="margin-top: 6px;">Reunión: ' + escaparHtml(f.fecha_reunion || '-') + '<br>Líder: ' + escaparHtml(f.lider || '-') + '</div>' +
            (f.estado === 'ENVIADO' ? '<span class="mf-nuevo"><i class="fa fa-circle"></i> Nuevo: ábrelo para revisarlo</span>' : '') +
            '</button>';
    }).join(''));
}

function abrirFeedback(id) {
    loaderShow();
    ax.setAccion("verMiFeedback");
    ax.addParamTmp("feedbackId", id);
    ax.consumir();
}

/* 4. Detalle y confirmación de lectura ---------------------------------------------------- */
function mostrarDetalle(data) {
    var f = data.feedback;
    feedbackAbierto = f.id;
    // Mismo detalle que la vista previa del Proceso de feedback (feedback_comun.js)
    var html = fbDetalleColaborador(data);

    if (f.estado === 'CONFIRMADO') {
        html += '<div class="mx-aviso"><i class="fa fa-check-circle"></i><div><b>Lectura confirmada el ' + escaparHtml(f.fecha_confirmacion) + '</b>' +
            (f.comentario_colaborador ? escaparHtml(f.comentario_colaborador) : 'Sin comentarios.') + '</div></div>';
    } else {
        html += '<div class="fb-seccion">Confirmar lectura</div>' +
            '<div class="mx-campo"><label for="txtComentario">Comentario para tu líder (opcional)</label>' +
            '<textarea class="mx-control" id="txtComentario" maxlength="1000" rows="3"></textarea>' +
            '<div class="mx-ayuda"><span>&nbsp;</span><span id="cntComentario">0/1000</span></div></div>' +
            '<div class="mx-flex" style="justify-content: flex-end;"><button type="button" class="mx-btn primario" id="btnConfirmar" onclick="confirmarLectura()">' +
            '<i class="fa fa-check"></i> Confirmar lectura</button></div>';
    }
    $('#detalleFeedback').html(html).show();
    mxContador('#txtComentario', '#cntComentario', 1000);
    document.getElementById('detalleFeedback').scrollIntoView({behavior: 'smooth', block: 'start'});
}

function confirmarLectura() {
    mxConfirmar({titulo: '¿Confirmar la lectura?', texto: 'Tu líder verá que revisaste el feedback.', boton: 'Sí, confirmar'}).then(function (confirmado) {
        if (confirmado) {
            mxBotonCargando('#btnConfirmar', true);
            ax.setAccion("confirmarLectura");
            ax.addParamTmp("feedbackId", feedbackAbierto);
            ax.addParamTmp("comentario", $('#txtComentario').val());
            ax.consumir();
        }
    });
}
