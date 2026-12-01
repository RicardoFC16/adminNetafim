/* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
var cmboCategoria;
var cargoId;
$(document).ready(function () {
    select2.iniciar();
    ax.setSuccess("successTalent");
    obtenerConfiguracionesIniciales();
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
            case 'obtenerCargoXEmpresa':
                onResponseObtenerCargoXEmpresa(response.data);
                loaderClose();
                break;
            case 'obtenerConfiguracionesXCargo':
                onResponseObtenerConfiguracionesXCargo(response.data, response.tag);
                loaderClose();
                break;
            case 'guardarCategoria':
                onResponseGuardarCategoria(response.data);
                loaderClose();
                break;
        }
    }
}

function obtenerConfiguracionesIniciales() {
    loaderShow();
    ax.setAccion('obtenerConfiguracionesIniciales');
    ax.consumir();
}

function onResponseObtenerConfiguracionesIniciales(data) {
 //   console.log('dsad');
    select2.cargarSeleccione('cboEmpresa', data, 'id', ['razon_social'], 'Seleccione empresa');
    if (data.length > 0) {
        // Asigna automáticamente el primer id disponible
         
        var primerId = data[0].id;
        select2.asignarValor('cboEmpresa', primerId);
        
        // Llama a la función para obtener cargos según la empresa seleccionada
        obtenerCargoXEmpresa();
    }
    // select2.asignarValor('cboEmpresa', 1);
    // obtenerCargoXEmpresa();
}

function obtenerCargoXEmpresa() {
    var empresa = select2.obtenerValor('cboEmpresa');
    //console.log(empresa);
    if (!isEmpty(empresa) || empresa != -1) {
        loaderShow();
        ax.setAccion('obtenerCargoXEmpresa');
        ax.addParamTmp('empresaId', empresa);
        ax.consumir();
    }
}

function onResponseObtenerCargoXEmpresa(data) {
    var cargos = data.cargo;
    var categoria = data.categoria;
    cmboCategoria = categoria;
    var editar = '';
    // Ajuste si no trae cargo que limpie la tabla por que si le pasas data, las categorias siempre traerá por que son las categorias activas
    if (!isEmpty(cargos)) {
        $('#tablaCargos').dataTable({
//            "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">',//quita el buscador y el mostrar
            "order": [0, "asc"],
            "filter": true,
            "data": cargos,
            "columns": [
                {"data": "razon_social", "width": "80px"},
                {"data": "descripcion", "width": "80px"},
                {"data": "categoria_id", "width": "80px"},
                {"data": "id", "width": "120px"}
            ],
            "columnDefs": [
                {
                    "render": (data, type, row) => {
                        var txtCategoria = ' - ';
                        $.each(categoria, (i, item) => {
                            if (data == item.id) {
                                txtCategoria = item.descripcion;
                            }
                        })
                        return txtCategoria;
                    },
                    "targets": 2
                },
                {
                    "render": (data, type, row) => {
                        editar = '<a onclick="editarCargo(' + data + ',\'' + (isEmpty(row.categoria_id) ? '' : row.categoria_id) + '\',\''+ row.razon_social +'\',\'' + row.descripcion + '\')" class="accionEditar" title="Editar"><i class="fa fa-pencil-square-o"></i></a>';
//                        cboCategoria = '';
//                        cboCategoria += '<select class="select2 cboCategoria" data-placeholder="Seleccione" id="cboCategoria-' + row.id + '">';
//                        cboCategoria += '<option value="-1">Seleccione categoría</option>';
//                        console.log(data)
//                        $.each(categoria, (i, item) => {
//                            var selected = item.id * 1 === row.categoria_id * 1 ? "selected" : "";
//                            cboCategoria += "<option value='" + item.id + "'" + selected + ">" + item.descripcion + "</option>";
//                        });
//                        cboCategoria += ' </select>';
//                        return cboCategoria;
                        return editar;
                    },
                    "targets": 3
                }
            ],
            "destroy": true
        });
    } else {
        var table = $('#tablaCargos').DataTable();
        table.clear().draw();
    }
    $(".cboCategoria").select2({width: '100%'});
}

function editarCargo(id, categoriaId, empresa, cargo) {
    loaderShow();
    cargoId = id;
    var datosEdicion = {};
    datosEdicion.categoriaId = categoriaId;
    datosEdicion.empresa = empresa;
    datosEdicion.cargo = cargo;
    ax.setAccion('obtenerConfiguracionesXCargo');
    ax.addParamTmp('cargoId', id);
    ax.setTag(datosEdicion);
    ax.consumir();
}

function onResponseObtenerConfiguracionesXCargo(data, tag) {
    $('#tituloModalCargo').text(tag.empresa + ' | ' + tag.cargo);
    select2.cargarSeleccione('cboCategoria', cmboCategoria, 'id', ['descripcion'], 'Seleccione categoría');
    if (!isEmpty(data[0].categoria_id)) {
        select2.asignarValor('cboCategoria', data[0].categoria_id)
    } else {
        select2.asignarValor('cboCategoria', -1)
    }
    $('#modalCargo').modal('show');
}

function guardar() {
    var categoria = select2.obtenerValor('cboCategoria');
    if (categoria != -1) {
        loaderShow('#loaderCargo');
        ax.setAccion('guardarCategoria');
        ax.addParamTmp('categoriaId', categoria);
        ax.addParamTmp('cargoId', cargoId);
        ax.consumir();
    } else {
        mostrarAdvertencia('Seleccione una categoría');
    }
}

function onResponseGuardarCategoria(data) {
    obtenerCargoXEmpresa();
    $('#modalCargo').modal('hide');
}