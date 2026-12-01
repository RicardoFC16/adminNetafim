/*
 * Matriz 9Box del período con la orientación configurada en Configuración por período (periodo.matriz_eje_vertical):
 *   'X' = desempeño en el eje vertical y potencial en el horizontal (matriz de Talento Humano, desde 2026);
 *   'Y' = potencial en vertical y desempeño en horizontal (matriz original).
 * La orientación solo cambia el dibujo: el código, el título y el color de cada cuadrante salen de la configuración.
 *
 * config: {ejes: [{eje, nombre, limite_medio, limite_alto, maximo, vertical}], cuadrantes: [{codigo, titulo,
 * recomendacion, color, nivel_desempenio, nivel_potencial}]} (Configuración por período o NineBoxNegocio::matriz).
 *
 *   nbFilas(config)                       filas de arriba hacia abajo, cada una con sus 3 celdas de izquierda a derecha
 *   nbEjeVertical / nbEjeHorizontal       ejes de la configuración
 *   nbEtiqueta(c)                         "6. Profesional Alto" (número y nombre, como la matriz de Talento Humano)
 *   nbAplicarMatriz(prefijo, periodoId)   ordena la tabla 9Box de un reporte (botones #<prefijo>B1..B9) y la
 *                                         definición de cuadrantes (#nbDefiniciones) según la matriz del período
 *   nbResumenSinMatriz(usuarios, total)   bloque del resumen de los gráficos con quienes no se ubican en la matriz
 */
var NB_NIVELES = {1: 'Bajo', 2: 'Medio', 3: 'Alto'};
var nbMatrices = {};
var nbEsperando = {};

/* 1. Disposición de la matriz ------------------------------------------------------------------------- */
function nbCodigoVertical(config) {
    var vertical = $.grep(config.ejes || [], function (e) {
        return e.vertical == 1;
    })[0];
    return vertical ? vertical.eje : 'Y';
}

function nbEje(config, codigo) {
    return $.grep(config.ejes || [], function (e) {
        return e.eje === codigo;
    })[0] || {eje: codigo, nombre: codigo === 'X' ? 'Desempeño' : 'Potencial', limite_medio: 0, limite_alto: 0, maximo: 0};
}

function nbEjeVertical(config) {
    return nbEje(config, nbCodigoVertical(config));
}

function nbEjeHorizontal(config) {
    return nbEje(config, nbCodigoVertical(config) === 'X' ? 'Y' : 'X');
}

/** Filas de arriba (nivel 3) hacia abajo; cada celda con su nivel en el eje horizontal y su cuadrante. */
function nbFilas(config) {
    var vertical = nbCodigoVertical(config);
    var cuadrantes = {};
    $.each(config.cuadrantes || [], function (i, c) {
        cuadrantes[c.nivel_desempenio + '-' + c.nivel_potencial] = c;
    });
    var filas = [];
    for (var nivelVertical = 3; nivelVertical >= 1; nivelVertical--) {
        var celdas = [];
        for (var nivelHorizontal = 1; nivelHorizontal <= 3; nivelHorizontal++) {
            var desempenio = vertical === 'X' ? nivelVertical : nivelHorizontal;
            var potencial = vertical === 'X' ? nivelHorizontal : nivelVertical;
            celdas.push({nivel: nivelHorizontal, cuadrante: cuadrantes[desempenio + '-' + potencial] || null});
        }
        filas.push({nivel: nivelVertical, celdas: celdas});
    }
    return filas;
}

function nbNumero(c) {
    return String(c.codigo || '').replace(/^B/i, '');
}

function nbEtiqueta(c) {
    return nbNumero(c) + '. ' + c.titulo;
}

/** Rango del nivel según los cortes del eje: Bajo "0 a <41", Medio "41 a <71", Alto "71 a 100". */
function nbRango(eje, nivel) {
    var n = function (valor) {
        return String(Math.round(parseFloat(valor) * 100) / 100);
    };
    if (nivel === 1) {
        return '0 a <' + n(eje.limite_medio);
    }
    return nivel === 2 ? n(eje.limite_medio) + ' a <' + n(eje.limite_alto) : n(eje.limite_alto) + ' a ' + n(eje.maximo);
}

/** Texto oscuro sobre colores claros y blanco sobre colores oscuros. */
function nbColorTexto(hex) {
    var rgb = parseInt(String(hex || 'FFFFFF').replace('#', ''), 16);
    var luz = (0.299 * ((rgb >> 16) & 255) + 0.587 * ((rgb >> 8) & 255) + 0.114 * (rgb & 255)) / 255;
    return luz > 0.6 ? '#13213c' : '#ffffff';
}

/* 2. Tablas 9Box de los reportes ------------------------------------------------------------------------ */

/**
 * Carga la matriz del período (acción obtenerMatrizNineBox del controlador de la pantalla, con una instancia propia
 * de Ajaxp para no alterar las respuestas del reporte) y ordena la tabla del reporte. Cada período se pide una vez.
 */
function nbAplicarMatriz(prefijo, periodoId) {
    if (isEmpty(periodoId)) {
        return;
    }
    var clave = String(periodoId);
    var aplicar = function (config) {
        nbOrdenarTabla(prefijo, config);
        nbDibujarDefiniciones(config);
    };
    if (nbMatrices[clave]) {
        aplicar(nbMatrices[clave]);
        return;
    }
    if (nbEsperando[clave]) {
        nbEsperando[clave].push(aplicar);
        return;
    }
    nbEsperando[clave] = [aplicar];
    var consulta = new Ajaxp(URL_EXECUTECONTROLLER, 'POST', 'JSON', function (response) {
        var pendientes = nbEsperando[clave] || [];
        delete nbEsperando[clave];
        if (response.status !== 'ok' || !response.data) {
            return;
        }
        nbMatrices[clave] = response.data;
        $.each(pendientes, function (i, fn) {
            fn(response.data);
        });
    }, $.extend({}, ax.getParam()));
    consulta.setAccion('obtenerMatrizNineBox');
    consulta.addParamTmp('periodoId', periodoId);
    consulta.consumir();
}

/**
 * Ordena la tabla 9Box fija de un reporte: 3 filas (etiqueta del nivel + 3 celdas), la fila de niveles del eje
 * horizontal y la fila con su nombre. Mueve las celdas existentes (conservan su id, onclick y clases) y les pone el
 * número, nombre y color del cuadrante del período.
 */
function nbOrdenarTabla(prefijo, config) {
    var $tabla = $('#' + prefijo + 'B1').closest('table');
    if ($tabla.length === 0) {
        return;
    }
    nbEstilos();
    var vertical = nbEjeVertical(config);
    var horizontal = nbEjeHorizontal(config);
    var $filas = $tabla.find('tr').filter(function () {
        return $(this).closest('table')[0] === $tabla[0];
    });
    $.each(nbFilas(config), function (i, fila) {
        var $fila = $filas.eq(i);
        $fila.children('td').first().addClass('nb-nivel')
            .html(escaparHtml(vertical.nombre) + ' ' + NB_NIVELES[fila.nivel].toLowerCase() + '<small>' + nbRango(vertical, fila.nivel) + '</small>');
        $.each(fila.celdas, function (j, celda) {
            if (!celda.cuadrante) {
                return;
            }
            var $boton = $('#' + prefijo + celda.cuadrante.codigo);
            $fila.append($boton.closest('td'));
            nbPintarBoton($boton, celda.cuadrante);
        });
    });
    $filas.eq(3).children('td').slice(1).each(function (j) {
        $(this).addClass('nb-nivel-horizontal').html(NB_NIVELES[j + 1] + '<small>' + nbRango(horizontal, j + 1) + '</small>');
    });
    $filas.eq(4).children('td').eq(1).addClass('nb-eje-horizontal').text(horizontal.nombre);
}

function nbPintarBoton($boton, c) {
    // El código fijo ("B3") se reemplaza por el número y el nombre; se conserva el porcentaje (#porcentajeB3)
    $boton.contents().filter(function () {
        return this.nodeType === 3 || this.nodeName === 'BR' || $(this).hasClass('nb-etiqueta');
    }).remove();
    $boton.prepend('<span class="nb-etiqueta"><b>' + escaparHtml(nbNumero(c)) + '</b><small>' + escaparHtml(c.titulo) + '</small></span>')
        .addClass('nb-celda')
        .attr('title', nbEtiqueta(c) + (c.recomendacion ? ': ' + c.recomendacion : ''))
        .css({'background-color': '#' + c.color, 'color': nbColorTexto(c.color)});
}

/** Definición de cuadrantes del período en #nbDefiniciones (reemplaza la lista fija de la matriz original). */
function nbDibujarDefiniciones(config) {
    var $contenedor = $('#nbDefiniciones');
    if ($contenedor.length === 0) {
        return;
    }
    var cuadrantes = (config.cuadrantes || []).slice().sort(function (a, b) {
        return a.codigo < b.codigo ? -1 : (a.codigo > b.codigo ? 1 : 0);
    });
    $contenedor.html($.map(cuadrantes, function (c) {
        return '<h4><span>' + escaparHtml(nbEtiqueta(c).toUpperCase()) + '</span></h4>' +
            '<p class="text-muted"><span>' + escaparHtml(c.recomendacion || '') + '</span></p>';
    }).join(''));
}

/** Resumen de los gráficos: colaboradores con resultado completo que no se ubican en la matriz (sin potencial). */
function nbResumenSinMatriz(usuarios, total) {
    if (isEmpty(usuarios)) {
        return '';
    }
    var porcentaje = total > 0 ? Math.round((usuarios.length * 100 / total) * 100) / 100 : 0;
    return '<div class="info">' +
        '<h4>No se ubican en la matriz: operarios sin evaluación de competencias en el período (' + porcentaje + '%):</h4>' +
        '<p class="text-muted">Su resultado es solo de desempeño.</p><ul>' +
        $.map(usuarios, function (u) {
            return '<li>' + escaparHtml(u) + '</li>';
        }).join('') + '</ul></div>';
}

function nbEstilos() {
    if ($('#nbEstilos').length) {
        return;
    }
    $('head').append('<style id="nbEstilos">' +
        '.nb-celda{white-space:normal;padding:2px 3px;line-height:1.1;border:0;}' +
        '.nb-etiqueta{display:block;}' +
        '.nb-etiqueta b{display:block;}' +
        '.nb-etiqueta small{display:block;font-size:10px;font-weight:600;line-height:1.1;}' +
        '.nb-nivel{padding-right:8px;text-align:right;font-weight:600;}' +
        '.nb-nivel small,.nb-nivel-horizontal small{display:block;font-weight:400;color:#6b7280;}' +
        '.nb-nivel-horizontal{text-align:center;}' +
        '.nb-eje-horizontal{font-weight:700;}' +
        '</style>');
}
