/* 
 /* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
var main = null;
var combos;

$(document).ready(function () {
    loaderShow("#MatrixContenedor");
    ax.setSuccess("successTalent");
    ax.setAccion("getAllAnios");
    ax.consumir();

    ax.setSuccess("successTalent");
    ax.setAccion("getAllCombos");
    ax.consumir();
});

$('#cboAnio').change(function () {
    var v = $(this).val();
    if (v.length == 0)
        return;
    getAllParticipantes(v);

});

function getAllParticipantes(anioId) {
    loaderShow("#MatrixContenedor");
    cleanTables();
    ax.setSuccess("successTalent");
    ax.setAccion("getAllParticipantes");
    ax.addParamTmp("anioId", anioId);
    ax.consumir();
}

function successTalent(response) {
    if (response.status == 'ok') {
        if (response.data == null)
            response.data = [];
        switch (response[PARAM_ACCION_NAME]) {
            case 'getAllCombos':
                combos = response.data;
                break;
            case 'getAllAnios':
                onResponseGetAllAnios(response.data);
                break;
            case 'getAllParticipantes':
                onResponseDrawTable(response.data);
                loaderClose();
                break;
        }
    }
}

function onResponseGetAllAnios(data) {
    $.each(data, function (index, value) {
        $('#cboAnio').append('<option value="' + value.id + '">' + value.nombre + '</option>');
    });
    $('#cboAnio').select2({width: "100%"});
}
function onResponseDrawTable(data) {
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
    $("#col-1").empty();
    $("#col-2").empty();
    $("#col-3").empty();
}

function getCloneTable(item) {

    var clone = $("#table-model").clone();
//    var fullName = item.first_name + " " + item.last_name;
    var fullName = item.cod_ad;
//    fullName += item.key_talent * 1 == 1 ? "*" : "";
    var rendimiento = item.rendimiento_final == null ? " " : getValueById(combos.rendimientos, item.rendimiento_final);
    ;
    var riesgo = item.riesgo_retiro == null ? " " : getValueById(combos.riesgos, item.riesgo_retiro);
    var sucesor1 = item.sucesor1 == null ? " " : getValueById(combos.sucesores, item.sucesor1);
    var sucesor2 = item.sucesor2 == null ? " " : getValueById(combos.sucesores, item.sucesor2);
    var spreparacion1 = item.preparacion_sucesor1 == null ? " " : getValueById(combos.preparaciones, item.preparacion_sucesor1);
    var spreparacion2 = item.preparacion_sucesor2 == null ? " " : getValueById(combos.preparaciones, item.preparacion_sucesor2);
    var nominacion1 = item.nominacion1 == null ? " " : getValueById(combos.cargos, item.nominacion1);
    var nominacion2 = item.nominacion2 == null ? " " : getValueById(combos.cargos, item.nominacion2);
    var npreparacion1 = item.preparacion1_id == null ? " " : getValueById(combos.preparaciones, item.preparacion1_id);
    var npreparacion2 = item.preparacion2 == null ? " " : getValueById(combos.preparaciones, item.preparacion2);
    var posicion = item.posicion_critica;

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
   // console.log(clone);
    return clone;

}