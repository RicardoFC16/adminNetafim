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
var edicionId = 0;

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
    getAllParticipantes();
});
function getAllCombos(anioId){
    ax.setSuccess("successTalent");
    ax.setAccion("getAllOrganizacionalInicial");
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
    if(!isEmpty(data)){
        $.each(data,function(index, item){
            var selected = item.id*1 === id*1 ? "selected" : "";
            combo += "<option value='" + item.id + "'" + selected + ">"+ item.descripcion+"</option>";
        });
    }
    combo+= "</select>";
    return combo;
}

function getComboFiltrado(id, data, name, campo, filtro ){
    var combo = "<select name='" + name + "[]' class='select2 cmb-" + name + "'>";
    if(!isEmpty(data)){
        $.each(data,function(index, item){
            if(data[index][campo] == filtro || index == 0){
                var selected = item.id*1 === id*1 ? "selected" : "";
                combo += "<option value='" + item.id + "'" + selected + ">"+ item.descripcion+"</option>";
            }
        });
    }
    combo+= "</select>";
    return combo;
}

function successTalent(response){
    if (response.status == 'ok'){
        if(response.data == null)
            response.data = [];
        switch(response[PARAM_ACCION_NAME]){
//            case 'getAllCombos':
//                combos = response.data;
//                getAllParticipantes();
//                break;
            case 'getAllOrganizacionalInicial':
                onResponseGetAllOrganizacionalInicial(response.data);
                break;
            case 'getAllAnios':
                onResponseGetAllAnios(response.data);
                break;
            case 'getAllParticipantesOrganizacional':
                main = response.data;
                loadPersonalTable(response.data);
                loaderClose();
                break;
            case 'guardarAccionOrganizacional':
                main = response.data;
                loadPersonalTable(response.data);
                cerrarModal();
                loaderClose();
                break;
            case 'eliminarAccionOrganizacional':
                main = response.data;
                loadPersonalTable(response.data);
                cerrarModal();
                loaderClose();
                swal("Eliminado!", "", "success");
                break;
        }
    }else{
        switch(response[PARAM_ACCION_NAME]){
            case 'guardarAccionOrganizacional':
                loaderClose();
                break;
            case 'eliminarAccionOrganizacional':
                loaderClose();
                swal("Error", "No se pudo eliminar correctamente", "error");
                break;
        }
    }
}
function onResponseGetAllOrganizacionalInicial(data){
//    breakFunction();
    select2.cargar("cboOrganizacion", data["organizacion"], "id", "descripcion");
    select2.cargar("cboUsuario", data["owners"], "id", "descripcion");
    select2.cargar("cboAccion", data["acciones"], "id", "descripcion");
    $("#cboOrganizacion").select2({width: '100%'});
    $("#cboUsuario").select2({width: '100%'});
    $("#cboAccion").select2({width: '100%'});
    $("#cboCumplio").select2({width: '100%'});
//    $("#cboAccion").select2({width: '100%'});
}
function onResponseGetAllAnios(data){
    $.each(data, function (index, value) {
        $('#cboAnio').append('<option value="' + value.id + '">' + value.nombre + '</option>');
    });
    $('#cboAnio').select2({width: "100%"});
}

function loadPersonalTable(data){
    if(!isEmpty(data)){ 
        $.each(data, function (index, item) {
            data[index]["opciones"] = '<a onClick="preparaEditar(' + item['id'] + ',' + item['org_id'] + ',\'' + item['objetivo'] + '\',\'' + item['necesidad'] + '\',' + item['propietario_id'] + ',' + item['participantes']  + ',' + item['accion_estado_id'] + ',' +  item['exito'] + ',\'' +  item['comentario'] + '\')" class="accionEditar" title="Editar"><i class="fa fa-pencil-square-o"></i></a>\n\
                                        <a onClick="preparaEliminar(' + item['id'] + ')" class="accionEliminar" title="Eliminar"><i class="fa  fa-trash"></i></button>';
        });
    }
    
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
            {"data": "objetivo"},
            {"data": "necesidad"},
            {"data": "propietario_id", 
                render: function(data, type, row){
                    return row.first_name + ' ' + row.last_name;
                }
            },
            {"data": "participantes", "width": "8%"},
            {"data": "accion_estado_descripcion"},
            {"data": "exito", "width": "10%",
                render: function(data, type, row){
                    if (isEmpty(data)) return "";
                    return (data == 1)?"Yes":"No";
                }
            },
            {"data": "comentario"},
            {"data": "opciones"}
        ],
        "destroy": true
    });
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
    
    if(anioId == "" || anioId <= 0) {
        mostrarAdvertencia("Debe seleccionar un año válido");
        return false;
    }
    var organizacionId = $('#cboOrganizacion').val();
    if(isEmpty(organizacionId)) {
        mostrarAdvertencia("Debe seleccionar un organizador válido");
        return false;
    }
    var objetivo = document.getElementById("txtObjetivo").value;
    if(isEmpty(trim(objetivo))) {
        mostrarAdvertencia("Debe ingresar un objetivo válido");
        return false;
    }
    var necesidad = document.getElementById("txtAccion").value;
    if(isEmpty(trim(objetivo))) {
        mostrarAdvertencia("Debe ingresar una necesidad válida");
        return false;
    }
    var participantes = document.getElementById("txtParticipantes").value;
    if(participantes < 1) {
        mostrarAdvertencia("Debe ingresar una cantidad de participantes válida");
        return false;
    }
    var accionEstadoId = $('#cboAccion').val();
    if(isEmpty(accionEstadoId)) {
        mostrarAdvertencia("Debe seleccionar un estado válido");
        return false;
    }
    var propietarioId = $('#cboUsuario').val();
    if(isEmpty(propietarioId)) {
        mostrarAdvertencia("Debe seleccionar un propietario válido");
        return false;
    }
    
    var exito = $('#cboCumplio').val();
    var comentario = document.getElementById("txtComentario").value;
    
    loaderShow("");
    ax.setAccion("guardarAccionOrganizacional");
//    ax.addParamTmp("main", getCampoData(main,"id"));
//    ax.addParamTmp("individual", individual);
    ax.addParamTmp("id", edicionId);
    ax.addParamTmp("anioId", anioId);
    ax.addParamTmp("organizacionId", organizacionId);
    ax.addParamTmp("objetivo", objetivo);
    ax.addParamTmp("necesidad", necesidad);
    ax.addParamTmp("participantes", participantes);
    ax.addParamTmp("accionEstadoId", accionEstadoId);
    ax.addParamTmp("propietarioId", propietarioId);
    ax.addParamTmp("exito", exito);
    ax.addParamTmp("comentario", comentario);
    ax.consumir();
}

function cancelar(){
    cargarDiv('#window', 'vistas/com/SuccessPlaning/actionInd.php');
}

function nuevo()
{
    edicionId = 0;
    if ($("#cboAnio").val() > 0){
        select2.asignarValor("cboOrganizacion", "");
        select2.asignarValor("cboUsuario", "");
        select2.asignarValor("cboAccion", "");
        select2.asignarValor("cboCumplio", "");
        document.getElementById("txtParticipantes").value = "0";
        document.getElementById("txtObjetivo").value = "";
        document.getElementById("txtAccion").value = "";
        document.getElementById("txtComentario").value = "";
        tituloModal("Nuevo");
        cargarModal();
    }else{
        mostrarAdvertencia("Debe seleccionar un año válido");
    }
}
function tituloModal(titulo)
{
    $('.modal-title').empty();
    $('.modal-title').append(titulo);
}

function cargarModal()
{
    $('#modalAO').modal('show');
}
function cerrarModal()
{
    $('#modalAO').modal('hide');
}
function preparaEditar(id, organizadorId, objetivo, necesidad, propietarioId, participantes, accionEstadoId, exito, comentario){
    edicionId = id;
    select2.asignarValor("cboOrganizacion", organizadorId);
    select2.asignarValor("cboUsuario", propietarioId);
    select2.asignarValor("cboAccion", accionEstadoId);
    select2.asignarValor("cboCumplio", exito);
    document.getElementById("txtObjetivo").value = objetivo;
    document.getElementById("txtParticipantes").value = participantes;
    document.getElementById("txtAccion").value = necesidad;
    document.getElementById("txtComentario").value = comentario;
    tituloModal("Edición");
    cargarModal();
}
function preparaEliminar(id){
    edicionId = id;
    swal({
        title: "Est\xe1s seguro?",
        text: "Eliminara el registro!",
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#33b86c",
        confirmButtonText: "Si, eliminar!",
        cancelButtonColor: '#d33',
        cancelButtonText: "No, cancelar !",
        closeOnConfirm: false,
        closeOnCancel: false
    }, function (isConfirm) {
        if (isConfirm) {
            var anioId = $("#cboAnio").val();
            ax.setAccion("eliminarAccionOrganizacional");
            ax.addParamTmp("id", id);
            ax.addParamTmp("anioId",anioId);
            ax.consumir();
        } 
    });
}
