

$(document).ready(function () {
    select2.iniciar();
    //loaderShow();
    ax.setSuccess("successGrafico");
    obtenerConfiguracionesInicialesGrafico();
    // getGrafico();

});

function successGrafico(response) {
    if (response.status == 'ok') {
        if (response.data == null)
            response.data = [];
        switch (response[PARAM_ACCION_NAME]) {
            case 'obtenerConfiguracionesInicialesGrafico':
                onResponseObtenerConfiguracionesInicialesGrafico(response.data);
                loaderClose();
                break;
            case 'obtenerGraficoPorColaborador':
                onResponseGraficoPorColaborador(response.data);
                break;
        }
    }
}

function obtenerConfiguracionesInicialesGrafico() {
    loaderShow();
    ax.setAccion('obtenerConfiguracionesInicialesGrafico');
    ax.consumir();
}

function onResponseObtenerConfiguracionesInicialesGrafico(data) {
    if (!isEmpty(data.colaboradores)) {
        select2.cargarSeleccione('cboColaborador', data.colaboradores, 'usuario_id', ['nombres'], 'Seleccione colaborador');
        select2.asignarValor('cboColaborador', 1);
    }

    obtenerGraficoPorColaborador();
}


function obtenerGraficoPorColaborador() {
    loaderShow();
    colaboradorId = $("#cboColaborador").val();

    ax.setAccion('obtenerGraficoPorColaborador');
    ax.addParamTmp('colaboradorId', colaboradorId);
    ax.consumir();

}
function onResponseGraficoPorColaborador(data) {
    loaderClose();
    // Inicializar arrays para "Desempeño" y "Potencial"
    var desempenoArray = ['Desempeño'];
    var desempenoArrayLine = ['DesempeñoLine'];
    var potencialArray = ['Potencial'];
    var potencialArrayLine = ['PotencialLine'];
    var periodosArray = [];

    listaGraficoUsuario = data.map((item) => {
        // Ejes calculados en el servidor segun la composicion configurada de cada periodo
        var potencial = rrValor(item.valor_potencial);
        potencialArray.push(potencial); // Agregar potencial al array
        potencialArrayLine.push(potencial); // Agregar potencial al array

        var valorDesempenio = rrValor(item.valor_desempenio);
        desempenoArray.push(valorDesempenio); // Agregar desempeño al array
        desempenoArrayLine.push(valorDesempenio); // Agregar desempeño al array

        periodosArray.push(item.periodo);
    });
    console.log(desempenoArray); // Ejemplo: ['Desempeño', 20, 30, 80]
    console.log(potencialArray); // Ejemplo: ['Potencial', 60, 20, 15]

    getGrafico(desempenoArray,potencialArray,periodosArray,desempenoArrayLine,potencialArrayLine);
}
function getGrafico(desempenoArray,potencialArray,periodosArray,desempenoArrayLine,potencialArrayLine) {

    

    !function ($) {
        "use strict";

        var ChartC3 = function () { };

        ChartC3.prototype.init = function () {
            //combined chart
            c3.generate({
                bindto: '#combine-chart',
                data: {
                    columns: [
                        desempenoArray,
                        potencialArray,
                        desempenoArrayLine,
                        potencialArrayLine,
                    ],
                    types: {
                        Desempeño: 'bar',
                        Potencial: 'bar',
                        DesempeñoLine: 'spline',
                        PotencialLine: 'spline',
                    },
                    colors: {
                        Desempeño: '#dcdcdc',
                        Potencial: '#1ca8dd',
                        DesempeñoLine: '#FFFFF',
                        PotencialLine: '#010040',
                    },
                    groups: [
                        // ['Desempeño', 'Potencial']
                    ]
                },
                axis: {
                    x: {
                        type: 'categorized',
                        categories: periodosArray,
                    }
                }
            });

        }, $.ChartC3 = new ChartC3, $.ChartC3.Constructor = ChartC3

    }(window.jQuery),
        //initializing 
        function ($) {
            "use strict";
            $.ChartC3.init()
        }(window.jQuery);

}
function limpiarFiltros() {
    select2.asignarValor('cboColaborador', -1);
}

