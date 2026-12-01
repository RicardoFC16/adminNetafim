/* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
var main = null;
var combos;

$(document).ready(function () {
//    $('#btnNuevo').hide();
    loaderShow("#OficinaContenedor");
    ax.setSuccess("successTalent");
    obtenerOficina();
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
            case 'obtenerConfiguracionesOficina':
                onResponseObtenerConfiguracionesOficina(response.data);
                loaderClose();
                break;
            case 'guardarOficina':
                onResponseGuardarOficina(response.data);
                loaderClose('modalOficina');
                break;
            case 'eliminarOficina':
                onResponseEliminarOficina(response.data);
                loaderClose();
                break;
            case 'activarOficina':
                onResponseActivarOficina(response.data);
                loaderClose();
                break;
        }
    }
}

function obtenerOficina() {
    ax.setAccion("obtenerConfiguracionesIniciales");
    ax.consumir();
}

function onResponseObtenerConfiguracionesIniciales(data) {
    var editar = '';
    var eliminar = '';
    var activar = '';
    $('#tablaOficina').dataTable({
        "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">',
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
                    editar = '<a onclick="nuevoOficina(' + data + ')" class="accionEditar" title="Editar"><i class="fa fa-pencil-square-o"></i></a>';
                    eliminar = '<a onclick="eliminarOficina(' + data + ')" class="accionEliminar" title="Eliminar"><i class="fa  fa-trash"></i></a>';
                    activar = '<a onclick="activarOficina(' + data + ')" title="Activar"><i style="color:green;" class="fa fa-check-circle"></i></a>';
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
function nuevoOficina(id) {
    $('#txtDescripcion').val('');
    if (!isEmpty(id)) {
        idEditar = id;
        ax.setAccion("obtenerConfiguracionesOficina");
        ax.addParamTmp("id", id);
        ax.consumir();
    } else {
        idEditar = null;
        $('#modalOficina').modal('show');
    }
}
function onResponseObtenerConfiguracionesOficina(data) {
    $('#txtDescripcion').val(data[0].descripcion);
    $('#modalOficina').modal('show');
}

function guardarOficina() {
    var descripcion = $('#txtDescripcion').val();
    if (!isEmpty(descripcion)) {
        loaderShow('modalOficina');
        ax.setAccion('guardarOficina');
        ax.addParamTmp('descripcion', descripcion);
        ax.addParam('id', idEditar);
        ax.consumir();
    }
}

function onResponseGuardarOficina(data) {
    $('#modalOficina').modal('hide');
    obtenerOficina();
}

function eliminarOficina(id) {
    ax.setAccion('eliminarOficina');
    ax.addParamTmp('id', id);
    ax.consumir();
}

function onResponseEliminarOficina(data) {
    obtenerOficina();
}

function activarOficina(id){
    ax.setAccion('activarOficina');
    ax.addParamTmp('id',id);
    ax.consumir();
}

function onResponseActivarOficina(data){
    obtenerOficina();
}