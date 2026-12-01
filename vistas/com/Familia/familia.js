/* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
var familias = null;

$(document).ready(function(){
    ax.setSuccess("successController");
    getAll();
    cargarComponentes();
    altura();
});

function getAll(){
    loaderShow("#ActionContenedor");
    ax.setAccion("getAll");
    ax.consumir();
}

function successController(response){
    if (response.status == 'ok'){
        switch(response[PARAM_ACCION_NAME]){
            case 'getAll':
                onResponseGetAll(response.data);
                break;
            case 'save':
                $("#modalUsuario").modal('hide');
                loaderClose();
                getAll();
                break;
            case 'delete':
                $("#modalUsuario").modal('hide');
                onResponseGetAll(response.data);
                loaderClose();
//                getAll();
                break;
        }
    }
}
function getPadresHijos(data, hijo){
    var result = [];
    if (isEmpty(data)) return null;
    $.each(data, function(index, item){
        if(hijo){
            if(item.padre_id*1 > 1){
                result.push(item);
            }
        }
        else{
            if(item.padre_id == null){
                result.push(item);
            }
        }
    });
    return result;
    
}
function onResponseGetAll(data){
    $('#datatable').DataTable( {
        "data": getPadresHijos(data, false),
        "columns": [
            { "data": "codigo"},
            { "data": "nombre"},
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
                    return '<a onClick="prepareEdit(\''+row.id+'\', \''+row.codigo+'\', \''+row.nombre+'\', '+row.estado+')" class="accionEditar" title="Editar"><i class="fa fa-pencil-square-o"></i> </a>\n\
                            <a onClick="eliminar('+row.id+')" class="accionEliminar" title="Eliminar"><i class="fa  fa-trash"></i> </a>';
                }
            }
         ],
        "destroy": true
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
    var codigo = $('#txtCodigo').val();
    var estado = $('#cboEstado').val();
    if (isEmpty(descripcion) || isEmpty(codigo) ){
        mostrarAdvertencia("TCM Family and Code are required fields");
        return;
    }
    loaderShow(".modal-content");
    ax.setAccion("save");
    ax.addParamTmp("id", id);
    ax.addParamTmp("codigo", codigo);
    ax.addParamTmp("descripcion", descripcion);
    ax.addParamTmp("estado", estado);
    ax.consumir();
}

function nuevo()
{
    $("#txtId").val(0);
    $("#txtNombre").val("");
    $("#txtCodigo").val("");
    asignarValorSelect2("cboEstado",1);
    cargarModal();
}

function prepareEdit(id, codigo, descripcion, estado)
{
    $("#txtId").val(id);
    $("#txtCodigo").val(codigo);
    $("#txtNombre").val(descripcion);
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