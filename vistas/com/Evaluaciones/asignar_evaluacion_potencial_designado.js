/* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
var main = null;
var combos;
var listaPreguntaEliminada = [];
var listaPeriodoEliminado = [];
var tipoEvaluacion = 2;
var evaluacionAsignada;
var estadoEvaluacion;
var estadoEditar;
$(document).ready(function () {
    select2.iniciar();
    loaderShow("#EvaluacionesContenedor");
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
          
        }
    }
}
function obtenerConfiguracionesIniciales() {
    loaderShow();
    ax.setAccion('obtenerConfiguracionesIniciales');
    ax.addParamTmp('tipoEvaluacion', tipoEvaluacion);
    ax.consumir();
}

var dataConfiguracionInicial;
function onResponseObtenerConfiguracionesIniciales(data) {
    dataConfiguracionInicial = data;

    var revision = '';
    var autoEvaluacion = '';
    var visualizar = '';
    var periodo;
    $.each(data.periodo, (i, item) => {
        if (item.estado == 1) {
            periodo = item.periodo_id;
        }
    });
    select2.cargarSeleccione('cboCategoria', data.categoria, 'id', ['descripcion'], 'Seleccione categoría');
    select2.asignarValor('cboCategoria', -1);
    select2.cargarSeleccione('cboPeriodo', data.periodo, 'periodo_id', ['periodo'], 'Seleccione periodo');
    select2.asignarValor('cboPeriodo', -1);
    select2.cargarSeleccione('cboCategoriaInsertar', data.categoria, 'id', ['descripcion'], 'Seleccione categoria');

    select2.asignarValor('cboPeriodo', periodo);
    obtenerEvaluacionesXPeriodo();
}
