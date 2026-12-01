/* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */


$(document).ready(function () {
    select2.iniciar();
    ax.setSuccess("successTalent");
    obtenerConfiguracionesMatrizPotencial();
});

function successTalent(response) {
    if (response.status == 'ok') {
        if (response.data == null)
            response.data = [];
        switch (response[PARAM_ACCION_NAME]) {
            case 'obtenerConfiguracionesMatrizPotencial':
                onResponseObtenerConfiguracionesMatrizPotencial(response.data);
                break;
            case 'obtenerMatrizPotencialXPeriodo':
                onResponseObtenerMatrizPotencialXPeriodo(response.data);
                loaderClose();
                break;
        }
    }
}

function obtenerConfiguracionesMatrizPotencial() {
    loaderShow();
    ax.setAccion('obtenerConfiguracionesMatrizPotencial');
    ax.consumir();
}

function onResponseObtenerConfiguracionesMatrizPotencial(data) {    
    select2.cargarSeleccione('cboPeriodo', data, 'id', 'periodo', 'Seleccione periodo');
    var periodoId;
    $.each(data, (i, item) => {
        if (item.estado == 1) {
            periodoId = item.id;
        }
    })
    select2.asignarValor('cboPeriodo', periodoId);
    obtenerReporteXPeriodo();
}

function obtenerReporteXPeriodo() {
    var periodoId = select2.obtenerValor('cboPeriodo');    
    if (!isEmpty(periodoId) || periodoId != -1) {
        loaderShow();
        ax.setAccion('obtenerMatrizPotencialXPeriodo');
        ax.addParamTmp('periodoId', periodoId);
        ax.consumir();
    }
}

function onResponseObtenerMatrizPotencialXPeriodo(data) {
   // console.log(data);
    cleanTable();
    var rows = $('table#matrix').find('tbody').find('tr');
    if (!isEmpty(data)) {
        $.each(data, function (index, item) {
            var fullName = item.nombres;
//            var fullName = item.first_name + " " + item.last_name;
            fullName += item.talento_clave * 1 == 1 ? "*" : "";
            var row = 3 - item.potencial_final * 1;
            var col = item.rendimiento_final * 1;
            col = (row == 0) ? col + 1 : col;
            var content = $(rows[row]).find('td:eq(' + col + ')').html();
            content = (content == "") ? content : content + "<br>";
            content += fullName;
            $(rows[row]).find('td:eq(' + col + ')').html(content);
        });
    }
}

function cleanTable() {
    $(".txt").html("");
}