$(document).ready(function () {
    select2.iniciar();
    //loaderShow();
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
                //loaderClose();
                break;
            case 'obtenerGraficoTotal':
                onResponseGraficoGetInmediato(response.data);
                loaderClose();
                break;
            case 'obtenerGraficoRRHH':
                onResponseGraficoGetInmediato(response.data);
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
    var periodoActivo;
    $.each(data.periodo, (i, item) => {
        if (item.estado * 1 == 1) {
            periodoActivo = item.periodo_id;
        }
    })
    select2.cargarSeleccione('cboPeriodo', data.periodo, 'periodo_id', ['periodo'], 'Seleccione categoría');
    select2.asignarValor('cboPeriodo', periodoActivo);
    getGrafico(data.validacion[0].es_gerente_general);
//    obtenerReporteXPeriodoRRHH();
}

function getGrafico(esGerenteGeneral) {
    var periodo = select2.obtenerValor('cboPeriodo');
    loaderShow();
    /* if (esGerenteGeneral == "1") {
        ax.setAccion("obtenerGraficoRRHH");
    } else {
        ax.setAccion("obtenerGraficoTotal");
    } */
    ax.setAccion("obtenerGraficoTotal");
    ax.addParamTmp("periodoId", periodo);
//    ax.addParamTmp("usuarioId", usuarioId);
    ax.consumir();
    // Matriz con la orientacion y los cuadrantes del periodo (vistas/com/util/nine_box.js)
    nbAplicarMatriz('cuadrante', periodo);
}
function onResponseGraficoGetInmediato(data) {

    if (isEmpty(data)) {
        $("#contenedorResumen").html('');
        for (i = 1; i < 10; i++) {
            $("#cuadranteB" + i).removeClass("cuadrante-seleccionado");
            $("#cuadranteB" + i).addClass("btn-cuadrante disabled");
            $("#porcentajeB" + i).html('');
        }
        mostrarAdvertencia('No se encontraron valores');
        return;
    }
    var usuariosTotal = data.usuariosTotal;
    var usuariosFaltantes = data.usuariosFaltantes;
    var nineBox = data.nineBox;

//    $("#tituloNineBox").html(data.titulo);
//    $("#descNineBox").html(data.descripcion);
    var html = "";
    var porcentaje = 0;
    $.each(nineBox, function (indexNB, itemNB) {
        // calculamos y escribimos el porcentaje en el cuadrante
        porcentaje = Math.round((itemNB.cantidad * 100 / usuariosTotal) * 100) / 100;
        $("#cuadrante" + itemNB.valor).removeClass("disabled");
        $("#cuadrante" + itemNB.valor).removeClass("btn-cuadrante");
        $("#cuadrante" + itemNB.valor).addClass("cuadrante-seleccionado");
        $("#porcentaje" + itemNB.valor).html(porcentaje + '%');

        // escribimos el resumen
        html = '<a name="a' + itemNB.valor + '"></a>' +
                '<div class="info" id="info' + itemNB.valor + '">' +
                '<h4>Usuarios en ' + itemNB.valor + ' (' + porcentaje + '%):</h4>' +
                '<p class="text-muted"><ul>' + '</ul></p>';
        $.each(itemNB.usuarios, function (indexUsuario, itemUsuario) {
            html += '<li>' + itemUsuario.cod_ad + '</li>';
        });
        html += '</div><br>';
        $("#contenedorResumen").append(html);
    });
    if (!isEmpty(usuariosFaltantes)) {
        porcentaje = Math.round((usuariosFaltantes.length * 100 / usuariosTotal) * 100) / 100;
        html = '<div class="info">' +
                '<h4>Usuarios pendientes de evaluacion de desempeño y/o potencial (' + porcentaje + '%):</h4>' +
                '<p class="text-muted"><ul>' + '</ul></p>';
        $.each(usuariosFaltantes, function (indexUsuario, itemUsuario) {
            html += '<li>' + itemUsuario + '</li>';
        });
        html += '</div>';
        $("#contenedorResumen").append(html);
    }
    // Operarios sin evaluacion de competencias en el periodo: resultado solo de desempeño
    $("#contenedorResumen").append(nbResumenSinMatriz(data.usuariosSinMatriz, usuariosTotal));
}

function infoSeleccionado(nB) {
    $(".info").removeClass("info-seleccionado");
    $("#info" + nB).addClass("info-seleccionado");
    location.href = "#a" + nB;
}