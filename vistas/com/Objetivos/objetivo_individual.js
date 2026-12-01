/* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
var main = null;
var combos;
var idObjetivo;
var tipo = 1;
var anterior;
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
            case 'obtenerObjetivosIndividuales':
                onResponseObtenerObjetivosIndividuales(response.data);
//                loaderClose();
                break;
            case 'obtenerConfiguracionesObjetivoIndividual':
                onResponseObtenerConfiguracionesObjetivoIndividual(response.data);
//                loaderClose();
                break;
            case 'guardarObjetivoIndividual':
                onResponseGuardarObjetivoIndividual(response.data);
                loaderClose();
                break;
            case'guardarContinuarObjetivoIndividual':
                onResponseGuardarContinuarObjetivoIndividual(response.data);
                loaderClose();
                break;
            case 'eliminarObjetivoIndividual':
                onResponseEliminarObjetivoIndividual(response.data);
                loaderClose();
                break;
            case 'seguimientoObjetivoIndividual':
                onResponseSeguimientoObjetivoIndividual(response.data);
                loaderClose();
                break;
            case 'agregarPesoAcumulado':
                onResponseAgregarPesoAcumulado(response.data);
                loaderClose();
                break;
            case 'guardarSeguimientoObjetivoIndividual':
                onResponseGuardarSeguimientoObjetivoIndividual(response.data);
                loaderClose();
                break;
            case 'eliminarObjetivoIndividual':
                onResponseEliminarObjetivoIndividual(response.data);
                loaderClose();
                break;
            case 'visualizarObjetivo':
                onResponseVisualizarObjetivo(response.data);
                loaderClose();
                break;
            case'obtenerIndicadorFinalXId':
                onResponseObtenerIndicadorFinalXId(response.data);
//                loaderClose();
                break;
            case'obtenerObjetivosXCriterios':
                onResponseObtenerObjetivosXCriterios(response.data);
//                loaderClose();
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
//cambiar procedimiento 
//    if ( data.perfil[0] == 14) {
    if (!isEmpty(data.perfil)) {
        $('#selectUsuario').hide();
        $('#btnNuevo').hide();
        $('#aSeguimiento').hide();
        $('#aEliminar').hide();
    }

    if (!isEmpty(data.estado)) {
        select2.cargarSeleccione('cboEstado', data.estado, 'id', ['descripcion'], 'Seleccione estado');
    }
    if (!isEmpty(data.colaboradores)) {
        select2.cargarSeleccione('cboUsuario', data.colaboradores, 'id', ['cod_ad'], 'Seleccione colaborador');
    }
    var periodoActivo;
    $.each(data.periodo, (i, item) => {
        if (item.estado == 1) {
            periodoActivo = item.periodo_id;
        }
    });
    if (!isEmpty(periodoActivo)) {
        select2.asignarValor('cboPeriodo', periodoActivo);
    }
    //obtenerObjetivosIndividuales();
    obtenerObjetivosXCriterios();
}

function obtenerObjetivosIndividuales() {
    var periodoId = select2.obtenerValor('cboPeriodo');
    loaderShow();
    ax.setAccion('obtenerObjetivosIndividuales');
    ax.addParamTmp('periodoId', periodoId);
    ax.consumir();
}
function onResponseObtenerObjetivosIndividuales(data) {
    var seguimiento = '';
    var eliminar = '';
    var desactivar = '';
    var visualizar = '';

    $('#tablaObjetivos').dataTable({
//        "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">'
        "data": data,
        "order": [0, "asc"],
        "columns": [
            {"data": "periodo", "width": "80px", "sClass": "text-left"},
            {"data": "propietario", "width": "80px", "sClass": "text-left"},
            {"data": "objetivo", "width": "120px", "sClass": "text-center"},
            {"data": "peso", "width": "30px", "sClass": "text-center"},
            {"data": "meta", "width": "30px", "sClass": "text-center"},
            {"data": "logro", "width": "30px", "sClass": "text-left"},
            {"data": "indicador_final", "width": "30px", "sClass": "text-left"},
            {"data": "estado", "width": "80px", "sClass": "text-center"},
            {"data": "comentario", "width": "120px", "sClass": "text-right mx-celda-texto"},

            {"data": "id", "width": "120px", "sClass": "text-center"}
        ],
        "columnDefs": [

            {
                "render": (data, type, row) => {
                    seguimiento = '<a onclick="seguimientoObjetivoIndividual(' + data + ')" class="accionEditar" title="Dar seguimiento"><i class="ion-ios7-play"></i></a>';
                    eliminar = '<a onclick="eliminarObjetivoIndividual(' + data + ',\'' + row.propietario + '\')" class="accionEliminar" title="Eliminar"><i class="fa  fa-trash"></i></a>';
                    visualizar = '<a onclick="visualizarObjetivo(' + data + ')" title="Visualizar"><i style="color:blue;" class="ion-eye"></i></a>';

                    switch (row.usuarioSesion) {
//                        case '3':
                        case 12:
                        case 13:
                        case 4:
                        case 2:
                            return seguimiento + ' ' + visualizar + ' ' + eliminar;
                            break;
                        case 14:
                            return visualizar;
                            break;
                    }
                },

                "targets": 9
            },
            {
                "render": (data, type, row) => {
                    obtenerIndicadorFinalXId(row.id);
                    return '<label ><div id="indicador_final' + row.colaborador_id + '"></div></label>';
                },
                "targets": 6

            }
        ],
        "destroy": true
    });


}
function obtenerObjetivosXCriterios() {
    loaderShow();
    var periodo = select2.obtenerValor('cboPeriodo');
    var colaborador = select2.obtenerValor('cboUsuario');
    ax.setAccion('obtenerObjetivosXCriterios');
    ax.addParamTmp('periodo', periodo);
    ax.addParamTmp('colaborador', colaborador);
    ax.consumir();
}
function onResponseObtenerObjetivosXCriterios(data) {
    var seguimiento = '';
    var eliminar = '';
    var desactivar = '';
    var visualizar = '';
    if (!isEmpty(data)) {

        if (data[0].usuarioSesion == 14) {
            $('#selectUsuario').hide();
        }
    }

    $('#tablaObjetivos').dataTable({
//        "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">'
        "data": data,
        "order": [0, "asc"],
        "columns": [
            {"data": "periodo", "width": "80px", "sClass": "text-left"},
            {"data": "propietario", "width": "80px", "sClass": "text-left"},
            {"data": "objetivo", "width": "120px", "sClass": "text-center"},
            {"data": "peso", "width": "30px", "sClass": "text-right"},
            {"data": "meta", "width": "30px", "sClass": "text-right"},
            {"data": "logro", "width": "30px", "sClass": "text-right"},
            {"data": "indicador_final", "width": "30px", "sClass": "text-right"},
            {"data": "estado", "width": "80px", "sClass": "text-center"},
            {"data": "comentario", "width": "120px", "sClass": "text-left mx-celda-texto"},

            {"data": "id", "width": "120px", "sClass": "text-center"}
        ],
        "columnDefs": [

            {
                "render": (data, type, row) => {
                    seguimiento = '<a onclick="seguimientoObjetivoIndividual(' + data + ')" class="accionEditar" title="Dar seguimiento"><i class="ion-ios7-play"></i></a>';
                    eliminar = '<a onclick="eliminarObjetivoIndividual(' + data + ',\'' + row.propietario + '\')" class="accionEliminar" title="Eliminar"><i class="fa  fa-trash"></i></a>';
                    visualizar = '<a onclick="visualizarObjetivo(' + data + ')" title="Visualizar"><i style="color:blue;" class="ion-eye"></i></a>';

                    switch (row.accion_estado_id) {
                        case 3:
                            return seguimiento + ' ' + visualizar + ' ' + eliminar;
                            break;
                        case 4:
                            return visualizar + ' ' + eliminar;
                            break;
                        case 5:
                            return visualizar + ' ' + eliminar;
                            break;
                    }
                },

                "targets": 9
            },
            {
                 "render": (data, type, row) => {
                    return '<b>'+(data*1).toFixed(2)+' %</b>'
                 },
                 "targets": 6
 
             }
           /*,  {
                "render": (data, type, row) => {
                    obtenerIndicadorFinalXId(row.id);

                    return '<label ><div id="indicador_final' + row.colaborador_id + '"></div></label>';
                },
                "targets": 6

            } */
        ],
        "destroy": true
    });

}
function limpiarFiltros() {
    select2.asignarValor('cboPeriodo', '');
    select2.asignarValor('cboUsuario', '');
    //obtenerObjetivosIndividuales();
    obtenerObjetivosXCriterios();
}
function obtenerIndicadorFinalXId(id) {
//    loaderShow('#tablaObjetivos');
    ax.setAccion('obtenerIndicadorFinalXId');
    ax.addParamTmp('id', id);
    ax.consumir();
}
function onResponseObtenerIndicadorFinalXId(data) {

    $("#tablaObjetivos #indicador_final" + data[0].colaborador_id).html(data[0].indicador_final + '%');

}
function visualizarObjetivo(id) {
    loaderShow();
    ax.setAccion('visualizarObjetivo');
    ax.addParamTmp('id', id);
    ax.consumir();
}
function onResponseVisualizarObjetivo(data) {
    select2.cargarSeleccione('cboPeriodov', data.periodo, 'periodo_id', ['periodo'], 'Seleccione periodo');
    select2.cargarSeleccione('cboUsuariosv', data.colaboradores, 'id', ['cod_ad'], 'Seleccione colaborador');
    select2.cargarSeleccione('cboEstadosv', data.estado, 'id', ['descripcion'], 'Seleccione estado');
    $('#modal-title-objetivos-visualizar').html(data.objetivo[0].nombres + '-' + data.objetivo[0].periodo);


    if (!isEmpty(data.objetivo)) {
        var objetivo = data.objetivo[0];
        select2.asignarValor('cboUsuariosv', objetivo.colaborador_id);
        select2.asignarValor('cboEstadosv', objetivo.accion_estado_id);
//        select2.asignarValor('cboPeriodov', objetivo.periodo_id);
        $('#txtEstado').html(objetivo.estado);
        $('#txtPesov').html(objetivo.peso);
        $('#txtMetav').html(objetivo.meta);
        $('#txtLogrov').html(objetivo.logro);
        $('#txtObjetivov').html(objetivo.objetivo);
        $('#txtAccionv').html(objetivo.necesidad);
        $('#txtComentario').html(objetivo.comentario);
        $('#cboCumpliov').html(objetivo.exito);
        idObjetivo = objetivo.id;
    } else {
        idObjetivo = null;
    }

    $('#modalObjetivoIndividualVisualizar').modal('show');

}
function nuevoObjetivo(id) {
    loaderShow();
    ax.setAccion('obtenerConfiguracionesObjetivoIndividual');
    ax.addParamTmp('id', id);
    ax.consumir();
}
function onResponseObtenerConfiguracionesObjetivoIndividual(data) {
    select2.cargarSeleccione('cboPeriodos3', data.periodo, 'periodo_id', ['periodo'], 'Seleccione periodo');
    select2.asignarValor('cboPeriodos3', data.periodo[0].periodo_id);
    select2.cargarSeleccione('cboUsuarios3', data.colaboradores, 'id', ['cod_ad'], 'Seleccione colaborador');
    select2.asignarValor('cboUsuarios3', "");
    select2.cargarSeleccione('cboEstados3', data.estado, 'id', ['descripcion'], 'Seleccione estado');
    select2.asignarValor('cboEstados3', 3);
    
    $('#txtObjetivo').val('');
    $('#txtAccion').val('');
    $('#txtComentario').val('');
    $('#txtPeso3').val('');
    $('#txtMeta3').val('');
    $('#PesoAcumulado').html('%');

    var objetivo = data.objetivo;
    if (!isEmpty(objetivo)) {
//        select2.asignarValor('cboEmpresa', objetivo[0].empresa_id);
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
    $('#modal-title-objetivo-individual').html('Registro de objetivos individuales');


}
function agregarPesoAcumulado() {
    var colaboradorId = select2.obtenerValor('cboUsuarios3');
    var periodo = select2.obtenerValor('cboPeriodos3');
    var val = 1;
    if (isEmpty(colaboradorId)) {
        mostrarAdvertencia('Debe ingresar el colaborador');
        val = 0;
        return val;
    }
    ax.setAccion('agregarPesoAcumulado');
    ax.addParamTmp('colaboradorId', colaboradorId);
    ax.addParamTmp('periodo', periodo);
    ax.consumir();
}
function onResponseAgregarPesoAcumulado(data) {
    var acumulado = $('#txtPeso3').val();
    var val = 1;
    var colaboradorId = $('#cboUsuarios3').val();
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
function seguimientoObjetivoIndividual(id) {
    var colaborador = select2.obtenerValor('cboUsuarios2');
    loaderShow();
    ax.setAccion('seguimientoObjetivoIndividual');
    ax.addParamTmp('id', id);
    if (isEmpty(id)) {
        ax.addParamTmp('id', colaborador);
    }
    ax.consumir();
}
function onResponseSeguimientoObjetivoIndividual(data) {
    $('#modal-title-objetivos-individuales').html('Seguimiento de objetivos individuales');
    select2.cargarSeleccione('cboPeriodos2', data.periodo, 'periodo_id', ['periodo'], 'Seleccione periodo');
    select2.cargarSeleccione('cboUsuarios2', data.colaboradores, 'id', ['cod_ad'], 'Seleccione colaborador');
    select2.cargarSeleccione('cboEstados2', data.estado, 'id', ['descripcion'], 'Seleccione estado');

    if (!isEmpty(data.objetivo)) {
        var objetivo = data.objetivo[0];
//        select2.asignarValor('cboEmpresa', objetivo[0].empresa_id);
        select2.asignarValor('cboUsuarios2', objetivo.colaborador_id);
        select2.asignarValor('cboEstados2', objetivo.accion_estado_id);
        select2.asignarValor('cboPeriodos2', objetivo.periodo_id);
        $('#txtPeso').val(objetivo.peso);
        $('#txtMeta').val(objetivo.meta);
        $('#txtLogro').val(objetivo.logro);
        $('#txtObjetivo2').val(objetivo.objetivo);
        $('#txtAccion2').val(objetivo.necesidad);
        $('#txtComentario').val(objetivo.comentario);
        $('#cboCumplio').val(objetivo.exito);
        idObjetivo = objetivo.id;
    } else {
        idObjetivo = null;
    }
    if (isEmpty(data.objetivo)) {
        $('#modalObjetivoIndividualSeguimiento').modal('hide');
        mostrarAdvertencia('Ya finalizo el seguimiento de este colaborador');

    } else {
        $('#modalObjetivoIndividualSeguimiento').modal('show');
    }
}

function guardarObjetivoIndividual() {
    var colaborador = select2.obtenerValor('cboUsuarios3');
    var estado = select2.obtenerValor('cboEstados3');
    var objetivo = $('#txtObjetivo').val();
    var accion = $('#txtAccion').val();
    var comentario = $('#txtComentario').val();
    var periodo = select2.obtenerValor('cboPeriodos3');
    var peso = $('#txtPeso3').val();
    var meta = $('#txtMeta3').val();
    var validaDatos = validarDatos(periodo, colaborador, estado, meta, peso);
    var acumulado = $('#PesoAcumulado').html();
    if (validaDatos == 1 && !isEmpty(acumulado)) {
        loaderShow();
        ax.setAccion('guardarObjetivoIndividual');
        ax.addParamTmp('id', idObjetivo);
        ax.addParamTmp('colaboradorId', colaborador);
        ax.addParamTmp('estadoId', estado);
        ax.addParamTmp('objetivo', objetivo);
        ax.addParamTmp('accion', accion);
        ax.addParamTmp('comentario', comentario);
        ax.addParamTmp('periodoId', periodo);
        ax.addParamTmp('peso', peso);
        ax.addParamTmp('meta', meta);
        ax.consumir();
    } else {
        mostrarAdvertencia('Algunos datos no estan correctos');
    }
}
function onResponseGuardarObjetivoIndividual(data) {
    if (data[0]['vout_exito'] == 1) {
        var acum;
        mostrarOk('Se registró correctamente');
        $('#modalObjetivoXAnio').modal('hide');
        //obtenerObjetivosIndividuales();
        obtenerObjetivosXCriterios();
    } else {
        mostrarError('Ocurrió un error');
        //obtenerObjetivosIndividuales();
        obtenerObjetivosXCriterios();
    }
}
function guardarContinuarObjetivoIndividual() {
    var colaborador = select2.obtenerValor('cboUsuarios3');
    var estado = select2.obtenerValor('cboEstados3');
    var objetivo = $('#txtObjetivo').val();
    var accion = $('#txtAccion').val();
    var comentario = $('#txtComentario').val();
    var periodo = select2.obtenerValor('cboPeriodos3');
    var peso = $('#txtPeso3').val();
    var meta = $('#txtMeta3').val();
    var logro = $('#txtLogro').val();
    var exito = select2.obtenerValor('cboCumpliov');

    var validaDatos = validarDatos(periodo, colaborador, estado, meta, peso);
    var acumulado = $('#PesoAcumulado').html();
    if (validaDatos == 1 && !isEmpty(acumulado)) {
        loaderShow();
        ax.setAccion('guardarContinuarObjetivoIndividual');
        ax.addParamTmp('id', idObjetivo);
        ax.addParamTmp('colaboradorId', colaborador);
        ax.addParamTmp('estadoId', estado);
        ax.addParamTmp('objetivo', objetivo);
        ax.addParamTmp('accion', accion);
        ax.addParamTmp('comentario', comentario);
        ax.addParamTmp('periodoId', periodo);
        ax.addParamTmp('peso', peso);
        ax.addParamTmp('meta', meta);
        ax.addParamTmp('logro', logro);
        ax.addParamTmp('exito', exito);

        ax.consumir();
    } else {
        mostrarAdvertencia('Algunos datos no estan correctos');
    }
}

function onResponseGuardarContinuarObjetivoIndividual(data) {
    if (data[0]['vout_exito'] == 1) {
        loaderClose();
        document.getElementById("txtObjetivo").value = "";
        document.getElementById("txtAccion").value = "";
        document.getElementById("txtPeso3").value = "";
        document.getElementById("txtMeta3").value = "";
        var acum;
        mostrarOk('Se registró correctamente');
        $('#modalObjetivoXAnio').modal('show');
        acum = $('#PesoAcumulado').html();
        if (acum >= 100) {
            $('#PesoAcumulado').html("");
        }
        //obtenerObjetivosIndividuales();
        obtenerObjetivosXCriterios();
    } else {
        mostrarError('Ocurrió un error');
        //obtenerObjetivosIndividuales();
        obtenerObjetivosXCriterios();
    }
}
function guardarSeguimientoObjetivoIndividual() {
    var colaborador = select2.obtenerValor('cboUsuarios2');
    var estado = select2.obtenerValor('cboEstados2');
    var objetivo = $('#txtObjetivo2').val();
    var accion = $('#txtAccion2').val();
    var comentario = $('#txtComentario').val();
    var periodo = select2.obtenerValor('cboPeriodos2');
    var peso = $('#txtPeso').val();
    var meta = $('#txtMeta').val();
    var logro = $('#txtLogro').val();
    var exito = $('#cboCumplio').val();

    var validaDatos = validarDatos(colaborador, estado, meta, peso, logro);
//    var acumulado = $('#PesoAcumulado').html();
    if (validaDatos == 1) {
        loaderShow();
        ax.setAccion('guardarSeguimientoObjetivoIndividual');
        ax.addParamTmp('id', idObjetivo);
        ax.addParamTmp('colaboradorId', colaborador);
        ax.addParamTmp('estadoId', estado);
        ax.addParamTmp('objetivo', objetivo);
        ax.addParamTmp('accion', accion);
        ax.addParamTmp('comentario', comentario);
        ax.addParamTmp('periodoId', periodo);
        ax.addParamTmp('peso', peso);
        ax.addParamTmp('meta', meta);
        ax.addParamTmp('logro', logro);
        ax.addParamTmp('exito', exito);

        ax.consumir();
    } else {
        mostrarAdvertencia('Algunos datos no estan correctos');
    }

}
function onResponseGuardarSeguimientoObjetivoIndividual(data) {
    if (data[0]['vout_exito'] == 1) {
        mostrarOk('Se registró correctamente');
        seguimientoObjetivoIndividual();
        //obtenerObjetivosIndividuales();
        obtenerObjetivosXCriterios();
    } else {
        mostrarError('Ocurrió un error');
        //obtenerObjetivosIndividuales();
        obtenerObjetivosXCriterios();
    }
}
function validarDatos(colaborador, estado, meta, peso, logro) {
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
        mostrarAdvertencia('Debe ingresar  meta');
        val = 0;
        return false;
    }
    if (isEmpty(peso)) {
        mostrarAdvertencia('Debe ingresar el peso');
        val = 0;
        return false;
    }
    if (isEmpty(logro)) {
        mostrarAdvertencia('Debe ingresar el logro');
        val = 0;
        return false;
    }
    return val;
}

function eliminarObjetivoIndividual(id, colaborador) {
    swal({
        title: "¿Está seguro?",
        text: "Se eliminara el objetivo del colaborador: " + colaborador,
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#DD6B55",
        confirmButtonText: "Si, eliminar",
        cancelButtonText: "No, cancelar",
        closeOnConfirm: false,
        closeOnCancel: false
    }, function (isConfirm) {
        if (isConfirm) {
            loaderShow();
            ax.setAccion('eliminarObjetivoIndividual');
            ax.addParamTmp('id', id);
            ax.consumir();
            swal("Aceptado", "Objetivo Eliminado", "success");
        } else {
            swal("Cancelado", "La eliminación fue cancelada", "error");
        }
    });

}

function onResponseEliminarObjetivoIndividual(data) {
    if (data[0]['vout_exito']) {
        //obtenerObjetivosIndividuales();
        obtenerObjetivosXCriterios();
        mostrarAdvertencia('Se eliminó el objetivo');
    } else {
        mostrarError('Ocurrió un error');
    }
}


