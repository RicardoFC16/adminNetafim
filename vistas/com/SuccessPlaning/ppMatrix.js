/* 
 /* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
var main = null;
var combos;

$(document).ready(function(){
    loaderShow("#MatrixContenedor");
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
    getAllParticipantes(v);
    
});

function getAllParticipantes(anioId){
    loaderShow("#MatrixContenedor");
    ax.setSuccess("successTalent");
    ax.setAccion("getAllParticipantes");
    ax.addParamTmp("anioId",anioId);
    ax.consumir();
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
                onResponseDrawTable(response.data);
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
function onResponseDrawTable(data){
 //   console.log(data);
    cleanTable();
    var rows = $('table#matrix').find('tbody').find('tr');
    if(!isEmpty(data)){
        $.each(data, function(index, item){
            var fullName = item.cod_ad;
//            var fullName = item.first_name + " " + item.last_name;
//            fullName += item.key_talent*1 == 1 ? "*" : "";
            var row = 3 - item.potencial_final*1;
            var col = item.rendimiento_final*1;
            col = (row == 0) ? col+1 : col;
            var content = $(rows[row]).find('td:eq('+ col +')').html();
            content  = (content == "") ? content : content + "<br>";
            content += fullName;
            $(rows[row]).find('td:eq('+ col +')').html(content);
        });
    }
}
function cleanTable(){
    $(".txt").html("");
}