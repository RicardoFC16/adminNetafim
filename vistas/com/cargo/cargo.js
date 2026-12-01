/* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
var familias = null;

$(document).ready(function () {
    ax.setSuccess("successController");
    getAll();
    getAllCombos();
    cargarComponentes();
    altura();
});

function getAll() {
    loaderShow("#ActionContenedor");
    ax.setAccion("getAll");
    ax.consumir();
}

function getAllCombos() {
    loaderShow("#ActionContenedor");
    ax.setAccion("getAllCombos");
    ax.consumir();
}

function successController(response) {
    if (response.status == 'ok') {
        switch (response[PARAM_ACCION_NAME]) {
            case 'getAll':
            case 'delete':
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
        }
    }
}

function onResponseGetAll(data) {
    $('#datatable').DataTable({
        responsive: true,
        autoWidth: false,
        dom: dataTableParametros.dom(),
        language: dataTableParametros.language(),
        "data": data,
        "order": [0, "asc"],
        "filter": true,
        "columns": [
            {"data": "descripcion"},
            {"data": "familia_padre_nombre"},
            {"data": "familia_nombre"},
            {"data": "trayectoria_nombre"},
            {"data": "estructura_nombre"},
            {"data": "nivel"},
            {"data": null,
                render: function (data, type, row) {
                    return '<a onClick="prepareEdit(\'' + row.id + '\', \'' + row.descripcion + '\', \'' + row.codigo + '\', \'' + row.nivel + '\', \'' + row.estructura_id + '\',\'' + row.trayectoria_id + '\', \'' + row.tcm_familia_id + '\',  \'' + row.familia_padre_id + '\')" class="accionEditar" title="Editar"><i class="fa fa-pencil-square-o"></i> </a>\n\
                            <a onClick="eliminar(' + row.id + ')" class="accionEliminar" title="Eliminar"><i class="fa  fa-trash"></i> </a>';
                }
            }
        ],
        "destroy": true
    });
}
function obtenerFamiliasHijas(padreId) {
    $('#cboFamilia').empty();
    $('#cboFamilia').append('<option value="-1">Seleccione</option>');
    if (!isEmpty(familias)) {
        $.each(familias, function (index, value) {
            if (value.estado * 1 > 0) {
                if (value.padre_id * 1 == padreId) {
                    $('#cboFamilia').append('<option value="' + value.id + '">' + value.cod_padre + value.descripcion + '</option>');
                }
            }
        });
    }
    $('#cboFamilia').select2("val", -1);
}
function onResponseGetAllCombos(data) {
    familias = data.familias;

    if (!isEmpty(data.familias)) {
        $.each(data.familias, function (index, value) {
            if (value.estado * 1 > 0) {
                //            if (value.padre_id * 1 > 0) {
                //                $('#cboFamilia').append('<option value="' + value.id + '">' + value.cod_padre + value.descripcion + '</option>');
                //            } else {
                if (value.padre_id * 1 <= 0) {
                    $('#cboFamiliaPadre').append('<option value="' + value.id + '">' + value.descripcion + '</option>');
                }
            }
        });
    }

    $("#cboFamiliaPadre").change(function () {
        var padreId = $(this).val();
        cargaFamiliasHijas(padreId);
//        var padre = getFamiliaPadre(id);
//        asignarValorSelect2("cboFamiliaPadre", padre);
        return;
    });

    if (!isEmpty(data.trayectorias)) {
        $.each(data.trayectorias, function (index, value) {
            if (value.estado * 1 > 0) {
                $('#cboTrayectoria').append('<option value="' + value.id + '">' + value.descripcion + '</option>');
            }
        });
    }
    if (!isEmpty(data.estructuras)) {
        $.each(data.estructuras, function (index, value) {
            if (value.estado * 1 > 0) {
                $('#cboEstructura').append('<option value="' + value.id + '">' + value.descripcion + '</option>');
            }
        });
    }
}

function cargaFamiliasHijas(padreId) {
    loaderShow();
    if (!padreId * 1 > 0) {
        return;
    }
    obtenerFamiliasHijas(padreId);
    loaderClose();
}

function getFamiliaPadre(id) {
    var padre = "";
    $.each(familias, function (index, item) {
        if (item.id * 1 == id * 1) {
            padre = item.padre_id;
        }
    });
    return padre;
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
//    var codigo = $('#txtCodigo').val();
    var nivel = $('#txtNivel').val();
    var estructura_id = $('#cboEstructura').val();
    var trayectoria_id = $('#cboTrayectoria').val();
    var familia_id = $('#cboFamilia').val();
    if (isEmpty(descripcion) || isEmpty(nivel)) {
        mostrarAdvertencia("Job Title and JobLink Level are required fields");
        return;
    }
    if (isEmpty(estructura_id) || isEmpty(trayectoria_id) || isEmpty(familia_id)) {
        mostrarAdvertencia("TCM SubFamily, Carrer Path and Structure must not be empty");
        return;
    }
    loaderShow(".modal-content");
    ax.setAccion("save");
    ax.addParamTmp("id", id);
    ax.addParamTmp("descripcion", descripcion);
//    ax.addParamTmp("codigo", codigo);
    ax.addParamTmp("nivel", nivel);
    ax.addParamTmp("estructura_id", estructura_id);
    ax.addParamTmp("trayectoria_id", trayectoria_id);
    ax.addParamTmp("familia_id", familia_id);
    ax.consumir();
}

function nuevo()
{
    $("#txtId").val(0);
    $("#txtCodigo").val("");
    $("#txtNombre").val("");
    $("#txtNivel").val("");
    asignarValorSelect2("cboFamiliaPadre", "");
    asignarValorSelect2("cboFamilia", "");
    asignarValorSelect2("cboTrayectoria", "");
    asignarValorSelect2("cboEstructura", "");
    tituloModal("Nuevo");
    cargarModal();
}

function prepareEdit(id, descripcion, codigo, nivel, estructura_id, trayectoria_id, familia_id, familia_padre_id)
{
    $("#txtId").val(id);
    $("#txtCodigo").val(codigo);
    $("#txtNombre").val(descripcion);
    $("#txtNivel").val(nivel);
    asignarValorSelect2("cboFamiliaPadre", familia_padre_id);
    cargaFamiliasHijas(familia_padre_id);
    asignarValorSelect2("cboFamilia", familia_id);
    asignarValorSelect2("cboTrayectoria", trayectoria_id);
    asignarValorSelect2("cboEstructura", estructura_id);
    tituloModal("Editar");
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

function eliminar(id)
{
    ax.setAccion("delete");
    ax.addParamTmp("id", id);
    ax.consumir();
}