/* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */

var _display = -1;
var dataTotal;
var combos;
var tablePotential = null;
var tableNomination = null;
var tableRisk = null;
var tableSuccessors = null;
var tableComments = null;
var visitados = {"potential": 0, "nomination": 0, "risk": 0, "successors": 0, "comments": 0};
var yesno = [{"id": 1, "descripcion": "Si"}, {"id": 0, "descripcion": "No"}];
$(document).ready(function () {
    select2.iniciar();
    ax.setSuccess("successTalent");
    obtenerConfiguracionesIniciales();
});
function successTalent(response) {
    if (response.status == 'ok') {
        switch (response[PARAM_ACCION_NAME]) {
            case 'obtenerConfiguracionesIniciales':
                onResponseObtenerConfiguracionesIniciales(response.data);
//                loaderClose();
                break;
            case 'obtenerParticipantesPlanSucesionXPeriodo':
                onResponseObtenerParticipantesPlanSucesionXPeriodo(response.data);
                loaderClose();
                break;
            case 'guardarParticipantes':
                onResponseGuardarParticipantes(response.data);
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
    combos = data;
    var periodoId;
    select2.cargarSeleccione('cboPeriodo', data.periodo, 'id', ['periodo'], 'Seleccione periodo');
    $.each(data.periodo, (i, item) => {
        if (item.estado == 1) {
            periodoId = item.id;
        }
    })
    select2.asignarValor('cboPeriodo', periodoId);
    obtenerParticipantesXPeriodo();
}

function obtenerParticipantesXPeriodo() {
    var periodo = select2.obtenerValor('cboPeriodo');
    if (!isEmpty(periodo) || periodo != -1) {
        loaderShow();
        ax.setAccion('obtenerParticipantesPlanSucesionXPeriodo');
        ax.addParamTmp('periodoId', periodo);
        ax.consumir();
    }
}
function getComboDataString(id, data, name, optionSelect) {
    var combo = "<select name='" + name + "[]' class='select2 cmb-" + name + "'>";
    if (optionSelect)
        combo += "<option value='-1'>Select</option>";
    if (!isEmpty(data)) {
        $.each(data, function (index, item) {
            var selected = item.id * 1 === id * 1 ? "selected" : "";
            combo += "<option value='" + item.id + "'" + selected + ">" + item.descripcion + "</option>";
        });
    }
    combo += "</select>";
    return combo;
}
function getComboData(id, data, name) {
    return getComboDataString(id, data, name, true);
}
function getComboDataYN(id, data, name) {
    return getComboDataString(id, data, name, false);
}

function onResponseObtenerParticipantesPlanSucesionXPeriodo(data) {
    if (!isEmpty(data)) {
        dataTotal = data;
        $('#PersonalTable').show();
        tablePersonal = $('#PersonalTable').dataTable({
            "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">',
            "iDisplayLength": _display,
            "scrollX": true,
            "sorting": false,
            "order": [[0, "desc"]],
            "bSort": false,
            "data": data,
            "columns": [
                {"data": "nombres", "width": "80px"},
                {"data": "cargo", "width": "120px"},
                {"data": "jefe", "width": "60px"},
                {"data": "gerente", "width": "60px"},
                {"data": "razon_social", "width": "90px"},
                {"data": "contrato", "width": "90px"},
//                {"data": "estado", "width": "10px"},
                {"data": "educacion_id", "width": "10px",
                    render: function (data, type, row) {
                        return getComboData(data, combos.combos.educaciones, "educacion");
                    }
                }
            ],
            "destroy": true
        });
        $(".cmb-educacion").select2({width: '100%'});

    } else {
        tablePotential = null;
        dataTotal = null;
        tableNomination = null;
        tableRisk = null;
        tableSuccessors = null;
        tableComments = null;
        var table = $('#PersonalTable').DataTable();
        table.clear().draw();
    }
    inicializarOtrasTablas();
}

$('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
    var target = $(e.target).attr("href");
    switch (target) {
        case "#potential":
            if (visitados.potential < 1) {
                cargarTablaPotencial(dataTotal);
                visitados.potential = 1;
            }
            break;
        case "#nominations":
            if (visitados.nomination < 1) {
                cargarTablaNominacion(dataTotal);
                visitados.nomination = 1;
            }
            break;
        case "#risk":
            if (visitados.risk < 1) {
                cargarTablaRiesgo(dataTotal);
                visitados.risk = 1;
            }
            break;
        case "#successors":
            if (visitados.successors < 1) {
                cargarTablaSucesores(dataTotal);
                visitados.successors = 1;
            }
            break;
        case "#comments":
            if (visitados.comments < 1) {
                cargarTablaComentarios(dataTotal);
                visitados.comments = 1;
            }
            break;
    }
});

function inicializarOtrasTablas() {
    if (tablePotential === null)
        cargarTablaPotencial(dataTotal);
    if (tableNomination === null)
        cargarTablaNominacion(dataTotal);
    if (tableRisk === null)
        cargarTablaRiesgo(dataTotal);
    if (tableSuccessors === null)
        cargarTablaSucesores(dataTotal);
    if (tableComments === null)
        cargarTablaComentarios(dataTotal);
}

function cargarTablaPotencial(data) {
    if (!isEmpty(data)) {
        tablePotential = $('#PotentialTable').dataTable({
            "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">',
            "iDisplayLength": _display,
            "scrollX": true,
            "sorting": false,
            "order": [[0, "desc"]],
            "bSort": false,
            "data": data,
            "columns": [
                {"data": "nombres", "width": "80px"},
                {"data": "potencial_anterior", "width": "120px",
                    render: function (data, type, row) {
                        if (!isEmpty(data)) {
                            return getComboData(data, combos.combos.performances, "prp");
                        } else {
                            return ' - '
                        }
                    }
                },
                {"data": "potencial", "width": "60px",
                    render: function (data, type, row) {
                        if (!isEmpty(data)) {
                            if (data * 1 < 50) {
                                return combos.combos.rendimientos[3]['descripcion'];
                            } else if (data * 1 > 50 && data * 1 < 80) {
                                return combos.combos.rendimientos[2]['descripcion'];
                            } else {
                                return combos.combos.rendimientos[1]['descripcion'];
                            }
                        } else {
                            return ' - ';
                        }
                    }
                },
                {"data": "rendimiento_final", "width": "60px",
                    render: function (data, type, row) {
                        return getComboData(data, combos.combos.rendimientos, "rendimiento");
                    }
                },
                {"data": "potencial_final", "width": "90px",
                    render: function (data, type, row) {
                        return getComboData(data, combos.combos.potenciales, "potencial");
                    }
                },
                {"data": "talento_clave", "width": "90px",
                    render: function (data, type, row) {
                        return getComboDataYN(data, yesno, "keytalent");
                    }
                },
//                {"data": "estado", "width": "10px"},
                {"data": "empleado_clave", "width": "10px",
                    render: function (data, type, row) {
                        return getComboDataYN(data, yesno, "keyemployee");
                    }
                }
            ],
            "destroy": true
        });
        $(".cmb-prp").select2({width: '100%'});
        $(".cmb-rendimiento").select2({width: '100%'});
        $(".cmb-potencial").select2({width: '100%'});
        $(".cmb-keytalent").select2({width: '100%'});
        $(".cmb-keyemployee").select2({width: '100%'});
        if (!isEmpty(data[0].periodo_anterior)) {
            $('#anio_anterior').html(data[0].periodo_anterior + ' Potencial');
        } else {
            $('#anio_anterior').html('No existe periodo anterior');
        }
    } else {        
        $('#anio_anterior').html('No existe periodo anterior');
        var table = $('#PotentialTable').DataTable();
        table.clear().draw();
    }
}
function cargarTablaNominacion(data) {
    if (!isEmpty(data)) {
        tableNomination = $('#NominationTable').dataTable({
            "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">',
            "iDisplayLength": _display,
            "scrollX": true,
            "sorting": false,
            "order": [[0, "desc"]],
            "bSort": false,
            "data": data,
            "columns": [
                {"data": "nombres", "width": "80px"},
                {"data": "nominacion_cargo1", "width": "120px",
                    render: function (data, type, row) {
                        return getComboData(data, combos.combos.cargos, "nomination1");
                    }},
                {"data": "nominacion_preparacion1", "width": "60px",
                    render: function (data, type, row) {
                        return getComboData(data, combos.combos.preparaciones, "preparacion1");
                    }},
                {"data": "nominacion_cargo2", "width": "60px",
                    render: function (data, type, row) {
                        return getComboData(data, combos.combos.cargos, "nomination2");
                    }},
                {"data": "nominacion_preparacion2", "width": "90px",
                    render: function (data, type, row) {
                        return getComboData(data, combos.combos.preparaciones, "preparacion2");
                    }}
            ],
            "destroy": true
        });
    } else {
        tableNomination = null;
        var table = $('#NominationTable').DataTable();
        table.clear().draw();
    }
    $(".cmb-nomination1").select2({width: '100%'});
    $(".cmb-preparacion1").select2({width: '100%'});
    $(".cmb-nomination2").select2({width: '100%'});
    $(".cmb-preparacion2").select2({width: '100%'});
}

function cargarTablaRiesgo(data) {
    if (!isEmpty(data)) {
        tableRisk = $('#RiskTable').dataTable({
            "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">',
            "iDisplayLength": _display,
            "scrollX": true,
            "sorting": false,
            "order": [[0, "desc"]],
            "bSort": false,
            "data": data,
            "columns": [
                {"data": "nombres", "width": "80px"},
                {"data": "riesgo_retiro_id", "width": "120px",
                    render: function (data, type, row) {
                        return getComboData(data, combos.combos.riesgos, "riesgo");
                    }
                },
                {"data": "razon_retiro_id", "width": "60px",
                    render: function (data, type, row) {
                        return getComboData(data, combos.combos.razones, "razon");
                    }
                },
                {"data": "posicion_critica_id", "width": "60px",
                    render: function (data, type, row) {
                        return getComboData(data, combos.combos.pcriticas, "critica");
                    }
                }
            ],
            "destroy": true
        });
    } else {
        tableRisk=null;
        var table = $('#RiskTable').DataTable();
        table.clear().draw();
    }
    $(".cmb-riesgo").select2({width: '100%'});
    $(".cmb-razon").select2({width: '100%'});
    $(".cmb-critica").select2({width: '100%'});
}

function cargarTablaSucesores(data) {
    if (!isEmpty(data)) {
        tableSuccessors = $('#SuccessorsTable').dataTable({
            "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">',
            "iDisplayLength": _display,
            "scrollX": true,
            "sorting": false,
            "order": [[0, "desc"]],
            "bSort": false,
            "data": data,
            "columns": [
                {"data": "nombres", "width": "80px"},
                {"data": "sucesor_usuario1", "width": "120px",
                    render: function (data, type, row) {
                        return getComboData(data, combos.combos.sucesores, "successor1");
                    }
                },
                {"data": "sucesor_preparacion1", "width": "60px",
                    render: function (data, type, row) {
                        return getComboData(data, combos.combos.preparaciones, "spreparacion1");
                    }
                },
                {"data": "sucesor_usuario2", "width": "60px",
                    render: function (data, type, row) {
                        return getComboData(data, combos.combos.sucesores, "successor2");
                    }
                },
                {"data": "sucesor_preparacion2", "width": "60px",
                    render: function (data, type, row) {
                        return getComboData(data, combos.combos.preparaciones, "spreparacion2");
                    }
                }
            ],
            "destroy": true
        });
    } else {
        tableSuccessors = null;
        var table = $('#SuccessorsTable').DataTable();
        table.clear().draw();
    }
    $(".cmb-successor1").select2({width: '100%'});
    $(".cmb-spreparacion1").select2({width: '100%'});
    $(".cmb-successor2").select2({width: '100%'});
    $(".cmb-spreparacion2").select2({width: '100%'});
}
function cargarTablaComentarios(data) {
    if (!isEmpty(data)) {
        tableComments = $('#CommentsTable').dataTable({
            "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">',
            "iDisplayLength": _display,
            "scrollX": true,
            "sorting": false,
            "order": [[0, "desc"]],
            "bSort": false,
            "data": data,
            "columns": [
                {"data": "nombres", "width": "80px"},
                {"data": "comentario", "width": "120px"
                    ,
                    render: function (data, type, row) {
                        var data = data == null ? "" : data;
                        return "<textarea rowspan='3' name='comments[]' style='width: 100%; resize: none;'>" + data + "</textarea>";
                    }
                }
            ],
            "destroy": true
        });
    } else {
        tableComments = null;
        var table = $('#CommentsTable').DataTable();
        table.clear().draw();
    }
}

function guardar() {
    loaderShow();
    inicializarOtrasTablas();

//    var tenencias = tablePersonal.$('input, text').serialize();   

    var personal = tablePersonal.$('input, select').serialize();
//    console.log(personal);
//    return;
    var potencial = tablePotential.$('select').serialize();
    var nomination = tableNomination.$('input, select').serialize();
    var risk = tableRisk.$('input, select').serialize();
    var successors = tableSuccessors.$('input, select').serialize();
    var comments = tableComments.$('textarea').serialize();
    var periodoId = $('#cboPeriodo').val();

    if (periodoId == "") {
        loaderClose();
        mostrarAdvertencia("Debe seleccionar un periodo para modificar");
        return false;
    }
    loaderShow();
    ax.setAccion("guardarParticipantes");
    ax.addParamTmp("main", getCampoData(dataTotal, "usuario_id"));
    ax.addParamTmp("cargos", getCampoData(dataTotal, "cargo_id"));
    ax.addParamTmp("personal", personal);
    ax.addParamTmp("potencial", potencial);
    ax.addParamTmp("nomination", nomination);
    ax.addParamTmp("risk", risk);
    ax.addParamTmp("successors", successors);
    ax.addParamTmp("comments", comments);
    ax.addParamTmp("periodoId", periodoId);
    ax.consumir();
}

function getCampoData(data, campo) {
    var a = [];
    $.each(data, function (index, item) {
        a.push(data[index][campo]);
    });
    return a;
}

function onResponseGuardarParticipantes(data) {
    obtenerParticipantesXPeriodo();
}