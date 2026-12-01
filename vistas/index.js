var ax = new Ajaxp(URL_EXECUTECONTROLLER, 'POST', 'JSON');

// $(div).load() descarga sin caché cada <script src> de la vista en cada clic del menú. Las librerías comunes ya se
// cargan una vez en el layout; las de terceros que solo usa alguna vista (vistas/libs/) se piden con la caché del
// navegador. El código propio (vistas/com/) se sigue pidiendo sin caché para que siempre llegue la última versión.
$.ajaxPrefilter('script', function (opciones) {
    if (/(^|\/)vistas\/libs\//.test(opciones.url)) {
        opciones.cache = true;
    }
});
var varCommons = {
    evaluacionId: 0,
    accion: 'editar',
    paginaReferencia: ''
};

function altura() {
    
    $("#espacio").height("0px");
    var h2 = 0;
    var h4 = 0;
    h2 = $(window).height();

    h4 = $("#cuerpo").outerHeight();

    var es = "<div id='espacio'></div>";
    $("#window").after(es);
    //h+h1+h3   
    var vacio = h2 - (h4);
    $("#espacio").height(vacio);
}

function cargarDiv(div, url)
{
    $('div').remove('.sweet-overlay');
    $('div').remove('.sweet-alert');
    $("#window").html("");
    $(div).load(url);
}
function active(j) {
    $("ul li ul li").removeClass("active");
    $("ul li ul #m" + j).addClass("active");
}
function cargarContenido(id, url)
{
    cargarDiv("#window", URL_BASE+"vistas/com/"+url);
    active(id);
    // Seteamos la opción que me va a determinar el controlador
    ax.setOpcion(id);
}

function cargarDivGetPerfil(id) {
    $("#window").empty();
    cargarDiv("#window", "vistas/com/perfil/perfil_form.php?id=" + id + "&" + "tipo=" + 1);
}
function obtenerPantallaPrincipal(id)
{
    acciones.iniciaAjaxTest(COMPONENTES.PERFIL, "successPerfil");
    ax.setAccion("obtenerPantallaPrincipal");
    ax.addParamTmp("id_per", id);
    ax.consumir();
}
function successPerfil(response) {
    if (response['status'] === 'ok') {
        switch (response[PARAM_ACCION_NAME]) {
            case 'obtenerPantallaPrincipal':
                cargarDiv("#window", response.data[0].url);
                break;
        }
    }
}

function recuperarContrasena()
{
    var usu_email = document.getElementById('txt_recuperar').value;
    acciones.iniciaAjaxTest(COMPONENTES.USUARIO, "successUsuario");
    ax.setAccion("recuperarContrasena");
    ax.addParamTmp("id_per", usu_email);
    ax.consumir();
}