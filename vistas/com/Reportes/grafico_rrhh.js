$(document).ready(function () {
    select2.iniciar();
    loaderShow();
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
            case 'obtenerGraficoRRHH':
                loaderClose();
                onResponseGraficoGetInmediato(response.data);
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
    // Filtro de posiciones estratégicas: solo Talento Humano
    $('#filtroEstrategica').toggleClass('mx-oculto', !data.posicionesEstrategicas);
    var periodoActivo;
    if(data.periodo){
        $.each(data.periodo, (i, item) => {
            if (item.estado * 1 == 1) {
                periodoActivo = item.periodo_id;
            }
        })
        select2.cargarSeleccione('cboPeriodo', data.periodo, 'periodo_id', ['periodo'], 'Seleccione categoría');
        select2.asignarValor('cboPeriodo', periodoActivo);
        getGrafico();
    }
   
}

function getGrafico(id) {
    var periodo = select2.obtenerValor('cboPeriodo');
    $('#periodo2').val(periodo);
    loaderShow("#window");
    ax.setAccion("obtenerGraficoRRHH");
    ax.addParamTmp("periodoId", periodo);
//    ax.addParamTmp("usuarioId", usuarioId);
    // Solo quienes ocupan un puesto estratégico (el servidor valida el perfil)
    ax.addParamTmp("estrategica", $('#chkEstrategica').is(':checked') ? 1 : 0);
    // El "Ver PDF" imprime lo mismo que la pantalla
    $('#txtEstrategicaPDF').val($('#chkEstrategica').is(':checked') ? 1 : 0);
    ax.consumir();
    // Matriz con la orientacion y los cuadrantes del periodo (vistas/com/util/nine_box.js)
    nbAplicarMatriz('cuadrante', periodo);
}
/** Deja la matriz y el resumen vacíos antes de dibujar (al cambiar de período o de filtro no se acumulan). */
function limpiarGrafico() {
    $("#contenedorResumen").html('');
    for (var i = 1; i < 10; i++) {
        $("#cuadranteB" + i).removeClass("cuadrante-seleccionado");
        $("#cuadranteB" + i).addClass("btn-cuadrante disabled");
        $("#porcentajeB" + i).html('');
    }
}

function onResponseGraficoGetInmediato(data) {
    limpiarGrafico();
    if (isEmpty(data)) {
        mostrarAdvertencia($('#chkEstrategica').is(':checked') ? 'No hay colaboradores en posiciones estratégicas en este período' : 'No se encontraron valores');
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
                '<h4>Usuarios pendientes de evaluacion de objetivos y/o competencias (' + porcentaje + '%):</h4>' +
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