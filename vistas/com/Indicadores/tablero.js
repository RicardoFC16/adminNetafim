/*
 * Indicadores y Tablero de Seguimiento (Indicadores > Tablero de seguimiento).
 * El servidor calcula todo el tablero con los filtros (IndicadoresNegocio); aquí solo se dibuja. Los gráficos son SVG
 * propios (sin librerías): donas, barras y barras con línea.
 *
 * Filtros de la estructura en cascada (empresa > gerencia > área > puesto): el servidor arma las opciones de cada combo
 * con los anteriores y quita los que ya no corresponden.
 *
 * Secciones:
 *   1. Estado y arranque
 *   2. Respuestas del servidor
 *   3. Filtros e indicadores principales
 *   4. Matriz, niveles y estados de la evaluación
 *   4b. Campana de Gauss y comparativo por empresa
 *   5. Feedback, PDI e integración de datos
 *   6. Áreas, alertas y detalle
 *   7. Descargas
 *   8. Gráficos SVG y apoyo
 */

/* 1. Estado y arranque ------------------------------------------------------------------- */
var tablero = null;
var TB_COLORES = {
    azul: ['#eaf2fe', '#1d6ae5'], verde: ['#e7f6ec', '#16a34a'], violeta: ['#f1eafe', '#7c3aed'], rojo: ['#fdecec', '#dc2626']
};
var TB_DESCARGAS = {
    EJECUTIVO: ['#btnEjecutivo', 'exportarPdf'], MATRIZ: ['#btnMatriz', 'exportarPdf'],
    CONSOLIDADO: ['#btnConsolidado', 'exportarConsolidado'], PDI: ['#btnPdi', 'exportarPdi']
};

$(document).ready(function () {
    ax.setSuccess("successTablero");
    mxTooltips('.tb-page');
    mxTooltips('#modalDetalle');
    $.each(['#cboPeriodo', '#cboEmpresa', '#cboGerencia', '#cboArea', '#cboPuesto', '#cboEstado', '#cboNivel', '#cboEstrategica'], function (i, combo) {
        mxSelect(combo);
    });
    $('#cboPeriodo').on('change', function () {
        // Las áreas, los puestos y las evaluaciones dependen del período
        mxSelectValor('#cboArea', '');
        mxSelectValor('#cboPuesto', '');
        if (String($('#cboEstado').val() || '').indexOf(':') >= 0) {
            mxSelectValor('#cboEstado', '');
        }
        cargarTablero();
    });
    $('#cboEmpresa, #cboGerencia, #cboArea, #cboPuesto, #cboEstado, #cboNivel, #cboEstrategica').on('change', function () {
        cargarTablero();
    });
    $('.tb-enlace[data-enlace]').on('click', function () {
        var enlace = tablero && tablero.enlaces ? tablero.enlaces[$(this).data('enlace')] : null;
        if (enlace) {
            cargarContenido(enlace.id, enlace.url);
        }
    });
    cargarTablero();
});

function cargarTablero() {
    loaderShow();
    ax.setAccion("obtenerTablero");
    agregarFiltros();
    ax.consumir();
}

function agregarFiltros() {
    ax.addParamTmp("periodoId", $('#cboPeriodo').val() || (tablero ? tablero.periodoId : null));
    ax.addParamTmp("empresa", $('#cboEmpresa').val() || null);
    ax.addParamTmp("gerencia", $('#cboGerencia').val() || null);
    ax.addParamTmp("area", $('#cboArea').val() || null);
    ax.addParamTmp("puesto", $('#cboPuesto').val() || null);
    ax.addParamTmp("estado", $('#cboEstado').val() || null);
    ax.addParamTmp("nivel", $('#cboNivel').val() || null);
    ax.addParamTmp("estrategica", $('#cboEstrategica').val() || null);
}

/* 2. Respuestas del servidor ---------------------------------------------------------------- */
function successTablero(response) {
    loaderClose();
    $.each(TB_DESCARGAS, function (tipo, d) {
        mxBotonCargando(d[0], false);
    });
    if (response.status !== 'ok') {
        return;
    }
    var data = response.data;
    switch (response[PARAM_ACCION_NAME]) {
        case 'obtenerTablero':
            dibujarTablero(data);
            break;
        case 'exportarPdf':
        case 'exportarConsolidado':
        case 'exportarPdi':
            descargarArchivoBase64(data.nombre, data.base64, /\.pdf$/i.test(data.nombre) ? 'application/pdf' : undefined);
            break;
    }
}

function dibujarTablero(data) {
    tablero = data;
    if (!data.periodoId) {
        $('#kpis').html('');
        $('#avisoFiltros').html('<div class="mx-aviso"><i class="fa fa-info-circle"></i><div>No hay períodos abiertos ni cerrados para mostrar.</div></div>');
        return;
    }
    dibujarFiltros(data);
    $('#lblGenerado').text('Actualizado el ' + data.generado);
    $('#avisoFiltros').html(data.total === 0
        ? '<div class="mx-aviso ambar"><i class="fa fa-filter"></i><div>No hay participantes del período con los filtros seleccionados' +
            (data.filtros.estrategica ? ' en posiciones estratégicas (revise los puestos marcados en Funciones por puesto)' : '') + '.</div></div>'
        : (data.filtros.estrategica ? '<div class="mx-aviso"><i class="fa fa-star"></i><div>Solo posiciones estratégicas: ' + mxNumero(data.total) +
            ' participantes que hoy ocupan un puesto estratégico.</div></div>' : ''));
    dibujarKpis(data);
    dibujarMatriz(data.matriz);
    dibujarNiveles(data.niveles, data.total, data.sinNivel);
    dibujarEstados(data.estados);
    dibujarGauss(data.gauss);
    dibujarEmpresas(data.empresas);
    dibujarFeedback(data.feedbackMensual, data.total);
    dibujarPdi(data.pdi);
    dibujarIntegracion(data.integracion);
    dibujarAreas(data.areas.slice(0, 5));
    dibujarAlertas(data.alertas);
    $('.tb-enlace[data-enlace]').each(function () {
        $(this).toggleClass('oculto', !data.enlaces[$(this).data('enlace')]);
    });
}

/* 3. Filtros e indicadores principales --------------------------------------------------------- */
function dibujarFiltros(data) {
    mxSelectOpciones('#cboPeriodo', $.map(data.periodos, function (p) {
        return {value: String(p.id), text: p.nombre + ' · ' + p.estado};
    }), String(data.periodoId));
    var f = data.filtros, o = data.opcionesFiltro;
    mxSelectOpciones('#cboEmpresa', o.empresas, f.empresa === null ? '' : String(f.empresa), 'Todas las empresas');
    mxSelectOpciones('#cboGerencia', o.gerencias, f.gerencia === null ? '' : String(f.gerencia), 'Todas las gerencias');
    mxSelectOpciones('#cboArea', o.areas, f.area === null ? '' : String(f.area), 'Todas las áreas');
    mxSelectOpciones('#cboPuesto', o.puestos, f.puesto === null ? '' : String(f.puesto), 'Todos los puestos');
    // Estados agrupados: resultado del período y cada evaluación de la composición
    var estado = $('#cboEstado')[0].tomselect;
    if (estado) {
        estado.clearOptionGroups();
        $.each(o.gruposEstado, function (i, g) {
            estado.addOptionGroup(g.value, {label: g.label});
        });
    }
    mxSelectOpciones('#cboEstado', o.estados, f.estado || '', 'Todos los estados');
    mxSelectOpciones('#cboNivel', o.niveles, f.nivel || '', 'Todos los niveles');
    // Posiciones estratégicas: solo Talento Humano (POSICIONES_ESTRATEGICAS_PERFILES)
    $('#filtroEstrategica').toggleClass('mx-oculto', !data.posicionesEstrategicas);
    mxSelectValor('#cboEstrategica', f.estrategica ? '1' : '');

    var composicion = data.evaluaciones.length ? $.map(data.evaluaciones, function (e) {
        return '• ' + e.nombre + ' (' + tbEje(e) + ', ' + tbNumero(e.peso) + '%' + (e.obligatorio ? '' : ', opcional') + ')';
    }).join('\n') : '• El período no tiene configurada la composición de los ejes.';
    $('#ayudaFiltroEstado').attr('data-tip', 'Elija de qué evaluación es el estado:\n' +
        '• Resultado del período: considera todas las evaluaciones obligatorias de ' + data.periodo + (data.modelo ? ' (' + data.modelo + ')' : '') + '.\n' +
        '• Evaluación: el estado de una evaluación en particular.\nEvaluaciones del período:\n' + composicion);
    $('#ayudaEstados').attr('data-tip', 'Estado del resultado del período ' + data.periodo + ' de cada colaborador, que considera sus evaluaciones:\n' +
        composicion + '\n' +
        '• Completada: todas las evaluaciones obligatorias completas (tiene su cuadrante en el 9Box).\n' +
        '• En proceso: alguna evaluación completa o con avance, pero no todas.\n' +
        '• Pendiente: tiene evaluaciones registradas sin respuestas.\n' +
        '• No iniciada: no tiene ninguna evaluación registrada.\n' +
        'Debajo del gráfico, el avance de cada evaluación.');
}

function dibujarKpis(data) {
    var k = data.kpis;
    var pdi = {};
    $.each(data.pdi.grupos, function (i, g) {
        pdi[g.codigo] = g.total;
    });
    var tarjetas = [
        {kpi: k.evaluaciones, titulo: 'Avance de evaluaciones', icono: 'fa-clipboard', color: 'azul', subirEsBueno: true,
            valor: k.evaluaciones.base === 0 ? '—' : tbPorcentaje(k.evaluaciones.porcentaje),
            pie: mxNumero(k.evaluaciones.valor) + ' de ' + mxNumero(k.evaluaciones.base) + ' colaboradores con evaluación completa',
            extra: data.evaluaciones.length ? 'Evalúa: ' + tbNombresEvaluaciones(data.evaluaciones) : '',
            ayuda: ayudaAvance(data)},
        {kpi: k.feedback, titulo: 'Feedback completados', icono: 'fa-comment-o', color: 'verde', subirEsBueno: true,
            valor: k.feedback.base === 0 ? '—' : tbPorcentaje(k.feedback.porcentaje),
            pie: mxNumero(k.feedback.valor) + ' de ' + mxNumero(k.feedback.base) + ' colaboradores con feedback enviado',
            ayuda: 'Feedback enviados al colaborador (estados Enviado, Visto o Confirmado) sobre los participantes del período ' +
                data.periodo + '.\nNo cuenta los borradores ni a los colaboradores sin feedback registrado.'},
        {kpi: k.pdi, titulo: 'PDI activos', icono: 'fa-bullseye', color: 'violeta', subirEsBueno: true,
            valor: mxNumero(k.pdi.valor),
            pie: 'Aprobados por Talento Humano · ' + tbPorcentaje(k.pdi.porcentaje) + ' de los colaboradores',
            ayuda: 'Planes aprobados por Talento Humano que siguen vigentes (en seguimiento).\nNo incluye:\n' +
                '• En elaboración o revisión: ' + mxNumero(pdi.EN_ELABORACION || 0) + ' (borrador, pendiente de aprobación, en revisión de Talento Humano u observado)\n' +
                '• Cerrados: ' + mxNumero(pdi.CERRADO || 0)},
        {kpi: k.criticos, titulo: 'Pendientes críticos', icono: 'fa-exclamation-triangle', color: 'rojo', subirEsBueno: false,
            valor: mxNumero(k.criticos.valor), pie: 'Colaboradores con al menos una alerta', clic: 'verAlerta(null)',
            ayuda: 'Colaboradores con al menos una alerta del período (cada uno se cuenta una vez aunque tenga varias):\n' +
                $.map(data.alertas, function (a) {
                    return '• ' + a.titulo + ': ' + mxNumero(a.cantidad);
                }).join('\n') + '\nHaga clic en la tarjeta para ver a los colaboradores de cada alerta.'}
    ];
    $('#kpis').html($.map(tarjetas, function (t) {
        var c = TB_COLORES[t.color];
        return '<div class="tb-kpi' + (t.clic ? ' clic' : '') + '"' + (t.clic ? ' onclick="' + t.clic + '"' : '') + '>' +
            '<div class="tb-kpi-icono" style="background:' + c[0] + ';color:' + c[1] + '"><i class="fa ' + t.icono + '"></i></div>' +
            '<div class="tb-kpi-etiqueta">' + t.titulo + ' <i class="fa fa-info-circle tb-ayuda" data-tip="' + escaparHtml(t.ayuda) + '"></i></div>' +
            '<div class="tb-kpi-valor">' + t.valor + tbTendencia(t.kpi.tendencia, t.subirEsBueno, data.periodoAnterior) + '</div>' +
            '<div class="tb-kpi-pie">' + t.pie + (t.extra ? '<span class="tb-kpi-extra">' + escaparHtml(t.extra) + '</span>' : '') + '</div>' +
            '<div class="mx-progreso"><span style="width:' + Math.min(100, t.kpi.porcentaje) + '%;background:' + c[1] + '"></span></div></div>';
    }).join(''));
}

/** Qué cuenta el avance: las evaluaciones de la composición del período con su eje, peso y avance. */
function ayudaAvance(data) {
    if (!data.evaluaciones.length) {
        return 'Colaboradores con su evaluación del período completa. Configure la composición de los ejes del período en Configuración por período.';
    }
    return 'Colaboradores con su evaluación del período ' + data.periodo + (data.modelo ? ' (' + data.modelo + ')' : '') +
        ' completa: tienen todas las evaluaciones obligatorias y su resultado en la matriz 9Box.\nEvaluaciones del período:\n' +
        $.map(data.evaluaciones, function (e) {
            return '• ' + e.nombre + ' (' + tbEje(e) + ', ' + tbNumero(e.peso) + '%' + (e.obligatorio ? '' : ', opcional') + '): ' +
                mxNumero(e.completas) + ' de ' + mxNumero(e.base) + ' completas';
        }).join('\n') + '\nEl detalle de cada evaluación está en «Evaluaciones por estado».';
}

/** "Funciones del puesto · Competencias (jefe) · ..." */
function tbNombresEvaluaciones(evaluaciones) {
    return $.map(evaluaciones, function (e) {
        return e.nombre;
    }).join(' · ');
}

function tbEje(e) {
    return e.eje === 'X' ? 'desempeño' : 'potencial';
}

/** Variación frente al período anterior, en puntos porcentuales. */
function tbTendencia(valor, subirEsBueno, periodoAnterior) {
    if (valor === null || valor === undefined) {
        return '';
    }
    var clase = valor === 0 ? 'igual' : ((valor > 0) === subirEsBueno ? 'bien' : 'mal');
    var flecha = valor > 0 ? '&#9650;' : (valor < 0 ? '&#9660;' : '=');
    var texto = (valor > 0 ? '+' : '') + tbNumero(valor) + ' puntos porcentuales frente al período ' + periodoAnterior;
    return '<span class="tb-tendencia ' + clase + '" data-tip="' + escaparHtml(texto) + '">' + flecha + ' ' + tbNumero(Math.abs(valor)) + ' pp</span>';
}

/* 4. Matriz, niveles y estados de la evaluación --------------------------------------------------- */
/**
 * Matriz con la orientación del período: ejeVertical 'X' pone el desempeño en vertical y el potencial en horizontal
 * (matriz de Talento Humano); 'Y', el potencial en vertical (matriz original). Cada celda: "6. Profesional Alto".
 */
function dibujarMatriz(matriz) {
    if (!matriz.configurada) {
        $('#matriz').html('<div class="tb-vacio">' + escaparHtml(matriz.mensaje) + '</div>');
        return;
    }
    var porClave = {};
    $.each(matriz.cuadrantes, function (i, q) {
        porClave[q.nivelDesempenio + '-' + q.nivelPotencial] = q;
    });
    var desempenioVertical = matriz.ejeVertical === 'X';
    var niveles = {1: 'Bajo', 2: 'Medio', 3: 'Alto'};
    var html = '<div class="tb-matriz"><div class="tb-matriz-eje-y">' + escaparHtml(desempenioVertical ? matriz.ejeX : matriz.ejeY) + '</div>';
    $.each([3, 2, 1], function (i, vertical) {
        html += '<div class="tb-matriz-nivel">' + niveles[vertical] + '</div>';
        $.each([1, 2, 3], function (j, horizontal) {
            var q = desempenioVertical ? porClave[vertical + '-' + horizontal] : porClave[horizontal + '-' + vertical];
            var fondo = tbTono(q.color, 0.45);
            var titulo = (q.numero ? q.numero + '. ' : '') + q.titulo;
            html += '<div class="tb-celda" style="background:' + fondo + ';color:' + tbTextoSobre(fondo) + '" data-tip="' +
                escaparHtml(titulo + ' (' + q.codigo + '): ' + q.total + ' colaborador(es)') + '"><span class="tb-celda-titulo">' + escaparHtml(titulo) +
                '</span><b>' + mxNumero(q.total) + '</b><small>(' + tbPorcentaje(q.porcentaje) + ')</small></div>';
        });
    });
    html += '<div></div><div></div>';
    $.each([1, 2, 3], function (i, nivel) {
        html += '<div class="tb-matriz-nivel x">' + niveles[nivel] + '</div>';
    });
    html += '<div class="tb-matriz-eje-x">' + escaparHtml(desempenioVertical ? matriz.ejeY : matriz.ejeX) + ' · ' + mxNumero(matriz.evaluados) + ' evaluados' +
        (matriz.fueraMatriz ? ' · <span data-tip="Operarios con resultado completo a los que no se les evalúan competencias en el período (regla del período): su resultado es solo de desempeño y no se ubican en la matriz">' +
            mxNumero(matriz.fueraMatriz) + ' no aplican (sin competencias)</span>' : '') + '</div></div>';
    $('#matriz').html(html);
}

function dibujarNiveles(niveles, total, sinNivel) {
    $('#niveles').html(total === 0 ? '<div class="tb-vacio">Sin colaboradores.</div>' :
        '<div class="tb-dona-bloque">' + tbDona(niveles, mxNumero(total), 'colaboradores') +
        '<ul class="tb-leyenda">' + $.map(niveles, function (n) {
            return '<li><span class="punto" style="background:#' + n.color + '"></span><span class="nombre" data-tip="' + escaparHtml(n.nombre) + '">' +
                escaparHtml(n.nombre) + '</span><span class="valor">' + tbPorcentaje(n.porcentaje) + ' <small>(' + mxNumero(n.total) + ')</small></span></li>';
        }).join('') + '</ul></div>' + avisoSinNivel(sinNivel));
}

/** Cuántos colaboradores no tienen nivel y por qué, con los puestos sin nivel (en el tooltip). */
function avisoSinNivel(sinNivel) {
    if (!sinNivel || sinNivel.total === 0) {
        return '';
    }
    var motivos = $.map(sinNivel.motivos, function (m) {
        return mxNumero(m.total) + ' ' + m.nombre.toLowerCase();
    }).join(' · ');
    var ayuda = 'El nivel organizacional es el nivel de competencias del nivel del puesto.\n' +
        'Asigne el nivel de cada puesto en Configuración > Competencia > Asignación por puesto' +
        ' (la sincronización con SAP la completa con el nivel de SAP cuando puede).' +
        (sinNivel.puestos.length ? '\nPuestos sin nivel (' + mxNumero(sinNivel.puestosSinCategoria) + '):\n' + $.map(sinNivel.puestos, function (p) {
            return '• ' + p.nombre + ': ' + mxNumero(p.total);
        }).join('\n') + (sinNivel.puestosSinCategoria > sinNivel.puestos.length ? '\n• …' : '') : '');
    return '<div class="mx-aviso ambar tb-aviso-chico"><i class="fa fa-exclamation-triangle"></i><div><b>' + mxNumero(sinNivel.total) +
        ' sin nivel asignado <i class="fa fa-info-circle tb-ayuda" data-tip="' + escaparHtml(ayuda) + '"></i></b>' + escaparHtml(motivos) + '</div></div>';
}

function dibujarEstados(estados) {
    var ancho = 400, alto = 236, izq = 36, arriba = 22, abajo = 184;
    var maximo = tbMaximo($.map(estados, function (e) {
        return e.total;
    }));
    var paso = (ancho - izq) / estados.length;
    var svg = tbGuias(izq, ancho, arriba, abajo, maximo, false);
    $.each(estados, function (i, e) {
        var h = maximo > 0 ? (abajo - arriba) * e.total / maximo : 0;
        var x = izq + i * paso + paso * 0.2;
        var w = paso * 0.6;
        svg += '<rect class="barra" x="' + x + '" y="' + (abajo - h) + '" width="' + w + '" height="' + Math.max(h, 0.5) + '" rx="3" fill="#' + e.color + '">' +
            '<title>' + escaparHtml(e.nombre + ': ' + e.total) + '</title></rect>' +
            '<text x="' + (x + w / 2) + '" y="' + (abajo - h - 6) + '" text-anchor="middle" font-size="12" font-weight="700" style="fill:#13213c">' + mxNumero(e.total) + '</text>' +
            '<text x="' + (x + w / 2) + '" y="' + (abajo + 16) + '" text-anchor="middle" font-size="11">' + escaparHtml(e.nombre) + '</text>' +
            '<text class="eje" x="' + (x + w / 2) + '" y="' + (abajo + 30) + '" text-anchor="middle">(' + tbPorcentaje(e.porcentaje) + ')</text>';
    });
    $('#estados').html('<div class="tb-grafico"><svg viewBox="0 0 ' + ancho + ' ' + alto + '" role="img" aria-label="Evaluaciones por estado">' + svg + '</svg></div>' +
        avancePorEvaluacion(tablero.evaluaciones));
}

/** Avance de cada evaluación de la composición del período (completas sobre quienes la tienen exigida). */
function avancePorEvaluacion(evaluaciones) {
    if (!evaluaciones.length) {
        return '';
    }
    return '<div class="tb-evaluaciones"><div class="tb-evaluaciones-titulo">Avance por evaluación' +
        (tablero.modelo ? ' <small>' + escaparHtml(tablero.modelo) + '</small>' : '') + '</div>' +
        $.map(evaluaciones, function (e) {
            var color = e.eje === 'X' ? '#1d6ae5' : '#7c3aed';
            var ayuda = e.nombre + ' (' + tbEje(e) + ', peso ' + tbNumero(e.peso) + '%' + (e.obligatorio ? ', obligatoria' : ', opcional') + ')\n' +
                '• Completas: ' + mxNumero(e.completas) + '\n• En proceso: ' + mxNumero(e.enProceso) + '\n• Pendientes: ' + mxNumero(e.pendientes) +
                (e.noAplica ? '\n• No aplica: ' + mxNumero(e.noAplica) + ' (no se les exige, p. ej. operarios sin evaluador asignado)' : '');
            return '<div class="tb-evaluacion" data-tip="' + escaparHtml(ayuda) + '">' +
                '<div class="tb-evaluacion-nombre"><b>' + escaparHtml(e.nombre) + '</b><small>' + (e.eje === 'X' ? 'Desempeño' : 'Potencial') + ' · ' +
                tbNumero(e.peso) + '%</small><span>' + (e.base === 0 ? 'No aplica' : mxNumero(e.completas) + '/' + mxNumero(e.base) + ' · <b>' +
                tbPorcentaje(e.porcentaje) + '</b>') + '</span></div>' +
                '<div class="mx-progreso"><span style="width:' + Math.min(100, e.porcentaje) + '%;background:' + color + '"></span></div></div>';
        }).join('') + '</div>';
}

/* 4b. Campana de Gauss y comparativo por empresa ------------------------------------------------- */
var TB_GAUSS = {real: '#2457d6', esperada: '#a3acbb', base: '#d5dbe5'};

/**
 * Ícono y color de cada clase, de la más baja (E No cumple) a la más alta (A Excelencia), según el diseño de Talento
 * Humano. Glifos de Font Awesome 4: times-circle, exclamation-circle, check-circle, bullseye y trophy.
 */
var TB_GAUSS_ICONOS = [
    {glifo: '&#xf057;', color: '#e5383b'},
    {glifo: '&#xf06a;', color: '#f59e0b'},
    {glifo: '&#xf058;', color: '#16a34a'},
    {glifo: '&#xf140;', color: '#2457d6'},
    {glifo: '&#xf091;', color: '#eab308'}
];

/**
 * Campana de Gauss (diseño de Talento Humano): de izquierda a derecha, de E No cumple a A Excelencia; la curva pasa por
 * el % de los evaluados de cada clase, con el porcentaje y el ícono de la clase sobre cada punto. Línea punteada tenue:
 * la distribución esperada (forzada). Debajo, la tabla con todos los valores.
 */
function dibujarGauss(gauss) {
    $('#ayudaGauss').attr('data-tip', ayudaGauss(gauss));
    if (!gauss.configurada) {
        $('#lblGauss').html('');
        $('#gauss').html('<div class="tb-vacio">' + escaparHtml(gauss.mensaje) + '</div>');
        return;
    }
    $('#lblGauss').html(gauss.evaluados === 0 ? '' : mxNumero(gauss.evaluados) + ' evaluados · promedio <b>' + tbPorcentaje(gauss.promedio) + '</b>' +
        (gauss.promedioClase ? ' (' + escaparHtml(gauss.promedioClase.letra + ' · ' + gauss.promedioClase.nombre) + ')' : ''));
    if (gauss.evaluados === 0) {
        $('#gauss').html('<div class="tb-vacio">Aún no hay colaboradores con la evaluación de desempeño completa con los filtros seleccionados.</div>' +
            tablaGauss(gauss));
        return;
    }
    $('#gauss').html((gauss.esperadaValida ? '<div class="tb-grafico-leyenda"><span class="linea" style="--color:' + TB_GAUSS.real + '">Distribución real</span>' +
        '<span class="linea punteada" style="--color:' + TB_GAUSS.esperada + '">Distribución forzada (esperada)</span></div>' : '') +
        '<div class="tb-gauss-cuerpo"><div class="tb-grafico"><svg viewBox="0 0 520 262" role="img" aria-label="Campana de Gauss del desempeño">' +
        graficoGauss(gauss.clases.slice().reverse()) + '</svg>' +
        '<p class="tb-gauss-pie" data-tip="' + escaparHtml(ayudaCalibracion(gauss)) + '">Post calibración N+1 - Distribución forzada · <span>' +
        mxNumero(gauss.calibrados) + ' de ' + mxNumero(gauss.evaluados) + ' calibrados</span></p></div>' + tablaGauss(gauss) + '</div>');
}

/** $clases de la más baja a la más alta (E ... A). */
function graficoGauss(clases) {
    var izq = 48, der = 472, arriba = 64, abajo = 178;
    var maximo = Math.max.apply(null, $.map(clases, function (c) {
        return [c.porcentaje, c.esperado || 0];
    }).concat([1]));
    var x = function (i) {
        return clases.length === 1 ? (izq + der) / 2 : izq + (der - izq) * i / (clases.length - 1);
    };
    var y = function (porcentaje) {
        return abajo - (abajo - arriba) * porcentaje / maximo;
    };
    var real = [], esperada = [];
    $.each(clases, function (i, c) {
        real.push({x: x(i), y: y(c.porcentaje)});
        if (c.esperado !== null) {
            esperada.push({x: x(i), y: y(c.esperado)});
        }
    });
    var svg = '<line x1="' + (izq - 24) + '" y1="' + (abajo + 6) + '" x2="' + (der + 24) + '" y2="' + (abajo + 6) + '" stroke="' + TB_GAUSS.base + '" stroke-width="1.5"/>' +
        (esperada.length > 1 ? '<path d="' + tbRutaCurva(esperada, arriba, abajo) + '" fill="none" stroke="' + TB_GAUSS.esperada +
            '" stroke-width="1.5" stroke-dasharray="5 4"/>' : '') +
        (real.length > 1 ? '<path d="' + tbRutaCurva(real, arriba, abajo) + '" fill="none" stroke="' + TB_GAUSS.real +
            '" stroke-width="3" stroke-linecap="round"/>' : '');
    $.each(clases, function (i, c) {
        var icono = TB_GAUSS_ICONOS[clases.length === 1 ? 2 : Math.round(i * (TB_GAUSS_ICONOS.length - 1) / (clases.length - 1))];
        var p = real[i];
        svg += '<text x="' + p.x + '" y="' + (p.y - 40) + '" text-anchor="middle" font-size="13" font-weight="700" style="fill:#13213c">' +
            tbPorcentaje(c.porcentaje) + '</text>' +
            '<text x="' + p.x + '" y="' + (p.y - 12) + '" text-anchor="middle" font-size="23" style="font-family:FontAwesome;fill:' + icono.color + '">' +
            icono.glifo + '</text>' +
            '<text x="' + p.x + '" y="' + (abajo + 28) + '" text-anchor="middle" font-size="15" font-weight="600" style="fill:#13213c">' + escaparHtml(c.letra) + '</text>' +
            $.map(tbPartirTexto(c.nombre, 14), function (linea, j) {
                return '<text x="' + p.x + '" y="' + (abajo + 46 + j * 14) + '" text-anchor="middle" font-size="11.5" style="fill:#3b4658">' + escaparHtml(linea) + '</text>';
            }).join('');
    });
    // Zonas de hover: la columna completa de cada clase
    var ancho = clases.length === 1 ? der - izq : (der - izq) / (clases.length - 1);
    $.each(clases, function (i, c) {
        var ayuda = c.letra + ' · ' + c.nombre + ' (' + tbRangoClase(c) + ')\nColaboradores: ' + mxNumero(c.total) + ' (' + tbPorcentaje(c.porcentaje) + ')' +
            (c.esperado === null ? '' : '\nEsperado: ' + tbPorcentaje(c.esperado) + ' · diferencia ' + tbDiferencia(c.diferencia));
        svg += '<rect class="tb-zona" x="' + (x(i) - ancho / 2) + '" y="0" width="' + ancho + '" height="' + (abajo + 76) +
            '" fill="transparent" data-tip="' + escaparHtml(ayuda) + '"></rect>';
    });
    return svg;
}

/** Texto en líneas de hasta $largo caracteres (por palabras), para las etiquetas del eje. */
function tbPartirTexto(texto, largo) {
    var lineas = [];
    $.each(String(texto || '').split(/\s+/), function (i, palabra) {
        var ultima = lineas.length - 1;
        if (ultima >= 0 && (lineas[ultima] + ' ' + palabra).length <= largo) {
            lineas[ultima] += ' ' + palabra;
        } else if (palabra !== '') {
            lineas.push(palabra);
        }
    });
    return lineas;
}

function ayudaCalibracion(gauss) {
    return 'Post calibración N+1: el desempeño usa la evaluación del líder directo (N+1) y, si Talento Humano ya la calibró, la calibrada.\n' +
        mxNumero(gauss.calibrados) + ' de ' + mxNumero(gauss.evaluados) + ' evaluados ya tienen su evaluación de funciones calibrada.\n' +
        'Distribución forzada: la línea punteada es la distribución esperada por clase (parámetro INDICADORES_GAUSS_DISTRIBUCION).';
}

/** Tabla de la campana: todos los valores del gráfico (y la escala, aunque aún no haya evaluados). */
function tablaGauss(gauss) {
    return '<div class="tb-tabla-scroll"><table class="tb-tabla tb-tabla-gauss"><thead><tr><th>Clase</th><th>Nivel</th><th class="num">Rango</th>' +
        '<th class="num">Colab.</th><th class="num">Real</th><th class="num">Esperado</th><th class="num">Dif.</th></tr></thead><tbody>' +
        $.map(gauss.clases, function (c) {
            return '<tr><td><b>' + c.letra + '</b></td><td><span class="tb-punto" style="background:#' + c.color + '"></span>' + escaparHtml(c.nombre) + '</td>' +
                '<td class="num">' + tbRangoClase(c) + '</td><td class="num">' + mxNumero(c.total) + '</td>' +
                '<td class="num"><b>' + (gauss.evaluados === 0 ? '—' : tbPorcentaje(c.porcentaje)) + '</b></td>' +
                '<td class="num">' + (c.esperado === null ? '—' : tbPorcentaje(c.esperado)) + '</td><td class="num">' + tbDiferencia(c.diferencia) + '</td></tr>';
        }).join('') + '</tbody></table></div>' +
        (gauss.esperadaValida ? '' : '<p class="tb-nota">Sin distribución esperada: el parámetro INDICADORES_GAUSS_DISTRIBUCION («' + escaparHtml(gauss.parametro) +
            '») debe tener un % por clase, en el orden ' + $.map(gauss.clases, function (c) {
                return c.letra;
            }).join(',') + ', que sume 100.</p>');
}

function ayudaGauss(gauss) {
    if (!gauss.configurada) {
        return gauss.mensaje;
    }
    return 'Distribución del desempeño (eje X del 9Box, en % de su máximo) de los colaboradores con su evaluación de desempeño completa' +
        (tablero ? ' en el período ' + tablero.periodo : '') + ', con los filtros aplicados.\nClases (rangos de la escala de funciones):\n' +
        $.map(gauss.clases, function (c) {
            return '• ' + c.letra + ' · ' + c.nombre + ': ' + tbRangoClase(c);
        }).join('\n') + '\nCada colaborador va en la clase de mayor mínimo que no supera su porcentaje (p. ej. 80,5% → ' +
        'la clase que empieza en 70%).\nLa curva (de E a A) pasa por el % de los evaluados de cada clase.\n' +
        (gauss.esperadaValida ? 'Línea punteada: la distribución esperada (forzada), configurable en el parámetro INDICADORES_GAUSS_DISTRIBUCION (' +
            gauss.parametro + ').\nLo ideal es que la campana real se parezca a la esperada (simétrica).' : 'La distribución esperada no está configurada.');
}

/** "91–100%" con el rango de la clase; "≥ 91%" si no tiene máximo. */
function tbRangoClase(c) {
    return c.maximo === null ? '≥ ' + tbPorcentaje(c.minimo) : tbNumero(c.minimo) + '–' + tbPorcentaje(c.maximo);
}

/** Diferencia frente a lo esperado en puntos porcentuales: "+6,3 pp", "−9,6 pp" o "—". */
function tbDiferencia(valor) {
    if (valor === null || valor === undefined) {
        return '—';
    }
    return (valor > 0 ? '+' : (valor < 0 ? '−' : '')) + tbNumero(Math.abs(valor)) + ' pp';
}

/**
 * Comparativo por empresa (solo en el consolidado y con más de una empresa): los indicadores principales de cada una.
 * Si no se muestra, la campana ocupa toda la fila.
 */
function dibujarEmpresas(empresas) {
    var visible = empresas.length > 1;
    $('#tarjetaEmpresas').toggleClass('oculto', !visible);
    $('#filaGauss').toggleClass('unica', !visible);
    if (!visible) {
        $('#empresas').html('');
        return;
    }
    $('#empresas').html('<div class="tb-tabla-scroll"><table class="tb-tabla"><thead><tr><th>Empresa</th><th class="num">Colab.</th><th>Avance evaluaciones</th>' +
        '<th class="num">Feedback</th><th class="num">PDI activos</th><th class="num">Críticos</th><th class="num">Desempeño</th></tr></thead><tbody>' +
        $.map(empresas, function (e) {
            var k = e.indicadores;
            var ayuda = e.nombre + ' · ' + mxNumero(e.total) + ' participantes\n' +
                '• Evaluación completa: ' + mxNumero(k.evaluaciones.valor) + ' (' + tbPorcentaje(k.evaluaciones.porcentaje) + ')\n' +
                '• Feedback enviado: ' + mxNumero(k.feedback.valor) + ' (' + tbPorcentaje(k.feedback.porcentaje) + ')\n' +
                '• PDI aprobados por TH vigentes: ' + mxNumero(k.pdi.valor) + '\n' +
                '• Con al menos una alerta: ' + mxNumero(k.criticos.valor) + '\n' +
                '• Desempeño promedio' + (e.desempenioPromedio === null ? ': sin evaluados' : ' de ' + mxNumero(e.desempenioEvaluados) + ' evaluados: ' +
                    tbPorcentaje(e.desempenioPromedio) + (e.desempenioClase ? ' (' + e.desempenioClase + ')' : '')) + '\nClic para ver solo esta empresa.';
            return '<tr class="clic" onclick="filtrarEmpresa(\'' + escaparHtml(e.id) + '\')" data-tip="' + escaparHtml(ayuda) + '">' +
                '<td>' + escaparHtml(e.nombre) + '</td><td class="num">' + mxNumero(e.total) + '</td><td>' + tbCeldaAvance(k.evaluaciones.porcentaje) + '</td>' +
                '<td class="num">' + tbPorcentaje(k.feedback.porcentaje) + '</td><td class="num">' + mxNumero(k.pdi.valor) + '</td>' +
                '<td class="num mx-texto-rojo mx-negrita">' + mxNumero(k.criticos.valor) + '</td>' +
                '<td class="num">' + (e.desempenioPromedio === null ? '—' : '<b>' + tbPorcentaje(e.desempenioPromedio) + '</b>' +
                    (e.desempenioClase ? ' <small class="tb-tenue-chico">' + escaparHtml(e.desempenioClase.split(' · ')[0]) + '</small>' : '')) + '</td></tr>';
        }).join('') + '</tbody></table></div>');
}

function filtrarEmpresa(id) {
    mxSelectValor('#cboEmpresa', id);
    cargarTablero();
}

/* 5. Feedback, PDI e integración de datos ---------------------------------------------------------- */
/**
 * Barras: feedback enviados en cada mes. Línea: % acumulado de participantes con feedback enviado.
 * Los dos ejes miden lo mismo: el eje izquierdo llega al total de participantes, que es el 100% del derecho; así una
 * barra que llega a la mitad del gráfico es el 50% de los participantes y la línea es la suma acumulada de las barras.
 */
function dibujarFeedback(meses, total) {
    if (!meses.length) {
        $('#feedback').html('<div class="tb-vacio">El período no tiene meses para mostrar.</div>');
        return;
    }
    var ancho = 470, alto = 240, izq = 34, der = 432, arriba = 20, abajo = 196;
    var maximo = total > 0 ? total : 4;
    var paso = (der - izq) / meses.length;
    // Eje izquierdo: cantidad de colaboradores (solo marcas enteras); eje derecho: % de los participantes
    var svg = tbGuias(izq, der, arriba, abajo, maximo, true, function (valor) {
        return Math.abs(valor - Math.round(valor)) < 1e-9 ? mxNumero(Math.round(valor)) : '';
    });
    var puntos = [];
    $.each(meses, function (i, m) {
        var h = (abajo - arriba) * m.enviados / maximo;
        var x = izq + i * paso + paso * 0.22;
        var w = paso * 0.56;
        svg += '<rect class="barra" x="' + x + '" y="' + (abajo - h) + '" width="' + w + '" height="' + Math.max(h, 0.5) + '" rx="3" fill="#8DB8F5">' +
            '<title>' + escaparHtml(m.nombre + ' ' + m.anio + ': ' + m.enviados + ' feedback enviado(s), ' + tbPorcentaje(total > 0 ? m.enviados * 100 / total : 0) +
                ' de los ' + total + ' participantes') + '</title></rect>' +
            '<text class="eje" x="' + (x + w / 2) + '" y="' + (abajo + 16) + '" text-anchor="middle">' + m.nombre + '</text>' +
            // La cantidad va debajo del mes: dentro o sobre la barra chocaria con la línea del acumulado
            (m.enviados > 0 ? '<text x="' + (x + w / 2) + '" y="' + (abajo + 30) + '" text-anchor="middle" font-size="11" font-weight="700" style="fill:#13213c">' +
                mxNumero(m.enviados) + '</text>' : '');
        if (m.tasa !== null) {
            puntos.push({x: x + w / 2, y: abajo - (abajo - arriba) * m.tasa / 100, tasa: m.tasa,
                texto: m.nombre + ' ' + m.anio + ': ' + tbPorcentaje(m.tasa) + ' de los participantes con feedback enviado (acumulado)'});
        }
    });
    if (puntos.length) {
        var ultimo = puntos[puntos.length - 1];
        svg += '<polyline fill="none" stroke="#1d4ed8" stroke-width="2.2" points="' + $.map(puntos, function (p) {
            return p.x + ',' + p.y;
        }).join(' ') + '"/>' + $.map(puntos, function (p) {
            return '<circle cx="' + p.x + '" cy="' + p.y + '" r="4" fill="#fff" stroke="#1d4ed8" stroke-width="2"><title>' + escaparHtml(p.texto) + '</title></circle>';
        }).join('') +
            // Porcentaje del último mes con datos, centrado sobre su punto
            '<text x="' + ultimo.x + '" y="' + Math.max(ultimo.y - 10, 10) + '" text-anchor="middle" font-size="11" font-weight="700" style="fill:#1d4ed8">' +
            tbPorcentaje(ultimo.tasa) + '</text>';
    }
    $('#feedback').html('<div class="tb-grafico-leyenda"><span style="--color:#8DB8F5">Feedback enviados en el mes</span>' +
        '<span class="linea" style="--color:#1d4ed8">% acumulado de participantes con feedback</span></div>' +
        '<div class="tb-grafico"><svg viewBox="0 0 ' + ancho + ' ' + alto + '" role="img" aria-label="Feedback por período">' + svg + '</svg></div>' +
        (total > 0 ? '<p class="tb-nota">La cantidad de cada mes va debajo de su nombre. Ambos ejes usan la misma escala: ' +
            mxNumero(total) + ' participantes = 100%.</p>' : ''));
}

function dibujarPdi(pdi) {
    $('#pdi').html(pdi.planes === 0 ? '<div class="tb-vacio">No hay planes de desarrollo registrados.</div>' :
        '<div class="tb-dona-bloque">' + tbDona(pdi.grupos, mxNumero(pdi.planes), 'PDI registrados') +
        '<ul class="tb-leyenda vertical">' + $.map(pdi.grupos, function (g) {
            return '<li><span class="punto" style="background:#' + g.color + '"></span><span class="nombre">' + escaparHtml(g.nombre) + '</span>' +
                '<span class="valor">' + mxNumero(g.total) + ' <small>(' + tbPorcentaje(g.porcentaje) + ')</small></span></li>';
        }).join('') + '</ul></div>');
}

function dibujarIntegracion(i) {
    var chip = !i.fuenteDisponible ? ['ambar', 'Fuente SAP no disponible'] : (i.estado === 'COMPLETADA' ? ['verde', 'Sincronizado']
        : (i.estado === 'ERROR' ? ['rojo', 'Con error'] : ['', 'Sin ejecuciones']));
    $('#chipIntegracion').html('<span class="mx-chip ' + chip[0] + '">' + chip[1] + '</span>');
    var ultima = i.fecha
        ? '<div class="detalle"><i class="fa ' + (i.estado === 'ERROR' ? 'fa-times-circle mx-texto-rojo' : 'fa-check-circle mx-texto-verde') + '"></i>' +
          '<div>Última sincronización' + (i.origen ? ' (' + (i.origen === 'MANUAL' ? 'manual' : 'programada') + ')' : '') +
          '<br><b>' + escaparHtml(i.fecha) + '</b>' + (i.estado === 'ERROR' && i.mensaje ? '<br><span class="mx-texto-rojo">' + escaparHtml(i.mensaje) + '</span>'
            : ' · ' + mxNumero(i.personasNuevas) + ' colaborador(es) nuevo(s)') + '</div></div>'
        : '<div class="detalle"><i class="fa fa-clock-o mx-texto-tenue"></i><div>Aún no se registran sincronizaciones con SAP.</div></div>';
    var enlace = tablero.enlaces.integracion;
    $('#integracion').html('<div class="tb-integracion"><div class="tb-integracion-icono"><i class="fa fa-database"></i></div>' +
        '<div><b class="grande">' + mxNumero(i.activos) + '</b><div class="tb-tenue">colaboradores activos · ' + mxNumero(i.activosSap) + ' desde SAP</div></div>' +
        ultima + '</div>' +
        (enlace ? '<button type="button" class="mx-btn tb-btn-bloque" onclick="cargarContenido(' + enlace.id + ', \'' + enlace.url + '\')">' +
            '<i class="fa fa-list-ul"></i> Ver historial de sincronizaciones</button>' : ''));
}

/* 6. Áreas, alertas y detalle ---------------------------------------------------------------------- */
function dibujarAreas(areas) {
    $('#areas').html(areas.length === 0 ? '<div class="tb-vacio">Sin colaboradores.</div>' : '<div class="tb-tabla-scroll">' + tablaAreas(areas) + '</div>');
}

function tablaAreas(areas) {
    return '<table class="tb-tabla"><thead><tr><th>#</th><th>Gerencia / Área</th><th>Avance evaluaciones</th><th class="num">Total</th><th class="num">Pendientes</th></tr></thead><tbody>' +
        $.map(areas, function (a, i) {
            return '<tr><td>' + (i + 1) + '</td><td>' + escaparHtml(a.nombre) + '</td><td>' + tbCeldaAvance(a.avance) + '</td>' +
                '<td class="num">' + mxNumero(a.total) + '</td><td class="num mx-texto-rojo mx-negrita">' + mxNumero(a.pendientes) + '</td></tr>';
        }).join('') + '</tbody></table>';
}

/** Avance con su barra: rojo bajo 50%, ámbar bajo 75%, verde desde 75%. */
function tbCeldaAvance(avance) {
    var color = avance < 50 ? '#ef4444' : (avance < 75 ? '#f59e0b' : '#16a34a');
    return '<div class="tb-avance"><b style="color:' + color + '">' + tbPorcentaje(avance) + '</b><div class="mx-progreso"><span style="width:' +
        Math.min(100, avance) + '%;background:' + color + '"></span></div></div>';
}

function verAreas() {
    if (!tablero) {
        return;
    }
    abrirDetalle('<i class="fa fa-sitemap"></i> Avance de evaluaciones por gerencia / área',
        tablero.areas.length ? '<div class="tb-detalle-tabla">' + tablaAreas(tablero.areas) + '</div>' : '<div class="tb-vacio">Sin colaboradores.</div>');
}

function dibujarAlertas(alertas) {
    $('#alertas').html('<div class="tb-tabla-scroll"><table class="tb-tabla"><thead><tr><th>Tipo</th><th>Descripción</th><th class="num">Cantidad</th></tr></thead><tbody>' +
        $.map(alertas, function (a) {
            return '<tr class="clic" onclick="verAlerta(\'' + a.codigo + '\')" data-tip="' + escaparHtml(a.descripcion) + '">' +
                '<td>' + tbIconoAlerta(a.nivel) + '</td><td>' + escaparHtml(a.titulo) + '</td>' +
                '<td class="num"><span class="tb-cantidad ' + (a.cantidad === 0 ? 'cero' : a.nivel) + '">' + mxNumero(a.cantidad) + '</span></td></tr>';
        }).join('') + '</tbody></table></div>');
}

/** Colaboradores de una alerta (codigo) o de todas (null). */
function verAlerta(codigo) {
    if (!tablero) {
        return;
    }
    var alertas = $.grep(tablero.alertas, function (a) {
        return codigo === null ? a.cantidad > 0 : a.codigo === codigo;
    });
    var cuerpo = alertas.length === 0 ? '<div class="tb-vacio">No hay alertas con los filtros seleccionados.</div>' : $.map(alertas, function (a) {
        return '<div class="tb-detalle-alerta"><h3>' + tbIconoAlerta(a.nivel) + escaparHtml(a.titulo) + ' <span class="mx-chip">' + mxNumero(a.cantidad) + '</span></h3>' +
            '<p class="tb-tenue">' + escaparHtml(a.descripcion) + '</p>' +
            (a.cantidad === 0 ? '<div class="tb-vacio">Sin colaboradores en esta alerta.</div>'
                : '<div class="tb-detalle-tabla"><table class="tb-tabla"><thead><tr><th>Colaborador</th><th>Documento</th><th>Gerencia / Área</th><th>Puesto</th><th>Detalle</th></tr></thead><tbody>' +
                $.map(a.colaboradores, function (c) {
                    return '<tr><td>' + escaparHtml(c.nombres) + '</td><td>' + escaparHtml(c.documento) + '</td><td>' + escaparHtml(c.area || '-') +
                        '</td><td>' + escaparHtml(c.puesto || '-') + '</td><td class="tb-tenue">' + escaparHtml(c.detalle) + '</td></tr>';
                }).join('') + '</tbody></table></div>') + '</div>';
    }).join('');
    abrirDetalle('<i class="fa fa-exclamation-triangle"></i> ' + (codigo === null ? 'Alertas y pendientes críticos' : escaparHtml(alertas[0].titulo)), cuerpo);
}

function abrirDetalle(titulo, cuerpo) {
    $('#tituloDetalle').html(titulo);
    $('#cuerpoDetalle').html(cuerpo);
    $('#modalDetalle').modal('show');
}

function tbIconoAlerta(nivel) {
    return '<span class="tb-alerta-icono ' + nivel + '"><i class="fa ' + (nivel === 'alta' ? 'fa-exclamation' : 'fa-clock-o') + '"></i></span> ';
}

/* 7. Descargas ----------------------------------------------------------------------------------- */
function descargar(tipo) {
    if (!tablero || !tablero.periodoId) {
        return;
    }
    mxBotonCargando(TB_DESCARGAS[tipo][0], true);
    ax.setAccion(TB_DESCARGAS[tipo][1]);
    agregarFiltros();
    ax.addParamTmp("tipo", tipo);
    ax.consumir();
}

/* 8. Gráficos SVG y apoyo ------------------------------------------------------------------------ */
/** Dona con un segmento por grupo ({total, color, nombre}) y el texto central. */
function tbDona(grupos, valor, etiqueta) {
    var radio = 62, grosor = 20, circunferencia = 2 * Math.PI * radio;
    var total = 0;
    $.each(grupos, function (i, g) {
        total += g.total;
    });
    var conValor = $.grep(grupos, function (g) {
        return g.total > 0;
    }).length;
    var inicio = 0;
    var segmentos = total === 0 ? '' : $.map(grupos, function (g) {
        if (g.total === 0) {
            return '';
        }
        var largo = circunferencia * g.total / total;
        // Separación entre segmentos solo si hay más de un grupo con valor (un grupo al 100% es un anillo completo)
        var separacion = conValor > 1 && largo > 3 ? 1.5 : 0;
        var html = '<circle class="segmento" cx="85" cy="85" r="' + radio + '" fill="none" stroke="#' + g.color + '" stroke-width="' + grosor +
            '" stroke-dasharray="' + Math.max(largo - separacion, 0.1) + ' ' + circunferencia + '" stroke-dashoffset="' + (-inicio) +
            '" transform="rotate(-90 85 85)"><title>' + escaparHtml(g.nombre + ': ' + g.total + ' (' + tbPorcentaje(g.porcentaje) + ')') + '</title></circle>';
        inicio += largo;
        return html;
    }).join('');
    return '<div class="tb-dona"><svg viewBox="0 0 170 170" role="img" aria-label="' + escaparHtml(etiqueta) + '">' +
        '<circle cx="85" cy="85" r="' + radio + '" fill="none" stroke="#edf1f7" stroke-width="' + grosor + '"/>' + segmentos + '</svg>' +
        '<div class="tb-dona-centro"><b>' + valor + '</b><small>' + escaparHtml(etiqueta) + '</small></div></div>';
}

/**
 * Líneas guía horizontales con la escala de cantidades a la izquierda y, si se pide, de porcentaje a la derecha.
 * formatear(valor) da el texto de cada marca de la izquierda (por defecto, el valor redondeado).
 */
function tbGuias(izq, der, arriba, abajo, maximo, conPorcentaje, formatear) {
    var svg = '';
    for (var i = 0; i <= 4; i++) {
        var y = abajo - (abajo - arriba) * i / 4;
        var valor = maximo * i / 4;
        svg += '<line class="linea-guia" x1="' + izq + '" x2="' + der + '" y1="' + y + '" y2="' + y + '"/>' +
            '<text class="eje" x="' + (izq - 6) + '" y="' + (y + 4) + '" text-anchor="end">' + (formatear ? formatear(valor) : mxNumero(Math.round(valor))) + '</text>';
        if (conPorcentaje) {
            svg += '<text class="eje" x="' + (der + 6) + '" y="' + (y + 4) + '">' + (25 * i) + '%</text>';
        }
    }
    return svg;
}

/** Barra apoyada en la base con las esquinas superiores redondeadas (4px). */
function tbBarra(x, y, ancho, alto, color) {
    if (alto <= 0.5) {
        return '<rect class="barra" x="' + x + '" y="' + (y - 0.5) + '" width="' + ancho + '" height="0.5" fill="' + color + '"/>';
    }
    var r = Math.min(4, ancho / 2, alto);
    return '<path class="barra" fill="' + color + '" d="M' + x + ',' + (y + alto) + 'V' + (y + r) + 'Q' + x + ',' + y + ' ' + (x + r) + ',' + y +
        'H' + (x + ancho - r) + 'Q' + (x + ancho) + ',' + y + ' ' + (x + ancho) + ',' + (y + r) + 'V' + (y + alto) + 'Z"/>';
}

/**
 * Línea suave (Catmull-Rom) por los puntos con sus marcadores; punteada para una referencia (lo esperado). Los puntos de
 * control no salen del área del gráfico (entre arriba y abajo), así la curva no baja de 0%.
 */
function tbLineaCurva(puntos, color, punteada, arriba, abajo) {
    if (puntos.length < 2) {
        return '';
    }
    return '<path d="' + tbRutaCurva(puntos, arriba, abajo) + '" fill="none" stroke="' + color + '" stroke-width="2"' +
        (punteada ? ' stroke-dasharray="5 4"' : '') + '/>' +
        $.map(puntos, function (p) {
            return '<circle cx="' + p.x + '" cy="' + p.y + '" r="4" fill="' + (punteada ? '#fff' : color) + '" stroke="' + (punteada ? color : '#fff') + '" stroke-width="2"/>';
        }).join('');
}

/** Trazo "d" de la curva suave por los puntos; los puntos de control quedan entre arriba y abajo (no baja de 0%). */
function tbRutaCurva(puntos, arriba, abajo) {
    var limitar = function (valor) {
        return Math.min(abajo, Math.max(arriba, valor));
    };
    var d = 'M' + puntos[0].x + ',' + puntos[0].y;
    for (var i = 0; i < puntos.length - 1; i++) {
        var p0 = puntos[Math.max(i - 1, 0)], p1 = puntos[i], p2 = puntos[i + 1], p3 = puntos[Math.min(i + 2, puntos.length - 1)];
        d += 'C' + (p1.x + (p2.x - p0.x) / 6) + ',' + limitar(p1.y + (p2.y - p0.y) / 6) + ' ' + (p2.x - (p3.x - p1.x) / 6) + ',' +
            limitar(p2.y - (p3.y - p1.y) / 6) + ' ' + p2.x + ',' + p2.y;
    }
    return d;
}

/** Máximo "redondo" de la escala: 4 pasos enteros de 1, 1.5, 2, 2.5, 3, 4, 5, 6 u 8 por potencia de 10, lo más ajustado posible. */
function tbMaximo(valores) {
    var maximo = Math.max.apply(null, valores.concat([0]));
    if (maximo <= 4) {
        return 4;
    }
    var bruto = maximo / 4;
    var magnitud = Math.pow(10, Math.floor(Math.log10(bruto)));
    var paso = $.grep([1, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10], function (p) {
        return p * magnitud >= bruto && Number.isInteger(p * magnitud);
    })[0] * magnitud;
    return paso * 4;
}

function tbNumero(valor) {
    var numero = Math.round(parseFloat(valor) * 10) / 10;
    return isNaN(numero) ? '0' : numero.toLocaleString('es-PE');
}

function tbPorcentaje(valor) {
    return tbNumero(valor) + '%';
}

/** Mezcla el color (hex sin #) con blanco: 0.45 deja un tono suave para fondos. */
function tbTono(hex, blanco) {
    var c = [0, 2, 4].map(function (i) {
        var v = parseInt(String(hex).substr(i, 2), 16) || 200;
        return Math.round(v + (255 - v) * blanco);
    });
    return 'rgb(' + c.join(',') + ')';
}

/** Texto oscuro sobre fondos claros y blanco sobre fondos oscuros. */
function tbTextoSobre(rgb) {
    var c = rgb.match(/\d+/g).map(Number);
    return (0.299 * c[0] + 0.587 * c[1] + 0.114 * c[2]) / 255 > 0.6 ? '#13213c' : '#fff';
}
