

$(document).ready(function () {
    select2.iniciar();
    //loaderShow();
    ax.setSuccess("successCapacitaciones");
    obtenerConfiguracionesInicialesCapacitaciones();

});

function successCapacitaciones(response) {
    if (response.status == 'ok') {
        if (response.data == null)
            response.data = [];
        switch (response[PARAM_ACCION_NAME]) {
            case 'obtenerConfiguracionesInicialesCapacitacion':
                onResponseObtenerConfiguracionesInicialesCapacitaciones(response.data);
                loaderClose();
                break;
            case 'obtenerCapacitacionesXFiltros':
                onResponseobtenerCapacitacionesXFiltros(response.data);
                loaderClose();
                break;
            case 'obtenerCapacitacionesXId':
                onResponseobtenerCapacitacionesXId(response.data);
                loaderClose();
                break;
            case 'exportarExcelCapacitaciones':
                loaderClose();
                archivo = response.data;
                location.href = URL_BASE + "util/formatos/" + archivo;
                break;

        }
    }
}


function obtenerConfiguracionesInicialesCapacitaciones() {
    loaderShow();
    ax.setAccion('obtenerConfiguracionesInicialesCapacitacion');
    ax.consumir();
}

function onResponseObtenerConfiguracionesInicialesCapacitaciones(data) {
    var periodoActivo;
    $.each(data.periodo, (i, item) => {
        if (item.estado * 1 == 1) {
            periodoActivo = item.periodo_id;
        }
    })
    select2.cargarSeleccione('cboPeriodo', data.periodo, 'periodo_id', ['periodo'], 'Seleccione periodo');
    select2.asignarValor('cboPeriodo', periodoActivo);

    if (!isEmpty(data.colaboradores)) {
        select2.cargarSeleccione('cboColaborador', data.colaboradores, 'usuario_id', ['nombres'], 'Seleccione colaborador');
        select2.asignarValor('cboColaborador', -1);
    }

    obtenerCapacitacionesXFiltros();

}

function obtenerCapacitacionesXFiltros() {
    loaderShow();
    colaboradorId = $("#cboColaborador").val();
    periodoId = $("#cboPeriodo").val();

    ax.setAccion('obtenerCapacitacionesXFiltros');
    ax.addParamTmp('colaboradorId', colaboradorId);
    ax.addParamTmp('periodoId', periodoId);
    ax.consumir();
}

function onResponseobtenerCapacitacionesXFiltros(data) {
    var visualizar = '';
    var excel = '';
    if (!isEmpty(data)) {
        $('#tablaCapacitaciones').dataTable({
            //        "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">',
            "data": data,
            "order": [0, "asc"],
            "columns": [
                { "data": "evaluacion_periodo", "width": "70px", "sClass": "text-center" },
                { "data": "nombres", "width": "120px", "sClass": "text-center" },
                { "data": "evaluador_descripcion", "width": "70px", "sClass": "text-center" },
                { "data": "evaluador_nombre", "width": "120px", "sClass": "text-center" },
                { "data": "nombre", "width": "120px", "sClass": "text-center" },
                { "data": "descripcion", "width": "120px", "sClass": "text-center" },
                { "data": "justificacion", "width": "120px", "sClass": "text-center" },
                { "data": "fecha_creacion", "width": "120px", "sClass": "text-center" },
            ],
            "columnDefs": [
                {
                    "render": (data, type, row) => {

                        return data;
                    },
                    "targets": 0
                },
                {
                    "render": (data, type, row) => {
                        return data;

                    },
                    "targets": 1
                },
                {
                    "render": (data, type, row) => {
                        return data;

                    },
                    "targets": 2
                },

                {
                    "render": (data, type, row) => {
                        return moment(data).format('DD-MM-YYYY'); // Formato de fecha
                    },
                    "targets": 7
                }
            ],
            "destroy": true
        });
    } else {
        var table = $('#tablaCapacitaciones').DataTable();
        table.clear().draw();
    }
}

function limpiarFiltros() {

    select2.asignarValor('cboColaborador', -1);
    select2.asignarValor('cboPeriodo', -1);

    obtenerCapacitacionesXFiltros();
}

function visualizarCapacitaciones(id) {
    loaderShow();
    ax.setAccion('obtenerCapacitacionesXId');
    ax.addParamTmp('id', id);
    ax.consumir();

}

function onResponseobtenerCapacitacionesXId(data) {



    if (!isEmpty(data)) {
        $('#tablaCapacitacionesXUsuario').dataTable({
            //        "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">',
            "data": data,
            "order": [0, "asc"],
            "columns": [
                { "data": "evaluador_descripcion", "width": "70px", "sClass": "text-center" },
                { "data": "nombre", "width": "120px", "sClass": "text-center" },
                { "data": "descripcion", "width": "120px", "sClass": "text-center" },
                { "data": "justificacion", "width": "120px", "sClass": "text-center" }
            ],
            "columnDefs": [
                {
                    "render": (data, type, row) => {

                        return data;
                    },
                    "targets": 0
                },
                {
                    "render": (data, type, row) => {
                        return data;

                    },
                    "targets": 1
                },
                {
                    "render": (data, type, row) => {
                        return data;

                    },
                    "targets": 2
                },

                {
                    "render": (data, type, row) => {
                        return data;
                    },
                    "targets": 3
                }
            ],
            "destroy": true
        });
    } else {
        var table = $('#tablaCapacitacionesXUsuario').DataTable();
        table.clear().draw();
    }

    $('#modalCapacitaciones').modal('show');
}

function descargarExcelCapacitaciones(id) {
    loaderShow();
    colaboradorId = $("#cboColaborador").val();
    periodoId = $("#cboPeriodo").val();

    ax.setAccion('exportarExcelCapacitaciones');
    ax.addParamTmp('colaboradorId', colaboradorId);
    ax.addParamTmp('periodoId', periodoId);
    ax.consumir();

}
