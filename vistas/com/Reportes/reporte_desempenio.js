
$(document).ready(function () {
    select2.iniciar();
    loaderShow("#reporteInmediatoContenedor");
    ax.setSuccess("successTalent");
    obtenerConfiguracionesIniciales();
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
            case 'obtenerReporteXPeriodoDesempenio':
                onResponseObtenerReporteXPeriodoDesempenio(response.data);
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
                   case 'obtenerConfiguracionesVisualizarPeriodoPrueba':
                onResponseObtenerConfiguracionesVisualizarPeriodoPrueba(response.data);
                loaderClose();
                break;
            case 'reporteObtenerNineBoxDetallado':
                onResponseReporteObtenerNineBoxDetallado(response.data);
                loaderClose();
                break;
            case 'obtenerReporteXPeriodoInmediatoDesempenio':
                onResponseObtenerReporteXPeriodoInmediatoDesempenio(response.data);
                loaderClose();
                break;
            case 'obtenerReporteXPeriodoTotalDesempenio':
                onResponseObtenerReporteXPeriodoTotalDesempenio(response.data);
                loaderClose();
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
    var periodoActivo;
    $.each(data.periodo, (i, item) => {
        if (item.estado * 1 == 1) {
            periodoActivo = item.periodo_id;
        }
    })
    select2.cargarSeleccione('cboPeriodo', data.periodo, 'periodo_id', ['periodo'], 'Seleccione categoría');
    select2.asignarValor('cboPeriodo', periodoActivo);
    obtenerReporteXPeriodoDesempenio();
}

function obtenerReporteXPeriodoDesempenio() {
    loaderShow();
	loaderShow();
    var periodo = select2.obtenerValor('cboPeriodo');
    // $('#periodo').val(periodo);
    ax.setAccion('obtenerReporteXPeriodoDesempenio');
    ax.addParamTmp('periodoId', periodo);
    ax.consumir();
}

var dataListaEvaluacion;
function onResponseObtenerReporteXPeriodoDesempenio(data) {
    dataListaEvaluacion=data;    
    var comentario = '';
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
                {"data": "cod_ad", "width": "120px", "sClass": "text-center"},
                {"data": "cargo_descripcion", "width": "120px", "sClass": "text-center"},
                {"data": "evaluacion_desempenio_id", "width": "80px", "sClass": "text-center"},
                {"data": "evaluacion_potencial_id", "width": "80px", "sClass": "text-center"},
                {"data": "fortaleza", "width": "80px", "sClass": "text-center"},
                {"data": "evaluacion_desempenio_id", "width": "90px", "sClass": "text-center"}
            ],
            "columnDefs": [
                {
                    "render": (data, type, row) => {
                        if (!isEmpty(row.evaluacion_potencial_id) || !isEmpty(row.evaluacion_desempenio_id )) {
//                            return '<i style="color:#E9D832;" class="fa fa-warning "></i> Evaluación pendiente';
//                        } else {
                            visualizar = '<form target="_blank" action="vistas/com/reporte/reporteInmediatoPDF.php" method="post">' +
                                    ' <a onclick="visualizar(' + formatearNumeroPorCantidadDecimales(row.suma_valor_desempenio * 100 / (row.cantidad_preguntas_desempenio * 4), 2) + ',' + formatearNumeroPorCantidadDecimales((row.suma_valor_potencial * 100 / (row.cantidad_preguntas_potencial * 4))*0.2, 2) + ',' + row.usuario_id + ',' + row.evaluacion_desempenio_id+ ',' + row.evaluacion_potencial_id + ')\n\
                        "class="accionVisualizar" title="Visualizar"><i class="fa fa fa-search"></i></a>';

                            reportePDF = '<a onclick="parentNode.submit();"\n\" class="accionEliminar" title="Reporte PDF"><i class="fa fa-file-pdf-o"></i></a>' +
                                    '<input type="hidden" name="anio" value="' + row.periodo + '"/>' +
                                    '<input type="hidden" name="cod_ad" value="' + row.cod_ad + '"/>' +
                            '<input type="hidden" name="usuario_id" value="' + (row.usuario_id || '') + '"/>' +
                            '<input type="hidden" name="periodo_id" value="' + (typeof rrPeriodoActual !== 'undefined' && rrPeriodoActual ? rrPeriodoActual.periodo_id : '') + '"/>' +
                                    '<input type="hidden" name="evaluacion_valor" value="' + formatearNumeroPorCantidadDecimales(row.suma_valor_desempenio * 100 / (row.cantidad_preguntas_desempenio * 4), 2) + '"/>' +
                                    '<input type="hidden" name="prp_valor" value="' + formatearNumeroPorCantidadDecimales((row.suma_valor_potencial * 100 / (row.cantidad_preguntas_potencial * 4))*0.2, 2) + '"/>';
                            '</form>';
                             } else {
                            return '<i style="color:#E9D832;" class="fa fa-warning "></i> Evaluación pendiente';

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

                           /*  return visualizar + ' ' + reportePDF + ' ' + reporteInmediato + ' ' + reporteTotal; */
                            return visualizar  ;

                     

                    },
                    "targets": 5
                },
                {
                    "render": (data, type, row) => {
                        if(isEmpty(row.fortaleza)){
                            comentario='';
                        }else{
                            comentario = '<a class="" style="color: blue;" onClick="prepareComentar(' + row.id + ',' + (isEmpty(data)?0:1) + ',0)">Visualizar</a>';
                        }

                        return comentario;
                    },
                    "targets": 4
                },
                {
                    "render": (data, type, row) => {
                        return '<a class="" style="color: blue;" onclick="visualzarEvaluacion(' + data + ')">' + obtenerTextoDesempenio(row.suma_valor_desempenio * 100 / (row.cantidad_preguntas_desempenio * 4)) + '</a>';
                    },
                    "targets": 2
                },
                {
                    "render": (data, type, row) => {
                        return '<a class="" style="color: blue;" onclick="visualzarEvaluacion(' + data + ')">' + obtenerTextoPotencial((row.suma_valor_potencial * 100 / (row.cantidad_preguntas_potencial * 4))*0.2) + '</a>';
                    },
                    "targets": 3
                },
//                {
//                    "render": (data, type, row) => {
//                        return '<a class="accionComentar" onclick="visualzarEvaluacionPeriodoPrueba(' + data + ')">' + formatearNumeroPorCantidadDecimales(row.suma_valor_periodo_prueba * 100 / (row.cantidad_preguntas_periodo_prueba * 4), 2) + '</a>';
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

function obtenerTextoDesempenioCompleto(porcentaje){
    const descripciones = [];
    descripciones['A'] = 'BUEN DESEMPEÑO';
    descripciones['B'] = 'DESEMPEÑO MEDIO';
    descripciones['C'] = 'DESEMPEÑO BAJO';
    
    var letra=obtenerTextoDesempenio(porcentaje);
    descripcionResultado=descripciones[letra];

    return letra+ ' - '+descripcionResultado;
}

function obtenerTextoDesempenio(porcentaje){
    descripcionResultado='';

    if(!isEmpty(porcentaje) && porcentaje!=0){
        if(porcentaje<33){
            descripcionResultado='C';
        }else if(porcentaje<67){            
            descripcionResultado='B';
        }else{
            descripcionResultado='A';
        }
    }

    return descripcionResultado;
}

function obtenerTextoPotencial(porcentaje){
    descripcionResultado='';
    
    if(!isEmpty(porcentaje) && porcentaje!=0){
        if(porcentaje<33){
            descripcionResultado='C';
        }else if(porcentaje<67){            
            descripcionResultado='B';
        }else{
            descripcionResultado='A';
        }
    }

    return descripcionResultado;
}

function prepareComentar(id,datos,edita) {
    $('#footerComentario').html('');
    
    var footer = '';
    /* footer += '<button id="btnGuardarComentario" onclick="guardarComentario(' + id + ')" type="button" class="btn btn-info"><i class="fa fa-save"></i> Guardar</button>'; */
    footer += '<button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cerrar</button>';
    $('#footerComentario').html(footer);
    $('#modalComentario').modal('show');

    if(datos==1){
        var itemLista=obtenerItemDeArrayXId(dataListaEvaluacion, 'id', id)

        $('#txtFortaleza').val(itemLista.fortaleza);
        $('#txtOportunidadMejora').val(itemLista.oportunidad_mejora);
    }else{        
        $('#txtFortaleza').val('');
        $('#txtOportunidadMejora').val('');
    }

    if(edita==0){
        $('#txtFortaleza').attr("readonly","true"); 
        $('#txtOportunidadMejora').attr("readonly","true"); 
        /* $('#btnGuardarComentario').hide(); */
    }else{
        $('#txtFortaleza').removeAttr("readonly");   
        $('#txtOportunidadMejora').removeAttr("readonly");   
        /* $('#btnGuardarComentario').show(); */
    }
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
		      obtenerReporteXPeriodoDesempenio();
	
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
function onResponseObtenerConfiguracionesVisualizar(data) {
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
function visualizar(evaluacionDesempenio, evaluacionPotencial,usuarioId,evaluacionDesempenioId,evaluacionPotencialId) {
    if (isEmpty(evaluacionDesempenio) || isEmpty(evaluacionPotencial)) {
        mostrarAdvertencia("Primero debe completar la evaluación de desempeño y potencial");
        return;
    }
    var periodo = select2.obtenerValor('cboPeriodo');
    
    loaderShow();
    ax.setAccion("reporteObtenerNineBoxDetallado");
    ax.addParamTmp("evaluacionDesempenio", evaluacionDesempenio);
    ax.addParamTmp("evaluacionPotencial", evaluacionPotencial);
    ax.addParamTmp("usuarioId", usuarioId);
    ax.addParamTmp("evaluacionDesempenioId", evaluacionDesempenioId);
    ax.addParamTmp("evaluacionPotencialId", evaluacionPotencialId);
    ax.addParamTmp('periodoId', periodo);
    ax.consumir();
    /* if (vistaJefeGerente == 1) {
        $('#modalReporteInmediato').modal('hide');
    } */
}
function onResponseReporteObtenerNineBoxDetallado(data) {
    console.log(data);

    //PARA OBTENER EL JEFE
    const maxItemDesempenio = data.desempenioEvaluaciones.reduce((max, item) => {
        return parseInt(item.categoria_nueva) > parseInt(max.categoria_nueva) ? item : max;
    }, data.desempenioEvaluaciones[0]);

    tituloModal("Colaborador evaluado: " + data.usuario[0].nombres);
    $("#pDatosColaborador").html(
        "<b>Puesto:</b> " + data.usuario[0].cargo+"<br>"+
        "<b>Área:</b> "+ data.usuario[0].area+"<br>"+
        "<b>Reporta a:</b> "+ maxItemDesempenio.usuario
    );

    $("#spanTituloNineBox").html("Nine Box: " + data.nineBox.valor);
    $(".btn-cuadrante").addClass("disabled");
    $(".btn-cuadrante").removeClass("cuadrante-seleccionado");
    $("#cuadrante" + data.nineBox.valor).removeClass("disabled");
    $("#cuadrante" + data.nineBox.valor).addClass("cuadrante-seleccionado");
    $("#tituloNineBox").html(data.nineBox.titulo);
    $("#descNineBox").html(data.nineBox.descripcion);

    cargarModal();

    $("#pEvaluacionGeneralDesempenio").html(obtenerTextoDesempenioCompleto(calcularPorcentajeValor(data.desempenioPreguntasJefe)));

    $("#pResultadoEvaluacion").html(
        "<b>Autoevaluación:</b> " + calcularPorcentajeValor(data.desempenioPreguntasAutoevaluacion)+" %<br>"+
        "<b>Evaluación de desempeño:</b> "+ calcularPorcentajeValor(data.desempenioPreguntasJefe)+" %<br>"+
        "<b>Evaluación de potencial:</b> "+ calcularPorcentajeValor(data.potencialPreguntasJefe)+" %"
    );

    const competenciaValores = sumarValoresPorCompetencia(data.desempenioPreguntasJefe);

    // Convertir el objeto competenciaValores en un array y procesar para mostrar solo la primera palabra en el eje X
    var dataCompetenciaValores = Object.keys(competenciaValores).map(function(key) {
        return {
            competencia: competenciaValores[key].descripcion.split(' ')[0],
            competenciaDescripcion: competenciaValores[key].descripcion,
            valor: competenciaValores[key].suma
        };
    });

    console.log(dataCompetenciaValores);

    // Configuración de la gráfica de barras
    $('#bar-chart').empty()
    
    setTimeout(function(){  
        new Morris.Bar({
            element: 'bar-chart',
            data: dataCompetenciaValores,
            xkey: 'competencia',
            ykeys: ['valor'],
            labels: ['Valor'],
            barColors: ['#0b62a4'],
            hideHover: 'auto',
            resize: true,
            hoverCallback: function (index, options, content, row) {
                return '<div style="background-color:white;padding:5px;border-radius:3px;"><b>' 
                    + row.competenciaDescripcion + '</b><br>Valor: ' 
                    + row.valor + '</div>';
            }
        });
    }, 500);
   
}

function sumarValoresPorCompetencia(data) {
    return data.reduce((acc, item) => {
      if (!acc[item.competencia_id]) {
        acc[item.competencia_id] = {
          descripcion: item.competencia_descripcion,
          suma: 0
        };
      }
      acc[item.competencia_id].suma += parseInt(item.valor);
      return acc;
    }, {});
  }

function calcularPorcentajeValor(dataPreguntas){
    var totalValorPreguntas=dataPreguntas.length * 4;
    var totalValorEvaluado=0;
    $.each(dataPreguntas, function (i, item) {
        totalValorEvaluado+=item.valor*1;
    });

    var porcentaje=(totalValorEvaluado/totalValorPreguntas)*100;

    return formatearNumeroPorCantidadDecimales(porcentaje,2);
}

function cargarModal() {
    $('#footer9Box').html('<button onclick="cerrarModal(' + vistaJefeGerente + ')" type="button" class="btn btn-danger" data-dismiss="modal">Cerrar</button>')
    $('#modal').modal('show');
}
function tituloModal(titulo) {
    $('.modal-title').empty();
    $('.modal-title').append(titulo);
}
function cerrarModal(tipo) {
    if (vistaJefeGerente == 1) {
        $('#modalReporteInmediato').modal('show');
    }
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
    ax.setAccion('obtenerReporteXPeriodoInmediatoDesempenio');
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
    ax.setAccion('obtenerReporteXPeriodoTotalDesempenio');
    ax.addParamTmp('usuarioId', id);
    ax.addParamTmp('periodoId', periodo);
    ax.consumir();
}

function onResponseObtenerReporteXPeriodoInmediatoDesempenio(data) {
  //  console.log(data);
    var visualizar = '';
    var reportePDF = '';
    if (!isEmpty(data)) {
        $('#tablaReporteInmediato').dataTable({
//        "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">',
            "data": data,
            "order": [0, "asc"],
            "columns": [
                {"data": "cod_ad", "width": "80px", "sClass": "text-center"},
                {"data": "evaluacion_desempenio_id", "width": "80px", "sClass": "text-center"},
                {"data": "evaluacion_potencial_id", "width": "80px", "sClass": "text-center"},
                {"data": "evaluacion_desempenio_id", "width": "120px", "sClass": "text-center"}
            ],
            "columnDefs": [
                {
                    "render": (data, type, row) => {
                        if (isEmpty(row.evaluacion_potencial_id) || isEmpty(row.evaluacion_desempenio_id)) {
                            return '<i style="color:#E9D832;" class="fa fa-warning "></i> Evaluación pendiente';
                        } else {
                            visualizar = '<form target="_blank" action="vistas/com/reporte/reporteInmediatoPDF.php" method="post">' +
                                    ' <a onclick="visualizar(' + formatearNumeroPorCantidadDecimales(row.suma_valor_desempenio * 100 / (row.cantidad_preguntas_desempenio * 4), 2) + ',' + formatearNumeroPorCantidadDecimales((row.suma_valor_potencial * 100 / (row.cantidad_preguntas_potencial * 4))*0.2, 2) + ',' + 1 + ')\n\
                        " class="accionVisualizar" title="Visualizar"><i class="fa fa fa-search"></i></a>';
                            reportePDF = '<a onclick="parentNode.submit();"\n\" class="accionEliminar" title="Reporte PDF"><i class="fa fa-file-pdf-o"></i></a>' +
                                    '<input type="hidden" name="anio" value="' + row.periodo + '"/>' +
                                    '<input type="hidden" name="cod_ad" value="' + row.cod_ad + '"/>' +
                            '<input type="hidden" name="usuario_id" value="' + (row.usuario_id || '') + '"/>' +
                            '<input type="hidden" name="periodo_id" value="' + (typeof rrPeriodoActual !== 'undefined' && rrPeriodoActual ? rrPeriodoActual.periodo_id : '') + '"/>' +
                                    '<input type="hidden" name="evaluacion_valor" value="' + formatearNumeroPorCantidadDecimales(row.suma_valor_desempenio * 100 / (row.cantidad_preguntas_desempenio * 4), 2) + '"/>' +
                                    '<input type="hidden" name="prp_valor" value="' + formatearNumeroPorCantidadDecimales((row.suma_valor_potencial * 100 / (row.cantidad_preguntas_potencial * 4))*0.2, 2) + '"/>';
                            '</form>';
                            return visualizar + ' ' + reportePDF;
                        }
                    },
                    "targets": 3
                },
                {
                    "render": (data, type, row) => {
                        return '<a class="accionEditar" onclick="visualzarEvaluacion(' + data + ',1)">' + formatearNumeroPorCantidadDecimales(row.suma_valor_desempenio * 100 / (row.cantidad_preguntas_desempenio * 4), 2) + '</a>';
                    },
                    "targets": 1
                },
                {
                    "render": (data, type, row) => {
                        return '<a class="accionEditar" onclick="visualzarEvaluacion(' + data + ',1)">' + formatearNumeroPorCantidadDecimales((row.suma_valor_potencial * 100 / (row.cantidad_preguntas_potencial * 4))*0.2, 2) + '</a>';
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
function onResponseObtenerReporteXPeriodoTotalDesempenio(data) {
   // console.log(data);
    var visualizar = '';
    var reportePDF = '';
    if (!isEmpty(data)) {
        $('#tablaReporteInmediato').dataTable({
//        "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">',
            "data": data,
            "order": [0, "asc"],
            "columns": [
                {"data": "cod_ad", "width": "80px", "sClass": "text-center"},
                {"data": "evaluacion_desempenio_id", "width": "80px", "sClass": "text-center"},
                {"data": "evaluacion_potencial_id", "width": "80px", "sClass": "text-center"},
                {"data": "evaluacion_desempenio_id", "width": "120px", "sClass": "text-center"}
            ],
            "columnDefs": [
                {
                    "render": (data, type, row) => {
                        if (isEmpty(row.evaluacion_potencial_id) || isEmpty(row.evaluacion_desempenio_id)) {
                            return '<i style="color:#E9D832;" class="fa fa-warning "></i> Evaluación pendiente';
                        } else {
                            visualizar = '<form target="_blank" action="vistas/com/reporte/reporteInmediatoPDF.php" method="post">' +
                                    ' <a onclick="visualizar(' + formatearNumeroPorCantidadDecimales(row.suma_valor_desempenio * 100 / (row.cantidad_preguntas_desempenio * 4), 2) + ',' + formatearNumeroPorCantidadDecimales((row.suma_valor_potencial * 100 / (row.cantidad_preguntas_potencial * 4))*0.2, 2) + ',' + 1 + ')\n\
                        " class="accionVisualizar" title="Visualizar"><i class="fa fa fa-search"></i></a>';
                            reportePDF = '<a onclick="parentNode.submit();"\n\" class="accionEliminar" title="Reporte PDF"><i class="fa fa-file-pdf-o"></i></a>' +
                                    '<input type="hidden" name="anio" value="' + row.periodo + '"/>' +
                                    '<input type="hidden" name="cod_ad" value="' + row.cod_ad + '"/>' +
                            '<input type="hidden" name="usuario_id" value="' + (row.usuario_id || '') + '"/>' +
                            '<input type="hidden" name="periodo_id" value="' + (typeof rrPeriodoActual !== 'undefined' && rrPeriodoActual ? rrPeriodoActual.periodo_id : '') + '"/>' +
                                    '<input type="hidden" name="evaluacion_valor" value="' + formatearNumeroPorCantidadDecimales(row.suma_valor_desempenio * 100 / (row.cantidad_preguntas_desempenio * 4), 2) + '"/>' +
                                    '<input type="hidden" name="prp_valor" value="' + formatearNumeroPorCantidadDecimales((row.suma_valor_potencial * 100 / (row.cantidad_preguntas_potencial * 4))*0.2, 2) + '"/>';
                            '</form>';
                            return visualizar + ' ' + reportePDF;
                        }
                    },
                    "targets": 3
                },
                {
                    "render": (data, type, row) => {
                        return '<a class="accionEditar" onclick="visualzarEvaluacion(' + data + ',1)">' + formatearNumeroPorCantidadDecimales(row.suma_valor_desempenio * 100 / (row.cantidad_preguntas_desempenio * 4), 2) + '</a>';
                    },
                    "targets": 1
                },
                {
                    "render": (data, type, row) => {
                        return '<a class="accionEditar" onclick="visualzarEvaluacion(' + data + ',1)">' + formatearNumeroPorCantidadDecimales((row.suma_valor_potencial * 100 / (row.cantidad_preguntas_potencial * 4))*0.2, 2) + '</a>';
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