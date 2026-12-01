/* 
 /* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
var main = null;
var _display = -1;
var yesno = [{"id" : 1,"descripcion" : "Yes"},{"id" : 0,"descripcion" : "No"}];
var visitados = {"potential": 0, "nomination": 0, "risk": 0, "successors": 0, "comments": 0};
var combos;
var tablePersonal = null;
var tablePotential = null;
var tableNomination = null;
var tableRisk = null;
var tableSuccessors = null;
var tableComments = null;

$(document).ready(function(){
    ax.setSuccess("successTalent");
    ax.setAccion("getAllAnios");
    ax.consumir();
    
    ax.setSuccess("successTalent");
    ax.setAccion("getAllCombos");
    ax.consumir();
});

$('#cboAnio').change(function(){
    var v = $(this).val();
    if(v.length == 0)
        return;
    visitados = {"potential": 0, "nomination": 0, "risk": 0, "successors": 0, "comments": 0};
    activaTab("personal");
    getAllParticipantes(v);
});

$('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
  var target = $(e.target).attr("href");
  switch (target) {
      case "#potential":
          if(visitados.potential < 1){
              loadPotentialTable(main);
              visitados.potential = 1;
          }
          break;
      case "#nominations":
          if(visitados.nomination < 1){
              loadNominationTable(main);
              visitados.nomination = 1;
          }
          break;
      case "#risk":
          if(visitados.risk < 1){
              loadRiskTable(main);
              visitados.risk = 1;
          }
          break;
      case "#successors":
          if(visitados.successors < 1){
              loadSuccessorsTable(main);
              visitados.successors = 1;
          }
          break;
      case "#comments":
          if(visitados.comments < 1){
              loadCommentTable(main);
              visitados.comments = 1;
          }
          break;
  }
});

function getAllParticipantes(anioId){
    loaderShow("#talentReviewContenedor");
    ax.setSuccess("successTalent");
    ax.setAccion("getAllParticipantes");
//    ocultaBotones();
    ax.addParamTmp("anioId",anioId);
    ax.consumir();
}

function activaTab(tab){
    $('.nav-tabs a[href="#' + tab + '"]').tab('show');
};

function getAllUsuariosInfo(){
    loaderShow("#talentReviewContenedor");
    ax.setSuccess("successTalent");
    ax.setAccion("getAllUsuariosInfo");
    ax.consumir();
}

function getComboDataString(id, data, name, optionSelect){
    var combo = "<select name='" + name + "[]' class='select2 cmb-" + name + "'>";
    if (optionSelect)
        combo += "<option value='-1'>Select</option>";
    if(!isEmpty(data)){
        $.each(data,function(index, item){
            var selected = item.id*1 === id*1 ? "selected" : "";
            combo += "<option value='" + item.id + "'" + selected + ">"+ item.descripcion+"</option>";
        });
    }
    combo+= "</select>";
    return combo;
}
function getComboData(id, data, name){
    return getComboDataString(id, data, name, true);
}
function getComboDataYN(id, data, name){
    return getComboDataString(id, data, name, false);
}

function ocultaBotones(){
    if (varCommons.accion == 'visualizar'){
        $("#btnGuardar").hide();
        $("#btnEnviar").hide();
    }else{
        $("#btnGuardar").show();
        $("#btnEnviar").show();
    }
}

function loadPersonalTable(data){
    
//    "iDisplayLength": _display,
//    breakFunction();
    $("#PersonalTable").show();
    tablePersonal = $("#PersonalTable").DataTable({
        "iDisplayLength": _display,
        "scrollX": true,
        "sorting" : false,
        "order": [[6, "desc"]],
        "bSort" : false,
        "data": data,
        "columns": [
//            {"data": "dni", "width": "100px"},
            {"data": "id", "width": "100px"},
//            {"data": "first_name", "width": "100px"},
            {"data": "cod_ad", "width": "100px"},
//            {"data": "last_name", "width": "100px"},
            {"data": "org_nombre", "width": "100px"},
            {"data": "job_title", "width": "180px"},
            {"data": "job_name", "width": "180px"},
            {"data": "function", "width": "150px"},
//            {"data": "jefe", "width": "150px", 
            {"data": "jefe_cod_ad", "width": "150px"
//                render: function(data, type, row){
//                    if(data.name.trim().length <2)
//                        return "";
//                    return data.name;
//                }
            },
//            {"data": "jefe", "width": "150px"
////                render: function(data, type, row){
////                    return data.job_name;
////                }
//            },
            {"data": "jefe_cod_ad", "width": "150px"
//                render: function(data, type, row){
//                    return data.job_name;
//                }
            },
            {"data": "division", "width": "80px"},
//            {"data": "business_unit", "width": "80px"},
            {"data": "id", "width": "80px"},
//            {"data": "country", "width": "80px"},
            {"data": "id", "width": "80px"},
//            {"data": "hire_date", "width":  "80px"},
            {"data": "id", "width":  "80px"},
//            {"data": "tenencia", "width": "220px",
            {"data": "id", "width": "220px",
                render: function(data, type, row){
                    var data = data == null ? "" : data;
                    return "<input name='tenencia[]' id='tenencia[]' style='width: 100%; resize: none;' value='" + data + "'/>";
                }},
            {"data": "gender", "width": "70px",
                render: function(data, type, row){
                    if(data == "F"){
                        return "Female";
                    }
                    return "Male";
                }
            },
            {"data": "educacion_id", "width": "220px",
                render: function(data, type, row){
                    return getComboData(data, combos.educaciones, "educacion");
                }
            }
        ],
        "dom": '<"top"f>rt<"bottom"><"clear">',
        "destroy": true
    });
    $(".cmb-educacion").select2({width: '100%'});
    
//    $(".table thead > tr > th, .table tbody > tr > th, .table tfoot > tr > th, .table thead > tr > td, .table tbody > tr > td, .table tfoot > tr > td").css("padding", "2px");
//    $(".table thead > tr > th, .table tbody > tr > th, .table tfoot > tr > th, .table thead > tr > td, .table tbody > tr > td, .table tfoot > tr > td").append("padding");
    
}

function loadPotentialTable(data){
    tablePotential = $("#PotentialTable").DataTable({
        "iDisplayLength": _display,
        "scrollX": true,
        "sorting" : false,
        "order": [[1, "desc"]],
        "bSort" : false,
        "data": data,
        "columns": [
//            {"data": "dni", "width": "100px"},
            {"data": "id", "width": "100px"},
//            {"data": "first_name", "width": "100px"},
            {"data": "cod_ad", "width": "100px"},
//            {"data": "last_name", "width": "100px"},
            {"data": "org_nombre", "width": "100px"},
            {"data": "prp_anterior", "width": "220px", 
                render: function(data, type, row){
                    return getComboData(data, combos.performances, "prp");
                }
            },
            {"data": "prp_anterior", "width": "220px", 
                render: function(data, type, row){
                    if(data*1 < 3){
                        return combos.rendimientos[0].descripcion;
                    }
                    else if(data*1 > 3){
                        return combos.rendimientos[2].descripcion;
                    }
                    return combos.rendimientos[1].descripcion;
                }
            },
            {"data": "rendimiento_final", "width": "220px", 
                render: function(data, type, row){
                    return getComboData(data, combos.rendimientos, "rendimiento");
                }
            },
            {"data": "potencial_final", "width": "220px", 
                render: function(data, type, row){
                    return getComboData(data, combos.potenciales, "potencial");
                }
            },
            {"data": "key_talent", "width": "60px", 
                render: function(data, type, row){
                    return getComboDataYN(data, yesno, "keytalent");
                }
            },
            {"data": "key_employee", "width": "60px", 
                render: function(data, type, row){
                    return getComboDataYN(data, yesno, "keyemployee");
                }
            }
        ],
        "dom": '<"top"f>rt<"bottom"><"clear">',
        "destroy": true
    });
    $(".cmb-prp").change(function(){
        var data = $(this).val();
        var parent = $(this).parents('tr').find("td:eq(4)");
        if(data*1 < 3){
            parent.text(combos.rendimientos[0].descripcion);
        }
        else if(data*1 > 3){
            parent.text(combos.rendimientos[2].descripcion);
        }
        else{
            parent.text(combos.rendimientos[1].descripcion);
        }
        return;
    });
    
    $(".cmb-prp").select2({width: '100%'});
    $(".cmb-rendimiento").select2({width: '100%'});
    $(".cmb-potencial").select2({width: '100%'});
    $(".cmb-keytalent").select2({width: '100%'});
    $(".cmb-keyemployee").select2({width: '100%'});
    
    if(data.length > 0){
        $("#anio_anterior").text(data[0].anio_anterior_nombre);
    }
}

function loadNominationTable(data){
    tableNomination = $("#NominationTable").DataTable({
        "iDisplayLength": _display,
        "scrollX": true,
        "sorting" : false,
        "order": [[1, "desc"]],
        "bSort" : false,
        "data": data,
        "columns": [
//            {"data": "dni", "width": "100px"},
            {"data": "id", "width": "100px"},
//            {"data": "first_name", "width": "100px"},
            {"data": "cod_ad", "width": "100px"},
//            {"data": "last_name", "width": "100px"},
            {"data": "org_nombre", "width": "100px"},
            {"data": "nominacion1", "width": "220px", 
                render: function(data, type, row){
                    return getComboData(data, combos.cargos, "nomination1");
                }
            },
            {"data": "preparacion1_id", "width": "220px", 
                render: function(data, type, row){
                    return getComboData(data, combos.preparaciones, "preparacion1");
                }
            },
            {"data": "nominacion2", "width": "220px", 
                render: function(data, type, row){
                    return getComboData(data, combos.cargos, "nomination2");
                }
            },
            {"data": "preparacion2", "width": "220px", 
                render: function(data, type, row){
                    return getComboData(data, combos.preparaciones, "preparacion2");
                }
            }
        ],
        "dom": '<"top"f>rt<"bottom"><"clear">',
        "destroy": true
    });
    $(".cmb-nomination1").select2({width: '100%'});
    $(".cmb-preparacion1").select2({width: '100%'});
    $(".cmb-nomination2").select2({width: '100%'});
    $(".cmb-preparacion2").select2({width: '100%'});
}

function loadRiskTable(data){
    tableRisk = $("#RiskTable").DataTable({
        "iDisplayLength": _display,
        "scrollX": true,
        "sorting" : false,
        "order": [[1, "desc"]],
        "bSort" : false,
        "data": data,
        "columns": [
//            {"data": "dni", "width": "100px"},
            {"data": "id", "width": "100px"},
//            {"data": "first_name", "width": "100px"},
            {"data": "cod_ad", "width": "100px"},
//            {"data": "last_name", "width": "100px"},
            {"data": "org_nombre", "width": "100px"},
            {"data": "riesgo_retiro", "width": "200px", 
                render: function(data, type, row){
                    return getComboData(data, combos.riesgos, "riesgo");
                }
            },
            {"data": "razon_retiro", "width": "300px", 
                render: function(data, type, row){
                    return getComboData(data, combos.razones, "razon");
                }
            },
            {"data": "posicion_critica", "width": "200px", 
                render: function(data, type, row){
                    return getComboData(data, combos.pcriticas, "critica");
                }
            }
        ],
        "dom": '<"top"f>rt<"bottom"><"clear">',
        "destroy": true
    });
    $(".cmb-riesgo").select2({width: '100%'});
    $(".cmb-razon").select2({width: '100%'});
    $(".cmb-critica").select2({width: '100%'});
}

function loadSuccessorsTable(data){
    tableSuccessors = $("#SuccessorsTable").DataTable({
        "iDisplayLength": _display,
        "scrollX": true,
        "sorting" : false,
        "order": [[1, "desc"]],
        "bSort" : false,
        "data": data,
        "columns": [
//            {"data": "dni", "width": "100px"},
            {"data": "id", "width": "100px"},
//            {"data": "first_name", "width": "100px"},
            {"data": "cod_ad", "width": "100px"},
//            {"data": "last_name", "width": "100px"},
            {"data": "org_nombre", "width": "100px"},
            {"data": "sucesor1", "width": "220px", 
                render: function(data, type, row){
                    return getComboData(data, combos.sucesores, "successor1");
                }
            },
            {"data": "preparacion_sucesor1", "width": "220px", 
                render: function(data, type, row){
                    return getComboData(data, combos.preparaciones, "spreparacion1");
                }
            },
            {"data": "sucesor2", "width": "220px", 
                render: function(data, type, row){
                    return getComboData(data, combos.sucesores, "successor2");
                }
            },
            {"data": "preparacion_sucesor2", "width": "220px", 
                render: function(data, type, row){
                    return getComboData(data, combos.preparaciones, "spreparacion2");
                }
            }
        ],
        "dom": '<"top"f>rt<"bottom"><"clear">',
        "destroy": true
    });
    $(".cmb-successor1").select2({width: '100%'});
    $(".cmb-spreparacion1").select2({width: '100%'});
    $(".cmb-successor2").select2({width: '100%'});
    $(".cmb-spreparacion2").select2({width: '100%'});
}

function loadCommentTable(data){
    tableComments = $("#CommentsTable").DataTable({
        "iDisplayLength": _display,
        "scrollX": true,
        "sorting" : false,
        "order": [[1, "desc"]],
        "bSort" : false,
        "data": data,
        "columns": [
//            {"data": "dni", "width": "100px"},
            {"data": "id", "width": "100px"},
//            {"data": "first_name", "width": "100px"},
            {"data": "cod_ad", "width": "100px"},
//            {"data": "last_name", "width": "100px"},
            {"data": "org_nombre", "width": "100px"},
            {"data": "comentario", "width": "700px", 
                render: function(data, type, row){
                    var data = data == null ? "" : data;
                    return "<textarea rowspan='3' name='comments[]' style='width: 100%; resize: none;'>" + data + "</textarea>";
                }
            }
        ],
        "destroy": true
    });
}

function successTalent(response){
    if (response.status == 'ok'){
        if(response.data == null)
            response.data = [];
        switch(response[PARAM_ACCION_NAME]){
            case 'getAllCombos':
                combos = response.data;
                break;
            case 'getAllAnios':
                onResponseGetAllAnios(response.data);
                break;
            case 'getAllParticipantes':
                main = response.data;
                loadPersonalTable(main);
                inicializarOtrasTablas();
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

function enviar(){
    swal({   
        title: "¿Está seguro que desea finalizar la evaluación?",   
        text: "Tener en cuenta que una vez finalizada la evaluación ya no podrá editarla.",
        type: "warning",   
        showCancelButton: true,   
        confirmButtonColor: "#DD6B55",   
        confirmButtonText: "Si, Finalizar!",   
        closeOnConfirm: false 
    }, function(){   
        guardar();
    });
}

function guardar(){
    loaderShow();
    inicializarOtrasTablas();
    
//    var tenencias = tablePersonal.$('input, text').serialize();   
    
    var personal = tablePersonal.$('input, select').serialize();
//    console.log(personal);
//    return;
    var potencial = tablePotential.$('select').serialize();
    var nomination = tableNomination.$('input, select').serialize();
    var risk = tableRisk.$('input, select').serialize();
    var successors = tableSuccessors.$('input, select').serialize();
    var comments = tableComments.$('textarea').serialize();
    var anioId = $('#cboAnio').val();
    
    if(anioId == "") {
        loaderClose();
        mostrarAdvertencia("Debe seleccionar un periodo para modificar");
        return false;
    }
    
    ax.setAccion("guardar");
    ax.addParamTmp("main", getCampoData(main,"id"));
    ax.addParamTmp("cargos", getCampoData(main,"cargo_id"));
    ax.addParamTmp("personal", personal);
    ax.addParamTmp("potencial", potencial);
    ax.addParamTmp("nomination", nomination);
    ax.addParamTmp("risk", risk);
    ax.addParamTmp("successors", successors);
    ax.addParamTmp("comments", comments);
    ax.addParamTmp("anioId", anioId);
    ax.consumir();
}

function inicializarOtrasTablas(){
    if(tablePotential === null)
        loadPotentialTable(main);
    if(tableNomination === null)
        loadNominationTable(main);
    if(tableRisk === null)
        loadRiskTable(main);
    if(tableSuccessors === null)
        loadSuccessorsTable(main);
    if(tableComments === null)
        loadCommentTable(main);
}

function getCampoData(data, campo){
    var a = [];
    $.each(data, function(index, item){
        a.push(data[index][campo]);
    });
    return a;
}

function cancelar()
{
    cargarDiv('#window', 'vistas/com/SuccessPlaning/talentReview.php');
}