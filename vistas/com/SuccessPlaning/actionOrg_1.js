/* 
 /* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
var yesno = [{"id" : 1,"descripcion" : "Yes"},{"id" : 0,"descripcion" : "No"}];
var main = null;
var tableAction = null;
var combos;

$(document).ready(function(){
    loaderShow("#ActionContenedor");
    ax.setSuccess("successTalent");
    ax.setAccion("getAllAnios");
    ax.consumir();
    
    
});

$('#cboAnio').change(function(){
    var v = $(this).val();
    if(v.length == 0)
        return;
    getAllCombos(v);
    
});
function getAllCombos(anioId){
    ax.setSuccess("successTalent");
    ax.setAccion("getAllCombos");
    ax.addParamTmp("anioId",anioId);
    ax.consumir();
}

function getAllParticipantes(){
    var anioId = $('#cboAnio').val();
    loaderShow("#ActionContenedor");
    ax.setSuccess("successTalent");
    ax.setAccion("getAllParticipantesOrganizacional");
    ax.addParamTmp("anioId",anioId);
    ax.consumir();
}

function getComboData(id, data, name, multiple){
    var mutiple = (typeof multiple != 'undefined') ? "multiple='multiple'" : "";
    var combo = "<select name='" + name + "[]' class='select2 cmb-" + name + "' " + mutiple + ">";
    $.each(data,function(index, item){
        var selected = item.id*1 === id*1 ? "selected" : "";
        combo += "<option value='" + item.id + "'" + selected + ">"+ item.descripcion+"</option>";
    });
    combo+= "</select>";
    return combo;
}

function getComboFiltrado(id, data, name, campo, filtro ){
    var combo = "<select name='" + name + "[]' class='select2 cmb-" + name + "'>";
    $.each(data,function(index, item){
        if(data[index][campo] == filtro || index == 0){
            var selected = item.id*1 === id*1 ? "selected" : "";
            combo += "<option value='" + item.id + "'" + selected + ">"+ item.descripcion+"</option>";
        }
    });
    combo+= "</select>";
    return combo;
}

function successTalent(response){
    if (response.status == 'ok'){
        if(response.data == null)
            response.data = [];
        switch(response[PARAM_ACCION_NAME]){
            case 'getAllCombos':
                combos = response.data;
                getAllParticipantes();
                break;
            case 'getAllAnios':
                onResponseGetAllAnios(response.data);
                break;
            case 'getAllParticipantesOrganizacional':
                main = response.data;
                loadPersonalTable(response.data);
                loaderClose();
                break;
        }
    }
}

function onResponseGetAllAnios(data){
    $.each(data, function (index, value) {
        $('#cboAnio').append('<option value="' + value.id + '">' + value.nombre + '</option>');
    });
    $('#cboAnio').select2({width: "100%"});
}

function loadPersonalTable(data){
    tableAction = $("#ActionTable").DataTable({
        "iDisplayLength": 50,
        "scrollX": true,
        "sorting" : false,
        "order": [[1, "desc"]],
        "bSort" : false,
        "data": data,
        "columns": [
            {"data": "descripcion", 
                render: function(data, type, row){
                    return  row.gbu + "/ " + data;
                }
            },
            {"data": "objetivo", 
                render: function(data, type, row){
                    var data = data == null ? "" : data;
                    return "<textarea rowspan='3' name='objetivo[]' style='width: 100%; resize: none;'>" + data + "</textarea>";
                }
            },
            {"data": "necesidad", 
                render: function(data, type, row){
                    var data = data == null ? "" : data;
                    return "<textarea rowspan='3' name='necesidad[]' style='width: 100%; resize: none;'>" + data + "</textarea>";
                }
            },
            {"data": "propietario_id", 
                render: function(data, type, row){
                    return getComboFiltrado(data, combos.owners, "propietario", "org_id" ,row.id);
                }
            },
            {"data": "participantes", "width": "8%", 
                render: function(data, type, row){
                    return "<input type='number' min='0' class='input-participantes' name='participantes[]' value='" + data + "' />";
                }
            },
            {"data": "accion_estado_id", 
                render: function(data, type, row){
                    return getComboData(data, combos.acciones, "accion_estado");
                }
            },
            {"data": "exito", "width": "10%",
                render: function(data, type, row){
                    return getComboData(data, yesno, "exito");
                }
            },
            {"data": "comentario", 
                render: function(data, type, row){
                    var data = data == null ? "" : data;
                    return "<textarea rowspan='3' name='comentario[]' style='width: 100%; resize: none;'>" + data + "</textarea>";
                }
            }
        ],
        "destroy": true
    });
    $(".cmb-propietario").select2({width: '100%'});
    $(".cmb-accion_estado").select2({width: '100%'});
    $(".cmb-exito").select2({width: '100%'});
    $(".cmb-participante").select2({width: '100%'});
}

function getCampoData(data, campo){
    var a = [];
    $.each(data, function(index, item){
        a.push(data[index][campo]);
    });
    return a;
}

function guardar(enviar){
    var anioId = $('#cboAnio').val();
    
    if(anioId == "") {
        mostrarAdvertencia("Debe seleccionar un periodo para modificar");
        return false;
    }
    var individual = tableAction.$('textarea, input, select').serialize();
    
    loaderShow("#ActionContenedor");
    ax.setAccion("guardarAccionOrganizacional");
    ax.addParamTmp("main", getCampoData(main,"id"));
    ax.addParamTmp("individual", individual);
    ax.addParamTmp("anioId", anioId);
    ax.consumir();
}

function cancelar()
{
    cargarDiv('#window', 'vistas/com/SuccessPlaning/actionInd.php');
}
