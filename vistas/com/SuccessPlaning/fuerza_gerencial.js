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
            case 'obtenerConfiguracionesGerencial':
                onResponseObtenerConfiguracionesGerencial(response.data);
                break;
            case 'obtenerMatrizGerencialXPeriodo':
                onResponseObtenerMatrizGerencialXPeriodo(response.data);
                loaderClose();
                break;
        }
    }
}

function obtenerConfiguracionesIniciales() {
    loaderShow();
    ax.setAccion('obtenerConfiguracionesGerencial');
    ax.consumir();
}

function onResponseObtenerConfiguracionesGerencial(data) {
    var periodo = data.periodo;
    combos = data.combos;
    select2.cargarSeleccione('cboPeriodo', periodo, 'id', 'periodo', 'Seleccione periodo');
    var periodoId;
    $.each(data.periodo, (i, item) => {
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
        ax.setAccion('obtenerMatrizGerencialXPeriodo');
        ax.addParamTmp('periodoId', periodoId);
        ax.consumir();
    }
}

function onResponseObtenerMatrizGerencialXPeriodo(data) {
    cleanTables();
    var i = 1;
    var virtual = null;
    if (!isEmpty(data)) {
        $("#first").find(".col-1").empty();
        $("#first").find(".col-2").empty();
        $("#first").find(".col-3").empty();
        $.each(data, function (index, item) {
            var r = i % 3;  // r = 1  i = 1
            r = (r == 0) ? 3 : r; // r = 1
            var setAt = $("#first").find(".col-" + r); //col-1
            if (i % 3 == 1 && i > 3) {
                virtual = $("#base").clone();
                virtual.prop("hidden", false);
                $("#first").after(virtual);
            }
            if (i > 3) {
                setAt = virtual.find(".col-" + r);
            }

            setAt.append(getCloneTable(item));
            i++;
        });
    } else {
        $("#first").find(".col-1").empty();
        $("#first").find(".col-2").empty();
        $("#first").find(".col-3").empty();
    }
}


function getValueById(data, id) {
    var value = "";
    if (!isEmpty(data)) {
        $.each(data, function (index, item) {
            if (item.id * 1 == id * 1) {
                value = item.descripcion;
            }
        });
    }
    return value;
}
function cleanTables() {
    $(".col-1").html("");
    $(".col-2").html("");
    $(".col-3").html("");
}

function getCloneTable(item) {

    var clone = $("#table-model").clone();
//    var fullName = item.first_name + " " + item.last_name;
    var fullName = item.nombres;
    fullName += item.talento_clave * 1 == 1 ? "*" : "";
    var rendimiento = item.rendimiento_final == null ? " " : getValueById(combos.rendimientos, item.rendimiento_final);
    ;
    var riesgo = item.riesgo_retiro_id == null ? " " : getValueById(combos.riesgos, item.riesgo_retiro_id);
    var sucesor1 = item.sucesor_usuario1 == null ? " " : getValueById(combos.sucesores, item.sucesor_usuario1);
    var sucesor2 = item.sucesor_usuario2 == null ? " " : getValueById(combos.sucesores, item.sucesor_usuario2);
    var spreparacion1 = item.sucesor_preparacion1 == null ? " " : getValueById(combos.preparaciones, item.sucesor_preparacion1);
    var spreparacion2 = item.sucesor_preparacion2 == null ? " " : getValueById(combos.preparaciones, item.sucesor_preparacion2);
    var nominacion1 = item.nominacion_cargo1 == null ? " " : getValueById(combos.cargos, item.nominacion_cargo1);
    var nominacion2 = item.nominacion_cargo2 == null ? " " : getValueById(combos.cargos, item.nominacion_cargo2);
    var npreparacion1 = item.nominacion_preparacion1 == null ? " " : getValueById(combos.preparaciones, item.nominacion_preparacion1);
    var npreparacion2 = item.nominacion_preparacion2 == null ? " " : getValueById(combos.preparaciones, item.nominacion_preparacion2);
    var posicion = item.posicion_critica_id;

    clone.removeAttr("id");
    clone.find(".nombre").html(fullName);
    clone.find(".rendimiento").html(rendimiento + " | " + riesgo);
    clone.find(".sucesor1").html(sucesor1);
    clone.find(".spreparacion1").html(spreparacion1);
    clone.find(".sucesor2").html(sucesor2);
    clone.find(".spreparacion2").html(spreparacion2);
    clone.find(".nominacion1").html(nominacion1);
    clone.find(".npreparacion1").html(npreparacion1);
    clone.find(".nominacion2").html(nominacion2);
    clone.find(".npreparacion2").html(npreparacion2);

    if (posicion == 3) {
        clone.removeClass("mtable-default").addClass("mtable-danger-line");
    } else if (posicion == 2) {
        clone.removeClass("mtable-default").addClass("mtable-danger-dash");
    }
    if (item.rendimiento_final == 3 && item.potencial_final == 3) {
        clone.find(".nombre").addClass("bg-success");
    } else if ((item.rendimiento_final == 3 && item.potencial_final == 2) ||
            (item.rendimiento_final == 2 && item.potencial_final == 3)) {
        clone.find(".nombre").addClass("bg-info");
    } else if (item.rendimiento_final == 1 && item.potencial_final == 1) {
        clone.find(".nombre").addClass("bg-muted");
    }
    return clone;

}