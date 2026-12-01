/* 
 /* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
var tableParticipantes = null;
$(document).ready(function(){
    loaderShow("#ActionContenedor");
    ax.setSuccess("successParticipante");
    ax.setAccion("getAllAnios");
    ax.consumir();
});

function getAdminParticipantes(anioId){
    loaderShow("#ActionContenedor");
    ax.setSuccess("successParticipante");
    ax.setAccion("getAdminParticipantes");
    ax.addParamTmp("anioId",anioId);
    ax.consumir();
}

function successParticipante(response) {
    if (response.status == 'ok') {
        switch (response[PARAM_ACCION_NAME]) {
            case 'getAll':
                onResponseGetAll(response.data);
                break;
            case 'getAdminParticipantes':
                onResponseGetAdminParticipantes(response.data);
                break;
            case 'getAllAnios':
                onResponseGetAllAnios(response.data);
                break;
            case 'save':
                $("#modalPRP").modal('hide');
                loaderClose();
                getAll();
                break;
        }
    }
        
}
$('#cboAnio').change(function(){
    var v = $(this).val();
    if(v.length == 0)
        return;
    getAdminParticipantes(v);
    
});

function onResponseGetAllAnios(data) {
    $.each(data, function (index, value) {
        $('#cboAnio').append('<option value="' + value.id + '">' + value.nombre + '</option>');
    });
    $('#cboAnio').select2({width: "100%"});
}
function onResponseGetAdminParticipantes(data) {
    $.each(data, function(index, item){
        if (!isEmpty(data[index]["organizacion_cod"])){
            data[index]["cod_ad_desc"] = data[index]["cod_ad"] + ' <img src="vistas/images/banderas/'+data[index]["organizacion_cod"]+'.png" style="width: 18px; height: 15px;"/>';
        }else{
            data[index]["cod_ad_desc"] = data[index]["cod_ad"];
        }
    });
    
    tableParticipantes = $('#ParticipantesTable').DataTable( {
        "data": data,
        "columns": [
            { "data": "cod_ad_desc", "width": "80px"},
            { "data": "organizacion", "width": "120px"},
            { "data": "jefe_cod_ad", "width": "60px" },
            { "data": "gerente_cod_ad", "width": "60px" },
            { "data": "perfiles" , "width": "90px"},
            { "data": "participante", "width": "10px",
                render: function ( data, type, row ) {
                    if ( type === 'display' ) {
                        var checked = (data == 1) ? "checked": "";
                        return '<input type="checkbox" class="editor-active" name="participante[]" value="'+row.id+'" '+checked+'>';
                    }
                    return data;
                },
                className: "dt-body-center"
            }
         ],
        "destroy": true
    });
}

function guardar(){
    if(tableParticipantes == null) {
        mostrarAdvertencia("Debe seleccionar un periodo para modificar");
        return false;
    }
    var participantes = tableParticipantes.$('input').serialize();
    var anioId = $('#cboAnio').val();
    
    loaderShow("#ActionContenedor");
    ax.setSuccess("successParticipante");
    ax.setAccion("agregarParticipantes");
    ax.addParamTmp("participantes",participantes);
    ax.addParamTmp("anioId",anioId);
    ax.consumir();
}
function cancelar()
{
    cargarDiv('#window', 'vistas/com/Participante/participante.php');
}