/* 
 /* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
var main = null;
var combos;

$(document).ready(function () {
    select2.iniciar();
    ax.setSuccess("successTalent");
    obtenerConfiguracionesIniciales();
});

function successTalent(response) {
    if (response.status == 'ok') {
        if (response.data == null)
            response.data = [];
        switch (response[PARAM_ACCION_NAME]) {
            case 'obtenerConfiguracionesMatrizRiesgo':
                onResponseobtenerConfiguracionesMatrizRiesgo(response.data);
                break;
            case 'obtenerMatrizRiesgoXPeriodo':
                onResponseObtenerMatrizRiesgoXPeriodo(response.data);
                loaderClose();  
                break;
        }
    }
}

function obtenerConfiguracionesIniciales() {
//    loaderShow();
    ax.setAccion('obtenerConfiguracionesMatrizRiesgo');
    ax.consumir();
}

function onResponseobtenerConfiguracionesMatrizRiesgo(data) {
    select2.cargarSeleccione('cboPeriodo', data, 'id', 'periodo', 'Seleccione periodo');
    var periodoId;
    $.each(data,(i,item)=>{
        if(item.estado == 1){
            periodoId = item.id;
        }
    })
    select2.asignarValor('cboPeriodo',periodoId);
    obtenerReporteXPeriodo();
}
function obtenerReporteXPeriodo() {
    var periodoId = select2.obtenerValor('cboPeriodo');
    if (!isEmpty(periodoId) || periodoId != -1) {
        loaderShow();
        ax.setAccion('obtenerMatrizRiesgoXPeriodo');
        ax.addParamTmp('periodoId', periodoId);
        ax.consumir();
    }
}
function onResponseObtenerMatrizRiesgoXPeriodo(data) {
    cleanTable();
    var rows = $('table#matrix').find('tbody').find('tr');
    if (!isEmpty(data)) {
        $.each(data, function (index, item) {          
            var text = formatText(item);
            var row = 3 - item.sucesor_preparacion1 * 1;
            var col = item.riesgo_retiro_id * 1;
            col = (row == 0) ? col + 1 : col;
            if(row == 3){col=0};
            var content = $(rows[row]).find('td:eq(' + col + ')').html();
            content = (content == "") ? content : content + "<br>";
            content += text;
            $(rows[row]).find('td:eq(' + col + ')').html(content);
        });
    }
}
function formatText(item) {
    var p = item.posicion_critica;
    var job_name = item.cargo == null ? "Undefined" : item.cargo;
    var text = (item.sucesor_usuario1 * 1 > 0) ? job_name : "<i>" + job_name + "</i>";
    if (p == 3) {
        return "<b><u>" + text + "<u></b>"
    } else if (p > 1) {
        return "<b>" + text + "</b>"
    }
    return text;
}
function cleanTable() {
    $(".txt").html("");
}