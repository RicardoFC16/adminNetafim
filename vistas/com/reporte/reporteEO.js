/* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
$(document).ready(function(){
    // seteamos la función del ajax en caso de éxito
    ax.setSuccess("successReporteEO");
    // obtenemos todos los usuarios
    getAll();
    altura();
});

function getAll(){
    ax.setAccion("obtenerEstructuraOrganizacional");
    ax.consumir();
}

function successReporteEO(response){
    if (response.status == 'ok'){
        switch(response[PARAM_ACCION_NAME]){
            case 'obtenerEstructuraOrganizacional':
                onResponseObtenerEstructuraOrganizacional(response.data);
                break;
        }
    }
}
var indexTree = 0;
function onResponseObtenerEstructuraOrganizacional(data){
    crearTree("tree", data);
}
function crearTree(contenedor, data){
  //  console.log(data);
    var nuevoContenedor = crearOl(contenedor);
    $.each(data, function(index, item){
        crearLi(nuevoContenedor, item);
        if (!isEmpty(item["hijos"])){
            crearTree(nuevoContenedor, item["hijos"]);
        }
    });
}
function crearOl(contenedor){
    indexTree += 1;
    var nuevoId = 'treeContenedor_Ol_'+indexTree;
    $("#"+ contenedor).append('<ol class="dd-list" id="'+nuevoId+'"></ol>');
    return nuevoId;
}
function crearLi(contenedor, organizacion){
    var nuevoId = 'treeContenedor_li_'+organizacion.org_id;
    $("#"+ contenedor).append('<li class="dd-item">'+
                                '<div class="dd-handle">'+
                                '    <a class="accionInmediato" title="Ver reporte inmediato" onclick="verReporteInmediato('+organizacion.org_id+',\''+organizacion.org_codigo+'\')"><i class="fa fa-user"></i></a>'+
                                '    <a class="accionTotal" title="Ver reporte total" onclick="verReporteTotal('+organizacion.org_id+',\''+organizacion.org_codigo+'\')"><i class="fa fa-users"></i></a>'+
                                '    <a class="accionVisualizar" title="Ver gráfico inmediato" onclick="verGraficoInmediato('+organizacion.org_id+',\''+organizacion.org_codigo+'\')"><i class="fa fa-line-chart"></i></a>'+
                                '    <a class="accionVisualizar" title="Ver gráfico total" onclick="verGraficoTotal('+organizacion.org_id+',\''+organizacion.org_codigo+'\')"><i class="fa fa-area-chart"></i></a>'+
                                '     | '+ organizacion.org_nombre + ' [' + organizacion.org_codigo + ']' +
                                '</div>'+
                            '</li>');
    return nuevoId;
}
//function crearLi(contenedor, organizacion) {
//    var nuevoId = 'treeContenedor_li_' + organizacion.id;
//    $("#" + contenedor).append('<li class="dd-item">' +
//            '<div class="dd-handle">' +
//            '    <a class="accionInmediato" title="Ver reporte inmediato" onclick="verReporteInmediato(' + organizacion.id + ',\'' + organizacion.org_codigo + '\')"><i class="fa fa-user"></i></a>' +
//            '    <a class="accionTotal" title="Ver reporte total" onclick="verReporteTotal(' + organizacion.id + ',\'' + organizacion.org_codigo + '\')"><i class="fa fa-users"></i></a>' +
//            '    <a class="accionVisualizar" title="Ver gráfico inmediato" onclick="verGraficoInmediato(' + organizacion.id + ',\'' + organizacion.org_codigo + '\')"><i class="fa fa-line-chart"></i></a>' +
//            '    <a class="accionVisualizar" title="Ver gráfico total" onclick="verGraficoTotal(' + organizacion.id + ',\'' + organizacion.org_codigo + '\')"><i class="fa fa-area-chart"></i></a>' +
//            '     | ' + organizacion.descripcion +
//            '</div>' +
//            '</li>');
//    return nuevoId;
//}
function verReporteInmediato(id, orgNombre){
    var url = URL_BASE+"vistas/com/reporte/reporteInmediatoEO.php?orgId="+id+"&orgNombre="+orgNombre;
    cargarDiv("#window", url);
}
function verReporteTotal(id, orgNombre){
    var url = URL_BASE+"vistas/com/reporte/reporteTotalEO.php?orgId="+id+"&orgNombre="+orgNombre;
    cargarDiv("#window", url);
}
function verGraficoInmediato(id, orgNombre){
    var url = URL_BASE+"vistas/com/reporte/graficoInmediatoEO.php?orgId="+id+"&orgNombre="+orgNombre;
    cargarDiv("#window", url);
}
function verGraficoTotal(id, orgNombre){
    var url = URL_BASE+"vistas/com/reporte/graficoTotalEO.php?orgId="+id+"&orgNombre="+orgNombre;
    cargarDiv("#window", url);
}