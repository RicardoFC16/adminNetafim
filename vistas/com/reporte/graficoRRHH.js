/* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
$(document).ready(function(){
    // seteamos la función del ajax en caso de éxito
    ax.setSuccess("successGraficoRRHH");
    // obtenemos todos los usuarios
    getAll();
    altura();
});

function getAll(){
    ax.setAccion("getAllUsuarios");
    ax.consumir();
}

function successGraficoRRHH(response){
    if (response.status == 'ok'){
        switch(response[PARAM_ACCION_NAME]){
            case 'getAllUsuarios':
                onResponseGetAll(response.data);
                break;
        }
    }
}

function onResponseGetAll(data){
    $.each(data, function(index, item){
        if (!isEmpty(data[index]["organizacion_cod"])){
            data[index]["cod_ad_desc"] = data[index]["cod_ad"] + ' <img src="vistas/images/banderas/'+data[index]["organizacion_cod"]+'.png" style="width: 18px; height: 15px;"/>';
        }else{
            data[index]["cod_ad_desc"] = data[index]["cod_ad"];
        }
        data[index]["estado_desc"] = (data[index]["estado"] == 1)? "Activo" : "Inactivo";
        data[index]["opciones"] = '<a onClick="reportarInmediato('+item['id']+', \''+item['cod_ad']+'\')" class="accionVisualizar" title="Visualizar gráfico inmediato"><i class="fa fa-line-chart"></i> </a>'+
                                '<a onClick="reportarTotal('+item['id']+', \''+item['cod_ad']+'\')" class="accionVisualizar" title="Visualizar gráfico total"><i class="fa fa-area-chart"></i> </a>';
    });
    
    $('#datatable').dataTable( {
        "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">',
        "order": [[0, "desc"]],
        "data": data,
        "columns": [
            {"data": "cod_ad_desc", "width": "120px"},
            {"data": "organizacion", "width": "110px"},
            { "data": "jefe_cod_ad", "width": "70px" },
            { "data": "gerente_cod_ad", "width": "70px" },
            { "data": "perfiles", "width": "90px" },
            { "data": "estado_desc", "width": "50px" },
            { "data": "opciones", "width": "40px" }
         ],
        "destroy": true
    });
    
    $("div.toolbar").html('<div id="datatable_filter" class="dataTables_filter"><label>Buscar usuario:<input type="search" class="form-control input-sm" placeholder="" aria-controls="datatable" id="txtUsuarioBuscador" name="txtUsuarioBuscador"></label></div>');
    $('#txtUsuarioBuscador').on( 'keyup click', function () {
        $('#datatable').DataTable().column(0).search(
            $('#txtUsuarioBuscador').val(),
            false,
            true
        ).draw();
    } );
}
function reportarInmediato(id, codAd){
    var url = URL_BASE+"vistas/com/reporte/graficoInmediato.php?usuarioId="+id+"&usuarioCodAd="+codAd;
    cargarDiv("#window", url);
}
function reportarTotal(id, codAd){
    var url = URL_BASE+"vistas/com/reporte/graficoTotal.php?usuarioId="+id+"&usuarioCodAd="+codAd;
    cargarDiv("#window", url);
}
function grafRrhhPdf(id, codAd){
    var url = URL_BASE+"vistas/com/reporte/graficoTotal.php?usuarioId="+id+"&usuarioCodAd="+codAd;

    $(".left-panel").remove();
    $(".top-head").remove();
    $("#window").remove("page-title");
    cargarDiv("#window", url);
}