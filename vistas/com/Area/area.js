/* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
var main = null;
var combos;

$(document).ready(function () {

//    $('#btnNuevo').hide();
    loaderShow("#AreaContenedor");
    ax.setSuccess("successTalent");
    obtenerAreas();
});

function successTalent(response) {
    if (response.status == 'ok') {
        if (response.data == null)
            response.data = [];
        switch (response[PARAM_ACCION_NAME]) {
            case 'obtenerConfiguracionesIniciales':
                onResponseObtenerConfiguracionesIniciales(response.data);
                loaderClose();
                break;
            case 'obtenerConfiguracionesArea':
                onResponseObtenerConfiguracionesArea(response.data);
                loaderClose();
                break;
            case 'guardarArea':
                onResponseGuardarArea(response.data);
                loaderClose('modalArea');
                break;
            case 'eliminarArea':
                onResponseEliminarArea(response.data);
                loaderClose();
                break;
            case 'activarArea':
                onResponseActivarArea(response.data);
                loaderClose();
                break;
        }
    }
}

function obtenerAreas() {
    ax.setAccion("obtenerConfiguracionesIniciales");
    ax.consumir();
}

function onResponseObtenerConfiguracionesIniciales(data) {
    var editar = '';
    var eliminar = '';
    var desactivar = '';
    var activar = '';
    $('#tablaArea').dataTable({
//        "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">',
        "data": data,
        "order": [1, "asc"],
        "columns": [
            {"data": "descripcion", "width": "80px", "sClass": "text-center"},
            {"data": "estado", "width": "80px", "sClass": "text-center"},
            {"data": "id", "width": "120px", "sClass": "text-center"}
        ],
        "columnDefs": [
            {
                "render": (data, type, row) => {
                    switch (data) {
                        case '1':
                            return 'Activo';
                            break;
                        case '2':
                            return 'Inactivo';
                            break;
                    }
                },
                "targets": 1
            },
            {
                "render": (data, type, row) => {
                    editar = '<a onclick="nuevoArea(' + data + ')" class="accionEditar" title="Editar"><i class="fa fa-pencil-square-o"></i></a>';
                    eliminar = '<a onclick="eliminarArea(' + data + ')" class="accionEliminar" title="Eliminar"><i class="fa  fa-trash"></i></a>';
//                    eliminar = '<a onclick="eliminarArea(' + data + ',' + row.descripcion + ')"  title="Desactivar"><i class="fa fa-minus-circle" style="color:red;"></i></a>';
                    activar = '<a onclick="activarArea(' + data + ')" title="Activar"><i style="color:green;" class="fa fa-check-circle"></i></a>';
//                    return editar + ' ' + eliminar + ' ' + activar + ' ' + desactivar;
                    switch (row.estado) {
                        case '1':
                            return editar + ' ' + eliminar;
                            break;
                        case '2':
                            return activar;
                            break;
                    }
                },
                "targets": 2
            }],
        "destroy": true
    });
}

var idEditar;
function nuevoArea(id) {
    $('#txtDescripcion').val('');
    if (!isEmpty(id)) {
        idEditar = id;
        ax.setAccion("obtenerConfiguracionesArea");
        ax.addParamTmp("id", id);
        ax.consumir();
    } else {
        idEditar = null;
        $('#modalArea').modal('show');
    }
}
function onResponseObtenerConfiguracionesArea(data) {
    $('#txtDescripcion').val(data[0].descripcion);
    $('#modalArea').modal('show');
}

function guardarArea() {
    var descripcion = $('#txtDescripcion').val();
    if (!isEmpty(descripcion)) {
        loaderShow('modalArea');
        ax.setAccion('guardarArea');
        ax.addParamTmp('descripcion', descripcion);
        ax.addParam('id', idEditar);
        ax.consumir();
    }
}

function onResponseGuardarArea(data) {
    $('#modalArea').modal('hide');
    obtenerAreas();
}

function eliminarArea(id) {
    loaderShow();
    ax.setAccion('eliminarArea');
    ax.addParamTmp('id', id);
    ax.consumir();
}

function onResponseEliminarArea(data) {
    obtenerAreas();
}

function activarArea(id){
    loaderShow();
    ax.setAccion('activarArea');
    ax.addParamTmp('id',id);
    ax.consumir();
}

function onResponseActivarArea(data){
    obtenerAreas();
}