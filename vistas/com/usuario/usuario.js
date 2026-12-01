/*
 * Usuarios y roles (Configuración > Usuarios).
 * Mantiene las acciones de la pantalla anterior: getAll, getAllPerfil, getAllUsuarios, save (roles),
 * delete (desactivar) y activar.
 *
 * Secciones:
 *   1. Estado y arranque
 *   2. Respuestas del servidor
 *   3. Indicadores y filtros
 *   4. Tabla de usuarios
 *   5. Roles del usuario (modal)
 *   6. Activar / desactivar
 */

/* 1. Estado y arranque ------------------------------------------------------------------------------ */
var usuarios = [];
var perfiles = [];
var tablaUsuarios = null;
var usuarioEditar = null;

$(document).ready(function () {
    ax.setSuccess("successUsuario");
    mxTooltips('.mx-page');
    mxSelect('#cboFiltroRol');
    mxSelect('#cboUsuario', {placeholder: 'Busque el usuario...'});
    mxSelect('#cboPerfil', {placeholder: 'Seleccione uno o más roles'});

    $('#txtBuscar').on('input', mxRetrasar(aplicarFiltros, 200));
    $('#cboFiltroRol, #cboFiltroEstado').on('change', aplicarFiltros);
    $('#cboUsuario').on('change', function () {
        var usuario = usuarioPorId($(this).val());
        mxSelectValor('#cboPerfil', usuario ? idsPerfiles(usuario) : []);
    });

    ax.setAccion("getAllPerfil");
    ax.consumir();
    ax.setAccion("getAllUsuarios");
    ax.consumir();
    getAll();
});

function getAll() {
    loaderShow();
    ax.setAccion("getAll");
    ax.consumir();
}

/* 2. Respuestas del servidor ------------------------------------------------------------------------- */
function successUsuario(response) {
    if (response.status !== 'ok') {
        loaderClose();
        mxBotonCargando('#btnGuardarUsuario', false);
        return;
    }
    var data = response.data || [];
    switch (response[PARAM_ACCION_NAME]) {
        case 'getAll':
            cargarUsuarios(data);
            loaderClose();
            break;
        case 'getAllPerfil':
            cargarPerfiles(data);
            break;
        case 'getAllUsuarios':
            mxSelectOpciones('#cboUsuario', $.map(data, function (u) {
                return {value: String(u.id), text: u.usuario};
            }), '');
            break;
        case 'save':
            mxBotonCargando('#btnGuardarUsuario', false);
            if (resultadoCorrecto(data, 'No se guardaron correctamente los roles.')) {
                $('#modalUsuario').modal('hide');
            }
            getAll();
            break;
        case 'delete':
            resultadoCorrecto(data, 'No se desactivó correctamente el usuario.');
            getAll();
            break;
        case 'activar':
            resultadoCorrecto(data, 'No se activó correctamente el usuario.');
            getAll();
            break;
    }
}

/** Respuesta estándar de los procedimientos de usuario: vout_estado / vout_mensaje. */
function resultadoCorrecto(data, mensajeError) {
    var fila = data[0] || {};
    if (fila.vout_estado == 1) {
        mxToast(fila.vout_mensaje || 'Operación realizada.');
        return true;
    }
    mostrarAdvertencia(fila.vout_mensaje || mensajeError);
    return false;
}

/* 3. Indicadores y filtros ----------------------------------------------------------------------------- */
function cargarPerfiles(data) {
    perfiles = data;
    var opciones = $.map(perfiles, function (p) {
        return {value: String(p.id), text: p.nombre};
    });
    mxSelectOpciones('#cboPerfil', opciones, []);
    mxSelectOpciones('#cboFiltroRol', opciones.concat([{value: 'ninguno', text: 'Sin rol'}]), undefined, 'Todos los roles');
    $('#indRoles').text(mxNumero(perfiles.length));
    if (usuarios.length > 0) {
        dibujarIndicadores();
        aplicarFiltros();
    }
}

function cargarUsuarios(data) {
    usuarios = data;
    $.each(usuarios, function (i, u) {
        u.busqueda = mxNormalizar([u.usuario, u.organizacion, u.cargo_nombre, u.perfiles].join(' '));
    });
    dibujarIndicadores();
    aplicarFiltros();
}

function dibujarIndicadores() {
    var activos = $.grep(usuarios, esActivo);
    var sinRol = $.grep(activos, function (u) {
        return idsPerfiles(u).length === 0;
    });
    $('#indActivos').text(mxNumero(activos.length));
    $('#indTotal').text(mxNumero(usuarios.length));
    $('#indActivosPct').text(mxPorcentaje(activos.length, usuarios.length) + '%');
    $('#indInactivos').text(mxNumero(usuarios.length - activos.length));
    $('#indSinRol').text(mxNumero(sinRol.length));
    $('#indRolMasUsado').text(rolMasUsado(activos));
}

function rolMasUsado(activos) {
    var conteo = {};
    $.each(activos, function (i, u) {
        $.each(idsPerfiles(u), function (j, id) {
            conteo[id] = (conteo[id] || 0) + 1;
        });
    });
    var mayor = Object.keys(conteo).sort(function (a, b) {
        return conteo[b] - conteo[a];
    })[0];
    var perfil = perfilPorId(mayor);
    return perfil ? 'Más asignado: ' + perfil.nombre + ' (' + mxNumero(conteo[mayor]) + ')' : ' ';
}

function aplicarFiltros() {
    var texto = mxNormalizar($.trim($('#txtBuscar').val()));
    var rol = $('#cboFiltroRol').val();
    var estado = $('#cboFiltroEstado').val();
    var datos = $.grep(usuarios, function (u) {
        var roles = idsPerfiles(u);
        return (texto === '' || u.busqueda.indexOf(texto) !== -1)
            && (isEmpty(rol) || (rol === 'ninguno' ? roles.length === 0 : roles.indexOf(rol) !== -1))
            && (estado === '' || (estado === '1') === esActivo(u));
    });
    dibujarTabla(datos);
}

/* 4. Tabla de usuarios ------------------------------------------------------------------------------- */
function dibujarTabla(datos) {
    if (tablaUsuarios) {
        tablaUsuarios.clear().rows.add(datos).draw(false);
        return;
    }
    tablaUsuarios = mxTabla('#tablaUsuarios', {
        "data": datos,
        "ordering": false,
        "language": $.extend({}, MX_IDIOMA_TABLA, {"sInfo": "Mostrando _START_ a _END_ de _TOTAL_ usuarios", "sEmptyTable": "No hay usuarios registrados"}),
        "columns": [
            {"data": "usuario", "render": function (data, type, row) {
                return '<div class="mx-celda-principal">' + escaparHtml(data) + '</div>' +
                    '<small class="mx-texto-tenue">' + escaparHtml(row.cargo_nombre || 'Sin cargo') + '</small>';
            }},
            {"data": "organizacion", "render": function (data) {
                return escaparHtml(data || '-');
            }},
            {"data": "perfiles_id", "render": function (data, type, row) {
                return renderRoles(row);
            }},
            {"data": "estado", "render": function (data, type, row) {
                return esActivo(row) ? '<span class="mx-chip verde">Activo</span>' : '<span class="mx-chip rojo">Inactivo</span>';
            }},
            {"data": "id", "render": function (data, type, row) {
                var id = parseInt(data, 10);
                return esActivo(row)
                    ? '<button type="button" class="mx-btn-icono" data-tip="Editar roles" aria-label="Editar roles" onclick="editarUsuario(' + id + ')"><i class="fa fa-pencil"></i></button>' +
                    '<button type="button" class="mx-btn-icono peligro" data-tip="Desactivar usuario" aria-label="Desactivar usuario" onclick="desactivarUsuario(' + id + ')"><i class="fa fa-ban"></i></button>'
                    : '<button type="button" class="mx-btn-icono" data-tip="Activar usuario" aria-label="Activar usuario" onclick="activarUsuario(' + id + ')"><i class="fa fa-power-off mx-texto-verde"></i></button>';
            }}
        ]
    });
}

/** Roles como chips; el nombre sale del catálogo de perfiles (o del texto que trae la lista). */
function renderRoles(usuario) {
    var ids = idsPerfiles(usuario);
    if (ids.length === 0) {
        return '<span class="mx-chip ambar">Sin rol</span>';
    }
    var nombres = String(usuario.perfiles || '').split(',');
    return '<div class="us-roles">' + $.map(ids, function (id, i) {
        var perfil = perfilPorId(id);
        return '<span class="mx-chip azul">' + escaparHtml(perfil ? perfil.nombre : (nombres[i] || id)) + '</span>';
    }).join('') + '</div>';
}

/* 5. Roles del usuario (modal) ----------------------------------------------------------------------------- */
/** Asignar roles a cualquier usuario activo (elige el usuario en el combo). */
function asignarRoles() {
    abrirModal(null);
}

function editarUsuario(id) {
    abrirModal(usuarioPorId(id));
}

function abrirModal(usuario) {
    usuarioEditar = usuario;
    $('#tituloModalUsuario span').text(usuario ? 'Editar roles' : 'Asignar roles');
    $('#campoUsuarioCombo').toggle(!usuario);
    $('#campoUsuarioFijo').toggle(!!usuario).find('span').text(usuario ? usuario.usuario : '');
    mxSelectValor('#cboUsuario', '');
    mxSelectValor('#cboPerfil', usuario ? idsPerfiles(usuario) : []);
    $('#modalUsuario').modal('show');
}

function guardar() {
    var usuarioId = usuarioEditar ? usuarioEditar.id : $('#cboUsuario').val();
    var roles = $('#cboPerfil').val() || [];
    if (isEmpty(usuarioId)) {
        mostrarAdvertencia('Seleccione el usuario.');
        return;
    }
    if (roles.length === 0) {
        mostrarAdvertencia('Seleccione al menos un rol.');
        return;
    }
    mxBotonCargando('#btnGuardarUsuario', true);
    ax.setAccion("save");
    ax.addParamTmp("usuarioId", usuarioId);
    ax.addParamTmp("perfiles", roles);
    ax.addParamTmp("estado", 1);
    ax.consumir();
}

/* 6. Activar / desactivar ----------------------------------------------------------------------------------- */
function desactivarUsuario(id) {
    var usuario = usuarioPorId(id);
    mxConfirmar({
        titulo: '¿Desactivar el usuario ' + usuario.usuario + '?',
        texto: 'No podrá ingresar al sistema y se desactivarán sus roles.',
        boton: 'Sí, desactivar',
        peligro: true
    }).then(function (confirmado) {
        if (confirmado) {
            loaderShow();
            ax.setAccion("delete");
            ax.addParamTmp("id", id);
            ax.consumir();
        }
    });
}

function activarUsuario(id) {
    var usuario = usuarioPorId(id);
    mxConfirmar({titulo: '¿Activar el usuario ' + usuario.usuario + '?', texto: 'Luego asigne sus roles para que vea las opciones del menú.', boton: 'Sí, activar'}).then(function (confirmado) {
        if (confirmado) {
            loaderShow();
            ax.setAccion("activar");
            ax.addParamTmp("id", id);
            ax.consumir();
        }
    });
}

/* Utilidades ------------------------------------------------------------------------------------------------ */
function esActivo(usuario) {
    return String(usuario.estado) === '1';
}

function idsPerfiles(usuario) {
    return isEmpty(usuario.perfiles_id) ? [] : String(usuario.perfiles_id).split(';');
}

function usuarioPorId(id) {
    return $.grep(usuarios, function (u) {
        return String(u.id) === String(id);
    })[0];
}

/** Marca los roles en el combo múltiple (mxSelectValor convierte el valor a texto y no sirve para varios). */
function perfilPorId(id) {
    return $.grep(perfiles, function (p) {
        return String(p.id) === String(id);
    })[0];
}
