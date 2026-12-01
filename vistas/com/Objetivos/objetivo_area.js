/* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
var main = null;
var combos;
var idObjetivo;
var tipo = 2;
$(document).ready(function () {
    select2.iniciar();
    loaderShow("#ObjetivosContenedor");
    ax.setSuccess("successTalent");
    obtenerConfiguracionesInicialesArea();

});
function successTalent(response) {
    if (response.status == 'ok') {
        if (response.data == null)
            response.data = [];
        switch (response[PARAM_ACCION_NAME]) {
            case 'obtenerConfiguracionesInicialesArea':
                onResponseObtenerConfiguracionesInicialesArea(response.data);
                loaderClose();
                break;
            case 'obtenerObjetivosAreaXArea':
                onResponseObtenerObjetivosAreaXArea(response.data);
                loaderClose();
                break;
            case 'obtenerConfiguracionesObjetivoArea':
                onResponseObtenerConfiguracionesObjetivoArea(response.data);
                loaderClose();
                break;
            case 'guardarObjetivoArea':
                onResponseGuardarObjetivoArea(response.data);
                loaderClose();
                break;
            case 'eliminarObjetivo':
                onResponseEliminarObjetivo(response.data);
                loaderClose();
                break;
            case 'obtenerObjetivoAnioXPropietario':
                onResponseObtenerObjetivoAnioXPropietario(response.data);
                loaderClose();
                break;
            case 'agregarPesoAcumuladoPorArea':
                onResponseAgregarPesoAcumuladoPorArea(response.data);
                loaderClose();
                break;
            case 'editarObjetivoArea':
                onResponseEditarObjetivoArea(response.data);
                loaderClose();
                break;
            case'editarObjetivosArea':
                onResponseEditarObjetivosArea(response.data);
                loaderClose();
                break;
            case'obtenerIndicadorFinalXIdXArea':
                onResponseObtenerIndicadorFinalXIdXArea(response.data);
                loaderClose();
                break;
        }
    }
}

function obtenerConfiguracionesInicialesArea() {
    loaderShow();
    ax.setAccion('obtenerConfiguracionesInicialesArea');
    ax.consumir();
}
function onResponseObtenerConfiguracionesInicialesArea(data) {
    select2.cargarSeleccione('cboArea', data.area, 'id', ['descripcion'], 'Seleccione área');

    select2.cargarSeleccione('cboPeriodo', data.periodo, 'periodo_id', ['periodo'], 'Seleccione periodo');
    select2.asignarValor('cboPeriodo', data.periodo[0].periodo_id);

    if (!isEmpty(data.area)) {
        select2.asignarValor('cboArea', 1);
        obtenerObjetivosAreaXArea();
    }

}
function obtenerObjetivosAreaXArea() {
    var area = select2.obtenerValor('cboArea');
    var periodo = select2.obtenerValor('cboPeriodo');

    loaderShow();
    ax.setAccion('obtenerObjetivosAreaXArea');
    ax.addParamTmp('areaId', area);
    ax.addParamTmp('periodoId', periodo);
    ax.consumir();
}
function onResponseObtenerObjetivosAreaXArea(data) {

    var editar = '';
    var eliminar = '';
    var desactivar = '';
    var activar = '';
    $('#tablaObjetivos').dataTable({
        "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">',
        "scrollX": "50vh",
        "scrollCollapse": true,
        "data": data,
        "order": [0, "asc"],
        "columns": [
            {"data": "periodo", "width": "80px", "sClass": "text-center"},
            {"data": "propietario", "width": "200px", "sClass": "text-left"},
            {"data": "descripcion", "width": "80px", "sClass": "text-left"},
            {"data": "objetivo", "width": "200px", "sClass": "text-left"},
            {"data": "necesidad", "width": "300px", "sClass": "text-left"},
            {"data": "objetivo_anio", "width": "120px", "sClass": "text-right"},
            {"data": "peso", "width": "30px", "sClass": "text-center"},
            {"data": "meta", "width": "30px", "sClass": "text-center"},
            {"data": "logro", "width": "30px", "sClass": "text-left"},
            {"data": "indicador_final", "width": "30px", "sClass": "text-left"},
//            {"data": "necesidad", "width": "120px", "sClass": "text-right"},
            {"data": "exito", "width": "120px", "sClass": "text-center"},
            {"data": "accion_estado", "width": "120px", "sClass": "text-center"},
            {"data": "comentario", "width": "120px", "sClass": "text-left mx-celda-texto"},
            {"data": "id", "width": "120px", "sClass": "text-center"}
        ],
        "columnDefs": [

            {
                "render": (data, type, row) => {
                    editar = '<a onclick="editarObjetivoArea(' + data + ')" class="accionEditar" title="Editar"><i class="fa fa-pencil-square-o"></i></a>';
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
                "targets": 13
            }
//            {
//                "render": (data, type, row) => {
//                    obtenerIndicadorFinalXIdXArea(row.id);
//                    return '<label ><div id="indicador_final' + row.propietario_id + '"></div></label>';
//                },
//                "targets": 8
//
//            }

        ],
        "destroy": true
    });
}

function obtenerIndicadorFinalXIdXArea(id) {
    ax.setAccion('obtenerIndicadorFinalXIdXArea');
    ax.addParamTmp('id', id);
    ax.consumir();
}
function onResponseObtenerIndicadorFinalXIdXArea(data) {
    
    $("#tablaObjetivos #indicador_final" + data[0].propietario_id).html(data[0].indicador_final + '%');

}
function nuevoObjetivo(id) {
    loaderShow();
    ax.setAccion('obtenerConfiguracionesObjetivoArea');
    ax.addParamTmp('id', id);
    ax.consumir();
}
function onResponseObtenerConfiguracionesObjetivoArea(data) {
    var periodo = select2.obtenerValor('cboPeriodo');
    var area = select2.obtenerValor('cboArea');

    var val = 1;
    if (periodo == -1) {
        mostrarAdvertencia('Debe ingresar el periodo');
        val = 0;
        return false;
    }
    if (area == -1) {
        mostrarAdvertencia('Debe ingresar el área');
        val = 0;
        return false;
    }
    select2.cargarSeleccione('cboPeriodoRegistrar', data.periodo, 'periodo_id', ['periodo'], 'Seleccione periodo');
    select2.asignarValor('cboAreaRegistrar', -1);
    select2.cargarSeleccione('cboAreaRegistrar', data.area, 'id', ['descripcion'], 'Seleccione área');
    select2.asignarValor('cboAreaRegistrar', -1);
    select2.cargarSeleccione('cboUsuario', data.propietario, 'id', ['cod_ad'], 'Seleccione propietario');
    select2.asignarValor('cboUsuario', -1);
    select2.cargarSeleccione('cboEstado', data.estado, 'id', ['descripcion'], 'Seleccione estado');
    select2.asignarValor('cboEstado', 3);
    var objetivo = data.objetivo;
    if (!isEmpty(objetivo)) {
        select2.asignarValor('cboAreaRegistrar', objetivo[0].area_id);
        select2.asignarValor('cboUsuario', objetivo[0].propietario_id);
        select2.asignarValor('cboEstado', objetivo[0].accion_estado_id);
        select2.asignarValor('cboCumplio', objetivo[0].exito);
        $('#txtObjetivo').val(objetivo[0].objetivo);
        $('#txtAccion').val(objetivo[0].necesidad);
        $('#txtComentario').val(objetivo[0].comentario);
        $('#txtParticipantes').val(objetivo[0].participantes);
        idObjetivo = objetivo[0].id;
    } else {
        select2.asignarValor('cboAreaRegistrar', select2.obtenerValor('cboArea'));
        select2.asignarValor('cboPeriodoRegistrar', periodo);
        idObjetivo = null;
    }

    $('#modalObjetivoXAnio').modal('show');
}
function guardar() {
    var area = select2.obtenerValor('cboAreaRegistrar');
    var propietario = select2.obtenerValor('cboUsuario');
    var estado = select2.obtenerValor('cboEstado');
    var objetivo = $('#txtObjetivo').val();
    var accion = $('#txtAccion').val();
    var comentario = $('#txtComentario').val();
    var periodo = select2.obtenerValor('cboPeriodoRegistrar');
    var exito = select2.obtenerValor('cboCumplio');
    var peso = $('#txtPeso').val();
    var meta = $('#txtMeta').val();
    var objetivoAnioId = select2.obtenerValor('cboObjOrganizacional');
    if (objetivoAnioId == -1) {
        objetivoAnioId = null;
    }
    var validaDatos = validarDatos(periodo, propietario, estado, meta, peso, objetivo);
    var acumulado = $('#PesoAcumulado').html();
    if (validaDatos == 1 && !isEmpty(acumulado)) {

        loaderShow();
        ax.setAccion('guardarObjetivoArea');
        ax.addParamTmp('id', idObjetivo);
        ax.addParamTmp('areaId', area);
        ax.addParamTmp('propietarioId', propietario);
        ax.addParamTmp('estadoId', estado);
        ax.addParamTmp('objetivo', objetivo);
        ax.addParamTmp('accion', accion);
        ax.addParamTmp('comentario', comentario);
        ax.addParamTmp('periodoId', periodo);
        ax.addParamTmp('peso', peso);
        ax.addParamTmp('meta', meta);
        ax.addParamTmp('objetivoAnioId', objetivoAnioId);

        ax.addParamTmp('exito', exito);
        ax.consumir();
    } else {
        mostrarAdvertencia('Algunos datos no estan correctos');
    }
}

function onResponseGuardarObjetivoArea(data) {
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
        obtenerObjetivosAreaXArea();
    } else {
        mostrarError('Ocurrió un error');
        $('#modalObjetivoXAnio').modal('hide');

    }
}

function editarObjetivoArea(id) {
    var colaborador = select2.obtenerValor('cboUsuarios');
    loaderShow();
    ax.setAccion('editarObjetivoArea');
    ax.addParamTmp('id', id);
    if (isEmpty(id)) {
        ax.addParamTmp('id', colaborador);
    }
    ax.consumir();
}
function onResponseEditarObjetivoArea(data) {
    select2.cargarSeleccione('cboAreaRegistrar2', data.area, 'id', ['descripcion'], 'Seleccione área');
    select2.cargarSeleccione('cboEstado2', data.estado, 'id', ['descripcion'], 'Seleccione estado');
    select2.cargarSeleccione('cboUsuario2', data.propietario, 'id', ['cod_ad'], 'Seleccione propietario');
    select2.cargarSeleccione('cboPeriodoRegistrar2', data.periodo, 'periodo_id', ['periodo'], 'Seleccione periodo');


    var objetivo = data.objetivo;
    if (!isEmpty(objetivo)) {
        select2.asignarValor('cboAreaRegistrar2', objetivo[0].area_id);
        select2.asignarValor('cboUsuario2', objetivo[0].propietario_id);
        select2.asignarValor('cboEstado2', objetivo[0].accion_estado_id);
        select2.asignarValor('cboPeriodoRegistrar2', objetivo[0].periodo_id);
        select2.asignarValor('cboCumplio2', objetivo[0].exito);
        $('#txtObjetivo2').val(objetivo[0].objetivo);
        $('#cboObjOrganizacional2').val(objetivo[0].objetivo_anio);
        $('#txtAccion2').val(objetivo[0].necesidad);
        $('#txtPeso2').val(objetivo[0].peso);
        $('#txtMeta2').val(objetivo[0].meta);
        $('#txtLogro').val(objetivo[0].logro);
        $('#txtComentario2').val(objetivo[0].comentario);
        idObjetivo = objetivo[0].id;
    } else {
        idObjetivo = null;
    }
    if (isEmpty(data.objetivo)) {
        $('#modalObjetivoXAnio-editar').modal('hide');
        mostrarAdvertencia('Ya finalizo el seguimiento de este colaborador');

    } else {
        $('#modalObjetivoXAnio-editar').modal('show');
        $('#modal-title').html('Editar de objetivo por área');
    }
}
function editarObjetivosArea() {
//  var empresa = select2.obtenerValor('cboEmpresa');
    var propietario = select2.obtenerValor('cboUsuario2');
    var estado = select2.obtenerValor('cboEstado2');
    var objetivo = $('#txtObjetivo2').val();
    var accion = $('#txtAccion2').val();
    var comentario = $('#txtComentario2').val();
    var area = select2.obtenerValor('cboAreaRegistrar2');
    var periodo = select2.obtenerValor('cboPeriodoRegistrar2');
    var objetivoAnioId = select2.obtenerValor('objetivoAnioId');
    var peso = $('#txtPeso2').val();
    var meta = $('#txtMeta2').val();
    var logro = $('#txtLogro').val();
    var exito = select2.obtenerValor('cboCumplio2');
    var validaDatos = validarDatos(periodo, propietario, estado, meta, peso, logro);
//    var acumulado = $('#PesoAcumulado').html();
    if (validaDatos == 1) {
        loaderShow();
        ax.setAccion('editarObjetivosArea');
        ax.addParamTmp('id', idObjetivo);

        ax.addParamTmp('propietarioId', propietario);
        ax.addParamTmp('areaId', area);
        ax.addParamTmp('estadoId', estado);
        ax.addParamTmp('objetivo', objetivo);
        ax.addParamTmp('accion', accion);
        ax.addParamTmp('comentario', comentario);
        ax.addParamTmp('periodoId', periodo);
        ax.addParamTmp('exito', exito);
        ax.addParamTmp('peso', peso);
        ax.addParamTmp('meta', meta);
        ax.addParamTmp('logro', logro);
        ax.addParamTmp('objetivoAnioId', objetivoAnioId);
        ax.consumir();
    } else {
        mostrarAdvertencia('Algunos datos no estan correctos');
    }

}
function onResponseEditarObjetivosArea(data) {
    if (data[0]['vout_exito'] == 1) {
        mostrarOk('Se registró correctamente');
        editarObjetivoArea();
        obtenerObjetivosAreaXArea();
    } else {
        mostrarError('Ocurrió un error');
        obtenerObjetivosAreaXArea();
    }
}
function validarDatos(colaborador, estado, meta, peso, objetivo, logro) {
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
    if (isEmpty(objetivo)) {
        mostrarAdvertencia('Debe ingresar el objetivo');
        val = 0;
        return false;
    }

    if (isEmpty(logro)) {
        mostrarAdvertencia('Debe ingresar la logro');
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
        obtenerObjetivosAreaXArea();
        mostrarAdvertencia('Se eliminó el objetivo');
    } else {
        mostrarError('Ocurrió un error');
    }
}
function obtenerObjetivoAnioXPropietario() {
    loaderShow();
    var propietario = select2.obtenerValor('cboUsuario');
    ax.setAccion('obtenerObjetivoAnioXPropietario');
    ax.addParamTmp('propietario', propietario);
    ax.consumir();

}
function onResponseObtenerObjetivoAnioXPropietario(data) {
    
    select2.cargarSeleccione('cboObjOrganizacional', data.objetivoAnio, 'id', ['objetivo'], 'Seleccione objetivo');
//    select2.asignarValor('cboObjOrganizacional', -1);

}
function agregarPesoAcumuladoPorArea() {
    var colaboradorId = select2.obtenerValor('cboUsuario');
    var periodo = select2.obtenerValor('cboPeriodo');
    var val = 1;
    if (isEmpty(colaboradorId)) {
        mostrarAdvertencia('Debe ingresar el colaborador');
        val = 0;
        return val;
    }
    ax.setAccion('agregarPesoAcumuladoPorArea');
    ax.addParamTmp('colaboradorId', colaboradorId);
    ax.addParamTmp('periodo', periodo);
    ax.consumir();
}
function onResponseAgregarPesoAcumuladoPorArea(data) {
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