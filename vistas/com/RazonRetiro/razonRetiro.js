/* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
var familias = null;
var lorden = 1;

$(document).ready(function(){
    ax.setSuccess("successController");
    getAll();
    //getAllCombos();
    cargarComponentes();
    altura();
});

function getAll(){
    loaderShow("#ActionContenedor");
    ax.setAccion("getAll");
    ax.consumir();
}

function getAllCombos(){
    loaderShow("#ActionContenedor");
    ax.setAccion("getAllCombos");
    ax.consumir();
}

function successController(response){
    if (response.status == 'ok'){
        switch(response[PARAM_ACCION_NAME]){
            case 'getAll':
                if (!isEmpty(response.data)){
                    lorden = response.data.length;
                }
                onResponseGetAll(response.data);
                break;
            case 'getAllCombos':
                onResponseGetAllCombos(response.data);
                break;
            case 'save':
                $("#modalUsuario").modal('hide');
                loaderClose();
                getAll();
                break;
            case 'delete':
                $("#modalUsuario").modal('hide');
                loaderClose();
                getAll();
                break;
        }
    }
}

function onResponseGetAll(data){
    $('#datatable').DataTable( {
        "data": data,
        "columns": [
            { "data": "orden", "sClass": "cssOrden" },
            { "data": "descripcion"},
            { "data": "estado",
                render: function(data,type,row){
                    if(data*1 > 0){
                        return "Activo";
                    }
                    return "Inactivo";
                }
            },
            { "data": null, 
                render: function(data,type,row){
                    return '<a onClick="prepareEdit(\''+row.id+'\', \''+row.descripcion+'\', \''+row.orden+'\', '+row.estado+')" class="accionEditar" title="Editar"><i class="fa fa-pencil-square-o"></i> </a>\n\
                            <a onClick="eliminar('+row.id+')" class="accionEliminar" title="Eliminar"><i class="fa  fa-trash"></i> </a>';
                }
            }
         ],
        "destroy": true
    });
}

function onResponseGetAllCombos(data){
    familias = data.familias;
    if (isEmpty(data.estructuras)) return;
    $.each(data.estructuras,function(index,value){
        $('#cboEstructura').append('<option value="' + value.id+ '">'+value.descripcion+'</option>');
    });
}

function cargarModal()
{
    $('#modalUsuario').modal('show');
}

function cargarComponentes()
{
    cargarSelect2();
}

function cargarSelect2()
{
    $(".select2").select2({
        width: '100%'
    });
}

function guardar()
{
    var id = $('#txtId').val();
    var descripcion = $('#txtNombre').val();
    var estado = $('#cboEstado').val();
    var orden = $('#txtOrden').val();
    orden = isEmpty(orden) ? lorden : orden;
    if (isEmpty(descripcion)){
        mostrarAdvertencia("Debe ingresar un nombre");
        return;
    }
    loaderShow(".modal-content");
    ax.setAccion("save");
    ax.addParamTmp("id", id);
    ax.addParamTmp("descripcion", descripcion);
    ax.addParamTmp("orden", orden);
    ax.addParamTmp("estado", estado);
    ax.consumir();
}

function nuevo()
{
    $("#txtId").val(0);
    $("#txtNombre").val("");
    $("#txtOrden").val(lorden+1);
    asignarValorSelect2("cboEstado",1);
    cargarModal();
}

function prepareEdit(id, descripcion, orden, estado)
{
    $("#txtId").val(id);
    $("#txtNombre").val(descripcion);
    $("#txtOrden").val(orden);
    asignarValorSelect2("cboEstado",estado);
    tituloModal("Editar");
    cargarModal();
}

function tituloModal(titulo)
{
    $('.modal-title').empty();
    $('.modal-title').append(titulo);
}

function asignarValorSelect2(id,valor)
{
    $("#"+id).select2().select2("val",valor);
    $("#"+id).select2({width: '100%'});
}

function eliminar(id)
{
    ax.setAccion("delete");
    ax.addParamTmp("id", id);
    ax.consumir();
}