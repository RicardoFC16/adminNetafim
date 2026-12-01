/*
 * Visor de la evaluación de funciones. Lo usan la pantalla de evaluación (Ev. Desempeño > Ev. Funciones, editable)
 * y los reportes (solo lectura), para que ambos muestren siempre la misma evaluación: si cambia el diseño aquí,
 * cambia en los dos lugares. Estilos en visor_funcion.css (prefijo ef-).
 *
 * Datos que recibe (EvaluacionFuncionNegocio::obtenerDetalle / consultar):
 *   {evaluacion, funciones, escala, historial, editable, puedeReabrir, calibracion, auditoria}
 *   calibracion: {calibrada, puede, obligatoria}. Con la evaluación finalizada y calibrada (o si el usuario puede
 *     calibrarla) se muestran dos pestañas: "Jefe" (calificación del líder, que nunca cambia) y "Calibración"
 *     (ajuste de Talento Humano por función, con su sustento). El resultado vigente es el calibrado.
 *   escala: niveles con su porcentaje y su rango (rango_minimo/rango_maximo); el promedio se muestra con el nivel
 *     en cuyo rango cae (nivel alcanzado).
 *   auditoria: acciones sobre la evaluacion con sus cambios (solo administracion y lider directo; si no, null).
 *
 * Secciones:
 *   1. Dibujar la evaluación
 *   2. Calificar, calibrar y calcular
 *   3. Ver desde los reportes (modal de solo lectura)
 *   4. Auditoría
 *   5. Nivel alcanzado y apoyo
 */

var EF_ESTADOS = {
    SIN_INICIAR: {texto: 'Sin iniciar', clase: ''},
    PENDIENTE: {texto: 'Pendiente', clase: 'ambar'},
    EN_PROCESO: {texto: 'En proceso', clase: 'azul'},
    FINALIZADA: {texto: 'Finalizada', clase: 'verde'},
    // Resultado del periodo cuando la calibracion es obligatoria (FUNCIONES_CALIBRACION_OBLIGATORIA)
    POR_CALIBRAR: {texto: 'Por calibrar', clase: 'ambar'}
};
var EF_JEFE = 'JEFE';
var EF_CALIBRACION = 'CALIBRACION';

/* 1. Dibujar la evaluación ---------------------------------------------------------------------------- */

/** Dibuja la evaluación completa (colaborador, funciones, comentario, resultado, escala e historial) en el contenedor. */
function efVisorMostrar(contenedor, data) {
    var $contenedor = $(contenedor);
    var e = data.evaluacion;
    var editable = !!data.editable;
    var calibracion = efDatosCalibracion(data);

    $contenedor.html(
        '<div class="ef-registro">' +
        '<div class="ef-principal">' +
        efDatosColaborador(e) +
        (calibracion.visible ? efPestanas(calibracion.activa) : '') +
        '<div class="ef-panel' + (calibracion.activa === EF_JEFE ? ' activo' : '') + '" data-modo="' + EF_JEFE + '">' +
        efPanelJefe(data, editable) + '</div>' +
        (calibracion.visible
            ? '<div class="ef-panel' + (calibracion.activa === EF_CALIBRACION ? ' activo' : '') + '" data-modo="' + EF_CALIBRACION + '">' +
              efPanelCalibracion(data, calibracion.editable) + '</div>' : '') +
        efAuditoria(data.auditoria) +
        '</div>' +
        '<div class="ef-lateral">' +
        efTarjetaResultado(calibracion.visible) +
        '<div class="mx-tarjeta ef-tarjeta-escala"><div class="mx-tarjeta-titulo ef-tarjeta-titulo"><i class="fa fa-sliders"></i> Escala</div>' +
        '<ul class="mx-lista ef-leyenda">' + efLeyenda(data.escala) + '</ul>' +
        '<small class="mx-texto-tenue">Cada función vale el porcentaje de su nivel. El promedio toma el nivel en cuyo rango cae.</small></div>' +
        '<div class="mx-tarjeta" style="margin-bottom: 0;"><div class="mx-tarjeta-titulo ef-tarjeta-titulo"><i class="fa fa-history"></i> Resultados por período</div>' +
        '<ul class="mx-lista ef-historial">' + efHistorial(data.historial, e.id, data.escala) + '</ul></div>' +
        '</div>' +
        '</div>');

    $contenedor.data('efEscala', data.escala);
    efEnlazarEventos($contenedor, editable || calibracion.editable);
    if (typeof mxTooltips === 'function') {
        mxTooltips(contenedor);
    }
    efRecalcular($contenedor);
}

/** Si se muestran las pestañas Jefe / Calibración, si la calibración es editable y la pestaña inicial. */
function efDatosCalibracion(data) {
    var c = data.calibracion || {};
    var visible = data.evaluacion.estado === 'FINALIZADA' && (!!c.calibrada || !!c.puede);
    return {
        visible: visible,
        editable: visible && !!c.puede,
        activa: visible ? EF_CALIBRACION : EF_JEFE
    };
}

function efEnlazarEventos($contenedor, conEdicion) {
    $contenedor.off('.efVisor');
    $contenedor.on('click.efVisor', '.ef-pestanas .mx-pestana', function () {
        efActivarPestana($contenedor, $(this).data('modo'));
    });
    if (!conEdicion) {
        return;
    }
    $contenedor.on('click.efVisor', '.ef-nivel:not([disabled])', function () {
        efElegirNivel($contenedor, $(this));
    });
    $contenedor.on('input.efVisor', '.ef-comentario-general', function () {
        $(this).closest('.ef-campo-comentario').find('.ef-contador').text($(this).val().length + '/1000');
    });
    $contenedor.on('input.efVisor', '.ef-texto-sustento', function () {
        $(this).removeClass('ef-falta');
    });
    $contenedor.find('.ef-comentario-general').trigger('input');
}

function efPestanas(activa) {
    var pestana = function (modo, icono, texto) {
        return '<button type="button" class="mx-pestana' + (modo === activa ? ' activa' : '') + '" data-modo="' + modo + '" role="tab" aria-selected="' + (modo === activa) + '">' +
            '<i class="fa ' + icono + '"></i> ' + texto + ' <span class="mx-chip ef-pestana-valor" data-modo="' + modo + '">-</span></button>';
    };
    return '<div class="mx-pestanas ef-pestanas" role="tablist">' +
        pestana(EF_JEFE, 'fa-user', 'Jefe') + pestana(EF_CALIBRACION, 'fa-balance-scale', 'Calibración') + '</div>';
}

function efActivarPestana($contenedor, modo) {
    $contenedor.find('.ef-pestanas .mx-pestana').each(function () {
        var activa = $(this).data('modo') === modo;
        $(this).toggleClass('activa', activa).attr('aria-selected', String(activa));
    });
    $contenedor.find('.ef-panel').each(function () {
        $(this).toggleClass('activo', $(this).data('modo') === modo);
    });
}

/** Calificación del líder: editable mientras no la finalice. */
function efPanelJefe(data, editable) {
    var e = data.evaluacion;
    var funciones = data.funciones.length === 0
        ? '<div class="mx-vacio"><i class="fa fa-list-alt"></i>El puesto no tiene funciones activas.</div>'
        : $.map(data.funciones, function (f, i) {
            return efTarjetaFuncion(f, i + 1, data.escala, editable);
        }).join('');
    var comentario = editable
        ? '<textarea class="mx-control ef-comentario-general" maxlength="1000" rows="3" placeholder="Fortalezas, aspectos a mejorar y acuerdos con el colaborador..." aria-label="Comentario general">' +
          escaparHtml(e.comentario || '') + '</textarea>' +
          '<div class="mx-ayuda"><span>&nbsp;</span><span class="ef-contador">0/1000</span></div>'
        : efTextoLibre(e.comentario, 'Sin comentario general.');
    return '<div class="ef-seccion">Funciones del puesto' + (data.funciones.length && !editable && e.estado === 'FINALIZADA' ? ' · calificación del líder' : '') + '</div>' +
        (editable ? '<p class="mx-texto-tenue ef-indicacion"><i class="fa fa-info-circle"></i> Elija el nivel que mejor describe el cumplimiento de cada función. ' +
            'Las funciones se toman de Configuración &gt; Funciones por puesto.</p>' : '') +
        '<div class="ef-lista-funciones" data-modo="' + EF_JEFE + '">' + funciones + '</div>' +
        '<div class="mx-campo ef-campo-comentario"><label>Comentario general</label>' + comentario + '</div>';
}

/** Calibración de Talento Humano: un nivel por función (inicia con el del líder) y el sustento de cada ajuste. */
function efPanelCalibracion(data, editable) {
    var e = data.evaluacion;
    var estado = data.calibracion.calibrada
        ? '<div class="mx-aviso ef-aviso-calibracion"><i class="fa fa-balance-scale"></i><div>Calibrada el <b>' + escaparHtml(e.fecha_calibracion || '') + '</b>' +
          (e.usuario_calibracion_nombre || e.usuario_calibracion ? ' por ' + escaparHtml(e.usuario_calibracion_nombre || e.usuario_calibracion) : '') +
          '. El resultado del período usa esta calificación; la del líder se conserva en la pestaña Jefe.</div></div>'
        : '<div class="mx-aviso ambar ef-aviso-calibracion"><i class="fa fa-balance-scale"></i><div>Aún no se calibra. ' +
          (data.calibracion.obligatoria ? 'El resultado del período <b>espera la calibración</b>.' : 'Mientras tanto, el resultado del período usa la calificación del líder.') + '</div></div>';
    var comentario = editable
        ? '<textarea class="mx-control ef-comentario-general ef-comentario-calibracion" maxlength="1000" rows="2" placeholder="Acuerdos de la revisión con el líder (opcional)" aria-label="Comentario de la calibración">' +
          escaparHtml(e.calibracion_comentario || '') + '</textarea>' +
          '<div class="mx-ayuda"><span>&nbsp;</span><span class="ef-contador">0/1000</span></div>'
        : efTextoLibre(e.calibracion_comentario, 'Sin comentario de la calibración.');
    return estado +
        (editable ? '<p class="mx-texto-tenue ef-indicacion"><i class="fa fa-info-circle"></i> Revise cada función con el líder y ajuste el nivel que corresponda. ' +
            'Sustente cada ajuste: la calificación del líder no se modifica.</p>' : '') +
        '<div class="ef-lista-funciones" data-modo="' + EF_CALIBRACION + '">' + $.map(data.funciones, function (f, i) {
            return efTarjetaCalibracion(f, i + 1, data.escala, editable);
        }).join('') + '</div>' +
        '<div class="mx-campo ef-campo-comentario"><label>Comentario de la calibración</label>' + comentario + '</div>';
}

function efTarjetaResultado(conCalibracion) {
    return '<div class="mx-tarjeta"><div class="mx-tarjeta-titulo ef-tarjeta-titulo"><i class="fa fa-line-chart"></i> Resultado</div>' +
        '<div class="ef-resultado"><div class="ef-resultado-valor">0%</div><div class="ef-resultado-nivel"></div><small class="ef-resultado-avance"></small>' +
        '<div class="mx-progreso mx-mt"><span class="ef-barra-avance" style="width: 0;"></span></div></div>' +
        (conCalibracion
            ? '<ul class="mx-lista ef-comparacion">' +
              '<li data-modo="' + EF_JEFE + '"><span><i class="fa fa-user"></i> Líder</span><b class="ef-comparacion-valor">-</b><span class="ef-comparacion-nivel"></span></li>' +
              '<li data-modo="' + EF_CALIBRACION + '"><span><i class="fa fa-balance-scale"></i> Calibrado</span><b class="ef-comparacion-valor">-</b><span class="ef-comparacion-nivel"></span></li></ul>' +
              '<small class="mx-texto-tenue">Promedio del porcentaje de cada función. El resultado vigente es el calibrado por Talento Humano.</small>'
            : '<small class="mx-texto-tenue">Promedio del porcentaje de cada función; las que falten cuentan 0%.</small>') + '</div>';
}

function efDatosColaborador(e) {
    var iniciales = $.map(String(e.nombres || '').split(' ').slice(0, 2), function (parte) {
        return parte.charAt(0);
    }).join('');
    var finalizada = e.estado === 'FINALIZADA'
        ? '<br><small>Finalizada el ' + escaparHtml(e.fecha_finalizacion || '') + (e.usuario_finalizacion ? ' por ' + escaparHtml(e.usuario_finalizacion) : '') + '</small>' : '';
    return '<div class="ef-colaborador"><span class="ef-avatar">' + escaparHtml(iniciales) + '</span>' +
        '<div class="ef-colaborador-datos"><b>' + escaparHtml(e.nombres) + '</b><small>' + escaparHtml(e.documento_numero || '') + ' · ' + escaparHtml(e.puesto || 'Sin puesto') + '</small><br>' +
        '<small>' + escaparHtml(e.area || '') + (e.lider ? ' · Líder: ' + escaparHtml(e.lider) : '') + '</small></div>' +
        '<div class="ef-dato">Período <b>' + escaparHtml(e.periodo) + '</b><br>' + efChipEstado(e.estado) + ' ' + efChipCalibracion(e.estado, e.calibracion_estado) + finalizada + '</div></div>';
}

/**
 * Botones de nivel de una función. porcentajes: porcentaje de cada nivel para esta función (el registrado si el
 * nivel ya estaba elegido; si no, el vigente de la escala), igual que el servidor.
 */
function efBotonesNivel(escala, elegido, editable, porcentajes, etiqueta) {
    return '<div class="ef-niveles" role="group" aria-label="' + escaparHtml(etiqueta) + '">' + $.map(escala, function (n) {
        var activo = String(elegido) === String(n.valor);
        var color = '#' + n.color;
        var porcentaje = porcentajes[n.valor] !== undefined ? porcentajes[n.valor] : parseFloat(n.porcentaje);
        return '<button type="button" class="ef-nivel' + (activo ? ' activo' : '') + '" data-valor="' + parseInt(n.valor, 10) + '"' +
            ' data-porcentaje="' + porcentaje + '" data-color="' + escaparHtml(color) + '"' +
            ' style="' + (activo ? 'background: ' + color + '; border-color: ' + color + ';' : '') + '"' +
            ' data-tip="' + escaparHtml((n.descripcion || n.nombre) + ' (' + efNumeroCorto(porcentaje) + '%)') + '"' +
            (editable ? '' : ' disabled') + ' aria-pressed="' + activo + '">' +
            '<span class="ef-punto" style="background: ' + escaparHtml(color) + ';"></span>' + escaparHtml(n.nombre) + '</button>';
    }).join('') + '</div>';
}

function efTarjetaFuncion(f, numero, escala, editable) {
    // Al guardar, el servidor toma el porcentaje vigente del nivel; ya finalizada, se ve el registrado
    var porcentajes = {};
    if (!editable && f.valor && f.porcentaje !== null) {
        porcentajes[f.valor] = parseFloat(f.porcentaje);
    }
    var comentario = editable
        ? '<textarea class="mx-control ef-texto-comentario" maxlength="500" rows="1" placeholder="Comentario u observación (opcional)" aria-label="Comentario de la función ' + numero + '">' + escaparHtml(f.comentario || '') + '</textarea>'
        : (f.comentario ? efNota(f.comentario, 'fa-comment-o') : '');
    return '<div class="ef-funcion' + (f.valor ? ' calificada' : '') + '" data-id="' + parseInt(f.id, 10) + '" data-valor="' + (f.valor || '') + '"' +
        ' data-porcentaje="' + (f.porcentaje === null ? '' : parseFloat(f.porcentaje)) + '">' +
        efTituloFuncion(f, numero) +
        efBotonesNivel(escala, f.valor, editable, porcentajes, 'Nivel de cumplimiento') +
        (comentario ? '<div class="ef-comentario">' + comentario + '</div>' : '') + '</div>';
}

/** Tarjeta de calibración: referencia del líder, nivel calibrado (inicia con el del líder) y sustento del ajuste. */
function efTarjetaCalibracion(f, numero, escala, editable) {
    var porcentajes = {};
    if (f.valor && f.porcentaje !== null) {
        porcentajes[f.valor] = parseFloat(f.porcentaje);
    }
    if (f.valor_calibrado && f.porcentaje_calibrado !== null) {
        porcentajes[f.valor_calibrado] = parseFloat(f.porcentaje_calibrado);
    }
    var valor = f.valor_calibrado || f.valor || '';
    var porcentaje = valor === '' || porcentajes[valor] === undefined ? '' : porcentajes[valor];
    var ajustada = valor !== '' && String(valor) !== String(f.valor);
    var lider = efNivelPorValor(escala, f.valor);
    var referencia = '<div class="ef-referencia-lider"><i class="fa fa-user"></i> Líder: ' +
        (lider ? '<span class="ef-punto" style="background: #' + escaparHtml(lider.color) + ';"></span><b>' + escaparHtml(lider.nombre) + '</b>' : '<b>-</b>') +
        (f.porcentaje === null ? '' : ' (' + efNumeroCorto(f.porcentaje) + '%)') +
        '<span class="mx-chip violeta ef-chip-ajustada">Ajustada</span></div>' +
        (f.comentario ? efNota(f.comentario, 'fa-comment-o', 'Comentario del líder') : '');
    var sustento = editable
        ? '<textarea class="mx-control ef-texto-sustento" maxlength="500" rows="1" placeholder="Sustento del ajuste (obligatorio si cambia el nivel del líder)" aria-label="Sustento de la calibración de la función ' + numero + '">' +
          escaparHtml(f.comentario_calibracion || '') + '</textarea>'
        : (f.comentario_calibracion ? efNota(f.comentario_calibracion, 'fa-balance-scale', 'Sustento de Talento Humano') : '');
    return '<div class="ef-funcion calificada' + (ajustada ? ' ajustada' : '') + '" data-id="' + parseInt(f.id, 10) + '" data-valor="' + valor + '"' +
        ' data-porcentaje="' + porcentaje + '" data-valor-jefe="' + (f.valor || '') + '">' +
        efTituloFuncion(f, numero) + referencia +
        efBotonesNivel(escala, valor, editable, porcentajes, 'Nivel calibrado') +
        (sustento ? '<div class="ef-comentario">' + sustento + '</div>' : '') + '</div>';
}

function efTituloFuncion(f, numero) {
    return '<div class="ef-funcion-titulo"><span class="ef-numero">' + numero + '</span><b>' + escaparHtml(f.descripcion) + '</b></div>' +
        (f.detalle ? '<div class="ef-funcion-detalle">' + escaparHtml(f.detalle) + '</div>' : '');
}

function efNota(texto, icono, titulo) {
    return '<div class="ef-nota"' + (titulo ? ' data-tip="' + escaparHtml(titulo) + '"' : '') + '><i class="fa ' + icono + '"></i>' +
        '<span class="ef-texto-libre">' + escaparHtml(texto) + '</span></div>';
}

function efTextoLibre(texto, vacio) {
    return '<div class="ef-texto-libre' + (texto ? '' : ' mx-texto-tenue') + '">' + (texto ? escaparHtml(texto) : vacio) + '</div>';
}

function efLeyenda(escala) {
    return $.map(escala, function (n) {
        var rango = efTextoRango(n);
        return '<li data-tip="' + escaparHtml((n.descripcion || '') + (rango ? ' Un promedio de ' + rango + ' alcanza este nivel.' : '')) + '">' +
            '<span class="ef-punto" style="background: #' + escaparHtml(n.color) + ';"></span>' +
            '<span class="ef-leyenda-nombre">' + escaparHtml(n.nombre) + (rango ? '<small>' + escaparHtml(rango) + '</small>' : '') + '</span>' +
            '<span>' + efNumeroCorto(n.porcentaje) + '%</span></li>';
    }).join('');
}

function efHistorial(historial, evaluacionActual, escala) {
    return historial.length === 0
        ? '<li class="mx-texto-tenue">Sin evaluaciones anteriores.</li>'
        : $.map(historial, function (h) {
            return '<li' + (String(h.id) === String(evaluacionActual) ? ' class="actual"' : '') + '><b>' + escaparHtml(h.periodo) + '</b>' +
                efChipEstado(h.estado) + (h.calibracion_estado ? ' <i class="fa fa-balance-scale mx-texto-tenue" data-tip="Calibrada por Talento Humano' +
                    (h.porcentaje_jefe !== null ? ' (líder: ' + efNumeroCorto(h.porcentaje_jefe) + '%)' : '') + '"></i>' : '') +
                '<span>' + (h.porcentaje === null ? '-' : efNumeroCorto(h.porcentaje) + '% ' + efEtiquetaNivel(h.porcentaje, escala, true)) + '</span></li>';
        }).join('');
}

/* 2. Calificar, calibrar y calcular ---------------------------------------------------------------------- */

function efElegirNivel($contenedor, $boton) {
    var $funcion = $boton.closest('.ef-funcion');
    $funcion.find('.ef-nivel').removeClass('activo').attr('aria-pressed', 'false').css({background: '', borderColor: ''});
    $boton.addClass('activo').attr('aria-pressed', 'true').css({background: $boton.data('color'), borderColor: $boton.data('color')});
    $funcion.addClass('calificada').attr('data-valor', $boton.data('valor')).attr('data-porcentaje', $boton.data('porcentaje'));
    if ($funcion.is('[data-valor-jefe]')) {
        $funcion.toggleClass('ajustada', String($boton.data('valor')) !== String($funcion.attr('data-valor-jefe')));
    }
    efRecalcular($contenedor);
}

/** Promedio de una lista (Jefe o Calibración), igual que el servidor: sin calificar cuenta 0. */
function efPromedio($contenedor, modo) {
    var $funciones = $contenedor.find('.ef-lista-funciones[data-modo="' + modo + '"] .ef-funcion');
    var calificadas = 0;
    var suma = 0;
    $funciones.each(function () {
        var porcentaje = $(this).attr('data-porcentaje');
        if (porcentaje !== undefined && porcentaje !== '') {
            calificadas++;
            suma += parseFloat(porcentaje);
        }
    });
    return {
        existe: $funciones.length > 0 || $contenedor.find('.ef-lista-funciones[data-modo="' + modo + '"]').length > 0,
        total: $funciones.length,
        calificadas: calificadas,
        valor: $funciones.length === 0 ? null : Math.round(suma / $funciones.length * 100) / 100
    };
}

/** Recalcula el resultado (el calibrado si hay pestaña de calibración) y la comparación. Devuelve el texto del resultado. */
function efRecalcular($contenedor) {
    var escala = $contenedor.data('efEscala') || [];
    var jefe = efPromedio($contenedor, EF_JEFE);
    var calibrado = efPromedio($contenedor, EF_CALIBRACION);
    var vigente = calibrado.existe ? calibrado : jefe;
    var resultado = vigente.valor === null ? '-' : efNumeroCorto(vigente.valor) + '%';

    $contenedor.find('.ef-resultado-valor').text(resultado);
    $contenedor.find('.ef-resultado-nivel').html(vigente.valor === null ? '' : efEtiquetaNivel(vigente.valor, escala));
    $contenedor.find('.ef-resultado-avance').text(vigente.calificadas + ' de ' + vigente.total + (calibrado.existe ? ' funciones calibradas' : ' funciones calificadas'));
    $contenedor.find('.ef-barra-avance').css('width', (vigente.total === 0 ? 0 : Math.round(vigente.calificadas * 100 / vigente.total)) + '%');

    $.each([[EF_JEFE, jefe], [EF_CALIBRACION, calibrado]], function (i, par) {
        var texto = par[1].valor === null ? '-' : efNumeroCorto(par[1].valor) + '%';
        $contenedor.find('.ef-pestana-valor[data-modo="' + par[0] + '"]').text(texto);
        var $fila = $contenedor.find('.ef-comparacion li[data-modo="' + par[0] + '"]');
        $fila.find('.ef-comparacion-valor').text(texto);
        $fila.find('.ef-comparacion-nivel').html(par[1].valor === null ? '' : efEtiquetaNivel(par[1].valor, escala, true));
    });
    return resultado + (vigente.valor === null ? '' : ' · ' + ((efNivelDe(vigente.valor, escala) || {}).nombre || ''));
}

/** Calificaciones y comentarios del líder (visor editable), en el formato que espera guardarEvaluacion. */
function efLeerCalificaciones(contenedor) {
    return $(contenedor).find('.ef-lista-funciones[data-modo="' + EF_JEFE + '"] .ef-funcion').map(function () {
        return {id: $(this).data('id'), valor: $(this).attr('data-valor') || '', comentario: $(this).find('.ef-texto-comentario').val() || ''};
    }).get();
}

function efLeerComentario(contenedor) {
    return $(contenedor).find('.ef-panel[data-modo="' + EF_JEFE + '"] .ef-comentario-general').val() || '';
}

/** Calibración de cada función, en el formato que espera calibrarEvaluacion. */
function efLeerCalibraciones(contenedor) {
    return $(contenedor).find('.ef-lista-funciones[data-modo="' + EF_CALIBRACION + '"] .ef-funcion').map(function () {
        return {id: $(this).data('id'), valor: $(this).attr('data-valor') || '', comentario: $(this).find('.ef-texto-sustento').val() || ''};
    }).get();
}

function efLeerComentarioCalibracion(contenedor) {
    return $(contenedor).find('.ef-comentario-calibracion').val() || '';
}

/** Antes de enviar: funciones ajustadas sin sustento (las marca y lleva a la primera). Devuelve cuántas faltan. */
function efValidarSustentos(contenedor) {
    var $contenedor = $(contenedor);
    var $faltantes = $contenedor.find('.ef-lista-funciones[data-modo="' + EF_CALIBRACION + '"] .ef-funcion.ajustada').filter(function () {
        return $.trim($(this).find('.ef-texto-sustento').val() || '') === '';
    });
    $contenedor.find('.ef-texto-sustento').removeClass('ef-falta');
    $faltantes.find('.ef-texto-sustento').addClass('ef-falta');
    if ($faltantes.length) {
        efActivarPestana($contenedor, EF_CALIBRACION);
        $faltantes.first().find('.ef-texto-sustento').trigger('focus');
    }
    return $faltantes.length;
}

/** Funciones cuyo nivel calibrado difiere del líder. */
function efContarAjustadas(contenedor) {
    return $(contenedor).find('.ef-lista-funciones[data-modo="' + EF_CALIBRACION + '"] .ef-funcion.ajustada').length;
}

/* 3. Ver desde los reportes (modal de solo lectura) --------------------------------------------------------- */

/**
 * Abre la evaluación de funciones en solo lectura. Usa la opción de menú de la pantalla actual (acción
 * obtenerEvaluacionFuncion de su controlador) con una instancia propia de Ajaxp, para no alterar las respuestas del reporte.
 */
function efVerEvaluacion(evaluacionId) {
    if (!evaluacionId) {
        mostrarAdvertencia('El colaborador aún no tiene evaluación de funciones en este período.');
        return;
    }
    loaderShow();
    var consulta = new Ajaxp(URL_EXECUTECONTROLLER, 'POST', 'JSON', 'efRespuestaVisor', $.extend({}, ax.getParam()));
    consulta.setAccion('obtenerEvaluacionFuncion');
    consulta.addParamTmp('evaluacionId', evaluacionId);
    consulta.consumir();
}

function efRespuestaVisor(response) {
    loaderClose();
    if (response.status !== 'ok' || !response.data) {
        return;
    }
    if ($('#efModalVisor').length === 0) {
        $('body').append(
            '<div id="efModalVisor" class="modal fade mx-modal" role="dialog" aria-labelledby="efModalVisorTitulo">' +
            '<div class="modal-dialog" style="width: 1120px; max-width: 96%;"><div class="modal-content">' +
            '<div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>' +
            '<h4 class="modal-title" id="efModalVisorTitulo"><i class="fa fa-check-square-o"></i> Evaluación de funciones</h4></div>' +
            '<div class="modal-body"><div id="efVisorContenido"></div></div>' +
            '<div class="modal-footer"><button type="button" class="mx-btn neutro" data-dismiss="modal">Cerrar</button></div>' +
            '</div></div></div>');
    }
    var calibracion = $.extend({}, response.data.calibracion || {}, {puede: false});
    efVisorMostrar('#efVisorContenido', $.extend({}, response.data, {editable: false, calibracion: calibracion}));
    $('#efModalVisor').modal('show');
}

/* 4. Auditoría -------------------------------------------------------------------------------------------------- */
var EF_ICONOS_AUDITORIA = {INICIADA: 'fa-play', CONSULTADA: 'fa-eye', GUARDADA: 'fa-floppy-o', FINALIZADA: 'fa-check',
    REABIERTA: 'fa-unlock', FUNCIONES_ACTUALIZADAS: 'fa-refresh', ELIMINADA: 'fa-trash-o', CALIBRADA: 'fa-balance-scale', CALIBRACION_QUITADA: 'fa-undo'};

/** Bitácora de la evaluación: quién, cuándo, desde dónde y qué cambió (antes y después). */
function efAuditoria(auditoria) {
    if (!auditoria) {
        return '';
    }
    var eventos = auditoria.length === 0 ? '<p class="mx-texto-tenue">Sin acciones registradas.</p>' : $.map(auditoria, function (a) {
        var cambios = !a.cambios.length ? '' : '<ul class="ef-auditoria-cambios">' + $.map(a.cambios, function (c) {
            return '<li><b>' + escaparHtml(c.funcion ? c.funcion + ' · ' + c.campo_nombre : c.campo_nombre) + '</b>' +
                '<span class="ef-antes">' + escaparHtml(c.valor_anterior || '(vacío)') + '</span><i class="fa fa-long-arrow-right"></i>' +
                '<span class="ef-despues">' + escaparHtml(c.valor_nuevo || '(vacío)') + '</span></li>';
        }).join('') + '</ul>';
        var estado = a.estado_anterior && a.estado_nuevo && a.estado_anterior !== a.estado_nuevo
            ? '<span class="ef-auditoria-estado">' + efChipEstado(a.estado_anterior) + '<i class="fa fa-long-arrow-right"></i>' + efChipEstado(a.estado_nuevo) + '</span>' : '';
        var porcentaje = a.porcentaje_nuevo !== null && a.porcentaje_anterior !== a.porcentaje_nuevo
            ? '<span class="ef-auditoria-porcentaje">' + (a.porcentaje_anterior === null ? '-' : efNumeroCorto(a.porcentaje_anterior) + '%') +
              ' <i class="fa fa-long-arrow-right"></i> <b>' + efNumeroCorto(a.porcentaje_nuevo) + '%</b></span>' : '';
        var usuario = a.usuario_nombre ? a.usuario_nombre + (a.usuario ? ' (' + a.usuario + ')' : '') : (a.usuario || 'Usuario no registrado');
        return '<li class="ef-auditoria-' + escaparHtml(a.accion) + '"><span class="ef-auditoria-icono"><i class="fa ' + (EF_ICONOS_AUDITORIA[a.accion] || 'fa-circle') + '"></i></span>' +
            '<div class="ef-auditoria-cuerpo"><div class="ef-auditoria-titulo"><b>' + escaparHtml(a.accion_nombre) + '</b><small>' + escaparHtml(a.fecha) + '</small></div>' +
            '<small class="mx-texto-tenue">' + escaparHtml(usuario) + (a.rol_nombre ? ' · ' + escaparHtml(a.rol_nombre) : '') +
            (a.origen_nombre ? ' · ' + escaparHtml(a.origen_nombre) : '') + (a.ip ? ' · IP ' + escaparHtml(a.ip) : '') + '</small>' +
            (a.detalle ? '<div class="ef-auditoria-detalle">' + escaparHtml(a.detalle) + '</div>' : '') +
            (estado || porcentaje ? '<div class="ef-auditoria-resultado">' + estado + porcentaje + '</div>' : '') + cambios + '</div></li>';
    }).join('');
    return '<details class="ef-auditoria"><summary><i class="fa fa-shield"></i> Auditoría de la evaluación <span class="mx-chip">' + auditoria.length +
        (auditoria.length === 1 ? ' acción' : ' acciones') + '</span></summary>' +
        (auditoria.length === 0 ? eventos : '<ul class="ef-auditoria-lista">' + eventos + '</ul>') + '</details>';
}

/* 5. Nivel alcanzado y apoyo ------------------------------------------------------------------------------------- */

/** Nivel de la escala alcanzado por un porcentaje: el de mayor rango mínimo que no lo supera (mismo criterio que el servidor). */
function efNivelDe(porcentaje, escala) {
    if (porcentaje === null || porcentaje === undefined || porcentaje === '' || isNaN(parseFloat(porcentaje))) {
        return null;
    }
    var valor = Math.round(parseFloat(porcentaje) * 100) / 100;
    var alcanzado = null;
    $.each(escala || [], function (i, n) {
        if (n.rango_minimo !== null && n.rango_minimo !== undefined && parseFloat(n.rango_minimo) <= valor &&
            (alcanzado === null || parseFloat(n.rango_minimo) > parseFloat(alcanzado.rango_minimo))) {
            alcanzado = n;
        }
    });
    return alcanzado;
}

/** Etiqueta del nivel alcanzado (nombre y color del nivel). chica: versión compacta para listas. */
function efEtiquetaNivel(porcentaje, escala, chica) {
    var n = efNivelDe(porcentaje, escala);
    if (!n) {
        return '';
    }
    var color = '#' + n.color;
    return '<span class="ef-etiqueta-nivel' + (chica ? ' chica' : '') + '" style="color: ' + escaparHtml(color) + '; background: ' + escaparHtml(color) + '1a; border-color: ' + escaparHtml(color) + '66;"' +
        ' data-tip="' + escaparHtml('Nivel alcanzado: el promedio (' + efNumeroCorto(porcentaje) + '%) está en el rango ' + efTextoRango(n) + ' de la escala.') + '">' +
        escaparHtml(n.nombre) + '</span>';
}

function efTextoRango(n) {
    return n.rango_minimo === null || n.rango_minimo === undefined ? ''
        : efNumeroCorto(n.rango_minimo) + '–' + efNumeroCorto(n.rango_maximo) + '%';
}

function efNivelPorValor(escala, valor) {
    return $.grep(escala || [], function (n) {
        return String(n.valor) === String(valor);
    })[0] || null;
}

function efChipEstado(estado) {
    var e = EF_ESTADOS[estado] || {texto: estado, clase: ''};
    return '<span class="mx-chip ' + e.clase + '">' + escaparHtml(e.texto) + '</span>';
}

/** Chip de la calibración de Talento Humano (solo en evaluaciones finalizadas). */
function efChipCalibracion(estado, calibracionEstado) {
    if (calibracionEstado === 'CALIBRADA') {
        return '<span class="mx-chip violeta" data-tip="Talento Humano calibró esta evaluación; el resultado vigente es el calibrado"><i class="fa fa-balance-scale"></i> Calibrada</span>';
    }
    return estado === 'FINALIZADA'
        ? '<span class="mx-chip ef-chip-por-calibrar" data-tip="Talento Humano aún no calibra esta evaluación">Por calibrar</span>' : '';
}

function efNumeroCorto(valor) {
    return String(Math.round(parseFloat(valor) * 100) / 100);
}
