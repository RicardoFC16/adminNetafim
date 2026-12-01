var idEditar;
$(document).ready(function () {
    select2.iniciar();
    ax.setSuccess("asignarRevisor");
    obtenerConfiguracionesIniciales();
});

function asignarRevisor(response) {
    if (response.status == 'ok') {
        if (response.data == null)
            response.data = [];
        switch (response[PARAM_ACCION_NAME]) {
            case 'obtenerConfiguracionesIniciales':
                onResponseObtenerConfiguracionesIniciales(response.data);
                loaderClose();
                break;
            case 'obtenerUsuarios':
                onResponseObtenerUsuarios(response.data);
                loaderClose();
                break;
            case 'guardarUsuario':
                onResponseGuardarUsuario(response.data);
                loaderClose();
                break;
            case 'obtenerConfiguracionXUsuario':
                onResponseObtenerConfiguracionXUsuario(response.data);
                loaderClose();
                break;
            case 'eliminarUsuario':
                onResponseEliminarUsuario(response.data);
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
    var eliminar = '';
    var editar = '';
    if (!isEmpty(data)) {
        $('#tablaAsignados').dataTable({
            "data": data,
            "order": [0, "asc"],
            "columns": [
                {"data": "usuario", "width": "80px", "sClass": "text-center"},
                {"data": "jefe", "width": "80px", "sClass": "text-center"},
                //{"data": "gerente", "width": "80px", "sClass": "text-center"},
                {"data": "id", "width": "80px", "sClass": "text-center"}
            ],
            "columnDefs": [
                {
                    "render": (data, type, row) => {
                        eliminar = '<a onclick="eliminarUsuario(' + data + ')" class="accionEliminar" title="Eliminar"><i class="fa  fa-trash"></i></a>';
                        editar = '<a onclick="nuevoUsuario(' + row.usuario_id + ','+ data +')" class="accionEditar" title="Editar"><i class="fa fa-pencil-square-o"></i></a>';
                        return editar + ' ' + eliminar;
                    },
                    "targets": 2
                }],
            "destroy": true
        });
    } else {
        var table = $('#tablaAsignados').DataTable();
        table.clear().draw();
    }
}

function nuevoUsuario(idUsuario, id) {
    if (isEmpty(id)) {
        idEditar = null;
        loaderShow();
        ax.setAccion('obtenerUsuarios');
        ax.consumir();
    } else {
        loaderShow();
        idEditar = id;
        ax.setAccion('obtenerConfiguracionXUsuario');
        ax.addParamTmp('usuarioId', idUsuario);
        ax.consumir();
    }
}

function onResponseObtenerConfiguracionXUsuario(data) {
    select2.cargarSeleccione('cboUsuario', data.usuarios, 'usuario_id', ['nombres'], 'Seleccione Usuario');
    select2.cargarSeleccione('cboJefe', data.usuarios, 'persona_id', ['nombres'], 'Seleccione Revisor');
    //select2.cargarSeleccione('cboGerente', data.usuarios, 'persona_id', ['nombres'], 'Seleccione Gerente');
    select2.asignarValor('cboUsuario', data.asignado[0]['usuario_id']);
    select2.asignarValor('cboJefe', data.asignado[0]['jefe_id']);
    //select2.asignarValor('cboGerente', data.asignado[0]['gerente_id']);
    $('#modalUsuarioTitulo').html('Editar usuario');
    $('#modalNuevoUsuario').modal('show');
}

function onResponseObtenerUsuarios(data) {
    select2.cargarSeleccione('cboUsuario', data, 'usuario_id', ['nombres'], 'Seleccione Usuario');
    select2.cargarSeleccione('cboJefe', data, 'persona_id', ['nombres'], 'Seleccione Revisor');
    //select2.cargarSeleccione('cboGerente', data, 'persona_id', ['nombres'], 'Seleccione Gerente');
    select2.asignarValor('cboUsuario',-1);
    select2.asignarValor('cboJefe',-1);
    //select2.asignarValor('cboGerente',-1);
    $('#modalUsuarioTitulo').html('Nuevo usuario');
    $('#modalNuevoUsuario').modal('show');
}

function guardarUsuario() {
    var usuarioId = select2.obtenerValor('cboUsuario');
    var jefeId = select2.obtenerValor('cboJefe');
    var gerenteId = select2.obtenerValor('cboJefe');//select2.obtenerValor('cboGerente');
    var validar = validarCampos(usuarioId, jefeId, gerenteId);

    if (validar == true) {
        loaderShow();
        ax.setAccion('guardarUsuario');
        ax.addParamTmp('usuarioId', usuarioId);
        ax.addParamTmp('jefeId', jefeId);
        ax.addParamTmp('gerenteId', gerenteId);
        ax.addParamTmp('id',idEditar);
        ax.consumir();
    }
}

function validarCampos(usuarioId, jefeId, gerenteId) {
    var bandera = true;
    if (isEmpty(usuarioId) || usuarioId == -1) {
        bandera = false;
        mostrarAdvertencia('Seleccione Usuario');
    }
    if (isEmpty(jefeId) || jefeId == -1) {
        bandera = false;
        mostrarAdvertencia('Seleccione Revisor');
    }
//    if (isEmpty(gerenteId) || gerenteId == -1) {
//        bandera = false;
//        mostrarAdvertencia('Seleccione Gerente');
//    }
    return bandera;
}

function onResponseGuardarUsuario(data) {
    if (data[0]['vout_exito'] == 1) {
        mostrarOk('Registrado correctamente');
        obtenerConfiguracionesIniciales();
        $('#modalNuevoUsuario').modal('hide');
    } else {
        mostrarError('Ocurrió un error');
    }

}

function eliminarUsuario(data){
    loaderShow();
    ax.setAccion('eliminarUsuario');
    ax.addParamTmp('asignadoId',data);
    ax.consumir();
}

function onResponseEliminarUsuario(data){
    mostrarOk('Usuario eliminado');
    obtenerConfiguracionesIniciales();
}