/* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
var reporteId;
var reporteTipo;
var vistaModal = 0;
$(document).ready(function () {
    select2.iniciar();
    // seteamos la función del ajax en caso de éxito
    ax.setSuccess("successReporteEO");
    // obtenemos todos los usuarios
    obtenerConfiguracionesInicialArbol();
    /* getAll(); */
    altura();
    $('#modalEvaluacion').on('show.bs.modal', function () {
        // Reiniciar la pestaña "Jefe"
        $('#li-active').addClass('active').siblings().removeClass('active');
        $('.tab-pane').removeClass('active in');
        $('#jefe').addClass('active in');
    });
});

$("#modalReporteInmediato.modal").on("hidden.bs.modal", function () {
    $("body#cuerpo").css("overflow-y", "auto");
});
$("#modalReporteInmediato.modal").on("shown.bs.modal", function () {
    $("body#cuerpo").css("overflow-y", "hidden");
    $("#modalReporteInmediato.modal").css("overflow-y", "scroll");
});

function obtenerConfiguracionesInicialArbol() {
    loaderShow();
    ax.setAccion("obtenerConfiguracionesInicialArbol");
    ax.consumir();
}

function getAll() {
    var periodo = select2.obtenerValor('cboPeriodoArbol');

    loaderShow();
    ax.setAccion("obtenerEstructuraOrganizacional");
    ax.addParamTmp('periodoId', periodo);
    ax.consumir();
}

function successReporteEO(response) {
    if (response.status == 'ok') {
        switch (response[PARAM_ACCION_NAME]) {
            case 'obtenerConfiguracionesInicialArbol':
                onResponseObtenerConfiguracionesInicialArbol(response.data);
                loaderClose();
                break;
            case 'obtenerEstructuraOrganizacional':
                onResponseObtenerEstructuraOrganizacional(response.data);
                loaderClose();
                break;
            case 'obtenerConfiguracionesReporteInmediato':
                onResponseObtenerConfiguracionesReporteInmediato(response.data);
                break;
            case 'obtenerConfiguracionesReporteTotal':
                onResponseObtenerConfiguracionesReporteTotal(response.data);
                break;
            case 'obtenerReporteInmediatoXPeriodo':
                onResponseObtenerReporteInmediatoXPeriodo(response.data);
                loaderClose();
                break;
            case 'obtenerReporteTotalXPeriodo':
                onResponseObtenerReporteTotalXPeriodo(response.data);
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

                
            case 'reporteObtenerNineBox':
                onResponseReporteObtenerNineBox(response.data);
                loaderClose();
                break;
            case 'obtenerConfiguracionesGraficoInmediato':
                onResponseObtenerConfiguracionesGraficoInmediato(response.data);
                loaderClose();
                break;
            case 'obtenerGraficoInmediatoXPeriodo':
                onResponseObtenerGraficoInmediatoXPeriodo(response.data);
                loaderClose();
                break;
            case 'obtenerGraficoTotalXPeriodo':
                onResponseObtenerGraficoTotalXPeriodo(response.data);
                loaderClose();
                break;
            case 'obtenerConfiguracionesGraficoTotal':
                onResponseObtenerConfiguracionesGraficoTotal(response.data);
                loaderClose();
                break;
            case 'visualizarEvaluacionObjetivoDetalles':
                onResponsevisualizarEvaluacionObjetivoDetalles(response.data);
                loaderClose();
                break;
        }
    }
}
var indexTree = 0;
function onResponseObtenerEstructuraOrganizacional(data) {
    $('#tree').empty();
    crearTree("tree", data);
}
function crearTree(contenedor, data) {
    var nuevoContenedor = crearOl(contenedor);
    $.each(data, function (index, item) {
        crearLi(nuevoContenedor, item);
        if (!isEmpty(item["hijos"])) {
            crearTree(nuevoContenedor, item["hijos"]);
        }
    });
}
function crearOl(contenedor) {
    indexTree += 1;
    var nuevoId = 'treeContenedor_Ol_' + indexTree;
    $("#" + contenedor).append('<ol class="dd-list" id="' + nuevoId + '"></ol>');
    return nuevoId;
}

function crearLi(contenedor, organizacion) {
    var nuevoId = 'treeContenedor_li_' + organizacion.id;
    $("#" + contenedor).append('<li class="dd-item">' +
        '<div class="dd-handle">' + organizacion.porcentaje + ' % ' +
        (organizacion.tipo == 3 ? '' : '    <a class="accionInmediato" title="Ver reporte inmediato" onclick="verReporteInmediato(' + organizacion.id + ',\'' + organizacion.tipo + '\',1)"><i class="fa fa-user"></i></a>') +
        '    <a class="accionTotal" title="Ver reporte total" onclick="verReporteTotal(' + organizacion.id + ',' + organizacion.tipo + ',1)"><i class="fa fa-users"></i></a>' +
        (organizacion.tipo == 3 ? '' : '    <a class="accionVisualizar" title="Ver gráfico inmediato" onclick="verGraficoInmediato(' + organizacion.id + ',\'' + organizacion.tipo + '\',1)"><i class="fa fa-line-chart"></i></a>') +
        '    <a class="accionVisualizar" title="Ver gráfico total" onclick="verGraficoTotal(' + organizacion.id + ',\'' + organizacion.tipo + '\',1)"><i class="fa fa-area-chart"></i></a>' +
        '     | ' + organizacion.descripcion +
        '</div>' +
        '</li>');
    return nuevoId;
}
function verReporteInmediato(id, tipo, modal) {
    if (tipo == 1) {
        vistaModal = tipo;
    }
    reporteTipo = tipo;
    reporteId = id;
    loaderShow();
    ax.setAccion('obtenerConfiguracionesReporteInmediato');
    ax.consumir();

}
function verReporteTotal(id, tipo, modal) {
    if (modal == 1) {
        vistaModal = modal;
    }
    reporteTipo = tipo;
    reporteId = id;
    loaderShow();
    ax.setAccion('obtenerConfiguracionesReporteTotal');
    ax.consumir();

}
function verGraficoInmediato(id, tipo, modal) {
    if (modal == 1) {
        vistaModal = modal;
    }
    reporteTipo = tipo;
    reporteId = id;
    loaderShow();
    ax.setAccion('obtenerConfiguracionesGraficoInmediato');
    ax.consumir();
}
function verGraficoTotal(id, tipo, modal) {
    if (modal == 1) {
        vistaModal = modal;
    }
    reporteTipo = tipo;
    reporteId = id;
    loaderShow();
    ax.setAccion('obtenerConfiguracionesGraficoTotal');
    ax.consumir();
}
function onResponseObtenerConfiguracionesGraficoInmediato(data) {
    var periodoActivo;
    $.each(data.periodo, (i, item) => {
        if (item.estado * 1 == 1) {
            periodoActivo = item.periodo_id;
        }
    })
    select2.cargarSeleccione('cboPeriodoGrafico', data.periodo, 'periodo_id', ['periodo'], 'Seleccione periodo');
    select2.asignarValor('cboPeriodoGrafico', periodoActivo);
    //$('#modalGrafico').modal('show');
    obtenerGraficoInmediatoXPeriodo();
}
function onResponseObtenerConfiguracionesGraficoTotal(data) {
    var periodoActivo;
    $.each(data.periodo, (i, item) => {
        if (item.estado * 1 == 1) {
            periodoActivo = item.periodo_id;
        }
    })
    select2.cargarSeleccione('cboPeriodoGrafico2', data.periodo, 'periodo_id', ['periodo'], 'Seleccione periodo');
    select2.asignarValor('cboPeriodoGrafico2', periodoActivo);
    //$('#modalGrafico-total').modal('show');
    obtenerGraficoTotalXPeriodo();
}

function onResponseObtenerConfiguracionesInicialArbol(data) {
    var periodoActivo;
    if(data.periodo){
        $.each(data.periodo, (i, item) => {
            if (item.estado * 1 == 1) {
                periodoActivo = item.periodo_id;
            }
        })
        select2.cargarSeleccione('cboPeriodoArbol', data.periodo, 'periodo_id', ['periodo'], 'Seleccione periodo');
        select2.asignarValor('cboPeriodoArbol', periodoActivo);
        getAll();
    }else{
        mostrarAdvertencia('No se encontró un periodo activo.');
        
    }
   
}

function onResponseObtenerConfiguracionesReporteInmediato(data) {
    var periodoActivo;
    $.each(data.periodo, (i, item) => {
        if (item.estado * 1 == 1) {
            periodoActivo = item.periodo_id;
        }
    })
    $("#cboPeriodo").attr('onchange', 'obtenerReporteXPeriodo()');
    rrRegistrarPeriodos(data.periodo);
    select2.cargarSeleccione('cboPeriodo', data.periodo, 'periodo_id', ['periodo'], 'Seleccione periodo');
    select2.asignarValor('cboPeriodo', periodoActivo);
    $('#modalReporteInmediato').modal('show');
    $('#modalEvaluacionesTitulo').html('Reporte inmediato');

    obtenerReporteXPeriodo();
}
function onResponseObtenerConfiguracionesReporteTotal(data) {
    var periodoActivo;
    $.each(data.periodo, (i, item) => {
        if (item.estado * 1 == 1) {
            periodoActivo = item.periodo_id;
        }
    })
    $("#cboPeriodo").attr('onchange', 'obtenerReporteTotalXPeriodo()');
    rrRegistrarPeriodos(data.periodo);
    select2.cargarSeleccione('cboPeriodo', data.periodo, 'periodo_id', ['periodo'], 'Seleccione periodo');
    select2.asignarValor('cboPeriodo', periodoActivo);
    $('#modalReporteInmediato').modal('show');
    $('#modalEvaluacionesTitulo').html('Reporte total');
    //obtenerReporteXPeriodoTotal();
    obtenerReporteTotalXPeriodo();
}
function obtenerGraficoInmediatoXPeriodo() {
    loaderShow('#loaderGraficoInmediato');
    var periodo = select2.obtenerValor('cboPeriodoGrafico');

    //SETEAR CAMPOS PARA GENERAR PDF
    $('#periodoIdGI').val(periodo);
    $('#tipoGI').val(reporteTipo);
    $('#idGI').val(reporteId);

    ax.setAccion('obtenerGraficoInmediatoXPeriodo');
    ax.addParamTmp('periodoId', periodo);
    ax.addParamTmp('tipo', reporteTipo);
    ax.addParamTmp('id', reporteId);
    ax.consumir();
    // Matriz con la orientacion y los cuadrantes del periodo (vistas/com/util/nine_box.js)
    nbAplicarMatriz('cuadrante-grafico', periodo);
}

function obtenerGraficoTotalXPeriodo() {
    loaderShow('#loaderGraficoTotal');
    var periodo = select2.obtenerValor('cboPeriodoGrafico2');

    //SETEAR CAMPOS PARA GENERAR PDF
    $('#periodoIdGT').val(periodo);
    $('#tipoGT').val(reporteTipo);
    $('#idGT').val(reporteId);

    ax.setAccion('obtenerGraficoTotalXPeriodo');
    ax.addParamTmp('periodoId', periodo);
    ax.addParamTmp('tipo', reporteTipo);
    ax.addParamTmp('id', reporteId);
    ax.consumir();
    // Matriz con la orientacion y los cuadrantes del periodo (vistas/com/util/nine_box.js)
    nbAplicarMatriz('cuadrante-grafico2', periodo);
}

function obtenerReporteXPeriodo() {
    loaderShow('#loaderReporteInmediato');
    var periodo = select2.obtenerValor('cboPeriodo');
    rrAplicarTitulos(periodo);
    ax.setAccion('obtenerReporteInmediatoXPeriodo');
    ax.addParamTmp('periodoId', periodo);
    ax.addParamTmp('tipo', reporteTipo);
    ax.addParamTmp('id', reporteId);
    ax.consumir();
}
function obtenerReporteTotalXPeriodo() {
    loaderShow('#loaderReporteInmediato');
    var periodo = select2.obtenerValor('cboPeriodo');
    rrAplicarTitulos(periodo);
    ax.setAccion('obtenerReporteTotalXPeriodo');
    ax.addParamTmp('periodoId', periodo);
    ax.addParamTmp('tipo', reporteTipo);
    ax.addParamTmp('id', reporteId);
    ax.consumir();
}

function onResponseObtenerReporteInmediatoXPeriodo(data) {
    var visualizar = '';
    var reportePDF = '';
    if (!isEmpty(data)) {
        $('#tablaEvaluaciones').dataTable({
            "data": data,
            "order": [0, "asc"],
            "columns": [
                { "data": "cod_ad", "width": "120px", "sClass": "text-center" },
                { "data": "cargo_descripcion", "width": "120px", "sClass": "text-center" },
                { "data": "evaluacion_desempenio_id", "width": "80px", "sClass": "text-center" },
                { "data": "evaluacion_potencial_id", "width": "80px", "sClass": "text-center" },
                { "data": "evaluacion_desempenio_id", "width": "80px", "sClass": "text-center" }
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
                        } else {
                            visualizar = '<form target="_blank" action="vistas/com/reporte/reporteInmediatoPDF.php" method="post">' +
                                ' <a onclick="visualizar(' + rrValor(row.valor_desempenio) + ',' + rrValor(row.valor_potencial) + ')\n\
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
                        }
                    },
                    "targets": 4
                },
                {
                    "render": (data, type, row) => {
                        return rrCeldaDesempenio(row, data, rrDesempenio(row));
                    },
                    "targets": 2
                },
                {
                    "render": (data, type, row) => {
                        return '<a class="accionEditar" onclick="visualzarEvaluacion(' + row.evaluacion_asignada_id + ')">' + rrPotencial(row) + '</a>' + rrDetallePotencial(row);
                    },
                    "targets": 3
                }],
            "destroy": true
        });
    } else {
        var table = $('#tablaEvaluaciones').DataTable();
        table.clear().draw();
    }
}
function onResponseObtenerReporteTotalXPeriodo(data) {

    var visualizar = '';
    var reportePDF = '';
    if (!isEmpty(data)) {
        $('#tablaEvaluaciones').dataTable({
            "data": data,
            "order": [0, "asc"],
            "columns": [
                { "data": "cod_ad", "width": "80px", "sClass": "text-center" },
                { "data": "cargo_descripcion", "width": "120px", "sClass": "text-center" },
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
                            ' <a onclick="visualizar(' + rrValor(row.valor_desempenio) + ',' + rrValor(row.valor_potencial) + ')\n\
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
                    "targets": 4
                },
                {
                    "render": (data, type, row) => {
                        // return '<a class="accionEditar" onclick="visualzarEvaluacion(' + data + ')">' + formatearNumeroPorCantidadDecimales(row.suma_valor_desempenio , 2) + '</a>';
                        // return '<a class="accionEditar" onclick="visualizarEvaluacionObjetivoDetalles(' + data + ',' + row.suma_valor_desempenio + ')">' + formatearNumeroPorCantidadDecimales(row.suma_valor_desempenio, 2) +   ;
                        return rrCeldaDesempenio(row, data, rrDesempenio(row));
                    },
                    "targets": 2
                },
                {
                    "render": (data, type, row) => {
                        if (row.categoria_id != 4) {
                            return '<a class="accionEditar" onclick="visualzarEvaluacion(' + row.evaluacion_asignada_id + ')">' + rrPotencial(row) + '</a>' + rrDetallePotencial(row);
                        } else {
                            return '<a class="accionEditar" onclick="visualzarEvaluacionPotencial(' + data + ')">' + rrPotencial(row) + '</a>' + rrDetallePotencial(row);

                        }
                    },
                    "targets": 3
                }],
            "destroy": true
        });
    } else {
        var table = $('#tablaEvaluaciones').DataTable();
        table.clear().draw();
    }
}
function onResponseObtenerGraficoInmediatoXPeriodo(data) {

    $("#contenedorResumen").html('');
    for (i = 1; i < 10; i++) {
        $("#cuadrante-graficoB" + i).addClass("disabled");
        $("#cuadrante-graficoB" + i).addClass("btn-cuadrante-grafico");
        $("#cuadrante-graficoB" + i).removeClass("cuadrante-seleccionado-grafico");
        $("#porcentaje-graficoB" + i).html('');
    }
    if (isEmpty(data)) {
        //        $("#contenedorResumen").html('');
        for (i = 1; i < 10; i++) {
            $("#cuadranteB" + i).removeClass("cuadrante-seleccionado-grafico");
            $("#cuadranteB" + i).addClass("btn-cuadrante-grafico disabled");
            $("#porcentajeB" + i).html('');
        }
        mostrarAdvertencia('No se encontraron valores');
        $('#flot-pie-chart-inmediato').empty();
        return;
    }
    var usuariosTotal = data.usuariosTotal;
    var usuariosFaltantes = data.usuariosFaltantes;
    var nineBox = data.nineBox;

    //    $("#tituloNineBox").html(data.titulo);
    //    $("#descNineBox").html(data.descripcion);
    var html = "";
    var porcentaje = 0;
    $.each(nineBox, function (indexNB, itemNB) {
        //        console.log(itemNB.valor);
        // calculamos y escribimos el porcentaje en el cuadrante
        porcentaje = Math.round((itemNB.cantidad * 100 / usuariosTotal) * 100) / 100;
        $("#cuadrante-grafico" + itemNB.valor).removeClass("disabled");
        $("#cuadrante-grafico" + itemNB.valor).removeClass("btn-cuadrante-grafico");
        $("#cuadrante-grafico" + itemNB.valor).addClass(" cuadrante-seleccionado-grafico");
        $("#porcentaje-grafico" + itemNB.valor).html(porcentaje + '%');

        // escribimos el resumen
        html = '<a name="a' + itemNB.valor + '"></a>' +
            '<div class="info-grafico" id="info-grafico' + itemNB.valor + '">' +
            '<h4 >Usuarios en ' + itemNB.valor + ' (' + porcentaje + '%):</h4>' +
            '<p class="text-muted"><ul>' + '</ul></p>';
        $.each(itemNB.usuarios, function (indexUsuario, itemUsuario) {
            html += '<li>' + itemUsuario.cod_ad + '</li>';
        });
        html += '</div><br>';
        $("#contenedorResumen").append(html);
    });
    if (!isEmpty(usuariosFaltantes)) {
        porcentaje = Math.round((usuariosFaltantes.length * 100 / usuariosTotal) * 100) / 100;
        html = '<div class="info">' +
            '<h4>Usuarios pendientes de evaluacion y/o PRP (' + porcentaje + '%):</h4>' +
            '<p class="text-muted"><ul>' + '</ul></p>';
        $.each(usuariosFaltantes, function (indexUsuario, itemUsuario) {
            html += '<li>' + itemUsuario + '</li>';
        });
        html += '</div>';
        $("#contenedorResumen").append(html);
    }
    $("#contenedorResumen").append(nbResumenSinMatriz(data.usuariosSinMatriz, usuariosTotal));


    //DATOS PARA Gráfico de Pastel
    /* $('#flot-pie-chart-inmediato').empty(); */
    var data = [
        { label: "Evaluados", data: 100 - porcentaje, color: '#83c97d' },
        { label: "Pendiente", data: porcentaje, color: '#f5d96f' }
    ];

    $.plot("#flot-pie-chart-inmediato", data, {
        series: {
            pie: {
                show: true,
                radius: 1,
                label: {
                    show: true,
                    radius: 0.7,
                    formatter: function (label, series) {
                        return '<div style="font-size:12pt;text-align:center;padding:2px;color:black;">' + label + '<br/>' + Math.round(series.percent * 100) / 100 + '%</div>';
                    },
                    background: { opacity: 0.8 }
                }
            }
        },
        legend: { show: false }
    });

    $('#modalGrafico').modal('show');
}
function onResponseObtenerGraficoTotalXPeriodo(data) {
    $("#contenedorResumen2").html('');
    for (i = 1; i < 10; i++) {
        $("#cuadrante-grafico2B" + i).addClass("disabled");
        $("#cuadrante-grafico2B" + i).addClass("btn-cuadrante-grafico2");
        $("#cuadrante-grafico2B" + i).removeClass("cuadrante-seleccionado-grafico2");
        $("#porcentaje-grafico2B" + i).html('');
    }
    if (isEmpty(data)) {
        //        $("#contenedorResumen").html('');
        for (i = 1; i < 10; i++) {
            $("#cuadranteB" + i).removeClass("cuadrante-seleccionado-grafico");
            $("#cuadranteB" + i).addClass("btn-cuadrante-grafico2 disabled");
            $("#porcentajeB" + i).html('');
        }
        mostrarAdvertencia('No se encontraron valores');
        $('#flot-pie-chart').empty();
        return;
    }
    var usuariosTotal = data.usuariosTotal;
    var usuariosFaltantes = data.usuariosFaltantes;
    var nineBox = data.nineBox;

    //    $("#tituloNineBox").html(data.titulo);
    //    $("#descNineBox").html(data.descripcion);
    var html = "";
    var porcentaje = 0;
    $.each(nineBox, function (indexNB, itemNB) {
        console.log(itemNB.valor);
        // calculamos y escribimos el porcentaje en el cuadrante
        porcentaje = Math.round((itemNB.cantidad * 100 / usuariosTotal) * 100) / 100;
        $("#cuadrante-grafico2" + itemNB.valor).removeClass("disabled");
        $("#cuadrante-grafico2" + itemNB.valor).removeClass("btn-cuadrante-grafico2");
        $("#cuadrante-grafico2" + itemNB.valor).addClass("cuadrante-seleccionado-grafico2");
        $("#porcentaje-grafico2" + itemNB.valor).html(porcentaje + '%');

        // escribimos el resumen
        html = '<a name="a' + itemNB.valor + '"></a>' +
            '<div class="info-grafico" id="info-grafico' + itemNB.valor + '">' +
            '<h4>Usuarios en ' + itemNB.valor + ' (' + porcentaje + '%):</h4>' +
            '<p class="text-muted"><ul>' + '</ul></p>';
        $.each(itemNB.usuarios, function (indexUsuario, itemUsuario) {
            html += '<li>' + itemUsuario.cod_ad + '</li>';
        });
        html += '</div><br>';
        $("#contenedorResumen2").append(html);
    });
    if (!isEmpty(usuariosFaltantes)) {
        porcentaje = Math.round((usuariosFaltantes.length * 100 / usuariosTotal) * 100) / 100;
        html = '<div class="info">' +
            '<h4>Usuarios pendientes de evaluacion y/o PRP (' + porcentaje + '%):</h4>' +
            '<p class="text-muted"><ul>' + '</ul></p>';
        $.each(usuariosFaltantes, function (indexUsuario, itemUsuario) {
            html += '<li>' + itemUsuario + '</li>';
        });
        html += '</div>';
        $("#contenedorResumen2").append(html);
    }
    $("#contenedorResumen2").append(nbResumenSinMatriz(data.usuariosSinMatriz, usuariosTotal));
    $('#modalGrafico-total').modal('show');

    //DATOS PARA Gráfico de Pastel
    var data = [
        { label: "Evaluados", data: 100 - porcentaje, color: '#83c97d' },
        { label: "Pendiente", data: porcentaje, color: '#f5d96f' }
    ];

    $.plot("#flot-pie-chart", data, {
        series: {
            pie: {
                show: true,
                radius: 1,
                label: {
                    show: true,
                    radius: 0.7,
                    formatter: function (label, series) {
                        return '<div style="font-size:12pt;text-align:center;padding:2px;color:black;">' + label + '<br/>' + Math.round(series.percent * 100) / 100 + '%</div>';
                    },
                    background: { opacity: 0.8 }
                }
            }
        },
        legend: { show: false }
    });
}
function infoSeleccionado(nB) {
    $(".info-grafico").removeClass("info-seleccionado-grafico");
    $("#info-grafico" + nB).addClass("info-seleccionado-grafico");
    //location.href = "#a" + nB;
}
function visualzarEvaluacion(id) {

    $('#modalReporteInmediato').modal('hide');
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
        $('#modalReporteInmediato').modal('hide');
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
    $('#modalReporteInmediato').modal('hide');
    if (isEmpty(evaluacionDesempenio) || isEmpty(evaluacionPotencial)) {
        mostrarAdvertencia("Primero debe completar la evaluación de desempeño y potencial");
        return;
    }
    ax.setAccion("reporteObtenerNineBox");
    ax.addParamTmp("evaluacionDesempenio", evaluacionDesempenio);
    ax.addParamTmp("evaluacionPotencial", evaluacionPotencial);
    ax.addParamTmp("periodoId", select2.obtenerValor('cboPeriodoArbol'));
    ax.consumir();
    nbAplicarMatriz('cuadrante', select2.obtenerValor('cboPeriodoArbol'));
    if (vistaModal == 1) {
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
    $('#footer9Box').html('<button onclick="cerrarModal(' + vistaModal + ')" type="button" class="btn btn-danger" data-dismiss="modal">Cerrar</button>')
    $('#modal').modal('show');
}
function tituloModal(titulo) {
    $('.modal-title').empty();
    $('.modal-title').append(titulo);
}
function cerrarModal(tipo) {
    if (vistaModal == 1) {
        $('#modalReporteInmediato').modal('show');
    }
}
function cerrarReporteInmediato() {
    vistaModal = 0;
}
//function verReporteInmediato(id, orgNombre){
//    var url = URL_BASE+"vistas/com/reporte/reporteInmediatoEO.php?orgId="+id+"&orgNombre="+orgNombre;
//    cargarDiv("#window", url);
//}
//function verReporteTotal(id, orgNombre) {
//    var url = URL_BASE + "vistas/com/reporte/reporteTotalEO.php?orgId=" + id + "&orgNombre=" + orgNombre;
//    cargarDiv("#window", url);
//}
//function verGraficoInmediato(id, orgNombre) {
//    var url = URL_BASE + "vistas/com/reporte/graficoInmediatoEO.php?orgId=" + id + "&orgNombre=" + orgNombre;
//    cargarDiv("#window", url);
//}
//function verGraficoTotal(id, orgNombre) {
//    var url = URL_BASE + "vistas/com/reporte/graficoTotalEO.php?orgId=" + id + "&orgNombre=" + orgNombre;
//    cargarDiv("#window", url);
//}

function visualizarEvaluacionObjetivoDetalles(id, valor) {
    if (isEmpty(valor)) {
        mostrarAdvertencia("Primero debe completar la evaluación de desempeño ");
        return;
    } else {
        $('#modalReporteInmediato').modal('hide');

        loaderShow();
        ax.setAccion("visualizarEvaluacionObjetivoDetalles");
        ax.addParamTmp("idEvaluacionObjetivoCabecera", id);
        ax.consumir();
    }

}

function cerrarModal2(tipo) {
    $('#modalReporteInmediato').modal('show');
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
                '<td style="text-align:right;">' + item.meta_puntaje_obtenido + ' </td>'

            );
        });
        // Añadir una fila al final para mostrar el total
        $('#tbodyEvaluacionObjetivo').append('<tr class="marcadoF">' +
            '<td colspan="3" style="text-align:right; font-weight: bold;">Total:</td>' +
            '<td style="text-align:right; font-weight: bold;">' + totalPuntajeObtenido.toFixed(2) + '</td>' +
            '</tr>');
        $('#modalEvaluacionObjetivo').modal('show');
    }
}