/* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
var usuarioId = 0;
$(document).ready(function(){
    usuarioId = document.getElementById("usuarioId").value;
    if (!isEmpty(usuarioId)){
        var usuarioCodAd = document.getElementById("usuarioCodAd").value;
        var url = URL_BASE + "vistas/com/reporte/reporteRRHH.php";
        $("#tituloPrincipal").html('<a onclick="cargarDiv(\'#window\', \''+url+'\')" title="Click para seleccionar otro usuario">Reporte RRHH</a> > Reporte total de '+usuarioCodAd);
    }
    // seteamos la función del ajax en caso de éxito
    ax.setSuccess("successReporteTotal");
    // obtenemos todos los usuarios
    getAll();
    
    altura();
});

function getAll(){
    ax.setAccion("reporteGetTotal");
    ax.addParamTmp("usuarioId", usuarioId);
    ax.consumir();
}

function successReporteTotal(response){
    if (response.status == 'ok'){
        switch(response[PARAM_ACCION_NAME]){
            case 'reporteGetTotal':
                onResponseReporteGetInmediato(response.data);
                break;
            case 'reporteGetNineBox':
                onResponseReporteGetNineBox(response.data);
                break;
        }
    }
}

function onResponseReporteGetInmediato(data){
    if (isEmpty(data)) return;
    $.each(data, function(index, item){
        if (!isEmpty(data[index]["organizacion_cod"])){
            data[index]["cod_ad_desc"] = data[index]["cod_ad"] + ' <img src="vistas/images/banderas/'+data[index]["organizacion_cod"]+'.png" style="width: 18px; height: 15px;"/>';
        }else{
            data[index]["cod_ad_desc"] = data[index]["cod_ad"];
        }
        item["comentario"] = isEmpty(item["comentario"])?"": item["comentario"];
        var comentario = item["comentario"];
        var title = "Ver comentario";
        if (comentario.length > 120){
            comentario = comentario.slice(0, 115) + '...';
            title = "Ver todo el comentario";
        }else if (trim(comentario).length === 0){
            comentario = '';
            title = "";
        }
        comentario = '<a class="accionComentar" onClick="prepareComentar('+item['id']+', \''+item['comentario']+'\')" title="'+title+'">'+comentario+'</a>';
        data[index]["comentario_grid"] = comentario;
        
        item["evaluacion_valor"] = isEmpty(item["evaluacion_valor"])?"": item["evaluacion_valor"];
        var evaluacion = item["evaluacion_valor"];
        if (evaluacion.length !== 0){
            title = 'Editar evaluación';
            data[index]["evaluacion_grid"] = 
                    '<a class="accionEditar" onClick="editarEvaluacion('+item['id']+')" title="'+title+'">'+evaluacion+'</a>';
        }else{
            data[index]["evaluacion_grid"] = '';
        }
        
        var opciones = '<form target="_blank" action="vistas/com/reporte/reporteInmediatoPDF.php" method="post">' +
            '<a onClick="visualizar('+item['evaluacion_valor']+', '+item['prp_valor']+')" class="accionVisualizar" title="Visualizar"><i class="fa fa-search"></i> </a>'+
            '<a onclick="parentNode.submit();" class="accionEliminar" title="Ver PDF"><i class="fa fa-file-pdf-o"></i> </a>' +
            '<input type="hidden" name="anio" value="'+item['anio']+'"/>'+
            '<input type="hidden" name="cod_ad" value="'+item['cod_ad']+'"/>'+
            '<input type="hidden" name="evaluacion_valor" value="'+item['evaluacion_valor']+'"/>'+
            '<input type="hidden" name="prp_valor" value="'+item['prp_valor']+'"/>';            
            '</form>';
        data[index]["opciones"] = opciones;
//        data[index]["opciones"] = '<a href="" onClick="visualizar('+item['evaluacion_valor']+', '+item['prp_valor']+')" class="btn btn-xs btn-success btn-custom" data-toggle="modal" data-placement="top" data-toggle="tooltip" data-original-title="Visualizar"><i class="fa fa-pencil-square-o"></i> Visualizar</a>\n';
    });
    
    $('#datatable').dataTable( {
        "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">',
        "order": [[0, "desc"]],
        "data": data,
        "columns": [
            { "data": "anio" },
            {"data": "cod_ad_desc"},
            {"data": "organizacion"},
            { "data": "evaluacion_grid" },
            { "data": "prp_valor" },
            { "data": "comentario_grid" },
            { "data": "opciones" }
         ],
        "destroy": true
    });
    $("div.toolbar").html('<div id="datatable_filter" class="dataTables_filter"><label>Buscar usuario:<input type="search" class="form-control input-sm" placeholder="" aria-controls="datatable" id="txtUsuarioBuscador" name="txtUsuarioBuscador"></label></div>');
    $('#txtUsuarioBuscador').on( 'keyup click', function () {
        $('#datatable').DataTable().column(1).search(
            $('#txtUsuarioBuscador').val(),
            false,
            true
        ).draw();
    } );
}

function cargarModal()
{
    $('#modal').modal('show');
}

function tituloModal(titulo)
{
    $('.modal-title').empty();
    $('.modal-title').append(titulo);
}

function visualizar(evaluacionValor, prpValor){
    if (isEmpty(evaluacionValor) || isEmpty(prpValor)){
        mostrarAdvertencia("Primero debe completar la evaluación e ingresar el valor de PRP");
        return;
    }
    
    ax.setAccion("reporteGetNineBox");
    ax.addParamTmp("evaluacionValor", evaluacionValor);
    ax.addParamTmp("prpValor", prpValor);
    ax.consumir();
 }
 function onResponseReporteGetNineBox(data){
    tituloModal("Nine Box: " + data.valor);
    $(".btn-cuadrante").addClass("disabled");
    $(".btn-cuadrante").removeClass("cuadrante-seleccionado");
    $("#cuadrante"+data.valor).removeClass("disabled");
    $("#cuadrante"+data.valor).addClass("cuadrante-seleccionado");
    $("#tituloNineBox").html(data.titulo);
    $("#descNineBox").html(data.descripcion);
    cargarModal();
}
function prepareComentar(id, comentario){
    document.getElementById("evaluacionId").value = id;
    document.getElementById("comentario").value = comentario;
    $('#modalComentario').modal('show');
}
function editarEvaluacion(evaluacionId){
    varCommons.evaluacionId = evaluacionId;
    varCommons.accion = "editar";
    varCommons.paginaReferencia = "reporteTotal.php";
    cargarDiv('#window', 'vistas/com/reporte/nuevaEvaluacion.php');
}