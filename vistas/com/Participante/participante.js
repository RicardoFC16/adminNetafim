/* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
var modalTag;
$(document).ready(function () {
    // seteamos la función del ajax en caso de éxito
    ax.setSuccess("successParticipante");

    // obtenemos los usuarios que pueden participar en el succession planing
    loaderShow("");
//    ax.setAccion("getAll");
//    ax.consumir();

    // Obtenemos todos los años     
//    ax.setAccion("getAllAnios");
//    ax.consumir();
    obtenerConfiguracionesIniciales();

    cargarComponentes();
    altura();
});

function successParticipante(response) {
    if (response.status == 'ok') {
        switch (response[PARAM_ACCION_NAME]) {
            case 'obtenerConfiguracionesIniciales':
                onResponseObtenerConfiguracionesIniciales(response.data);
                break;
            case 'obtenerParticipantesXPeriodo':
                onResponseObtenerParticipantesXPeriodo(response.data);
                loaderClose();
                break;
            case 'obtenerUuariosXEmpresa':
                onResponseObtenerUuariosXEmpresa(response.data);
                loaderClose();
                break;
            case 'obtenerConfiguracionesParticipante':
                onResponseObtenerConfiguracionesParticipante(response.data);
                loaderClose();
                break;
            case 'guardarParticipante':
                onResponseGuardarParticipante(response.data);
                loaderClose();
                break;
            case 'getAllByAnio':
                onResponseGetAllByAnio(response.data);
                break;
            case 'getAll':
                onResponseGetAll(response.data);
                break;
            case 'getAllAnios':
                onResponseGetAllAnios(response.data);
                break;
            case 'agregarParticipante':
                onResponseAgregarParticipante();
//                if (response[PARAM_TAG] == 1) {
//                    $('#modalUsuario').modal('toggle');
//                }
//                onResponseGetAllByAnio(response.data);
                break;
            case 'save':
                $("#modalPRP").modal('hide');
                loaderClose();
                getAll();
                break;
            case 'delete':
                onResponseDelete(response.data);
        }
    }

}

function obtenerConfiguracionesIniciales() {
    loaderShow();
    ax.setAccion('obtenerConfiguracionesIniciales');
    ax.consumir();
}

function onResponseObtenerConfiguracionesIniciales(data) {
    var periodo;
    select2.cargarSeleccione('cboPeriodo', data, 'periodo_id', ['periodo'], 'Seleccione periodo');
    $.each(data, (i, item) => {
        if (item.estado == 1) {
            periodo = item.periodo_id;
        }
    })
    select2.asignarValor('cboPeriodo', periodo);
    obtenerParticipantesXPeriodo();
}

function obtenerParticipantesXPeriodo() {
    var periodo = select2.obtenerValor('cboPeriodo');
    loaderShow();
    ax.setAccion('obtenerParticipantesXPeriodo');
    ax.addParamTmp('periodoId', periodo);
    ax.consumir();
}

function onResponseObtenerParticipantesXPeriodo(data) {
    var eliminar = '';
    if (!isEmpty(data)) {
        $('#datatable').dataTable({
            "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">',
            "data": data,
            "columns": [
                {"data": "nombres", "width": "80px"},
                {"data": "razon_social", "width": "120px"},
                {"data": "jefe", "width": "60px"},
                {"data": "gerente", "width": "60px"},
                {"data": "cargo", "width": "90px"},
//                {"data": "estado", "width": "10px"},
                {"data": "id", "width": "10px"}
            ],
            "columnDefs": [
                {
                    "render": (data, type, row) => {
                        eliminar = '<a class="accionEliminar" onclick="eliminarUsuario(' + data + ')" title="Eliminar"><i class="fa fa-trash"></i></a>'
                        return eliminar;
                    },
                    "targets": 5
                }
            ],
            "destroy": true
        });
    } else {
        var table = $('#datatable').DataTable();
        table.clear().draw();
    }
}

function listar() {
    loaderShow();
    var anioId = select2.obtenerValor("cboAnio");
    ax.setAccion("getAllByAnio");
    ax.addParamTmp("anioId", anioId);
    ax.consumir();
}
function onResponseGetAllAnios(data) {
    $.each(data, function (index, value) {
        $('#cboAnio').append('<option value="' + value.id + '">' + value.nombre + '</option>');
    });
    $('#cboAnio').select2({width: "100%"});
    $('#cboAnio').change(function () {
        loaderShow();
        var anioId = select2.obtenerValor("cboAnio");
        ax.setAccion("getAllByAnio");
        ax.addParamTmp("anioId", anioId);
        ax.consumir();
    });
}
var dataParticipantes = null;
function onResponseGetAll(data) {
    if (isEmpty(data)) {
        mostrarAdvertencia("No se encontró ningún participante");
        return;
    }
    dataParticipantes = data;
    cargaGBU();
    $('#cboGBU').change(function () {
        $('#cboUsuario').html("");
        var gbu = select2.obtenerValor("cboGBU");
        var primerValor = "";
        if (!isEmpty(dataParticipantes)) {
            $.each(dataParticipantes, function (index, value) {
                if (value.organizacion_cod == gbu) {
                    if (primerValor == "") {
                        primerValor = value.id;
                    }
                    $('#cboUsuario').append('<option value="' + value.id + '">' + value.cod_ad + '</option>');
                }
            });
            select2.asignarValor("cboUsuario", primerValor);
        }
    });
//    select2.cargar("cboUsuario", data, "id", "cod_ad");
}

function cargaGBU() {
    var dataGbu = [];
    if (isEmpty(dataParticipantes))
        return;
    $.each(dataParticipantes, function (index, value) {
        if (!existeGbu(dataGbu, value.organizacion_cod)) {
            dataGbu.push(value);
        }
    });
    select2.cargarAsignaUnico("cboGBU", dataGbu, "organizacion_cod", "organizacion");
}
function existeGbu(dataGBU, organizacionCod) {
    if (isEmpty(dataGBU))
        return false;
    var resultado = false;
    $.each(dataGBU, function (i, value) {
        if (value.organizacion_cod == organizacionCod) {
            resultado = true;
            return false;
        }
    });
    return resultado;
}
function obtenerGBUByData(data) {
    var gbuData = [];
    if (isEmpty(data))
        return null;
    $.each(data, function (index, item) {
        if (isEmpty(gbuData)) {
            gbuData.push({codigo: item.organizacion_cod, nombre: item.organizacion});
        }
    });
}
//function onResponseGetAllByAnio(data) {
//    $.each(data, function (index, item) {
//        if (!isEmpty(data[index]["organizacion_cod"])) {
//            data[index]["cod_ad_desc"] = data[index]["cod_ad"] + ' <img src="vistas/images/banderas/' + data[index]["organizacion_cod"] + '.png" style="width: 18px; height: 15px;"/>';
//        } else {
//            data[index]["cod_ad_desc"] = data[index]["cod_ad"];
//        }
//        data[index]["estado_desc"] = (data[index]["estado"] == 1) ? "Activo" : "Inactivo";
//        data[index]["opciones"] = '<a onClick="eliminarUsuario(' + item['id'] + ')" class="accionEliminar" title="Eliminar"><i class="fa  fa-trash"></i> </a>';
//    });
//
//    $('#datatable').dataTable({
//        "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">',
//        "data": data,
//        "columns": [
//            {"data": "cod_ad_desc", "width": "80px"},
//            {"data": "organizacion", "width": "120px"},
//            {"data": "jefe_cod_ad", "width": "60px"},
//            {"data": "gerente_cod_ad", "width": "60px"},
//            {"data": "cargo_nombre", "width": "90px"},
//            {"data": "estado_desc", "width": "10px"},
//            {"data": "opciones", "width": "10px"}
//        ],
//        "destroy": true
//    });
////    $("div.toolbar").html('Buscar usuario: <input type="text" id="txtUsuarioBuscador" name="txtUsuarioBuscador"></input>');
//    $("div.toolbar").html('<div id="datatable_filter" class="dataTables_filter"><label>Buscar usuario:<input type="search" class="form-control input-sm" placeholder="" aria-controls="datatable" id="txtUsuarioBuscador" name="txtUsuarioBuscador"></label></div>');
//    $('#txtUsuarioBuscador').on('keyup click', function () {
//        $('#datatable').DataTable().column(0).search(
//                $('#txtUsuarioBuscador').val(),
//                false,
//                true
//                ).draw();
//    });
//}

//function onResponseGetAllRecursos(data) {
//    $.each(data, function (index, value) {
//        $('#cboUsuario').append('<option value="' + value.cod_ad + '">' + value.cod_ad_desc + '</option>');
//    });
//    $.each(data, function (index, value) {
//        $('#cboJefe').append('<option value="' + value.cod_ad + '">' + value.cod_ad_desc + '</option>');
//    });
//    $.each(data, function (index, value) {
//        $('#cboGerente').append('<option value="' + value.cod_ad + '">' + value.cod_ad_desc + '</option>');
//    });
//}
//function onResponseGetAllCargos(data) {
//    if (isEmpty(data))
//        return;
//    $.each(data, function (index, value) {
//        $('#cboCargo').append('<option value="' + value.id + '">' + value.descripcion + '</option>');
//    });
//}

//function onResponseGetAllPerfil(data) {
//    if (isEmpty(data))
//        return;
//    $.each(data, function (index, value) {
//        $('#cboPerfil').append('<option value="' + value.id + '">' + value.nombre + '</option>');
//    });
//}


function cargarModal()
{
    $('#modalUsuario').modal('show');
}

function obtenerUuariosXEmpresa() {
    var empresaId = select2.obtenerValor('cboEmpresa');
    loaderShow('#loaderUsuario');
    ax.setAccion('obtenerUuariosXEmpresa');
    ax.addParamTmp('empresaId', empresaId);
    ax.consumir();
}

function onResponseObtenerUuariosXEmpresa(data) {
    select2.cargarSeleccione('cboUsuario', data, 'usuario_id', ['nombres'], 'Seleccione Usuario');
    select2.asignarValor('cboUsuario', -1)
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

//function guardar()
//{
//    var cod_ad, jefe_cod_ad, gerente_cod_ad, perfiles, estado, cargo;
//    cod_ad = $('#cboUsuario').val();
//    jefe_cod_ad = $('#cboJefe').val();
//    gerente_cod_ad = $('#cboGerente').val();
//    perfiles = $('#cboPerfil').val();
//    estado = $('#cboEstado').val();
//    cargo = $('#cboCargo').val();
//    if (isEmpty(cod_ad) || isEmpty(jefe_cod_ad) || isEmpty(gerente_cod_ad) || isEmpty(cargo)) {
//        mostrarAdvertencia("Debe ingresar usuario, jefe, gerente, perfil y cargo");
//        return;
//    }
//    loaderShow(".modal-content");
//    ax.setAccion("save");
//    ax.addParamTmp("cod_ad", cod_ad);
//    ax.addParamTmp("jefe_cod_ad", jefe_cod_ad);
//    ax.addParamTmp("gerente_cod_ad", gerente_cod_ad);
//    ax.addParamTmp("perfiles", perfiles);
//    ax.addParamTmp("estado", estado);
//    ax.addParamTmp("cargo", cargo);
//    ax.consumir();
//}

function nuevo()
{
    // Solo cargaremos el modal en el caso que se haya seleccionado un año
    var periodo = select2.obtenerValor("cboPeriodo");
    if (isEmpty(periodo)) {
        mostrarAdvertencia("Debe seleccionar un periodo");
    } else {
//        asignarValorSelect2("cboGBU", "");
//        asignarValorSelect2("cboUsuario", "");
//        asignarValorSelect2("cboEstado", 1);
        loaderShow();
        ax.setAccion('obtenerConfiguracionesParticipante');
        ax.consumir();
    }
}

function onResponseObtenerConfiguracionesParticipante(data) {
    select2.cargarSeleccione('cboEmpresa', data.empresa, 'id', ['razon_social'], 'Seleccione empresa');
    select2.asignarValor('cboEmpresa', -1);
    tituloModal("Nuevo");
    cargarModal();
}

function tituloModal(titulo)
{
    $('.modal-title').empty();
    $('.modal-title').append(titulo);
}

function asignarValorSelect2(id, valor)
{
    $("#" + id).select2().select2("val", valor);
    $("#" + id).select2({width: '100%'});
}

function eliminarUsuario(id)
{
    loaderShow();
    ax.setAccion("delete");
    ax.addParamTmp("id", id);
    ax.consumir();
}

function onResponseDelete(data){
    obtenerParticipantesXPeriodo();
}

function agregarSeguir() {
    guardarParticipante(0);
}
function agregarCerrar() {
    guardarParticipante(1);
}
//function agregar(tag) {
//    loaderShow();
//    var usuarioId = select2.obtenerValor("cboUsuario");
//    var periodoId = select2.obtenerValor("cboPeriodo");
//    if (isEmpty(usuarioId)) {
//        mostrarAdvertencia("Debe seleccionar un usuario válido");
//        return;
//    }
//    modalTag = tag;
//    ax.setAccion("agregarParticipante");
//    ax.addParamTmp("usuarioId", usuarioId);
//    ax.addParamTmp("periodoId", periodoId);
//    ax.setTag(tag);
//    ax.consumir();
//}

//function onResponseAgregarParticipante(data){
//    $('#modalUsuario').modal('show');
//}

function guardarParticipante(tag) {
    var periodo = select2.obtenerValor('cboPeriodo');
    var participante = select2.obtenerValor('cboUsuario');
    var validacion = validarCampos(periodo,participante);
    if (validacion == true) {
        modalTag = tag;
//    if(!isEmpty(periodo) || periodo != -1 && !isEmpty(participante) || participante != -1){
        loaderShow('#loaderUsuario');
        ax.setAccion('guardarParticipante');
        ax.addParamTmp('participanteId', participante);
        ax.addParamTmp('periodoId', periodo);
        ax.consumir();
    }
}

function onResponseGuardarParticipante(data) {    
    if (modalTag == 0) {
        obtenerParticipantesXPeriodo();
        obtenerUuariosXEmpresa();
    } else {
        obtenerParticipantesXPeriodo();
        $('#modalUsuario').modal('hide');
    }
}

function validarCampos(periodo, participante) {    
    var bandera = true;
    if (isEmpty(periodo) || periodo == -1) {
        bandera = false;
        mostrarAdvertencia('Debe seleccionar un periodo');
    }
    if (isEmpty(participante) || participante == -1) {
        bandera = false;
        mostrarAdvertencia('Debe seleccionar un participante');
    }
    return bandera;
}