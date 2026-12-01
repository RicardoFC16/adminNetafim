
$(document).ready(function () {
    select2.iniciar();
    loaderShow("#reporteInmediatoContenedor");
    ax.setSuccess("successTalent");
    obtenerConfiguracionesIniciales();
    // Para el modal de visualizar el resultado de la evaluacion de objetivos de tanto como Jefe / Asignado
    $('#modalEvaluacion').on('show.bs.modal', function () {
        // Reiniciar la pestaña "Jefe"
        $('#li-active').addClass('active').siblings().removeClass('active');
        $('.tab-pane').removeClass('active in');
        $('#jefe').addClass('active in');
    });
});
function successTalent(response) {
    if (response.status == 'ok') {
        if (response.data == null)
            response.data = [];
        switch (response[PARAM_ACCION_NAME]) {
            case 'obtenerConfiguracionesIniciales':
                onResponseObtenerConfiguracionesIniciales(response.data);
                loaderClose();
                break;
            case 'obtenerReporteXPeriodoRRHH':
                onResponseObtenerReporteXPeriodoRRHH(response.data);
                loaderClose();
                break;
            case 'guardarComentario':
                onResponseGuardarComentario(response.data);
                loaderClose();
                break;
            case 'obtenerConfiguracionesVisualizar':
                onResponseObtenerConfiguracionesVisualizar(response.data);
                loaderClose();
                break;
            case 'obtenerConfiguracionesVisualizarPotencialOperarios':
                onResponseObtenerConfiguracionesVisualizarPotencialOperarios(response.data);
                loaderClose();
                break;
            case 'obtenerConfiguracionesVisualizarPeriodoPrueba':
                onResponseObtenerConfiguracionesVisualizarPeriodoPrueba(response.data);
                loaderClose();
                break;
            case 'reporteObtenerNineBox':
                onResponseReporteObtenerNineBox(response.data);
                loaderClose();
                break;
            case 'obtenerReporteXPeriodoInmediatoRRHH':
                onResponseObtenerReporteXPeriodoInmediatoRRHH(response.data);
                loaderClose();
                break;
            case 'obtenerReporteXPeriodoTotalRRHH':
                onResponseObtenerReporteXPeriodoTotalRRHH(response.data);
                loaderClose();
                break;
            case 'visualizarEvaluacionObjetivoDetalles':
                onResponsevisualizarEvaluacionObjetivoDetalles(response.data);
                loaderClose();
                break;
            case 'exportarExcelTalentoHumano':
                loaderClose();
                archivo = response.data;
                location.href = URL_BASE + "util/formatos/" + archivo;
                break;
        }
    }
}
function obtenerConfiguracionesIniciales() {
    loaderShow();
    ax.setAccion('obtenerConfiguracionesIniciales');
    ax.consumir();
}

function onResponseObtenerConfiguracionesIniciales(data) {
    // Filtro de posiciones estratégicas: solo Talento Humano
    $('#filtroEstrategica').toggleClass('mx-oculto', !data.posicionesEstrategicas);

    if (!isEmpty(data.area)) {
        select2.cargarSeleccione('cboArea', data.area, 'id', ['descripcion'], 'Seleccione área');
        select2.asignarValor('cboArea', -1);

    }
    if (!isEmpty(data.sub_area)) {
        select2.cargarSeleccione('cboSubArea', data.sub_area, 'id', ['descripcion'], 'Seleccione sub área');
        select2.asignarValor('cboSubArea', -1);

    }

    if (!isEmpty(data.colaboradores)) {
        select2.cargarSeleccione('cboColaborador', data.colaboradores, 'id', ['nombres'], 'Seleccione colaborador');
        select2.asignarValor('cboColaborador', -1);

    }

    if (!isEmpty(data.estadosDesempeño)) {
        select2.cargarSeleccione('cboEstadoDesempeño', data.estadosDesempeño, 'id', ['descripcion'], 'Seleccione estado');

        // select2.asignarValor('cboEstadoDesempeño', -1);

    }
    if (!isEmpty(data.estadosPotencial)) {
        $('#cboEstadoDesempeño').append('<option value="-2">EVALUACIÓN NO INICIADA </option>');

        select2.cargarSeleccione('cboEstadoPotencial', data.estadosPotencial, 'id', ['descripcion'], 'Seleccione estado');
        // select2.asignarValor('cboEstadoPotencial', -1);

    }
    cargarEstadosFuncion(data.estadosFuncion);

    var periodoActivo;
    if(data.periodo){
        $.each(data.periodo, (i, item) => {
            if (item.estado * 1 == 1) {
                periodoActivo = item.periodo_id;
            }
        })
        rrRegistrarPeriodos(data.periodo);
        select2.cargarSeleccione('cboPeriodo', data.periodo, 'periodo_id', ['periodo'], 'Seleccione periodo');
        select2.asignarValor('cboPeriodo', periodoActivo);
    
        obtenerReporteXPeriodoRRHH();
    }
   
}



function obtenerReporteXPeriodoRRHH() {
    var periodo = select2.obtenerValor('cboPeriodo');
    if(isEmpty(periodo)){
        mostrarAdvertencia('No se encontró un periodo activo');
        return;
    }
    rrAplicarTitulos(periodo);
    var areaId = select2.obtenerValor('cboArea');
    var subAreaId = select2.obtenerValor('cboSubArea');
    var colaboradorId = select2.obtenerValor('cboColaborador');
    // ESTADO DESEMPEÑO Y POTENCIAL

    // var estadoDesempeñoId = select2.obtenerValor('cboEstadoDesempeño');
    // var estadoPotencialId = select2.obtenerValor('cboEstadoPotencial');

    var estadoDesempeñoId = $('#cboEstadoDesempeño').val();
    var estadoPotencialId = $('#cboEstadoPotencial').val();
    loaderShow();
    ax.setAccion('obtenerReporteXPeriodoRRHH');
    ax.addParamTmp('periodoId', periodo);
    ax.addParamTmp('areaId', areaId);
    ax.addParamTmp('subAreaId', subAreaId);
    ax.addParamTmp('colaboradorId', colaboradorId);
    ax.addParamTmp('estadoDesempeñoId', estadoDesempeñoId == null ? -1 : estadoDesempeñoId);
    ax.addParamTmp('estadoPotencialId', estadoPotencialId == null ? -1 :estadoPotencialId);
    ax.addParamTmp('estadoFuncion', estadosFuncionElegidos());
    ax.addParamTmp('estrategica', soloPosicionesEstrategicas());
    ax.consumir();
}

/** 1 si se pidió solo a quienes ocupan un puesto estratégico (el servidor valida el perfil). */
function soloPosicionesEstrategicas() {
    return $('#chkEstrategica').is(':checked') ? 1 : 0;
}

/**
 * Filtro "Funciones del puesto": estados de la evaluación de funciones que envía el servidor (con "Por calibrar" solo
 * si la calibración es obligatoria), con los mismos nombres que la columna Estado (EF_ESTADOS, visor_funcion.js).
 */
function cargarEstadosFuncion(estados) {
    var $combo = $('#cboEstadoFuncion').empty();
    $.each(estados || [], function (i, codigo) {
        var estado = (window.EF_ESTADOS || {})[codigo];
        $combo.append($('<option>').val(codigo).text(estado ? estado.texto : codigo));
    });
}

/** Estados de funciones elegidos, separados por coma; -1 = todos. */
function estadosFuncionElegidos() {
    var elegidos = $('#cboEstadoFuncion').val();
    return isEmpty(elegidos) ? -1 : elegidos.join(',');
}



function onResponseObtenerReporteXPeriodoRRHH(data) {
    var visualizar = '';
    var reportePDF = '';
    var reporteInmediato = '';
    var reporteTotal = '';
    var comentario = '';
    if (!isEmpty(data)) {
        $('#tablaEvaluaciones').dataTable({
            //        "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">',
            "data": data,
            "order": [0, "asc"],
            "columns": [
                { "data": "cod_ad", "width": "120px", "sClass": "text-center" },
                { "data": "cargo_descripcion", "width": "120px", "sClass": "text-center" },
                { "data": "evaluacion_desempenio_id", "width": "110px", "sClass": "text-center" },
                { "data": "evaluacion_potencial_id", "width": "130px", "sClass": "text-center" },
                {"data": "usuario_jefe_nombre", "width": "80px", "sClass": "text-center"},
                {"data": "usuario_asignado_nombre", "width": "80px", "sClass": "text-center"},
                { "data": "estado_evaluacion", "defaultContent": "", "width": "150px", "sClass": "text-left" },

                { "data": "evaluacion_desempenio_id", "width": "90px", "sClass": "text-center" }
            ],
            "columnDefs": [
                {
                    "render": (data, type, row) => {
                        // Resultado calculado en el servidor segun la composicion del periodo
                        if (rrSinMatriz(row)) {
                            // Operario sin evaluación de competencias en el período: no se ubica en la matriz
                            return rrTextoSinMatriz();
                        }
                        if (row.resultado_completo) {
                            visualizar = '<form target="_blank" action="vistas/com/reporte/reporteInmediatoPDF.php" method="post">' +
                                ' <a onclick="visualizar(' + rrValor(row.valor_desempenio) + ',' + rrValor(row.valor_potencial) + ')\n\
                                "class="accionVisualizar" title="Visualizar"><i class="fa fa fa-search"></i></a>';

                            reportePDF = '<a onclick="parentNode.submit();"\n\" class="accionEliminar" title="Reporte PDF"><i class="fa fa-file-pdf-o"></i></a>' +
                                '<input type="hidden" name="anio" value="' + row.periodo + '"/>' +
                                '<input type="hidden" name="cod_ad" value="' + row.cod_ad + '"/>' +
                            '<input type="hidden" name="usuario_id" value="' + (row.usuario_id || '') + '"/>' +
                            '<input type="hidden" name="periodo_id" value="' + (typeof rrPeriodoActual !== 'undefined' && rrPeriodoActual ? rrPeriodoActual.periodo_id : '') + '"/>' +
                                '<input type="hidden" name="evaluacion_valor" value="' + formatearNumeroPorCantidadDecimales(rrValor(row.valor_desempenio), 2) + '"/>' +
                                '<input type="hidden" name="prp_valor" value="' + formatearNumeroPorCantidadDecimales(rrValor(row.valor_potencial), 2) + '"/>';
                            '</form>';
                        } else {
                            // return '<i style="color:#E9D832;" class="fa fa-warning "></i> Evaluación pendiente';
                            return '';
                        }


                        if (row.bandera_jefe * 1 != 0) {
                            reporteInmediato = '<a class="accionInmediato" title="Reporte inmediato" onclick="obtenerReporteInmediato(' + row.usuario_id + ',1)"><i class="fa fa-user"></i></a>';
                        } else {
                            reporteInmediato = '';
                        }

                        if (row.bandera_gerente * 1 != 0) {
                            reporteTotal = '<a class="accionTotal" title="Reporte total" onclick="obtenerReporteTotal(' + row.usuario_id + ',1)"> <i class="fa fa-users"></i> </a>';
                        } else {
                            reporteTotal = '';
                        }



                        return visualizar + ' ' + reportePDF + ' ' + reporteInmediato + ' ' + reporteTotal;



                    },
                    "targets": 7
                },
                {
                    "render": (data, type, row) => {
                        // Estado de cada evaluacion del periodo (objetivos y/o funciones, y competencias)
                        return rrEstadosEvaluacion(row);
                    },
                    "targets": 6
                },
                // {
                //     "render": (data, type, row) => {
                //         if (!isEmpty(row.evaluacion_potencial_id) || !isEmpty(row.evaluacion_desempenio_id   ) ) {

                //             comentario = '<a class="accionComentar" onClick="prepareComentar(' + row.evaluacion_desempenio_id + ')" title="comentar"><i class="fa fa-weixin"></i></a>';
                //             if (!isEmpty(data)) {
                //                 comentario = '<a class="accionComentar" onClick="prepareComentar(' + row.evaluacion_desempenio_id + ',\''+ row.comentario + '\')" title="comentar">' + data + '</a>';
                //             }
                //         } else {
                //             comentario = '<i style="color:#E9D832;" class="fa fa-warning "></i> Evaluación pendiente';
                //         }
                //         return comentario;
                //     },
                //     "targets": 4
                // },

                {
                    "render": (data, type, row) => {
                        return rrCeldaDesempenio(row, data, rrDesempenio(row));
                        // return '<a class="accionEditar" onclick="visualizarEvaluacionObjetivoDetalles(' + data + ',' + row.suma_valor_desempenio + ')">' + formatearNumeroPorCantidadDecimales(row.suma_valor_desempenio, 2) + '</a>';
                    },
                    "targets": 2
                },
                {
                    "render": (data, type, row) => {
                        if (row.categoria_id != 4) {
                           
                            // return `
                            //         <a class="accionEditar"   onclick="visualzarEvaluacion(${row.evaluacion_asignada_id})">
                            //             ${formatearNumeroPorCantidadDecimales(potencial, 2)} / 20.00<br>
                            //             <br>20%<span class="label label-inverse">= 16% Jefe + 4% Asig</span>
                            //             <strong style=" font-size: 14px; ">Distribución:</strong><br>
                            //             <span style=" font-size: 12px; "> <i  class="ion-android-social-user"></i>  Jefe: ${formatearNumeroPorCantidadDecimales((valorPotencial * 0.8), 2)} / 20.00 (16%)</span><br>
                            //             <span style=" font-size: 12px; "> <i  class="ion-android-social"></i> Asignado: ${formatearNumeroPorCantidadDecimales( (valorPotencialDesignado * 0.2), 2)} / 20.00 (4%)</span>
                            //         </a>
                            //     `;
                                return `
                                <a class=""   onclick="visualzarEvaluacion(${row.evaluacion_asignada_id})">
                                    <strong>${rrPotencial(row)}</strong>${rrDetallePotencial(row)}
                                </a>
                            `;
                        } else {
                            return `
                            <a class=""   onclick="visualzarEvaluacionPotencial(${data})">
                                    <strong>${rrPotencial(row)}</strong>${rrDetallePotencial(row)}
                            </a>`;
                        }
                    
                    },
                    "targets": 3
                },
                //                {
                //                    "render": (data, type, row) => {
                //                        return '<a class="accionEditar" onclick="visualzarEvaluacionPeriodoPrueba(' + data + ')">' + formatearNumeroPorCantidadDecimales(row.suma_valor_periodo_prueba * 100 / (row.cantidad_preguntas_periodo_prueba * 4), 2) + '</a>';
                //                    },
                //                    "targets": 3
                //                }
            ],
            "destroy": true
        });
    } else {
        var table = $('#tablaEvaluaciones').DataTable();
        table.clear().draw();
    }
}

function limpiarFiltros() {
      
    select2.asignarValor('cboArea', -1);
    select2.asignarValor('cboSubArea', -1);
    select2.asignarValor('cboColaborador', -1);

    select2.asignarValor('cboEstadoDesempeño', null);
    select2.asignarValor('cboEstadoPotencial', null);
    select2.asignarValor('cboEstadoFuncion', null);
    $('#chkEstrategica').prop('checked', false);

    obtenerReporteXPeriodoRRHH();
}

function prepareComentar(id, comentario) {
    $('#comentario').val(comentario);
    $('#footerComentario').html('');
    var footer = '';
    footer += '<button onclick="guardarComentario(' + id + ')" type="button" class="btn btn-info"><i class="fa fa-save"></i> Guardar</button>';
    footer += '<button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cerrar</button>';
    $('#footerComentario').html(footer);
    $('#modalComentario').modal('show');
}

function guardarComentario(id) {
    loaderShow();
    var comentario = $('#comentario').val();
    ax.setAccion('guardarComentario');
    ax.addParamTmp('idEvaluacion', id);
    ax.addParamTmp('comentario', comentario);
    ax.consumir();
}

function onResponseGuardarComentario(data) {

    $('#modalComentario').modal('hide');
    obtenerReporteXPeriodoRRHH();

}

function visualzarEvaluacionPeriodoPrueba(id, tipo) {
    loaderShow();
    ax.setAccion('obtenerConfiguracionesVisualizarPeriodoPrueba');
    ax.addParamTmp('id', id);
    ax.consumir();
}
function onResponseObtenerConfiguracionesVisualizarPeriodoPrueba(data) {
    if (isEmpty(data)) {
        mostrarAdvertencia('Falta confirmar esta evaluación');
        vistaJefeGerente = 0;
    } else {
        $('#tbodyEvaluacion').html('');
        var valor4 = '';
        var valor5 = '';
        var valor6 = '';
        var valor7 = '';
        var valor8 = '';
        $('#modalEvaluacionTitulo').html('Evaluación de ' + data.cabecera[0]['descripcion'] + '   -     Usuario: ' + data.cabecera[0]['nombres']);
        $.each(data.preguntas, (i, item) => {
            valor4 = (item.valor == 0) ? 'checked="checked"' : '';
            valor5 = (item.valor == 1) ? 'checked="checked"' : '';
            valor6 = (item.valor == 2) ? 'checked="checked"' : '';
            valor7 = (item.valor == 3) ? 'checked="checked"' : '';
            valor8 = (item.valor == 4) ? 'checked="checked"' : '';
            $('#tbodyEvaluacion').append('<tr class="marcadoF"> ' +
                '<td style="text-align:left;">' + item.descripcion + '</td>' +
                // '<td style="text-align:center;vertical-align: middle;"> <label><input disabled class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="0" ' + valor4 + '></label> </td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label><input disabled class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="1" ' + valor5 + '></label> </td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label><input disabled class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="2" ' + valor6 + '></label> </td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label><input disabled class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="3" ' + valor7 + '></label> </td>' +
                '<td style="text-align:center;vertical-align: middle;"> <label><input disabled class="valor" id="' + item.id + '" type="radio" name="radio_' + item.id + '" valor="4" ' + valor8 + '></label> </td>' +
                '</tr>'
            );
        });

        $('#modalEvaluacion').modal('show');
        //        $('#evaluacionFooter').html('');
    }

}

function visualzarEvaluacion(id, tipo) {
    if (vistaJefeGerente == 1) {
        $('#modalReporteInmediato').modal('hide');
    }
    loaderShow();
    ax.setAccion('obtenerConfiguracionesVisualizar');
    ax.addParamTmp('id', id);
    ax.consumir();
}

function onResponseObtenerConfiguracionesVisualizar(data) {
    if (isEmpty(data)) {
        mostrarAdvertencia('Falta confirmar esta evaluación');
        return;
    }
    // Visor comun de la evaluacion de competencias (vistas/com/Evaluaciones/visor_competencias.js); al cerrarlo se
    // vuelve al detalle del reporte si corresponde
    vcMostrarEvaluacion(data, function () {
        if (typeof cerrarModal === 'function') {
            cerrarModal(typeof vistaModal === 'undefined' ? 0 : vistaModal);
        }
    });
}


function visualzarEvaluacionPotencial(id) {
    loaderShow();
    if (vistaJefeGerente == 1) {
        $('#modalReporteInmediato').modal('hide');
    }
    ax.setAccion('obtenerConfiguracionesVisualizarPotencialOperarios');
    ax.addParamTmp('id', id);
    ax.consumir();
}


function onResponseObtenerConfiguracionesVisualizarPotencialOperarios(data) {
    if (isEmpty(data)) {
        mostrarAdvertencia('Falta confirmar esta evaluación');
        return;
    }
    // Visor comun de la evaluacion de competencias (vistas/com/Evaluaciones/visor_competencias.js); al cerrarlo se
    // vuelve al detalle del reporte si corresponde
    vcMostrarEvaluacion(data, function () {
        if (typeof cerrarModal === 'function') {
            cerrarModal(typeof vistaModal === 'undefined' ? 0 : vistaModal);
        }
    });
}





function visualizar(evaluacionDesempenio, evaluacionPotencial) {
    if (isEmpty(evaluacionDesempenio) || isEmpty(evaluacionPotencial)) {
        mostrarAdvertencia("Primero debe completar la evaluación de desempeño y potencial");
        return;
    }
    loaderShow();
    ax.setAccion("reporteObtenerNineBox");
    ax.addParamTmp("evaluacionDesempenio", evaluacionDesempenio);
    ax.addParamTmp("evaluacionPotencial", evaluacionPotencial);
    // Periodo consultado: el cuadrante y la matriz son los de su configuracion (sin periodo, el abierto)
    ax.addParamTmp("periodoId", rrPeriodoActual ? rrPeriodoActual.periodo_id : null);
    ax.consumir();
    if (vistaJefeGerente == 1) {
        $('#modalReporteInmediato').modal('hide');
    }
}
function onResponseReporteObtenerNineBox(data) {
    tituloModal("Nine Box: " + data.valor);
    $(".btn-cuadrante").addClass("disabled");
    $(".btn-cuadrante").removeClass("cuadrante-seleccionado");
    $("#cuadrante" + data.valor).removeClass("disabled");
    $("#cuadrante" + data.valor).addClass("cuadrante-seleccionado");
    $("#tituloNineBox").html(data.titulo);
    $("#descNineBox").html(data.descripcion);
    cargarModal();
}
function cargarModal() {
    $('#footer9Box').html('<button onclick="cerrarModalJefeGerente(' + vistaJefeGerente + ')" type="button" class="btn btn-danger" data-dismiss="modal">Cerrar</button>')
    $('#modal').modal('show');
}
function tituloModal(titulo) {
    $('.modal-title').empty();
    $('.modal-title').append(titulo);
}
function cerrarModal(tipo) {

    if (vistaJefeGerente == 1) {
        $('#modalEvaluacion').modal('show');
    }
}
function cerrarModalJefeGerente(tipo) {

    $('#modal').modal('hide');
}
function cerrarModalEvaluacionObjetivo(tipo) {

    $('#modalEvaluacionObjetivo').modal('hide');
}
function cerrarReporteInmediato() {
    vistaJefeGerente = 0;
}
var vistaJefeGerente = 0;
function obtenerReporteInmediato(id, tipo) {
    if (tipo == 1) {
        vistaJefeGerente = tipo;
    }
    var periodo = select2.obtenerValor('cboPeriodo');
    loaderShow();
    ax.setAccion('obtenerReporteXPeriodoInmediatoRRHH');
    ax.addParamTmp('usuarioId', id);
    ax.addParamTmp('periodoId', periodo);
    ax.consumir();
}
function obtenerReporteTotal(id, tipo) {
    if (tipo == 1) {
        vistaJefeGerente = tipo;
    }
    var periodo = select2.obtenerValor('cboPeriodo');
    loaderShow();
    ax.setAccion('obtenerReporteXPeriodoTotalRRHH');
    ax.addParamTmp('usuarioId', id);
    ax.addParamTmp('periodoId', periodo);
    ax.consumir();
}

function onResponseObtenerReporteXPeriodoInmediatoRRHH(data) {
    //  console.log(data);
    var visualizar = '';
    var reportePDF = '';
    if (!isEmpty(data)) {
        $('#tablaReporteInmediato').dataTable({
            //        "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">',
            "data": data,
            "order": [0, "asc"],
            "columns": [
                { "data": "cod_ad", "width": "80px", "sClass": "text-center" },
                { "data": "evaluacion_desempenio_id", "width": "80px", "sClass": "text-center" },
                { "data": "evaluacion_potencial_id", "width": "80px", "sClass": "text-center" },
                { "data": "evaluacion_desempenio_id", "width": "120px", "sClass": "text-center" }
            ],
            "columnDefs": [
                {
                    "render": (data, type, row) => {
                        // Resultado calculado en el servidor segun la composicion del periodo
                        if (rrSinMatriz(row)) {
                            // Operario sin evaluación de competencias en el período: no se ubica en la matriz
                            return rrTextoSinMatriz();
                        }
                        if (!row.resultado_completo) {
                            // return '<i style="color:#E9D832;" class="fa fa-warning "></i> Evaluación pendiente';
                            return '';
                        }
                        visualizar = '<form target="_blank" action="vistas/com/reporte/reporteInmediatoPDF.php" method="post">' +
                            ' <a onclick="visualizar(' + rrValor(row.valor_desempenio) + ',' + rrValor(row.valor_potencial) + ',' + 1 + ')\n\
                                " class="accionVisualizar" title="Visualizar"><i class="fa fa fa-search"></i></a>';
                        reportePDF = '<a onclick="parentNode.submit();"\n\" class="accionEliminar" title="Reporte PDF"><i class="fa fa-file-pdf-o"></i></a>' +
                            '<input type="hidden" name="anio" value="' + row.periodo + '"/>' +
                            '<input type="hidden" name="cod_ad" value="' + row.cod_ad + '"/>' +
                            '<input type="hidden" name="usuario_id" value="' + (row.usuario_id || '') + '"/>' +
                            '<input type="hidden" name="periodo_id" value="' + (typeof rrPeriodoActual !== 'undefined' && rrPeriodoActual ? rrPeriodoActual.periodo_id : '') + '"/>' +
                            '<input type="hidden" name="evaluacion_valor" value="' + formatearNumeroPorCantidadDecimales(rrValor(row.valor_desempenio), 2) + '"/>' +
                            '<input type="hidden" name="prp_valor" value="' + formatearNumeroPorCantidadDecimales(rrValor(row.valor_potencial), 2) + '"/>';
                        '</form>';
                        return visualizar + ' ' + reportePDF;

                    },
                    "targets": 3
                },
                {
                    "render": (data, type, row) => {
                        // return '<a class="accionEditar" onclick="visualizarEvaluacionObjetivoDetalles(' + data + ',' + row.suma_valor_desempenio + ')">' + formatearNumeroPorCantidadDecimales(row.suma_valor_desempenio, 2) + '</a>';
                        return rrCeldaDesempenio(row, data, rrDesempenio(row));
                    },
                    "targets": 1
                },
                {
                    "render": (data, type, row) => {
                        if (row.categoria_id != 4) {
                            return '<a class="accionEditar" onclick="visualzarEvaluacion(' + row.evaluacion_asignada_id + ')">' + rrPotencial(row) + '</a>' + rrDetallePotencial(row);
                        } else {
                            return '<a class="accionEditar" onclick="visualzarEvaluacionPotencial(' + data + ')">' + rrPotencial(row) + '</a>' + rrDetallePotencial(row);

                        }
                    },
                    "targets": 2
                }],
            "destroy": true
        });
    } else {
        var table = $('#tablaReporteInmediato').DataTable();
        table.clear().draw();
    }
    $('#modalReporteInmediato').modal('show');
}
function onResponseObtenerReporteXPeriodoTotalRRHH(data) {
    // console.log(data);
    var visualizar = '';
    var reportePDF = '';
    if (!isEmpty(data)) {
        $('#tablaReporteInmediato').dataTable({
            //        "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">',
            "data": data,
            "order": [0, "asc"],
            "columns": [
                { "data": "cod_ad", "width": "80px", "sClass": "text-center" },
                { "data": "evaluacion_desempenio_id", "width": "80px", "sClass": "text-center" },
                { "data": "evaluacion_potencial_id", "width": "80px", "sClass": "text-center" },
                { "data": "evaluacion_desempenio_id", "width": "120px", "sClass": "text-center" }
            ],
            "columnDefs": [
                {
                    "render": (data, type, row) => {
                        // Resultado calculado en el servidor segun la composicion del periodo
                        if (rrSinMatriz(row)) {
                            // Operario sin evaluación de competencias en el período: no se ubica en la matriz
                            return rrTextoSinMatriz();
                        }
                        if (!row.resultado_completo) {
                            // return '<i style="color:#E9D832;" class="fa fa-warning "></i> Evaluación pendiente';
                            return '';
                        }
                        visualizar = '<form target="_blank" action="vistas/com/reporte/reporteInmediatoPDF.php" method="post">' +
                            ' <a onclick="visualizar(' + rrValor(row.valor_desempenio) + ',' + rrValor(row.valor_potencial) + ',' + 1 + ')\n\
                            " class="accionVisualizar" title="Visualizar"><i class="fa fa fa-search"></i></a>';
                        reportePDF = '<a onclick="parentNode.submit();"\n\" class="accionEliminar" title="Reporte PDF"><i class="fa fa-file-pdf-o"></i></a>' +
                            '<input type="hidden" name="anio" value="' + row.periodo + '"/>' +
                            '<input type="hidden" name="cod_ad" value="' + row.cod_ad + '"/>' +
                            '<input type="hidden" name="usuario_id" value="' + (row.usuario_id || '') + '"/>' +
                            '<input type="hidden" name="periodo_id" value="' + (typeof rrPeriodoActual !== 'undefined' && rrPeriodoActual ? rrPeriodoActual.periodo_id : '') + '"/>' +
                            '<input type="hidden" name="evaluacion_valor" value="' + formatearNumeroPorCantidadDecimales(rrValor(row.valor_desempenio), 2) + '"/>' +
                            '<input type="hidden" name="prp_valor" value="' + formatearNumeroPorCantidadDecimales(rrValor(row.valor_potencial), 2) + '"/>';
                        '</form>';
                        return visualizar + ' ' + reportePDF;

                    },
                    "targets": 3
                },
                {
                    "render": (data, type, row) => {
                        // return '<a class="accionEditar" onclick="visualzarEvaluacion(' + data + ',1)">' + formatearNumeroPorCantidadDecimales(row.suma_valor_desempenio * 100 / (row.cantidad_preguntas_desempenio * 4), 2) + '</a>';
                        // return '<a class="accionEditar" onclick="visualizarEvaluacionObjetivoDetalles(' + data + ',' + row.suma_valor_desempenio + ')">' + formatearNumeroPorCantidadDecimales(row.suma_valor_desempenio, 2) + '</a>';
                        return rrCeldaDesempenio(row, data, rrNumero(row.valor_desempenio));
                    },
                    "targets": 1
                },
                {
                    "render": (data, type, row) => {
                        if (row.categoria_id != 4) {
                            return '<a class="accionEditar" onclick="visualzarEvaluacion(' + row.evaluacion_asignada_id + ')">' + rrNumero(row.valor_potencial) + '</a>' + rrDetallePotencial(row);
                        } else {
                            return '<a class="accionEditar" onclick="visualzarEvaluacion(' + data + ')">' + rrNumero(row.valor_potencial) + '</a>' + rrDetallePotencial(row);
                        }
                    },
                    "targets": 2
                }],
            "destroy": true
        });
    } else {
        var table = $('#tablaReporteInmediato').DataTable();
        table.clear().draw();
    }
    $('#modalReporteInmediato').modal('show');
}

function visualizarEvaluacionObjetivoDetalles(id, valor) {
    // OCULTAR MODAL
    if (vistaJefeGerente == 1) {
        $('#modalReporteInmediato').modal('hide');
    }
    if (isEmpty(valor)) {
        mostrarAdvertencia("Primero debe completar la evaluación de desempeño ");
        return;
    }
    loaderShow();
    ax.setAccion("visualizarEvaluacionObjetivoDetalles");
    ax.addParamTmp("idEvaluacionObjetivoCabecera", id);
    ax.consumir();
}
function onResponsevisualizarEvaluacionObjetivoDetalles(data) {

    if (isEmpty(data)) {
        mostrarAdvertencia('Falta confirmar esta evaluación');
    } else {
        // Inicializar la variable para el total
        let totalPuntajeObtenido = 0;
        $('#tbodyEvaluacionObjetivo').html('');
        $('#modalEvaluacionTituloObjetivo').html('Evaluación de objetivo   -     Usuario: ' + data[0]['nombres']);
        $.each(data, (i, item) => {
            // Sumar el puntaje obtenido
            totalPuntajeObtenido += parseFloat(item.meta_puntaje_obtenido) || 0;
            $('#tbodyEvaluacionObjetivo').append('<tr class="marcadoF"> ' +
                '<td style="text-align:left;">' + item.descripcion + ' </td>' +
                '<td style="text-align:right;">' + item.peso + ' %</td>' +
                '<td style="text-align:right;">' + item.meta_lograda + ' %</td>' +
                '<td style="text-align:right;">' + item.meta_puntaje_obtenido + ' %</td>'

            );
        });
        // Añadir una fila al final para mostrar el total
        $('#tbodyEvaluacionObjetivo').append('<tr class="marcadoF">' +
            '<td colspan="3" style="text-align:right; font-weight: bold;">Total:</td>' +
            '<td style="text-align:right; font-weight: bold;">' + totalPuntajeObtenido.toFixed(2) + '</td>' +
            '</tr>');
        $('#modalEvaluacionObjetivo').modal('show');
        // $('#evaluacionFooterObjetivo').html('');
    }
}


// tipo = 0 (buscador filtro) |  1 (Todos ) | 2 (administrativos) | 4 (operativos)

function exportarExcelTalentoHumano(tipo){

    

    var periodo = select2.obtenerValor('cboPeriodo');
    if(isEmpty(periodo)){
        mostrarAdvertencia('No se encontró un periodo activo');
        return;
    }
    var areaId = select2.obtenerValor('cboArea');
    var subAreaId = select2.obtenerValor('cboSubArea');
    var colaboradorId = select2.obtenerValor('cboColaborador');
    var estadoDesempeñoId = $('#cboEstadoDesempeño').val();
    var estadoPotencialId = $('#cboEstadoPotencial').val();



    loaderShow();
    ax.setAccion("exportarExcelTalentoHumano");
    ax.addParamTmp('periodoId', periodo);
    ax.addParamTmp('areaId', areaId);
    ax.addParamTmp('subAreaId', subAreaId);
    ax.addParamTmp('colaboradorId', colaboradorId);
    ax.addParamTmp('estadoDesempeñoId', estadoDesempeñoId == null ? -1 : estadoDesempeñoId);
    ax.addParamTmp('estadoPotencialId', estadoPotencialId == null ? -1 :estadoPotencialId);
    ax.addParamTmp('tipo',tipo );
    ax.addParamTmp('estadoFuncion', estadosFuncionElegidos());
    ax.addParamTmp('estrategica', soloPosicionesEstrategicas());
    ax.consumir();
}