/**
 * Utilidades compartidas de los reportes 9Box.
 *
 * El servidor (ResultadoEvaluacionNegocio::completarFilas) ya envia en cada fila el resultado calculado segun la
 * composicion configurada del periodo: valor_desempenio, valor_potencial, maximo_desempenio, maximo_potencial,
 * desempenio_completo, potencial_completo, resultado_completo, porcentaje_<componente> y valor_<componente>.
 * Estas funciones solo formatean esos campos; ningun reporte debe volver a calcular los ejes en el navegador.
 *
 * Encabezados: cada periodo de la lista (ReportesNegocio, ResultadoEvaluacionNegocio::completarPeriodos) trae
 * titulo_desempenio, titulo_potencial, composicion_*, maximo_* y usa_objetivos / usa_funciones. El reporte registra
 * los periodos (rrRegistrarPeriodos) y, al consultar un periodo, rrAplicarTitulos actualiza los elementos marcados:
 *   .rr-titulo-desempenio / .rr-titulo-potencial         nombre del eje (p. ej. "Funciones del puesto", "Competencias")
 *   .rr-composicion-desempenio / .rr-composicion-potencial  maximo y peso de cada componente, compacto
 *                                                         ("Máx. 20 · Jefe 75% · Asignado 25%"; el detalle va en el title)
 *   .rr-solo-objetivos                                    visible solo si el periodo evalua objetivos
 *   .rr-solo-funciones                                    visible solo si el periodo evalua funciones del puesto
 * La evaluacion de funciones se ve con el visor compartido (vistas/com/EvaluacionFuncion/visor_funcion.js).
 * rrEstadosEvaluacion muestra el estado de cada evaluacion que pide el periodo (objetivos, funciones, competencias).
 * Matriz 9Box: rrAplicarTitulos tambien ordena la tabla del modal 9Box (#cuadranteB1..B9) con la orientacion y los
 * cuadrantes del periodo (vistas/com/util/nine_box.js). El operario al que no se le evalua competencias en el periodo
 * (en_matriz = false) no tiene potencial ni cuadrante: rrSinMatriz / rrTextoSinMatriz.
 */

/** Nombre corto de cada componente de la composicion (codigo de periodo_componente). */
var RR_COMPONENTES = {
    OBJETIVOS: 'Objetivos',
    FUNCIONES: 'Funciones',
    COMPETENCIAS_JEFE: 'Jefe',
    COMPETENCIAS_ASIGNADO: 'Asignado'
};

function rrNombreComponente(codigo) {
    return RR_COMPONENTES[codigo] || codigo;
}

/* Periodo y encabezados ------------------------------------------------------------------------------ */
var rrPeriodos = [];
var rrPeriodoActual = null;

function rrRegistrarPeriodos(periodos) {
    rrPeriodos = periodos || [];
}

function rrAplicarTitulos(periodoId) {
    if (typeof nbAplicarMatriz === 'function') {
        nbAplicarMatriz('cuadrante', periodoId);
    }
    rrPeriodoActual = $.grep(rrPeriodos, function (p) {
        return String(p.periodo_id) === String(periodoId);
    })[0] || null;
    if (!rrPeriodoActual) {
        return;
    }
    var p = rrPeriodoActual;
    $('.rr-titulo-desempenio').text(p.titulo_desempenio || 'Desempeño');
    $('.rr-titulo-potencial').text(p.titulo_potencial || 'Potencial');
    $('.rr-composicion-desempenio').text(rrComposicionCorta(p.maximo_desempenio, p.componentes_desempenio))
        .attr('title', rrComposicion(p.maximo_desempenio, p.composicion_desempenio));
    $('.rr-composicion-potencial').text(rrComposicionCorta(p.maximo_potencial, p.componentes_potencial))
        .attr('title', rrComposicion(p.maximo_potencial, p.composicion_potencial));
    rrMostrarSegunPeriodo($('.rr-solo-objetivos'), p.usa_objetivos);
    rrMostrarSegunPeriodo($('.rr-solo-funciones'), p.usa_funciones);
}

/** Muestra los elementos (p. ej. un filtro) si el periodo evalua ese componente; si no, limpia su combo y los oculta. */
function rrMostrarSegunPeriodo($elementos, usa) {
    if (!usa) {
        $elementos.find('select').val(null).trigger('change.select2');
    }
    $elementos.toggle(!!usa);
}

function rrComposicion(maximo, composicion) {
    var max = rrMaximo(maximo);
    return (max === '' ? '' : 'Máx. ' + max + (composicion ? ' · ' : '')) + (composicion || '');
}

/** "Máx. 20 · Jefe 75% · Asignado 25%"; con un solo componente basta el maximo (el titulo del eje ya lo nombra). */
function rrComposicionCorta(maximo, componentes) {
    var partes = [];
    var max = rrMaximo(maximo);
    if (max !== '') {
        partes.push('Máx. ' + max);
    }
    if (componentes && componentes.length > 1) {
        for (var i = 0; i < componentes.length; i++) {
            partes.push(rrNombreComponente(componentes[i].codigo) + ' ' + componentes[i].peso + '%');
        }
    }
    return partes.join(' · ');
}

/** Numero con 2 decimales, o '-' si no hay valor. */
function rrNumero(valor) {
    if (valor === null || valor === undefined || valor === '') {
        return '-';
    }
    return formatearNumeroPorCantidadDecimales(valor, 2);
}

/** Valor numerico (0 si no hay evaluacion), para graficos y llamadas a visualizar(). */
function rrValor(valor) {
    if (valor === null || valor === undefined || valor === '') {
        return 0;
    }
    var numero = parseFloat(valor);
    return isNaN(numero) ? 0 : numero;
}

/** Maximo del eje sin ceros sobrantes (80, 20, 12.5). */
function rrMaximo(maximo) {
    if (maximo === null || maximo === undefined || maximo === '') {
        return '';
    }
    var numero = parseFloat(maximo);
    return isNaN(numero) ? '' : String(Math.round(numero * 100) / 100);
}

function rrValorSobreMaximo(valor, maximo) {
    var texto = rrNumero(valor);
    var max = rrMaximo(maximo);
    return max === '' ? texto : texto + ' / ' + max;
}

/** Texto "57.20 / 80" del eje desempeno. */
function rrDesempenio(row) {
    return rrValorSobreMaximo(row.valor_desempenio, row.maximo_desempenio);
}

/** Texto "12.30 / 20" del eje potencial ("No aplica" si no se le evalua competencias en el periodo). */
function rrPotencial(row) {
    return row.sin_competencias ? 'No aplica' : rrValorSobreMaximo(row.valor_potencial, row.maximo_potencial);
}

/** true si el resultado esta completo pero no se ubica en la matriz (operario sin evaluacion de competencias). */
function rrSinMatriz(row) {
    return !!row.resultado_completo && row.en_matriz === false;
}

function rrTextoSinMatriz() {
    return '<span class="mx-chip" style="white-space:normal;" title="Operario sin evaluación de competencias en el período ' +
        '(regla del período): su resultado es solo de desempeño y no se ubica en la matriz 9Box.">No aplica: sin competencias</span>';
}

/** true si las funciones del puesto forman parte de la composicion del periodo (o de esta fila, sin periodo registrado). */
function rrUsaFunciones(row) {
    if (rrPeriodoActual) {
        return !!rrPeriodoActual.usa_funciones;
    }
    return row.valor_funciones !== null && row.valor_funciones !== undefined;
}

/** true si los objetivos forman parte de la composicion del periodo (o de esta fila, sin periodo registrado). */
function rrUsaObjetivos(row) {
    if (rrPeriodoActual) {
        return !!rrPeriodoActual.usa_objetivos;
    }
    return row.valor_objetivos !== null && row.valor_objetivos !== undefined;
}

/** Une "Nombre: valor" de los componentes (codigos) con valor_<componente> (omite los null). */
function rrPartes(row, codigos) {
    var partes = [];
    for (var i = 0; i < codigos.length; i++) {
        var valor = row['valor_' + codigos[i].toLowerCase()];
        if (valor !== null && valor !== undefined && valor !== '') {
            partes.push(rrNombreComponente(codigos[i]) + ': ' + rrNumero(valor));
        }
    }
    return partes.join(' · ');
}

function rrDetalleHtml(texto) {
    return texto === '' ? '' : '<small class="text-muted" style="display:block;">' + texto + '</small>';
}

/** Texto plano "Objetivos: x · Funciones: y" (para atributos title). */
function rrDetalleDesempenioTexto(row) {
    return rrPartes(row, ['OBJETIVOS', 'FUNCIONES']);
}

/** Texto plano "Jefe: x · Asignado: y" (para atributos title). */
function rrDetallePotencialTexto(row) {
    return rrPartes(row, ['COMPETENCIAS_JEFE', 'COMPETENCIAS_ASIGNADO']);
}

/** HTML pequeno con el aporte de cada componente al desempeno. */
function rrDetalleDesempenio(row) {
    return rrDetalleHtml(rrDetalleDesempenioTexto(row));
}

/** HTML pequeno con el aporte de cada componente al potencial. */
function rrDetallePotencial(row) {
    return rrDetalleHtml(rrDetallePotencialTexto(row));
}

/** Enlace que abre la evaluacion de funciones en el visor compartido (solo lectura). */
function rrEnlaceFunciones(row, texto) {
    return '<a class="accionEditar" title="Ver evaluación de funciones" onclick="efVerEvaluacion(' + parseInt(row.funcion_evaluacion_id, 10) + ')">' + texto + '</a>';
}

/**
 * Celda de desempeno. Solo funciones: el valor abre la evaluacion de funciones. Con objetivos: el valor abre el
 * detalle de objetivos (administrativos: visualizarEvaluacionObjetivoDetalles, operarios: visualzarEvaluacion, que
 * define cada reporte) y, si tambien evalua funciones, el desglose incluye el enlace a la evaluacion de funciones.
 */
function rrCeldaDesempenio(row, evaluacionId, texto) {
    var conFunciones = rrUsaFunciones(row) && !isEmpty(row.funcion_evaluacion_id);
    var id = isEmpty(evaluacionId) ? 'null' : evaluacionId;

    if (rrUsaFunciones(row) && !rrUsaObjetivos(row)) {
        var estado = conFunciones && row.funcion_estado !== 'FINALIZADA'
            ? '<small class="text-muted" style="display:block;">Funciones en proceso</small>' : '';
        return (conFunciones ? rrEnlaceFunciones(row, texto) : '<span>' + texto + '</span>') + estado;
    }
    var titulo = conFunciones ? ' title="' + rrDetalleDesempenioTexto(row) + '"' : '';
    var detalle = conFunciones
        ? '<small class="text-muted" style="display:block;">' + rrPartes(row, ['OBJETIVOS']) +
          (row.valor_objetivos !== null && row.valor_objetivos !== undefined ? ' · ' : '') +
          rrEnlaceFunciones(row, 'Funciones: ' + rrNumero(row.valor_funciones)) + '</small>' : '';
    if (row.categoria_id == 4) {
        return '<a class="accionEditar"' + titulo + ' onclick="visualzarEvaluacion(' + id + ')">' + texto + '</a>' + detalle;
    }
    var valor = row.valor_desempenio === null || row.valor_desempenio === undefined ? 'null' : rrValor(row.valor_desempenio);
    return '<a class="accionEditar"' + titulo + ' onclick="visualizarEvaluacionObjetivoDetalles(' + id + ',' + valor + ')">' + texto + '</a>' + detalle;
}

/* Estado de las evaluaciones ------------------------------------------------------------------------- */

/** Color del chip (moderno.css) segun el estado del componente para el 9Box (componentes_estado del servidor). */
var RR_CLASE_ESTADO = {COMPLETA: 'verde', EN_PROCESO: 'azul', PENDIENTE: '', NO_APLICA: ''};

/**
 * Estado conjunto de varios componentes (p. ej. competencias del jefe y del asignado), sin contar los que no aplican:
 * COMPLETA si todos lo estan, EN_PROCESO si alguno tiene avance y PENDIENTE si ninguno.
 */
function rrEstadoComponentes(row, codigos) {
    var estados = row.componentes_estado || {};
    var aplican = [];
    var registrados = 0;
    for (var i = 0; i < codigos.length; i++) {
        var estado = estados[codigos[i]];
        registrados += estado ? 1 : 0;
        if (estado && estado !== 'NO_APLICA') {
            aplican.push(estado);
        }
    }
    if (registrados === 0) {
        return 'PENDIENTE';
    }
    if (aplican.length === 0) {
        return 'NO_APLICA';
    }
    var completos = $.grep(aplican, function (e) { return e === 'COMPLETA'; }).length;
    if (completos === aplican.length) {
        return 'COMPLETA';
    }
    return completos > 0 || $.inArray('EN_PROCESO', aplican) >= 0 ? 'EN_PROCESO' : 'PENDIENTE';
}

/** Estado en formato oracion: "EVALUACIÓN NO INICIADA" -> "Evaluación no iniciada". */
function rrTextoEstado(texto) {
    texto = $.trim(texto || '').toLowerCase();
    return texto === '' ? 'Sin iniciar' : texto.charAt(0).toUpperCase() + texto.slice(1);
}

function rrChipEstado(nombre, estado, clase) {
    return '<span class="mx-chip ' + (clase || '') + '" style="white-space:normal;line-height:1.35;text-align:left;">' +
        escaparHtml(nombre) + ' · ' + escaparHtml(estado) + '</span>';
}

/**
 * Estado de cada evaluacion que pide la composicion del periodo: objetivos (estado de su flujo), funciones del
 * puesto (estado de la evaluacion de funciones, EF_ESTADOS del visor) y competencias. Un chip por evaluacion.
 */
function rrEstadosEvaluacion(row) {
    var chips = [];
    if (rrUsaObjetivos(row)) {
        chips.push(rrChipEstado('Objetivos', rrTextoEstado(row.estado_descripcion_desempenio),
            RR_CLASE_ESTADO[rrEstadoComponentes(row, ['OBJETIVOS'])]));
    }
    if (rrUsaFunciones(row)) {
        var funcion = (window.EF_ESTADOS || {})[row.funcion_estado || 'SIN_INICIAR'] ||
            {texto: rrTextoEstado(row.funcion_estado), clase: RR_CLASE_ESTADO[rrEstadoComponentes(row, ['FUNCIONES'])]};
        chips.push(rrChipEstado('Funciones', funcion.texto, funcion.clase));
    }
    var competencias = rrEstadoComponentes(row, ['COMPETENCIAS_JEFE', 'COMPETENCIAS_ASIGNADO']);
    chips.push(rrChipEstado('Competencias', row.sin_competencias ? 'No aplica en el período' : rrTextoEstado(row.estado_descripcion_potencial),
        RR_CLASE_ESTADO[competencias]));
    return '<div style="display:flex;flex-direction:column;align-items:flex-start;gap:3px;">' + chips.join('') + '</div>';
}
