/*
 * Piezas compartidas del PDI 70-20-10 (plan, seguimiento y configuración): estados, chips, avance y archivos.
 */

var PD_ESTADOS = {
    SIN_PLAN: {texto: 'Sin plan', clase: ''},
    BORRADOR: {texto: 'Borrador', clase: 'ambar'},
    PENDIENTE_APROBACION: {texto: 'Pendiente de aprobación', clase: 'ambar'},
    EN_REVISION_TH: {texto: 'En revisión de Talento Humano', clase: 'violeta'},
    OBSERVADO: {texto: 'Rechazado', clase: 'rojo'},
    VIGENTE: {texto: 'Vigente', clase: 'azul'},
    CERRADO: {texto: 'Cerrado', clase: 'verde'}
};

var PD_ESTADOS_ACTIVIDAD = {
    PLANIFICADO: {texto: 'Planificado', clase: 'azul'},
    SIN_INICIAR: {texto: 'Sin iniciar', clase: ''},
    EN_PROGRESO: {texto: 'En progreso', clase: 'ambar'},
    COMPLETADO: {texto: 'Completado', clase: 'verde'}
};

/** Acciones del historial del PDI (PdiNegocio::ACCIONES_HISTORIAL): icono y color de la línea de tiempo. */
var PD_ACCIONES_HISTORIAL = {
    CREADO: {icono: 'fa-plus', color: '#8a94a6'},
    GUARDADO: {icono: 'fa-save', color: '#8a94a6'},
    REGISTRADO: {icono: 'fa-paper-plane', color: '#1f6feb'},
    ENVIADO_TH: {icono: 'fa-paper-plane', color: '#1f6feb'},
    APROBADO_COLABORADOR: {icono: 'fa-check', color: '#2e9e6a'},
    APROBADO_LIDER: {icono: 'fa-check', color: '#2e9e6a'},
    REABIERTO: {icono: 'fa-undo', color: '#f5a623'},
    APROBADO_TH: {icono: 'fa-check-circle', color: '#2e9e6a'},
    OBSERVADO_TH: {icono: 'fa-exclamation', color: '#ef6461'},
    SEGUIMIENTO: {icono: 'fa-line-chart', color: '#7c5ce6'},
    EVIDENCIA: {icono: 'fa-paperclip', color: '#1f6feb'},
    EVIDENCIA_ELIMINADA: {icono: 'fa-trash-o', color: '#ef6461'},
    CERRADO: {icono: 'fa-flag-checkered', color: '#2e9e6a'}
};

/** Ejemplos que guían el llenado de cada actividad según su dimensión (codigo de pdi_dimension). */
var PD_EJEMPLOS_DIMENSION = {
    EXPERIENCIA: {actividad: 'Ej.: Liderar el proyecto de mejora del proceso de compras con el área de Logística.',
        indicador: 'Ej.: Proyecto implementado y aprobado por la gerencia (100%).'},
    EXPOSICION: {actividad: 'Ej.: Mentoría mensual con el gerente del área sobre gestión de proyectos.',
        indicador: 'Ej.: 6 sesiones registradas con plan de acción.'},
    CAPACITACION: {actividad: 'Ej.: Curso de Power BI nivel intermedio.',
        indicador: 'Ej.: # horas atendidas / # horas programadas ≥ 90%.'}
};
var PD_EJEMPLO_GENERICO = {actividad: 'Qué hará para desarrollar la competencia.', indicador: 'Cómo se medirá el cumplimiento.'};

/** Combo de estado con Tom Select y rango libre de avance (desde/hasta %) de las listas de PDI. */
function pdIniciarFiltros(alCambiar) {
    mxSelect('#cboFiltroEstado', {options: [{value: '', text: 'Todos los estados'}], items: ['']});
    $('#txtAvanceDesde, #txtAvanceHasta').on('input', mxRetrasar(alCambiar, 250));
}

/** Rango de avance escrito por el usuario; vacío o fuera de 0-100 se ignora y si vienen invertidos se ordenan. */
function pdRangoAvance() {
    var leer = function (selector) {
        var valor = $.trim($(selector).val());
        var numero = parseFloat(valor);
        return valor === '' || isNaN(numero) ? null : Math.max(0, Math.min(100, numero));
    };
    var desde = leer('#txtAvanceDesde');
    var hasta = leer('#txtAvanceHasta');
    if (desde !== null && hasta !== null && desde > hasta) {
        return {desde: hasta, hasta: desde};
    }
    return {desde: desde, hasta: hasta};
}

/** Si el avance del plan está dentro del rango (sin rango: todos; con rango, los que no tienen plan quedan fuera). */
function pdEnRangoAvance(avance, rango) {
    if (rango.desde === null && rango.hasta === null) {
        return true;
    }
    if (avance === null || avance === undefined || avance === '') {
        return false;
    }
    avance = parseFloat(avance);
    return (rango.desde === null || avance >= rango.desde) && (rango.hasta === null || avance <= rango.hasta);
}

/** Alerta: tenía PDI aprobado en el período anterior y con el resultado actual ya no es elegible. */
function pdChipPerdida(row) {
    if (!row.perdio_clasificacion) {
        return '';
    }
    var anterior = row.pdi_anterior || {};
    return '<br><span class="mx-chip rojo pd-chip-perdida" data-tip="Tenía PDI en ' + escaparHtml(anterior.periodo || 'el período anterior') + ' (' +
        escaparHtml((PD_ESTADOS[anterior.estado] || {texto: anterior.estado}).texto) + '); con este resultado ya no es elegible.">' +
        '<i class="fa fa-arrow-down"></i> Perdió clasificación</span>';
}

/** Aviso con los colaboradores que perdieron la clasificación respecto del período anterior. */
function pdAvisoPerdida(colaboradores) {
    var lista = $.grep(colaboradores, function (c) {
        return c.perdio_clasificacion;
    });
    if (!lista.length) {
        return '';
    }
    return '<div class="mx-aviso pd-aviso-perdida"><i class="fa fa-arrow-circle-down"></i><div><b>' + lista.length +
        (lista.length === 1 ? ' colaborador perdió' : ' colaboradores perdieron') + ' la clasificación:</b> tenían PDI en el período anterior y con el resultado de este período ya no son elegibles: ' +
        escaparHtml($.map(lista, function (c) { return c.nombres; }).join(', ')) + '. Use el filtro "Perdió clasificación".</div></div>';
}

/** Extensiones permitidas para evidencias y documentos (las mismas que valida PdiNegocio::EXTENSIONES). */
var PD_EXTENSIONES = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'png', 'jpg', 'jpeg', 'txt', 'zip'];

function pdChipEstado(estado) {
    var e = PD_ESTADOS[estado] || {texto: estado, clase: ''};
    return '<span class="mx-chip ' + e.clase + '">' + escaparHtml(e.texto) + '</span>';
}

function pdChipActividad(estado) {
    var e = PD_ESTADOS_ACTIVIDAD[estado] || {texto: estado, clase: ''};
    return '<span class="mx-chip ' + e.clase + '"><i class="fa fa-circle" style="font-size: 7px;"></i> ' + escaparHtml(e.texto) + '</span>';
}

/** Resultado del colaborador (cuadrante del 9Box o nivel de funciones) con su color. */
function pdChipResultado(texto, color) {
    if (!color) {
        return '<span class="mx-chip">' + escaparHtml(texto || 'Pendiente') + '</span>';
    }
    return '<span class="mx-chip pd-chip-resultado" style="background: #' + escaparHtml(color) + ';">' + escaparHtml(texto) + '</span>';
}

function pdIniciales(nombre) {
    return $.map(String(nombre || '').split(' ').slice(0, 2), function (parte) {
        return parte.charAt(0);
    }).join('');
}

function pdNumero(valor) {
    return String(Math.round((parseFloat(valor) || 0) * 100) / 100);
}

/** Barra de avance con su porcentaje. */
function pdProgreso(avance) {
    if (avance === null || avance === undefined) {
        return '<span class="mx-texto-tenue">-</span>';
    }
    return '<div class="pd-progreso"><div class="mx-progreso"><span style="width: ' + Math.min(100, parseFloat(avance) || 0) + '%;"></span></div>' +
        '<small>' + pdNumero(avance) + '%</small></div>';
}

/** Icono y color segun la extension del archivo. */
function pdIconoArchivo(nombre) {
    var extension = String(nombre || '').split('.').pop().toLowerCase();
    var iconos = {pdf: ['fa-file-pdf-o', '#d64541'], xls: ['fa-file-excel-o', '#2e9e6a'], xlsx: ['fa-file-excel-o', '#2e9e6a'],
        doc: ['fa-file-word-o', '#1f6feb'], docx: ['fa-file-word-o', '#1f6feb'], ppt: ['fa-file-powerpoint-o', '#e67e22'],
        pptx: ['fa-file-powerpoint-o', '#e67e22'], png: ['fa-file-image-o', '#7c5ce6'], jpg: ['fa-file-image-o', '#7c5ce6'],
        jpeg: ['fa-file-image-o', '#7c5ce6'], zip: ['fa-file-archive-o', '#8a94a6']};
    var i = iconos[extension] || ['fa-file-o', '#8a94a6'];
    return '<i class="fa ' + i[0] + '" style="color: ' + i[1] + ';"></i>';
}

function pdTamano(bytes) {
    bytes = parseInt(bytes, 10) || 0;
    return bytes >= 1048576 ? pdNumero(bytes / 1048576) + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB';
}

function pdNombrePeriodo(p) {
    return 'Período ' + p.periodo + ' · ' + p.estado_periodo + (p.habilitado ? '' : ' (PDI no habilitado)');
}

/* Seguimientos registrados y sus evidencias (PDI 70-20-10 y Seguimiento PDI) ---------------------------------- */
/**
 * Seguimientos del plan (lo más reciente arriba): fecha, quién lo registró, avance del plan, comentario, avance de cada
 * actividad y evidencias para descargar. sueltas: evidencias cargadas con el clip de la actividad, sin seguimiento.
 * Cada pantalla define descargarEvidencia(id).
 */
function pdSeguimientosHtml(seguimientos, sueltas) {
    seguimientos = seguimientos || [];
    sueltas = sueltas || [];
    if (seguimientos.length === 0 && sueltas.length === 0) {
        return '<p class="pd-vacio">Aún no se registran seguimientos ni evidencias.</p>';
    }
    var html = $.map(seguimientos, function (s) {
        var actividades = s.actividades || [];
        return '<div class="pd-seg-registro">' +
            '<div class="pd-seg-cabecera"><b><i class="fa fa-calendar-check-o"></i> ' + escaparHtml(s.fecha) + '</b>' + pdProgreso(s.avance) + '</div>' +
            '<small class="mx-texto-tenue">' + escaparHtml(s.usuario_nombre || s.usuario || 'Sistema') + ' · registrado el ' + escaparHtml(s.fecha_registro || '') + '</small>' +
            (s.comentario ? '<p class="pd-seg-comentario">' + escaparHtml(s.comentario) + '</p>' : '') +
            (actividades.length ? '<details class="pd-seg-detalle"><summary>Avance de ' + actividades.length + (actividades.length === 1 ? ' actividad' : ' actividades') + '</summary><ul>' +
                $.map(actividades, function (a) {
                    return '<li><span>' + escaparHtml(a.actividad || '-') + '</span>' + pdChipActividad(a.estado) + '<b>' + pdNumero(a.avance) + '%</b>' +
                        (a.comentario ? '<small>' + escaparHtml(a.comentario) + '</small>' : '') + '</li>';
                }).join('') + '</ul></details>' : '') +
            '<div class="pd-seg-evidencias"><span class="pd-seg-subtitulo"><i class="fa fa-paperclip"></i> Evidencias (' + (s.evidencias || []).length + ')</span>' +
            pdEvidenciasHtml(s.evidencias || [], 'Sin evidencias en este seguimiento.') + '</div></div>';
    }).join('');
    if (sueltas.length) {
        html += '<div class="pd-seg-registro"><div class="pd-seg-cabecera"><b><i class="fa fa-paperclip"></i> Evidencias cargadas sin seguimiento</b></div>' +
            '<small class="mx-texto-tenue">Cargadas con el clip de cada actividad.</small>' + pdEvidenciasHtml(sueltas, '') + '</div>';
    }
    return html;
}

/** Lista de evidencias con su actividad, tamaño, fecha y quién la cargó; el nombre descarga el archivo. */
function pdEvidenciasHtml(evidencias, vacio) {
    if (evidencias.length === 0) {
        return vacio ? '<p class="pd-vacio">' + escaparHtml(vacio) + '</p>' : '';
    }
    return $.map(evidencias, function (e) {
        return '<div class="pd-documento">' + pdIconoArchivo(e.nombre) + '<div><a onclick="descargarEvidencia(' + parseInt(e.id, 10) + ')" data-tip="Descargar">' + escaparHtml(e.nombre) + '</a>' +
            escaparHtml(e.actividad || 'Evidencia general del plan') + '<br>' + pdTamano(e.tamano) + ' · ' + escaparHtml(e.fecha) + ' · ' + escaparHtml(e.usuario || '') + '</div></div>';
    }).join('');
}
