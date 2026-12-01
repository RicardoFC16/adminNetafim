/*
 * Registro de participantes del período (Ev. Desempeño > Registro de participantes).
 * Lista los participantes con el estado de sus evaluaciones, registra colaboradores (uno a uno o todos los del filtro de
 * área / sub-área) y genera sus evaluaciones por tandas.
 */

/* 1. Estado de la pantalla ------------------------------------------------------------------------------------------
 * Se declara antes de $(document).ready: al cargar la vista con $.load el ready se ejecuta en el acto. */

/** Estado de las evaluaciones de cada participante (PRPNegocio::obtenerParticipantesXPeriodo); el orden es el del filtro. */
var ESTADOS_EVALUACIONES = {
    ASIGNADAS: {texto: 'Asignadas', clase: 'verde', ayuda: 'Ya tiene sus evaluaciones del período (objetivos y competencias).'},
    POR_GENERAR: {texto: 'Por generar', clase: 'azul', ayuda: 'Tiene evaluaciones configuradas que aún no se generan: use «Generar evaluaciones».'},
    FALTA_CONFIGURAR: {texto: 'Falta configurar', clase: 'ambar', ayuda: 'Falta su evaluación en Configuración > Evaluaciones.'},
    SOLO_FUNCIONES: {texto: 'Solo funciones', clase: '', ayuda: 'No le corresponden evaluaciones de objetivos ni de competencias en el período: participa con la evaluación de funciones.'},
    SIN_EVALUACIONES: {texto: 'Sin evaluaciones', clase: '', ayuda: 'No tiene evaluaciones y no se generan: participación inactiva o período que no está abierto.'}
};
var periodos = [];
/** Listas del período (participantes y no registrados) que se filtran en la pantalla. */
var participantes = [];
var noRegistrados = [];
var tablaParticipantes = null;
var tablaNoRegistrados = null;
/** Colaborador que se está registrando desde el modal (uno a uno). */
var registrandoId = null;
/** Generación de evaluaciones por tandas en curso ({periodoId, registrados, procesados, total}); null si no hay. */
var generacion = null;

$(document).ready(function () {
    loaderShow('#PRPContenedor');
    ax.setSuccess('successTalent');
    // Las peticiones de la generación manejan sus errores (consumirGeneracion); se quita el oyente global que dejaban
    // versiones anteriores de esta pantalla
    if (window.prpOnErrorAjax) {
        ax.removeEventListener('onError', window.prpOnErrorAjax);
        window.prpOnErrorAjax = null;
    }
    vigilarTandasEnServidor();
    iniciarFiltros();
    mxTooltips('.mx-page');
    mxTooltips('#modalNuevoParticipante');
    obtenerConfiguracionesIniciales();
});

function iniciarFiltros() {
    mxSelect('#cboPeriodo', {placeholder: 'Seleccione el período'});
    $.each(['#cboFiltroArea', '#cboFiltroSubArea', '#cboFiltroEvaluaciones', '#cboModalArea', '#cboModalSubArea'], function (i, selector) {
        mxSelect(selector);
    });
    $('#cboPeriodo').on('change', function () {
        // El resultado de una generación ya terminada es del período anterior
        if (generacion === null) {
            $('#avanceGeneracion').empty();
        }
        obtenerParticipantesXPeriodo();
    });
    $('#cboFiltroArea').on('change', function () {
        llenarSubAreas('#cboFiltroArea', '#cboFiltroSubArea', participantes, '');
        dibujarParticipantes();
    });
    $('#cboFiltroSubArea, #cboFiltroEvaluaciones').on('change', dibujarParticipantes);
    $('#txtBuscarParticipante').on('input', mxRetrasar(dibujarParticipantes, 200));
    $('#cboModalArea').on('change', function () {
        llenarSubAreas('#cboModalArea', '#cboModalSubArea', noRegistrados, '');
        dibujarNoRegistrados();
    });
    $('#cboModalSubArea').on('change', dibujarNoRegistrados);
    $('#txtBuscarNoRegistrado').on('input', mxRetrasar(dibujarNoRegistrados, 200));
}

/* 2. Respuestas del servidor ---------------------------------------------------------------------------------------- */
function successTalent(response) {
    if (response.status != 'ok') {
        // El error ya se mostró; lo ya grabado (participantes y tandas generadas) se conserva
        if (response[PARAM_ACCION_NAME] == 'activarTodosUsuarios' || response[PARAM_ACCION_NAME] == 'registrarEvaluaciones') {
            onErrorGeneracion();
        }
        loaderClose();
        return;
    }
    if (response.data == null) {
        response.data = [];
    }
    switch (response[PARAM_ACCION_NAME]) {
        case 'obtenerConfiguracionesIniciales':
            onResponseObtenerConfiguracionesIniciales(response.data);
            loaderClose();
            break;
        case 'obtenerParticipantesXPeriodo':
            onResponseObtenerParticipantesXPeriodo(response.data);
            loaderClose();
            break;
        case 'obtenerComposicionPeriodo':
            dibujarComposicionPeriodo(response.data);
            break;
        case 'obtenerNoRegistradosXPeriodo':
            onResponseObtenerNoRegistradosXPeriodo(response.data);
            loaderClose();
            break;
        case 'activarUsuario':
            onResponseActivarUsuario(response.data);
            break;
        case 'eliminarUsuario':
            onResponseEliminarUsuario(response.data);
            loaderClose();
            break;
        case 'activarTodosUsuarios':
            onResponseActivarTodosUsuarios(response.data);
            break;
        case 'registrarEvaluaciones':
            onResponseRegistrarEvaluaciones(response.data);
            break;
    }
}

/* 3. Período y participantes ---------------------------------------------------------------------------------------- */
function obtenerConfiguracionesIniciales() {
    ax.setAccion('obtenerConfiguracionesIniciales');
    ax.consumir();
}

/** Combo de períodos con el período abierto (estado 1) elegido. */
function onResponseObtenerConfiguracionesIniciales(data) {
    periodos = isEmpty(data) ? [] : data;
    var abierto = $.grep(periodos, function (p) {
        return p.estado == 1;
    })[0] || periodos[0];
    mxSelectOpciones('#cboPeriodo', $.map(periodos, function (p) {
        return {value: String(p.periodo_id), text: p.periodo};
    }), abierto ? String(abierto.periodo_id) : '');
    obtenerParticipantesXPeriodo();
}

function obtenerParticipantesXPeriodo() {
    var periodo = $('#cboPeriodo').val();
    loaderShow();
    ax.setAccion('obtenerParticipantesXPeriodo');
    ax.addParamTmp('periodoId', periodo);
    ax.consumir();
    ax.setAccion('obtenerComposicionPeriodo');
    ax.addParamTmp('periodoId', periodo);
    ax.consumir();
}

function periodoSeleccionado() {
    var id = $('#cboPeriodo').val();
    return $.grep(periodos, function (p) {
        return String(p.periodo_id) === String(id);
    })[0];
}

/** Evaluaciones que genera el registro según la composición del período (Configuración por período). */
function dibujarComposicionPeriodo(c) {
    if (isEmpty(c)) {
        $('#composicionPeriodo').html('');
        return;
    }
    var evaluaciones = ['Competencias (' + escaparHtml(c.potencial) + ')'];
    if (c.objetivos) {
        evaluaciones.unshift('Objetivos (objetivos operativos para operarios; los administrativos registran sus objetivos individuales)');
    }
    if (c.funciones) {
        evaluaciones.unshift('Funciones del puesto (las califica el líder directo en Ev. Desempeño &gt; Ev. Funciones)');
    }
    $('#composicionPeriodo').html(htmlAviso('', 'fa-info-circle', 'Desempeño del período: ' + escaparHtml(c.desempenio),
        'Al registrar participantes se habilitan: ' + evaluaciones.join('; ') + '.'));
}

function onResponseObtenerParticipantesXPeriodo(data) {
    participantes = prepararBusqueda(isEmpty(data) ? [] : data,
        ['nro_documento', 'nombres', 'usuario_cargo', 'usuario_categoria', 'empresa', 'area', 'sub_area']);
    cargarFiltrosUbicacion('#cboFiltroArea', '#cboFiltroSubArea', participantes);
    llenarFiltroEvaluaciones();
    dibujarAvisoEvaluaciones();
    dibujarParticipantes();
}

/** Filtro de evaluaciones: solo los estados que tiene el período, con su cantidad. */
function llenarFiltroEvaluaciones() {
    var cantidades = {};
    $.each(participantes, function (i, p) {
        cantidades[p.estado_evaluaciones] = (cantidades[p.estado_evaluaciones] || 0) + 1;
    });
    var opciones = [];
    $.each(ESTADOS_EVALUACIONES, function (clave, estado) {
        if (cantidades[clave]) {
            opciones.push({value: clave, text: estado.texto + ' (' + cantidades[clave] + ')'});
        }
    });
    mxSelectOpciones('#cboFiltroEvaluaciones', opciones, undefined, 'Todas las evaluaciones');
}

/**
 * Aviso de participantes sin evaluaciones: lo que falta configurar y el botón para generar las pendientes.
 * Mientras se generan evaluaciones no se muestra (su botón iniciaría otra generación).
 */
function dibujarAvisoEvaluaciones() {
    if (generacion !== null) {
        return;
    }
    var faltaConfigurar = contarEstadoEvaluaciones('FALTA_CONFIGURAR');
    var porGenerar = contarEstadoEvaluaciones('POR_GENERAR');
    var html = '';
    if (faltaConfigurar > 0) {
        html += htmlAviso('ambar', 'fa-exclamation-triangle', textoParticipantes(faltaConfigurar) + ' sin evaluaciones',
            'Falta configurar la evaluación de su puesto o nivel en Configuración &gt; Evaluaciones (puede traerlas con «Copiar de otro período»). ' +
            'Después genérelas aquí con «Generar evaluaciones».',
            '<div class="prp-aviso-acciones">' + botonVerEstado('FALTA_CONFIGURAR') + '</div>');
    }
    if (porGenerar > 0) {
        html += htmlAviso('', 'fa-cogs', textoParticipantes(porGenerar) + ' con evaluaciones por generar',
            (porGenerar === 1 ? 'Tiene' : 'Tienen') + ' evaluaciones configuradas que aún no se generan.',
            '<div class="prp-aviso-acciones"><button type="button" class="mx-btn primario chico" onclick="confirmarGenerarEvaluaciones()">' +
            '<i class="fa fa-cogs"></i> Generar evaluaciones (' + porGenerar + ')</button>' + botonVerEstado('POR_GENERAR') + '</div>');
    }
    $('#avisoEvaluaciones').html(html);
}

function botonVerEstado(estado) {
    return '<button type="button" class="mx-enlace" onclick="verEstadoEvaluaciones(\'' + estado + '\')">Ver participantes</button>';
}

function verEstadoEvaluaciones(estado) {
    mxSelectValor('#cboFiltroEvaluaciones', estado);
    dibujarParticipantes();
}

function contarEstadoEvaluaciones(estado) {
    return $.grep(participantes, function (p) {
        return p.estado_evaluaciones === estado;
    }).length;
}

function textoParticipantes(cantidad) {
    return cantidad + (cantidad === 1 ? ' participante' : ' participantes');
}

function dibujarParticipantes() {
    var lista = filtrarLista(participantes, {
        texto: textoBuscado('#txtBuscarParticipante'),
        area: $('#cboFiltroArea').val(),
        subArea: $('#cboFiltroSubArea').val(),
        estado: $('#cboFiltroEvaluaciones').val()
    });
    $('#lblTotalParticipantes').text(textoTotal(lista.length, participantes.length, 'participante', 'participantes'));
    if (tablaParticipantes) {
        tablaParticipantes.clear().rows.add(lista).draw();
        return;
    }
    tablaParticipantes = mxTabla('#tablaPRP', {
        "data": lista,
        "ordering": false,
        "language": $.extend({}, MX_IDIOMA_TABLA, {
            "sInfo": "Mostrando _START_ a _END_ de _TOTAL_ participantes",
            "sEmptyTable": "No hay participantes para mostrar"
        }),
        "columns": [
            {"data": "nombres", "render": function (data, type, row) {
                return htmlPersona(data, row.nro_documento);
            }},
            {"data": "usuario_cargo", "render": function (data, type, row) {
                return htmlTextoDetalle(data, row.empresa);
            }},
            {"data": "usuario_categoria", "render": function (data) {
                return htmlTextoDetalle(data);
            }},
            {"data": "area", "render": function (data, type, row) {
                return textoUbicacion(row);
            }},
            {"data": "estado_evaluaciones", "render": function (data, type, row) {
                return textoEstadoEvaluaciones(row);
            }},
            {"data": "estado", "render": function (data) {
                return data == 1 ? '<span class="mx-chip verde">Activo</span>' : '<span class="mx-chip">Inactivo</span>';
            }},
            {"data": "id", "className": "text-right", "render": function (data) {
                return '<button type="button" class="mx-btn-icono peligro" data-tip="Quitar del período" aria-label="Quitar del período" ' +
                    'onclick="eliminarUsuario(' + parseInt(data, 10) + ')"><i class="fa fa-user-times"></i></button>';
            }}
        ]
    });
}

/** Columna Evaluaciones: las asignadas o por qué no tiene (PRPNegocio::obtenerParticipantesXPeriodo). */
function textoEstadoEvaluaciones(row) {
    var estado = ESTADOS_EVALUACIONES[row.estado_evaluaciones];
    if (!estado) {
        return escaparHtml(row.evaluaciones);
    }
    var cantidad = parseInt(row.evaluaciones, 10) || 0;
    var texto = row.estado_evaluaciones === 'ASIGNADAS' ? cantidad + (cantidad === 1 ? ' asignada' : ' asignadas') : estado.texto;
    var ayuda = row.estado_evaluaciones === 'FALTA_CONFIGURAR' && !isEmpty(row.falta)
        ? 'Falta la ' + String(row.falta).toLowerCase() + ' de su puesto o nivel en Configuración > Evaluaciones.'
        : estado.ayuda;
    return '<span class="mx-chip ' + estado.clase + '" data-tip="' + escaparHtml(ayuda) + '">' + texto + '</span>';
}

/* 4. Registro de participantes (modal) ------------------------------------------------------------------------------ */
function nuevoParticipante() {
    $('#txtBuscarNoRegistrado').val('');
    $('#modalNuevoParticipante').modal('show');
    obtenerNoRegistradosXPeriodo();
}

function obtenerNoRegistradosXPeriodo() {
    loaderShow('#modalNuevoParticipante');
    ax.setAccion('obtenerNoRegistradosXPeriodo');
    ax.addParamTmp('periodoId', $('#cboPeriodo').val());
    ax.consumir();
}

function onResponseObtenerNoRegistradosXPeriodo(data) {
    var periodo = periodoSeleccionado();
    $('#modalEvaluacionesTitulo').html('<i class="fa fa-user-plus"></i> Registrar participantes' + (periodo ? ' · ' + escaparHtml(periodo.periodo) : ''));
    noRegistrados = prepararBusqueda(isEmpty(data.colaboradores) ? [] : data.colaboradores,
        ['nro_documento', 'usuario', 'cargo', 'categoria', 'empresa', 'area', 'sub_area', 'correo_electronico']);
    cargarFiltrosUbicacion('#cboModalArea', '#cboModalSubArea', noRegistrados);
    dibujarNoRegistrados();
}

/** pagina = false conserva la página de la tabla (al registrar uno a uno). */
function dibujarNoRegistrados(pagina) {
    var lista = filtrarLista(noRegistrados, {
        texto: textoBuscado('#txtBuscarNoRegistrado'),
        area: $('#cboModalArea').val(),
        subArea: $('#cboModalSubArea').val()
    });
    var alcance = alcanceRegistro();
    $('#lblTotalNoRegistrados').text(textoTotal(lista.length, noRegistrados.length, 'colaborador por registrar', 'colaboradores por registrar'));
    // "Registrar a todos" registra a los del filtro de área y sub-área (el servidor aplica el mismo filtro)
    $('#btnActivarTodos').prop('disabled', alcance.cantidad === 0).html('<i class="fa fa-users"></i> ' + (alcance.filtrado
        ? 'Registrar ' + textoColaboradores(alcance.cantidad) + (isEmpty(alcance.subAreaId) ? ' del área' : ' de la sub-área')
        : 'Registrar a todos (' + alcance.cantidad + ')'));
    if (tablaNoRegistrados) {
        tablaNoRegistrados.clear().rows.add(lista).draw(pagina !== false);
        return;
    }
    tablaNoRegistrados = mxTabla('#tablaNoRegistrados', {
        "data": lista,
        "ordering": false,
        "pageLength": 10,
        "lengthMenu": [10, 25, 50, 100],
        "language": $.extend({}, MX_IDIOMA_TABLA, {
            "sInfo": "Mostrando _START_ a _END_ de _TOTAL_ colaboradores",
            "sEmptyTable": "No hay colaboradores por registrar"
        }),
        "columns": [
            {"data": "id", "render": function (data) {
                return '<button type="button" class="mx-btn-icono" data-tip="Registrar en el período" aria-label="Registrar en el período" ' +
                    'onclick="activarUsuario(' + parseInt(data, 10) + ')"><i class="fa fa-user-plus mx-texto-verde"></i></button>';
            }},
            {"data": "usuario", "render": function (data, type, row) {
                return htmlPersona(data, row.nro_documento);
            }},
            {"data": "cargo", "render": function (data, type, row) {
                return htmlTextoDetalle(data, row.categoria);
            }},
            {"data": "area", "render": function (data, type, row) {
                return textoUbicacion(row);
            }}
        ]
    });
}

/** A quiénes registra «Registrar a todos»: los del filtro de área y sub-área (la búsqueda por texto no cuenta). */
function alcanceRegistro() {
    var areaId = $('#cboModalArea').val();
    var subAreaId = $('#cboModalSubArea').val();
    var cantidad = filtrarLista(noRegistrados, {area: areaId, subArea: subAreaId}).length;
    var filtrado = !isEmpty(areaId) || !isEmpty(subAreaId);
    return {
        areaId: areaId,
        subAreaId: subAreaId,
        cantidad: cantidad,
        filtrado: filtrado,
        texto: !filtrado ? 'a todos los colaboradores (' + cantidad + ')'
            : textoColaboradores(cantidad) + (isEmpty(subAreaId)
                ? ' del área ' + nombreUbicacion(noRegistrados, 'area_id', 'area', areaId)
                : ' de la sub-área ' + nombreUbicacion(noRegistrados, 'sub_area_id', 'sub_area', subAreaId))
    };
}

/** «al colaborador» / «a los N colaboradores». */
function textoColaboradores(cantidad) {
    return cantidad === 1 ? 'al colaborador' : 'a los ' + cantidad + ' colaboradores';
}

function activarUsuario(id) {
    registrandoId = id;
    loaderShow('#modalNuevoParticipante');
    ax.setAccion('activarUsuario');
    ax.addParamTmp('usuarioId', id);
    ax.addParamTmp('periodoId', $('#cboPeriodo').val());
    ax.consumir();
}

/** Registrado uno a uno: sale de la lista del modal (que sigue abierto para registrar a otros) y se recarga el período. */
function onResponseActivarUsuario() {
    loaderClose();
    var colaborador = $.grep(noRegistrados, function (c) {
        return String(c.id) === String(registrandoId);
    })[0];
    noRegistrados = $.grep(noRegistrados, function (c) {
        return c !== colaborador;
    });
    registrandoId = null;
    cargarFiltrosUbicacion('#cboModalArea', '#cboModalSubArea', noRegistrados);
    dibujarNoRegistrados(false);
    mxToast(escaparHtml(colaborador ? colaborador.usuario : 'El colaborador') + ' quedó registrado con sus evaluaciones.');
    obtenerParticipantesXPeriodo();
}

function activarTodosUsuarios() {
    var periodo = $('#cboPeriodo').val();
    var alcance = alcanceRegistro();
    if (alcance.cantidad === 0 || hayTandaEnServidor()) {
        return;
    }
    mxConfirmar({
        // El título de la confirmación es HTML: el nombre del área o sub-área va escapado
        titulo: '¿Registrar ' + escaparHtml(alcance.texto) + '?',
        texto: 'Se registrarán como participantes del período y se generarán sus evaluaciones; se les enviará el aviso por correo.',
        boton: 'Sí, registrar'
    }).then(function (confirmado) {
        if (!confirmado) {
            return;
        }
        $('#modalNuevoParticipante').modal('hide');
        iniciarGeneracion(periodo, true);
        mostrarAvanceGeneracion('Registrando participantes', 'Registrando ' + alcance.texto + ' en el período...');
        consumirGeneracion('activarTodosUsuarios', {periodoId: periodo, areaId: alcance.areaId, subAreaId: alcance.subAreaId});
    });
}

function onResponseActivarTodosUsuarios(data) {
    if (!generacionEnPantalla()) {
        return;
    }
    // Los participantes ya quedaron registrados; ahora se generan sus evaluaciones por tandas
    generacion.registrando = false;
    generacion.registrados = isEmpty(data) ? 0 : (parseInt(data[0]['vout_registrados'], 10) || 0);
    pedirTandaEvaluaciones();
}

/* 5. Generación de evaluaciones por tandas -------------------------------------------------------------------------
 * El servidor genera las evaluaciones de hasta 25 participantes por llamada y responde cuántos generó (cantidad) y
 * cuántos faltan (restantes); se vuelve a llamar mientras resultado = CONTINUAR. Cada tanda queda grabada: si el
 * proceso se interrumpe, «Generar evaluaciones» continúa con los que faltan. El avance se ve en #avanceGeneracion
 * (mxAvance) y queda con el resultado al terminar.
 * Cada petición de la generación lleva su propio Ajaxp ligado a ella (consumirGeneracion): una respuesta o un error que
 * llega cuando ya hay otra generación, o cuando se salió de la pantalla, se ignora. Mientras una tanda siga en el
 * servidor (aunque se haya salido y vuelto) no se inicia otra: dos a la vez podrían generar dos veces lo mismo. */

/** Botón «Generar evaluaciones»: participantes ya registrados con evaluaciones por generar. */
function confirmarGenerarEvaluaciones() {
    if (hayTandaEnServidor()) {
        return;
    }
    var porGenerar = contarEstadoEvaluaciones('POR_GENERAR');
    var les = porGenerar === 1 ? 'le' : 'les';
    mxConfirmar({
        titulo: '¿Generar las evaluaciones de ' + textoParticipantes(porGenerar) + '?',
        texto: 'Se ' + les + ' asignarán sus evaluaciones del período y se ' + les + ' enviará el aviso por correo.',
        boton: 'Sí, generar'
    }).then(function (confirmado) {
        if (confirmado) {
            iniciarGeneracion($('#cboPeriodo').val(), false);
            pedirTandaEvaluaciones();
        }
    });
}

/**
 * Una sola generación a la vez: se ocultan los avisos (con su botón «Generar») y se bloquea el registro.
 * registrando: empieza registrando participantes («Registrar a todos») antes de generar sus evaluaciones.
 */
function iniciarGeneracion(periodoId, registrando) {
    generacion = {periodoId: periodoId, registrando: registrando === true, registrados: null, procesados: 0, total: null, avance: null};
    $('#avisoEvaluaciones').empty();
    $('#btnNuevo').prop('disabled', true);
}

/** La generación sigue en esta pantalla; si se salió de ella (ya no está #avanceGeneracion), se da por terminada. */
function generacionEnPantalla() {
    if (generacion !== null && !$('#avanceGeneracion').length) {
        generacion = null;
    }
    return generacion !== null;
}

/** Petición de la generación con su propio Ajaxp: su respuesta o su error solo cuentan para la generación que la pidió. */
function consumirGeneracion(accion, parametros) {
    var pedida = generacion;
    var peticion = new Ajaxp(URL_EXECUTECONTROLLER, 'POST', 'JSON', function (response) {
        if (pedida === generacion && generacionEnPantalla()) {
            successTalent(response);
        }
    }, $.extend({}, ax.getParam()));
    peticion.addEventListener('onError', function () {
        if (pedida === generacion && generacionEnPantalla()) {
            onErrorGeneracion();
        }
    });
    peticion.setAccion(accion);
    $.each(parametros, function (clave, valor) {
        peticion.addParamTmp(clave, valor);
    });
    peticion.consumir();
}

/**
 * Cuenta las peticiones de registro y de tandas que siguen en el servidor. Se instala una sola vez por ventana: sobrevive
 * a salir y volver a la pantalla. Es un contador (no un sí/no) porque jQuery avisa el fin de una tanda después de que su
 * respuesta ya pidió la siguiente.
 */
function vigilarTandasEnServidor() {
    if (window.prpVigilaTandas) {
        return;
    }
    window.prpVigilaTandas = true;
    window.prpTandasEnServidor = 0;
    var esTanda = new RegExp('(^|&)' + PARAM_ACCION_NAME + '=(registrarEvaluaciones|activarTodosUsuarios)(&|$)');
    $(document).ajaxSend(function (e, xhr, opciones) {
        if (esTanda.test(opciones.data)) {
            window.prpTandasEnServidor++;
        }
    }).ajaxComplete(function (e, xhr, opciones) {
        if (esTanda.test(opciones.data)) {
            window.prpTandasEnServidor = Math.max(0, window.prpTandasEnServidor - 1);
        }
    });
}

function hayTandaEnServidor() {
    if (window.prpTandasEnServidor > 0) {
        mxToast('Todavía se está grabando una tanda anterior; intente de nuevo en unos segundos.', 'warning');
        return true;
    }
    return false;
}

function finalizarGeneracion() {
    generacion = null;
    $('#btnNuevo').prop('disabled', false);
    obtenerParticipantesXPeriodo();
}

function pedirTandaEvaluaciones() {
    var registrados = generacion.registrados === null ? ''
        : textoParticipantes(generacion.registrados) + (generacion.registrados === 1 ? ' registrado. ' : ' registrados. ');
    mostrarAvanceGeneracion('Generando evaluaciones', generacion.total === null
        ? registrados + 'Preparando la lista de participantes...'
        : 'Se asignan sus evaluaciones del período y se les envía el aviso por correo.');
    consumirGeneracion('registrarEvaluaciones', {periodoId: generacion.periodoId});
}

/**
 * Tarjeta de avance: se dibuja una vez y cada tanda anima el contador, el anillo y la barra. Recibe el foco al aparecer
 * (el botón que la inició desaparece) y, al cerrarla, el foco vuelve a «Registrar participantes».
 */
function mostrarAvanceGeneracion(titulo, texto) {
    if (!generacion.avance || !generacion.avance.activo()) {
        generacion.avance = mxAvance('#avanceGeneracion', {
            unidad: 'participantes',
            nota: 'No cierre esta pantalla hasta que termine.',
            avisarAlSalir: true,
            alCerrar: function () {
                $('#btnNuevo').focus();
            }
        });
        $('#avanceGeneracion .mx-avance').attr('tabindex', '-1').focus();
    }
    generacion.avance.actualizar({titulo: titulo, texto: texto, actual: generacion.procesados, total: generacion.total});
}

function onResponseRegistrarEvaluaciones(data) {
    if (!generacionEnPantalla()) {
        return;
    }
    if (isEmpty(data) || isEmpty(data.resultado)) {
        swal('Error', 'No se pudo generar las evaluaciones. Vuelva a intentarlo con «Generar evaluaciones».', 'error');
        onErrorGeneracion();
        return;
    }
    var cantidad = parseInt(data.cantidad, 10) || 0;
    generacion.procesados += cantidad;
    generacion.total = generacion.procesados + (parseInt(data.restantes, 10) || 0);
    // Sin avance en la tanda no se vuelve a llamar (evita repetir sin fin si el servidor no pudo generar)
    if (data.resultado === 'CONTINUAR' && cantidad > 0) {
        pedirTandaEvaluaciones();
        return;
    }
    var resumen = resumenGeneracion(data);
    if (generacion.avance) {
        // La última tanda también llega a la tarjeta (con una sola tanda, sin esto no habría contador)
        generacion.avance.actualizar({actual: generacion.procesados, total: generacion.total});
        generacion.avance.terminar(textoFinGeneracion(resumen), resumen.generados > 0 ? 'Evaluaciones generadas' : 'Proceso terminado');
    }
    mostrarResumenGeneracion(resumen);
    finalizarGeneracion();
}

/** Error al registrar o generar: se detiene el avance y se recarga la lista (lo ya grabado se conserva). */
function onErrorGeneracion() {
    if (generacionEnPantalla()) {
        if (generacion.avance) {
            generacion.avance.detener(generacion.registrando
                ? 'No se completó el registro de participantes. Revise la lista y vuelva a intentarlo con «Registrar participantes».'
                : 'Se detuvo por un error. Lo ya generado se conserva: continúe con «Generar evaluaciones».',
                generacion.registrando ? 'Registro detenido' : 'Generación detenida');
        }
        finalizarGeneracion();
    }
}

/**
 * Resultado de la generación. Se revisan los participantes del período que no tenían evaluaciones (sp_prp_pendientesEvaluacion)
 * y cada uno queda en un grupo: se le generaron (generados), participa solo con funciones (operarios a los que el período
 * no evalúa competencias ni objetivos) o falta configurar su evaluación (faltan, por evaluación y categoría). Los tres
 * suman los revisados; solo_funciones y sin_configuracion son los que quedaron sin evaluaciones al terminar.
 */
function resumenGeneracion(data) {
    var faltan = data.sin_configuracion || [];
    var sinConfigurar = 0;
    $.each(faltan, function (i, g) {
        sinConfigurar += parseInt(g.colaboradores, 10) || 0;
    });
    var soloFunciones = parseInt(data.solo_funciones, 10) || 0;
    return {
        registrados: generacion.registrados,
        generados: generacion.procesados,
        soloFunciones: soloFunciones,
        sinConfigurar: sinConfigurar,
        faltan: faltan,
        revisados: generacion.procesados + soloFunciones + sinConfigurar
    };
}

/** Texto final de la tarjeta de avance (queda a la vista al cerrar el resumen). */
function textoFinGeneracion(resumen) {
    var texto = resumen.generados > 0
        ? 'Se generaron las evaluaciones de ' + textoParticipantes(resumen.generados) + ' y se ' +
          (resumen.generados === 1 ? 'le' : 'les') + ' envió el aviso por correo.'
        : 'No se generaron evaluaciones nuevas.';
    if (resumen.sinConfigurar > 0) {
        texto += ' ' + textoParticipantes(resumen.sinConfigurar) + (resumen.sinConfigurar === 1 ? ' queda' : ' quedan') +
            ' sin evaluaciones hasta configurarlas.';
    }
    return texto;
}

/** Resumen final: cuántos se revisaron y cómo quedaron (los grupos suman el total), con lo que falta hacer. */
function mostrarResumenGeneracion(resumen) {
    var introduccion = [];
    if (resumen.registrados !== null) {
        introduccion.push('Se registraron <b>' + textoParticipantes(resumen.registrados) + '</b> en el período.');
    }
    if (resumen.revisados === 0) {
        introduccion.push('No había participantes del período sin evaluaciones.');
    } else if (resumen.registrados === null) {
        introduccion.push(resumen.revisados === 1 ? 'Se revisó <b>1 participante</b> del período que no tenía evaluaciones.'
            : 'Se revisaron <b>' + textoParticipantes(resumen.revisados) + '</b> del período que no tenían evaluaciones.');
    } else if (resumen.revisados > resumen.registrados) {
        introduccion.push('Junto con los que ya estaban en el período sin evaluaciones, se revisaron <b>' + textoParticipantes(resumen.revisados) + '</b>.');
    } else if (resumen.revisados < resumen.registrados) {
        // sp_prp_pendientesEvaluacion deja fuera a los que no tienen nivel (categoria) o están inactivos
        introduccion.push('Se revisaron <b>' + resumen.revisados + '</b> de ellos: los demás no tienen nivel o están inactivos.');
    }
    if (resumen.revisados > 0) {
        introduccion.push(resumen.revisados === 1 ? 'Así quedó:' : 'Así quedaron sus evaluaciones:');
    }
    var desglose = mxDesglose([
        {cantidad: resumen.generados, color: 'verde', icono: 'fa-check', titulo: 'con evaluaciones generadas',
            texto: 'Se les asignaron sus evaluaciones del período y se les envió el aviso por correo.'},
        {cantidad: resumen.soloFunciones, color: 'azul', icono: 'fa-info', titulo: 'solo con evaluación de funciones',
            texto: 'Son operarios y, según la configuración del período, no llevan evaluación de competencias ni de objetivos: ' +
                'participan solo con la evaluación de funciones. No requiere acción.'},
        {cantidad: resumen.sinConfigurar, color: 'ambar', icono: 'fa-exclamation', titulo: 'sin evaluaciones: falta configurarlas',
            texto: 'Falta la evaluación de su puesto o de su nivel en Configuración > Evaluaciones (o no tiene preguntas):',
            detalle: htmlFaltaConfigurar(resumen.faltan)}
    ]);
    mxMensaje({
        titulo: resumen.sinConfigurar > 0 ? 'Proceso terminado con pendientes' : 'Proceso terminado',
        html: '<p>' + introduccion.join(' ') + '</p>' + desglose,
        tipo: resumen.sinConfigurar > 0 ? 'warning' : 'success',
        ancho: 620
    });
}

/** Qué evaluación falta, por nivel y con sus puestos, y los pasos para generarlas después. */
function htmlFaltaConfigurar(faltan) {
    if (faltan.length === 0) {
        return '';
    }
    var items = $.map(faltan, function (g) {
        var cantidad = parseInt(g.colaboradores, 10) || 0;
        return '<li><b>' + escaparHtml(g.evaluacion) + '</b> · nivel <b>' + escaparHtml(g.categoria) + '</b>' +
            '<span class="mx-chip ambar">' + textoParticipantes(cantidad) + '</span>' +
            '<small title="' + escaparHtml((g.puestos || []).join(', ')) + '">Puestos: ' + escaparHtml(resumirPuestos(g.puestos)) + '</small></li>';
    });
    return '<ul class="mx-desglose-detalle">' + items.join('') + '</ul>' +
        '<div class="mx-desglose-pasos"><b>Qué hacer</b><ol>' +
        '<li>Cree esas evaluaciones en Configuración &gt; Evaluaciones: la del nivel sirve para todos sus puestos ' +
        '(o tráigalas con «Copiar de otro período»).</li>' +
        '<li>Vuelva a esta pantalla y pulse «Generar evaluaciones»: se generan solo las que faltan.</li></ol></div>';
}

function resumirPuestos(puestos) {
    var lista = puestos || [];
    return lista.length <= 3 ? lista.join(', ') : lista.slice(0, 3).join(', ') + ' y ' + (lista.length - 3) + ' puestos más';
}

/* 6. Quitar participante -------------------------------------------------------------------------------------------- */
function eliminarUsuario(id) {
    var periodo = $('#cboPeriodo').val();
    var participante = $.grep(participantes, function (p) {
        return String(p.id) === String(id);
    })[0];
    mxConfirmar({
        titulo: '¿Quitar al participante del período?',
        texto: (participante ? participante.nombres + ': se' : 'Se') + ' eliminarán sus evaluaciones de competencias y objetivos asignadas.',
        boton: 'Sí, quitar',
        peligro: true
    }).then(function (confirmado) {
        if (!confirmado) {
            return;
        }
        loaderShow();
        ax.setAccion('eliminarUsuario');
        ax.addParamTmp('usuarioId', id);
        ax.addParamTmp('periodoId', periodo);
        ax.consumir();
    });
}

function onResponseEliminarUsuario(data) {
    if (!isEmpty(data) && data[0]['vout_exito'] * 1 == 1) {
        mxToast('Se quitó al participante del período.');
        obtenerParticipantesXPeriodo();
    } else {
        mostrarError('Ocurrió un error');
    }
}

/* 7. Filtros: búsqueda, área y sub-área (opciones tomadas de la lista: solo las que tienen personas) ----------------- */
/** Texto normalizado para la búsqueda de cada fila. */
function prepararBusqueda(lista, campos) {
    $.each(lista, function (i, fila) {
        fila.busqueda = mxNormalizar($.map(campos, function (campo) {
            return fila[campo] || '';
        }).join(' '));
    });
    return lista;
}

function textoBuscado(selector) {
    return mxNormalizar($.trim($(selector).val()));
}

function filtrarLista(lista, filtro) {
    return $.grep(lista, function (c) {
        return (isEmpty(filtro.texto) || c.busqueda.indexOf(filtro.texto) !== -1)
            && (isEmpty(filtro.area) || String(c.area_id) === String(filtro.area))
            && (isEmpty(filtro.subArea) || String(c.sub_area_id) === String(filtro.subArea))
            && (isEmpty(filtro.estado) || c.estado_evaluaciones === filtro.estado);
    });
}

/** Llena área y sub-área conservando lo elegido si sigue disponible. */
function cargarFiltrosUbicacion(comboArea, comboSubArea, lista) {
    mxSelectOpciones(comboArea, opcionesUbicacion(lista, 'area_id', 'area', 'empresa', null), undefined, 'Todas las áreas');
    llenarSubAreas(comboArea, comboSubArea, lista);
}

/** Sub-áreas del área elegida (todas si no hay área); valor '' las deja en «Todas». */
function llenarSubAreas(comboArea, comboSubArea, lista, valor) {
    mxSelectOpciones(comboSubArea, opcionesUbicacion(lista, 'sub_area_id', 'sub_area', 'area', $(comboArea).val()), valor, 'Todas las sub-áreas');
}

/**
 * Opciones {value, text} sin repetir y ordenadas por nombre; con areaId, solo las sub-áreas de esa área.
 * Un nombre repetido (la misma área en dos empresas, la misma sub-área en dos áreas) lleva el detalle para distinguirlo.
 */
function opcionesUbicacion(lista, campoId, campoNombre, campoDetalle, areaId) {
    var vistas = {};
    var veces = {};
    var opciones = [];
    $.each(lista, function (i, c) {
        if (isEmpty(c[campoId]) || vistas[c[campoId]] || (!isEmpty(areaId) && String(c.area_id) !== String(areaId))) {
            return;
        }
        vistas[c[campoId]] = true;
        var nombre = c[campoNombre] || 'Sin nombre';
        veces[nombre] = (veces[nombre] || 0) + 1;
        opciones.push({value: String(c[campoId]), text: nombre, detalle: c[campoDetalle]});
    });
    $.each(opciones, function (i, o) {
        if (veces[o.text] > 1 && !isEmpty(o.detalle)) {
            o.text += ' · ' + o.detalle;
        }
    });
    return opciones.sort(function (a, b) {
        return a.text.localeCompare(b.text);
    });
}

function nombreUbicacion(lista, campoId, campoNombre, id) {
    var fila = $.grep(lista, function (c) {
        return String(c[campoId]) === String(id);
    })[0];
    return fila ? fila[campoNombre] : '';
}

/* 8. Celdas ---------------------------------------------------------------------------------------------------------- */
function htmlPersona(nombre, documento) {
    return '<div class="mx-celda-principal">' + escaparHtml(nombre || '') + '</div><small class="mx-texto-tenue">' + escaparHtml(documento || '') + '</small>';
}

function htmlTextoDetalle(texto, detalle) {
    return (isEmpty(texto) ? '<span class="mx-texto-tenue">-</span>' : escaparHtml(texto)) +
        (isEmpty(detalle) ? '' : '<br><small class="mx-texto-tenue">' + escaparHtml(detalle) + '</small>');
}

function textoUbicacion(fila) {
    return escaparHtml(fila.area || 'Sin área') + (isEmpty(fila.sub_area) ? '' : '<br><small class="mx-texto-tenue">' + escaparHtml(fila.sub_area) + '</small>');
}

function htmlAviso(clase, icono, titulo, texto, pie) {
    return '<div class="mx-aviso ' + clase + '"><i class="fa ' + icono + '"></i><div><b>' + titulo + '</b>' + texto + (pie || '') + '</div></div>';
}

function textoTotal(mostrados, total, singular, plural) {
    return mostrados === total ? total + ' ' + (total === 1 ? singular : plural) : mostrados + ' de ' + total + ' ' + plural;
}
