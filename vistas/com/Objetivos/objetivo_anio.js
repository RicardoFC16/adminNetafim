/* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
var main = null;
var combos;
var idObjetivo;
var tipo = 1;
$(document).ready(function () {
    select2.iniciar();
    loaderShow("#ObjetivosContenedor");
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
            case 'obtenerObjetivosAnioXPeriodo':
                onResponseObtenerObjetivosAnioXPeriodo(response.data);
                loaderClose();
                break;
            case 'obtenerConfiguracionesObjetivoOrganzacional':
                onResponseObtenerConfiguracionesObjetivoOrganzacional(response.data);
                loaderClose();
                break;
            case 'guardar':
                onResponseGuardar(response.data);
                loaderClose();
                break;
            case 'eliminarObjetivo':
                onResponseEliminarObjetivo(response.data);
                loaderClose();
                break;
            case 'agregarPesoAcumuladoPorAnio':
                onResponseAgregarPesoAcumuladoPorAnio(response.data);
                loaderClose();
                break;
            case'obtenerIndicadorFinalXIdXAnio':
                onResponseObtenerIndicadorFinalXIdXAnio(response.data);
                loaderClose();
                break;
            case 'editarObjetivoOrganizacional':
                onResponseEditarObjetivoOrganizacional(response.data);
                loaderClose();
                break;
            case'editarObjetivos':
                onResponseEditarObjetivos(response.data);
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
    select2.cargarSeleccione('cboPeriodo', data.periodo, 'periodo_id', ['periodo'], 'Seleccione periodo');
    var periodoActivo;
    $.each(data.periodo, (i, item) => {
        if (item.estado == 1) {
            periodoActivo = item.periodo_id;
        }
    });
    if (!isEmpty(periodoActivo)) {
        select2.asignarValor('cboPeriodo', periodoActivo);
        obtenerObjetivosAnioXPeriodo();
    }
}
function obtenerObjetivosAnioXPeriodo() {
    var periodoId = select2.obtenerValor('cboPeriodo');
    loaderShow();
    ax.setAccion('obtenerObjetivosAnioXPeriodo');
    ax.addParamTmp('periodoId', periodoId);
    ax.consumir();
}
function onResponseObtenerObjetivosAnioXPeriodo(data) {
    var editar = '';
    var eliminar = '';
    var desactivar = '';
    var activar = '';

    $('#tablaObjetivos').dataTable({

//        "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">',
        "scrollX": "50vh",
        "scrollCollapse": true,
        "data": data,
        "order": [0, "asc"],
        "columns": [
            {"data": "periodo", "width": "80px", "sClass": "text-center"},
            {"data": "propietario", "width": "200px", "sClass": "text-left"},
            {"data": "objetivo", "width": "200px", "sClass": "text-left"},
            {"data": "necesidad", "width": "300px", "sClass": "text-left"},
            {"data": "peso", "width": "30px", "sClass": "text-center"},
            {"data": "meta", "width": "30px", "sClass": "text-center"},
            {"data": "logro", "width": "30px", "sClass": "text-left"},
            {"data": "indicador_final", "width": "30px", "sClass": "text-left"},
//            {"data": "exito", "width": "120px", "sClass": "text-center"},
            {"data": "accion_estado", "width": "120px", "sClass": "text-center"},
            {"data": "comentario", "width": "120px", "sClass": "text-left mx-celda-texto"},
            {"data": "id", "width": "120px", "sClass": "text-center"}
        ],
        "columnDefs": [
            {
                "render": (data, type, row) => {
                    editar = '<a onclick="editarObjetivoOrganizacional(' + data + ')" class="accionEditar" title="Editar"><i class="fa fa-pencil-square-o"></i></a>';
                    eliminar = '<a onclick="eliminarObjetivo(' + data + ')" class="accionEliminar" title="Eliminar"><i class="fa  fa-trash"></i></a>';
                    activar = '<a onclick="activarArea(' + data + ')" title="Activar"><i style="color:green;" class="fa fa-check-circle"></i></a>';
                    switch (row.accion_estado_id) {
                        case '3':
                            return editar + ' ' + eliminar;
                            break;
                        case '4':
                            return editar + ' ' + eliminar;
                            break;

                    }
                },
                "targets": 10
            }
//            {
//                "render": (data, type, row) => {
//                    i + 1;
//                    obtenerIndicadorFinalXIdXAnio(row.periodo_id,i);
//                    return '<label ><div id="indicador_final' + i + '"></div></label>';
//                },
//                "targets": 6
//
//            }

        ],
        "destroy": true
    });
    $('.dataTables_length').addClass('bs-select');

}
//function obtenerIndicadorFinalXIdXAnio(id) {
//    ax.setAccion('obtenerIndicadorFinalXIdXAnio');
//    ax.addParamTmp('id', id);
//    ax.consumir();
//}
//function onResponseObtenerIndicadorFinalXIdXAnio(data) {
// 
//    $("#tablaObjetivos #indicador_final" + data[0].propietario_id).html(data[0].indicador_final + '%');
//
//}
function nuevoObjetivo(id) {
    loaderShow();
    ax.setAccion('obtenerConfiguracionesObjetivoOrganzacional');
    ax.addParamTmp('id', id);
    ax.consumir();
}
function onResponseObtenerConfiguracionesObjetivoOrganzacional(data) {
//    select2.cargarSeleccione('cboEmpresa', data.empresa, 'id', ['razon_social'], 'Seleccione empresa');
//    select2.asignarValor('cboEmpresa', -1);
    var periodo = select2.obtenerValor('cboPeriodo');
    var val = 1;
    if (periodo == -1) {
        mostrarAdvertencia('Debe ingresar el periodo');
        val = 0;
        return false;
    }
    select2.cargarSeleccione('cboUsuario', data.propietario, 'id', ['cod_ad'], 'Seleccione propietario');
    select2.asignarValor('cboUsuario', -1);
    select2.cargarSeleccione('cboEstado', data.estado, 'id', ['descripcion'], 'Seleccione estado');
    select2.asignarValor('cboEstado', 3);
    var objetivo = data.objetivo;
    if (!isEmpty(objetivo)) {
        select2.asignarValor('cboEmpresa', objetivo[0].empresa_id);
        select2.asignarValor('cboUsuario', objetivo[0].propietario_id);
        select2.asignarValor('cboEstado', objetivo[0].accion_estado_id);
        select2.asignarValor('cboCumplio', objetivo[0].exito);
        $('#txtObjetivo').val(objetivo[0].objetivo);
        $('#txtAccion').val(objetivo[0].necesidad);
        $('#txtComentario').val(objetivo[0].comentario);
        $('#txtParticipantes').val(objetivo[0].participantes);
        idObjetivo = objetivo[0].id;
    } else {
        idObjetivo = null;
    }
    $('#modalObjetivoXAnio').modal('show');
    $('#modal-title').html('Registro de objetivo organizacional');

}

function editarObjetivoOrganizacional(id) {
    var colaborador = select2.obtenerValor('cboUsuarios');
    loaderShow();
    ax.setAccion('editarObjetivoOrganizacional');
    ax.addParamTmp('id', id);
    if (isEmpty(id)) {
        ax.addParamTmp('id', colaborador);
    }
    ax.consumir();
}
function onResponseEditarObjetivoOrganizacional(data) {
//    select2.cargarSeleccione('cboEmpresa', data.empresa, 'id', ['razon_social'], 'Seleccione empresa');
    select2.cargarSeleccione('cboUsuarios', data.propietario, 'id', ['cod_ad'], 'Seleccione propietario');
    select2.cargarSeleccione('cboEstados', data.estado, 'id', ['descripcion'], 'Seleccione estado');
    var objetivo = data.objetivo;
    if (!isEmpty(objetivo)) {
//        select2.asignarValor('cboEmpresa', objetivo[0].empresa_id);
        select2.asignarValor('cboUsuarios', objetivo[0].propietario_id);
        select2.asignarValor('cboEstados', objetivo[0].accion_estado_id);
        select2.asignarValor('cboCumplio2', objetivo[0].exito);
        $('#txtObjetivo2').val(objetivo[0].objetivo);
        $('#txtAccion2').val(objetivo[0].necesidad);
        $('#txtPeso2').val(objetivo[0].peso);
        $('#txtMeta2').val(objetivo[0].meta);
        $('#txtLogro').val(objetivo[0].logro);
        $('#txtComentario2').val(objetivo[0].comentario);
//        $('#txtParticipantes').val(objetivo[0].participantes);
        idObjetivo = objetivo[0].id;
    } else {
        idObjetivo = null;
    }
    if (isEmpty(data.objetivo)) {
        $('#modalObjetivoXAnioEditar').modal('hide');
        mostrarAdvertencia('Ya finalizo el seguimiento de este colaborador');

    } else {
        $('#modalObjetivoXAnioEditar').modal('show');
        $('#modal-title-editar').html('Editar de objetivo organizacional');
    }
}
function guardar() {
    var empresa = select2.obtenerValor('cboEmpresa');
    var propietario = select2.obtenerValor('cboUsuario');
    var estado = select2.obtenerValor('cboEstado');
    var objetivo = $('#txtObjetivo').val();
    var accion = $('#txtAccion').val();
    var comentario = $('#txtComentario').val();
    var periodo = select2.obtenerValor('cboPeriodo');
    var peso = $('#txtPeso').val();
    var meta = $('#txtMeta').val();
    var exito = select2.obtenerValor('cboCumplio');
    var validaDatos = validarDatos(periodo, propietario, estado, meta, peso, objetivo, accion);
    var acumulado = $('#PesoAcumulado').html();
    if (validaDatos == 1 && !isEmpty(acumulado)) {
        loaderShow();
        ax.setAccion('guardar');
        ax.addParamTmp('id', idObjetivo);
        ax.addParamTmp('empresaId', empresa);
        ax.addParamTmp('propietarioId', propietario);
        ax.addParamTmp('estadoId', estado);
        ax.addParamTmp('objetivo', objetivo);
        ax.addParamTmp('accion', accion);
        ax.addParamTmp('comentario', comentario);
        ax.addParamTmp('periodoId', periodo);
        ax.addParamTmp('exito', exito);
        ax.addParamTmp('peso', peso);
        ax.addParamTmp('meta', meta);

        ax.consumir();
    } else {
        mostrarAdvertencia('Algunos datos no estan correctos');
    }
}

function onResponseGuardar(data) {
    if (data[0]['vout_exito'] == 1) {
        loaderClose();
        document.getElementById("txtObjetivo").value = "";
        document.getElementById("txtAccion").value = "";
        document.getElementById("txtPeso").value = "";
        document.getElementById("txtMeta").value = "";
        var acum;
        mostrarOk('Se registró correctamente');
        $('#modalObjetivoXAnio').modal('show');
        acum = $('#PesoAcumulado').html();
        if (acum >= 100) {
            $('#PesoAcumulado').html("");
        }
        obtenerObjetivosAnioXPeriodo();
    } else {
        $('#modalObjetivoXAnio').modal('hide');
        mostrarError('Ocurrió un error');
    }
}
function validarDatos(colaborador, estado, meta, peso) {
    var val = 1;

    if (isEmpty(colaborador)) {
        mostrarAdvertencia('Debe ingresar el colaborador');
        val = 0;
        return false;
    }
    if (isEmpty(estado)) {
        mostrarAdvertencia('Debe ingresar el estado');
        val = 0;
        return false;
    }
    if (isEmpty(meta)) {
        mostrarAdvertencia('Debe ingresar meta');
        val = 0;
        return false;
    }
    if (isEmpty(peso)) {
        mostrarAdvertencia('Debe ingresar peso');
        val = 0;
        return false;
    }
    return val;
}

function eliminarObjetivo(id) {
    loaderShow();
    ax.setAccion('eliminarObjetivo');
    ax.addParamTmp('id', id);
    ax.addParamTmp('tipo', tipo);
    ax.consumir();
}

function onResponseEliminarObjetivo(data) {
    if (data[0]['vout_exito']) {
        obtenerObjetivosAnioXPeriodo();
        mostrarAdvertencia('Se eliminó el objetivo');
    } else {
        mostrarError('Ocurrió un error');
    }

}
function agregarPesoAcumuladoPorAnio() {
    var colaboradorId = select2.obtenerValor('cboUsuario');
    var periodo = select2.obtenerValor('cboPeriodo');
    var val = 1;
    if (isEmpty(colaboradorId)) {
        mostrarAdvertencia('Debe ingresar el colaborador');
        val = 0;
        return val;
    }
    ax.setAccion('agregarPesoAcumuladoPorAnio');
    ax.addParamTmp('colaboradorId', colaboradorId);
    ax.addParamTmp('periodo', periodo);
    ax.consumir();
}
function onResponseAgregarPesoAcumuladoPorAnio(data) {
    var acumulado = $('#txtPeso').val();
    var val = 1;
    var colaboradorId = $('#cboUsuario').val();
    if (isEmpty(colaboradorId)) {
        mostrarAdvertencia('Debe ingresar el colaborador');
        val = 0;
        return false;
    }
    if (!isEmpty(data[0].acumulado)) {
        var pesoData = data[0].acumulado;
        var pesoNuevo = parseInt(acumulado) + parseInt(pesoData);
        if (acumulado > pesoNuevo || parseInt(pesoNuevo) > 100) {
            mostrarAdvertencia('Ya superó el peso de los objetivos,intente con otro colaborador');
            $('#modalObjetivoXAnio').modal('show');
            val = 0;
            return false;
        }
        $('#PesoAcumulado').html(+pesoNuevo);

    } else {
        $('#PesoAcumulado').html(+acumulado);
        return val;
    }


    return val;
}
function editarObjetivos() {
//  var empresa = select2.obtenerValor('cboEmpresa');
    
    var propietario = select2.obtenerValor('cboUsuarios');
    var estado = select2.obtenerValor('cboEstados');
    var objetivo = $('#txtObjetivo2').val();
    var accion = $('#txtAccion2').val();
    var comentario = $('#txtComentario').val();
    var periodo = select2.obtenerValor('cboPeriodo');
    var peso = $('#txtPeso2').val();
    var meta = $('#txtMeta2').val();
    var logro = $('#txtLogro').val();
    var exito = select2.obtenerValor('cboCumplio2');
    var validaDatos = validarDatos(periodo, propietario, estado, meta, peso, objetivo, accion);
//    var acumulado = $('#PesoAcumulado').html();
    if (validaDatos == 1) {
        loaderShow();
        ax.setAccion('editarObjetivos');
        ax.addParamTmp('id', idObjetivo);
//        ax.addParamTmp('empresaId', empresa);
        ax.addParamTmp('propietarioId', propietario);
        ax.addParamTmp('estadoId', estado);
        ax.addParamTmp('objetivo', objetivo);
        ax.addParamTmp('accion', accion);
        ax.addParamTmp('comentario', comentario);
        ax.addParamTmp('periodoId', periodo);
        ax.addParamTmp('exito', exito);
        ax.addParamTmp('peso', peso);
        ax.addParamTmp('meta', meta);
        ax.addParamTmp('logro', logro);
        ax.consumir();
    } else {
        mostrarAdvertencia('Algunos datos no estan correctos');
    }

}
function onResponseEditarObjetivos(data) {
    if (data[0]['vout_exito'] == 1) {
        mostrarOk('Se registró correctamente');
        editarObjetivoOrganizacional();
        obtenerObjetivosAnioXPeriodo();
    } else {
        mostrarError('Ocurrió un error');
        obtenerObjetivosAnioXPeriodo();
    }
}
function validarDatos(periodo, colaborador, estado, meta, peso, objetivo, accion) {
    var val = 1;
    if (isEmpty(periodo)) {
        mostrarAdvertencia('Debe ingresar el periodo');
        val = 0;
        return false;
    }
    if (isEmpty(colaborador)) {
        mostrarAdvertencia('Debe ingresar el colaborador');
        val = 0;
        return false;
    }
    if (isEmpty(estado)) {
        mostrarAdvertencia('Debe ingresar el estado');
        val = 0;
        return false;
    }
    if (isEmpty(meta)) {
        mostrarAdvertencia('Debe ingresar meta');
        val = 0;
        return false;
    }
    if (isEmpty(peso)) {
        mostrarAdvertencia('Debe ingresar peso');
        val = 0;
        return false;
    }
    if (isEmpty(objetivo)) {
        mostrarAdvertencia('Debe ingresar el objetivo');
        val = 0;
        return false;
    }
    if (isEmpty(accion)) {
        mostrarAdvertencia('Debe ingresar la accion');
        val = 0;
        return false;
    }
    return val;
}
