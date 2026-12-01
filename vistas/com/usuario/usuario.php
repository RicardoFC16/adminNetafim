<html lang="es">

<head>
    <script>
        altura();
    </script>
    <style>
        #tablaUsuarios td:last-child {
            white-space: nowrap;
        }

        .us-roles .mx-chip {
            margin: 0 4px 3px 0;
        }

        .us-usuario-fijo {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 10px;
            border: 1px solid var(--mx-borde);
            border-radius: 7px;
            background: #f8fafd;
            font-weight: 600;
        }
    </style>
</head>

<body>
    <div class="mx-page">
        <div class="mx-migas">Configuración &rsaquo; <b>Usuarios</b></div>
        <h1 class="mx-titulo">Usuarios y Roles</h1>
        <p class="mx-subtitulo">Asigna los roles (perfiles) de cada usuario y activa o desactiva su acceso al sistema.</p>

        <div class="mx-indicadores">
            <div class="mx-indicador">
                <div class="mx-indicador-icono verde"><i class="fa fa-users"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Usuarios activos</div>
                    <div class="mx-indicador-valor"><span id="indActivos">0</span> <span class="mx-tendencia" id="indActivosPct">0%</span></div>
                    <div class="mx-indicador-pie">de <span id="indTotal">0</span> usuarios</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono rojo"><i class="fa fa-ban"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Usuarios inactivos</div>
                    <div class="mx-indicador-valor" id="indInactivos">0</div>
                    <div class="mx-indicador-pie">sin acceso al sistema</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono ambar"><i class="fa fa-user-times"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Activos sin rol</div>
                    <div class="mx-indicador-valor" id="indSinRol">0</div>
                    <div class="mx-indicador-pie">no ven opciones del menú</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono violeta"><i class="fa fa-key"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Roles disponibles</div>
                    <div class="mx-indicador-valor" id="indRoles">0</div>
                    <div class="mx-indicador-pie" id="indRolMasUsado">&nbsp;</div>
                </div>
            </div>
        </div>

        <div class="mx-acciones">
            <button type="button" class="mx-btn primario" onclick="asignarRoles()"><i class="fa fa-user-plus"></i> Asignar roles a un usuario</button>
        </div>

        <div class="mx-tarjeta sin-relleno">
            <div class="mx-filtros">
                <div class="mx-buscador">
                    <i class="fa fa-search"></i>
                    <input type="search" class="mx-control" id="txtBuscar" placeholder="Buscar por usuario, organización o cargo..." aria-label="Buscar usuario">
                </div>
                <select class="mx-control" id="cboFiltroRol" aria-label="Rol">
                    <option value="">Todos los roles</option>
                </select>
                <select class="mx-control" id="cboFiltroEstado" aria-label="Estado">
                    <option value="">Todos los estados</option>
                    <option value="1" selected>Activos</option>
                    <option value="0">Inactivos</option>
                </select>
            </div>
            <div class="table-responsive">
                <table id="tablaUsuarios" class="mx-tabla">
                    <thead>
                        <tr>
                            <th>Usuario</th>
                            <th>Organización</th>
                            <th>Roles</th>
                            <th style="width: 90px;">Estado</th>
                            <th style="width: 90px;">Acciones</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>

    <!-- Roles del usuario -->
    <div id="modalUsuario" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalUsuario">
        <div class="modal-dialog" style="width: 520px; max-width: 95%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalUsuario"><i class="fa fa-key"></i> <span>Roles del usuario</span></h4>
                </div>
                <div class="modal-body">
                    <div class="mx-campo">
                        <label for="cboUsuario">Usuario <span class="mx-requerido">*</span></label>
                        <div id="campoUsuarioCombo"><select id="cboUsuario"></select></div>
                        <div id="campoUsuarioFijo" class="us-usuario-fijo" style="display: none;"><i class="fa fa-user"></i><span></span></div>
                    </div>
                    <div class="mx-campo">
                        <label for="cboPerfil">Roles <span class="mx-requerido">*</span></label>
                        <select id="cboPerfil" multiple></select>
                        <div class="mx-ayuda"><span>El usuario verá las opciones del menú de todos los roles asignados.</span></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="mx-btn primario" id="btnGuardarUsuario" onclick="guardar()"><i class="fa fa-save"></i> Guardar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="vistas/com/usuario/usuario.js"></script>
</body>

</html>
