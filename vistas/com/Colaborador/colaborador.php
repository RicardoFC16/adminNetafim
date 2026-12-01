<html lang="es">

<head>
    <script>
        altura();
    </script>
    <style>
        /* Historial de sincronización */
        .cb-sync-fecha {
            flex: 0 0 140px;
        }

        .cb-sync-cambios {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin: 0;
            font-weight: 500;
            cursor: pointer;
        }

        #tablaHistorialSync td {
            vertical-align: top;
        }

        #tablaHistorialSync tr.cb-sync-sin-cambios td {
            color: var(--mx-texto-tenue, #64748b);
        }

        .cb-sync-obs {
            margin: 0;
            padding-left: 18px;
            font-size: 12px;
            line-height: 1.6;
        }

        .cb-nivel {
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .cb-nivel-1 { --cb-color: #2563eb; --cb-suave: #e8f0fe; }
        .cb-nivel-2 { --cb-color: #b45309; --cb-suave: #fff4e0; }
        .cb-nivel-3 { --cb-color: #c2410c; --cb-suave: #ffedd5; }
        .cb-nivel-4 { --cb-color: #15803d; --cb-suave: #e7f6ec; }
        .cb-nivel-5 { --cb-color: #6d28d9; --cb-suave: #f1eafe; }

        .cb-nivel .mx-chip {
            background: var(--cb-suave);
            color: var(--cb-color);
        }

        #tablaColaboradores td:last-child {
            white-space: nowrap;
        }

        .cb-flujo {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 4px;
            text-align: center;
            font-size: 11.5px;
            color: var(--mx-tenue);
        }

        .cb-flujo > div {
            flex: 1;
        }

        .cb-flujo .cb-paso {
            width: 52px;
            height: 52px;
            border-radius: 12px;
            background: var(--mx-primario-suave);
            color: var(--mx-primario);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            margin: 0 auto 6px;
        }

        .cb-flujo b {
            display: block;
            color: var(--mx-texto);
            font-size: 12px;
        }

        .cb-flujo .cb-flecha {
            flex: 0 0 auto;
            color: var(--mx-primario);
            margin-top: 16px;
            font-size: 16px;
        }

        .cb-aviso-lista {
            margin: 4px 0 0;
            padding-left: 16px;
        }

    </style>
</head>

<body>
    <div class="mx-page">
        <div class="mx-migas">Configuración &rsaquo; <b>Colaboradores</b></div>
        <h1 class="mx-titulo">Colaboradores y Sincronización</h1>
        <p class="mx-subtitulo">Gestiona los colaboradores, el nivel de competencias que les corresponde y la sincronización con SAP.</p>

        <div class="mx-indicadores">
            <div class="mx-indicador">
                <div class="mx-indicador-icono"><i class="fa fa-users"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Colaboradores activos</div>
                    <div class="mx-indicador-valor"><span id="indActivos">0</span> <span class="mx-tendencia" id="indActivosSap" data-tip="Registrados desde SAP">0%</span></div>
                    <div class="mx-indicador-pie">de <span id="indTotal">0</span> registrados</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono ambar"><i class="fa fa-clock-o"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Por completar</div>
                    <div class="mx-indicador-valor"><span id="indPorCompletar">0</span></div>
                    <div class="mx-indicador-pie"><span id="indObservados">0</span> observados · <span id="indPendientes">0</span> pendientes</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono verde"><i class="fa fa-signal"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Con nivel asignado</div>
                    <div class="mx-indicador-valor"><span id="indConNivel">0</span> <span class="mx-tendencia" id="indConNivelPct">0%</span></div>
                    <div class="mx-indicador-pie">Tomado del puesto de cada colaborador</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono"><i class="fa fa-cloud-download"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Última sincronización</div>
                    <div class="mx-indicador-valor texto"><span id="indUltimaSync">Sin ejecuciones</span> <span id="indUltimaSyncEstado"></span></div>
                    <div class="mx-indicador-pie" id="indUltimaSyncDetalle">&nbsp;</div>
                </div>
            </div>
        </div>

        <div class="mx-acciones">
            <button type="button" class="mx-btn primario" onclick="nuevoColaborador()"><i class="fa fa-user-plus"></i> Nuevo colaborador</button>
            <button type="button" class="mx-btn" onclick="sincronizarSap()" id="btnSincronizar"><i class="fa fa-refresh"></i> Sincronizar ahora</button>
            <button type="button" class="mx-btn" onclick="exportarExcel()" id="btnExportar"><i class="fa fa-file-excel-o"></i> Exportar</button>
            <button type="button" class="mx-btn" onclick="elegirArchivoSegundo()" id="btnImportarSegundo"
                    data-tip="Carga el segundo evaluador desde el Excel exportado: complete la columna «Segundo evaluador (nombres y apellidos)» con sus nombres, apellido paterno y apellido materno, sin comas. Una celda vacía le quita el segundo evaluador.">
                <i class="fa fa-upload"></i> Importar 2.º evaluador</button>
            <input type="file" id="fileSegundo" accept=".xlsx,.xls" style="display: none;">
        </div>

        <div class="mx-distribucion">
            <div class="mx-tarjeta sin-relleno">
                <div class="mx-filtros">
                    <div class="mx-buscador">
                        <i class="fa fa-search"></i>
                        <input type="search" class="mx-control" id="txtBuscar" placeholder="Buscar por nombre, documento, puesto o área..." aria-label="Buscar">
                    </div>
                    <select class="mx-control" id="cboFiltroEmpresa" aria-label="Empresa"></select>
                    <select class="mx-control" id="cboFiltroArea" aria-label="Área"></select>
                    <select class="mx-control" id="cboFiltroPuesto" aria-label="Puesto"></select>
                    <select class="mx-control" id="cboFiltroJefe" aria-label="Jefe directo"></select>
                    <select class="mx-control" id="cboFiltroSegundo" aria-label="Segundo evaluador"></select>
                    <select class="mx-control" id="cboFiltroEstado" aria-label="Estado">
                        <option value="1" selected>Activos</option>
                        <option value="2">Inactivos</option>
                        <option value="">Todos los estados</option>
                    </select>
                    <select class="mx-control" id="cboFiltroDatos" aria-label="Estado de los datos">
                        <option value="">Todos los datos</option>
                        <option value="COMPLETO">Completos</option>
                        <option value="PENDIENTE">Pendientes</option>
                        <option value="OBSERVADO">Observados</option>
                    </select>
                    <select class="mx-control" id="cboFiltroNivel" aria-label="Nivel"></select>
                    <select class="mx-control" id="cboFiltroOrigen" aria-label="Origen">
                        <option value="">Todos los orígenes</option>
                        <option value="SAP">SAP</option>
                        <option value="MANUAL">Manual</option>
                    </select>
                </div>
                <div class="table-responsive">
                    <table id="tablaColaboradores" class="mx-tabla">
                        <thead>
                            <tr>
                                <th>Documento</th>
                                <th>Colaborador</th>
                                <th>Gerencia / Área</th>
                                <th data-tip="Quien lo evalúa: el jefe de su sub-área; si es ese jefe, su jefe directo de SAP o el gerente del área">Jefe directo</th>
                                <th data-tip="Evalúa sus competencias junto con el jefe directo (evaluador asignado, N+1). Lo registra Talento Humano">2.º evaluador (N+1)</th>
                                <th>Puesto</th>
                                <th>Nivel del puesto</th>
                                <th style="width: 70px;">Funciones</th>
                                <th>Datos</th>
                                <th>Actualización</th>
                                <th style="width: 100px;">Acciones</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>

            <div>
                <div class="mx-tarjeta">
                    <div class="mx-tarjeta-titulo"><i class="fa fa-database"></i> Integración con SAP</div>
                    <p class="mx-tarjeta-sub">Sincroniza los colaboradores, las áreas y las sub-áreas con la tabla de SAP. También se ejecuta todos los días a las 05:00.</p>
                    <ul class="mx-lista" id="listaSincronizacion"></ul>
                    <button type="button" class="mx-btn neutro mx-mt" style="width: 100%;" onclick="abrirHistorialSync()"><i class="fa fa-history"></i> Ver historial de sincronización</button>
                </div>
                <div class="mx-tarjeta">
                    <div class="mx-tarjeta-titulo" style="font-size: 14px;">Flujo de sincronización</div>
                    <div class="cb-flujo mx-mt">
                        <div><div class="cb-paso"><i class="fa fa-database"></i></div><b>SAP</b>data_sap</div>
                        <i class="fa fa-long-arrow-right cb-flecha"></i>
                        <div><div class="cb-paso"><i class="fa fa-users"></i></div><b>Colaboradores</b>alta y validación</div>
                        <i class="fa fa-long-arrow-right cb-flecha"></i>
                        <div><div class="cb-paso"><i class="fa fa-signal"></i></div><b>Nivel / Funciones</b>según el puesto</div>
                    </div>
                    <div class="mx-aviso">
                        <i class="fa fa-info-circle"></i>
                        <div>
                            <b>La sincronización:</b>
                            <ul class="cb-aviso-lista">
                                <li>Registra a los colaboradores nuevos y actualiza a los existentes (datos, empresa, área, sub-área y puesto)</li>
                                <li>Crea las áreas, sub-áreas y puestos que falten y asigna jefes y gerentes según el organigrama de SAP (quién reporta a quién); lo que SAP no permite determinar queda «Por revisar» en Estructura organizacional</li>
                                <li>Crea su usuario de acceso a partir del correo corporativo y su perfil: gerente, jefe o trabajador</li>
                                <li>Desactiva a quienes SAP marca como baja y a quienes ya no figuran en SAP (nunca a los registrados manualmente)</li>
                            </ul>
                            El nivel y las funciones se toman del puesto. Los colaboradores registrados o corregidos aquí manualmente ya no se actualizan desde SAP.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Colaborador -->
    <div id="modalColaborador" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalColaborador">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title"><i class="fa fa-user"></i> <span id="tituloModalColaborador">Nuevo colaborador</span></h4>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4 mx-campo">
                            <label for="cboTipoDocumento">Tipo de documento <span class="mx-requerido">*</span></label>
                            <select id="cboTipoDocumento" class="mx-control">
                                <option value="DNI">DNI</option>
                                <option value="CE_">Carné de extranjería</option>
                            </select>
                        </div>
                        <div class="col-md-4 mx-campo">
                            <label for="txtDocumento">N° de documento <span class="mx-requerido">*</span></label>
                            <input type="text" id="txtDocumento" class="mx-control" maxlength="12" autocomplete="off">
                        </div>
                        <div class="col-md-4 mx-campo">
                            <label for="txtCodigoSap">Código SAP</label>
                            <input type="text" id="txtCodigoSap" class="mx-control" maxlength="45" autocomplete="off">
                        </div>
                        <div class="col-md-8 mx-campo">
                            <label for="txtNombres">Apellidos y nombres <span class="mx-requerido">*</span></label>
                            <input type="text" id="txtNombres" class="mx-control" maxlength="300" placeholder="Apellido paterno, apellido materno y nombres" autocomplete="off">
                        </div>
                        <div class="col-md-2 mx-campo">
                            <label for="cboSexo">Sexo</label>
                            <select id="cboSexo" class="mx-control">
                                <option value="">-</option>
                                <option value="M">M</option>
                                <option value="F">F</option>
                            </select>
                        </div>
                        <div class="col-md-2 mx-campo">
                            <label for="txtFechaIngreso">Fecha de ingreso</label>
                            <input type="text" id="txtFechaIngreso" class="mx-control" placeholder="dd/mm/aaaa" autocomplete="off">
                        </div>
                        <div class="col-md-5 mx-campo">
                            <label for="txtCorreo">Correo electrónico</label>
                            <input type="text" id="txtCorreo" class="mx-control" maxlength="100" placeholder="nombre.apellido@olympicperu.com" autocomplete="off">
                        </div>
                        <div class="col-md-4 mx-campo">
                            <label for="txtUsuario">Usuario de acceso</label>
                            <input type="text" id="txtUsuario" class="mx-control" maxlength="30" placeholder="nombre.apellido" autocomplete="off">
                        </div>
                        <div class="col-md-3 mx-campo">
                            <label for="txtCelular">Celular</label>
                            <input type="text" id="txtCelular" class="mx-control" maxlength="20" autocomplete="off">
                        </div>
                        <div class="col-md-6 mx-campo">
                            <label for="cboEmpresa">Empresa <span class="mx-requerido">*</span></label>
                            <select id="cboEmpresa"></select>
                        </div>
                        <div class="col-md-6 mx-campo">
                            <label for="cboCargo">Puesto <span class="mx-requerido">*</span></label>
                            <select id="cboCargo"></select>
                        </div>
                        <div class="col-md-6 mx-campo">
                            <label for="cboArea">Área <span class="mx-requerido">*</span></label>
                            <select id="cboArea"></select>
                            <div class="mx-ayuda"><span id="lblGerente"></span></div>
                        </div>
                        <div class="col-md-6 mx-campo">
                            <label for="cboSubArea">Sub-área</label>
                            <select id="cboSubArea"></select>
                            <div class="mx-ayuda"><span id="lblJefe"></span></div>
                        </div>
                    </div>
                    <div class="mx-aviso" style="margin-bottom: 0;">
                        <i class="fa fa-info-circle"></i>
                        <div>El jefe directo (quien lo evalúa) es el jefe de la sub-área; si el colaborador es ese jefe, es su jefe directo de SAP y, si SAP no lo indica, el gerente del área.
                            Al registrar un colaborador se le asigna el perfil Trabajador; los perfiles se cambian en Configuración &gt; Usuarios.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cancelar</button>
                    <button type="button" id="btnGuardarColaborador" class="mx-btn primario"><i class="fa fa-save"></i> Guardar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Segundo evaluador (N+1) -->
    <div id="modalSegundoEvaluador" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalSegundo">
        <div class="modal-dialog" style="width: 580px; max-width: 96%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalSegundo"><i class="fa fa-user-plus"></i> Segundo evaluador (N+1)</h4>
                </div>
                <div class="modal-body">
                    <p class="mx-texto-tenue" id="lblSegundoColaborador"></p>
                    <div class="mx-campo">
                        <label for="cboSegundoEvaluador">Segundo evaluador <span class="mx-requerido">*</span></label>
                        <select id="cboSegundoEvaluador"></select>
                        <div class="mx-ayuda">Colaboradores activos con usuario de acceso, salvo él mismo y su jefe directo (ya lo evalúa como jefe).</div>
                    </div>
                    <div class="mx-aviso" style="margin-bottom: 0;">
                        <i class="fa fa-info-circle"></i>
                        <div>Evalúa sus competencias junto con el jefe directo. Con el período abierto, su evaluación de competencias pasa al
                            nuevo evaluador mientras el anterior no haya calificado (si ya calificó, se conserva) y se le avisa por correo.
                            Guardarlo no marca al colaborador como manual: SAP lo sigue actualizando.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cancelar</button>
                    <button type="button" id="btnQuitarSegundo" class="mx-btn peligro"><i class="fa fa-times"></i> Quitar</button>
                    <button type="button" id="btnGuardarSegundo" class="mx-btn primario"><i class="fa fa-save"></i> Guardar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Historial de sincronización -->
    <div id="modalHistorialSync" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalHistorialSync">
        <div class="modal-dialog" style="width: 1100px; max-width: 95%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalHistorialSync"><i class="fa fa-history"></i> Historial de sincronización</h4>
                </div>
                <div class="modal-body" style="padding: 0;">
                    <div class="mx-filtros">
                        <div class="cb-sync-fecha"><input type="text" class="mx-control" id="txtSyncDesde" placeholder="Desde" aria-label="Desde (dd/mm/aaaa)" autocomplete="off"></div>
                        <div class="cb-sync-fecha"><input type="text" class="mx-control" id="txtSyncHasta" placeholder="Hasta" aria-label="Hasta (dd/mm/aaaa)" autocomplete="off"></div>
                        <select class="mx-control" id="cboSyncEstado" aria-label="Estado">
                            <option value="">Todos los estados</option>
                            <option value="COMPLETADA">Completada</option>
                            <option value="ERROR">Con error</option>
                        </select>
                        <select class="mx-control" id="cboSyncOrigen" aria-label="Origen">
                            <option value="">Todos los orígenes</option>
                            <option value="PROGRAMADA">Tarea diaria</option>
                            <option value="MANUAL">Manual</option>
                        </select>
                        <label class="cb-sync-cambios" data-tip="Oculta las ejecuciones que no registraron, actualizaron ni desactivaron nada">
                            <span class="mx-interruptor"><input type="checkbox" id="chkSyncCambios"><span></span></span> Solo con cambios
                        </label>
                        <button type="button" class="mx-enlace" onclick="limpiarFiltrosSync()">Limpiar filtros</button>
                    </div>
                    <div class="table-responsive">
                        <table class="mx-tabla" id="tablaHistorialSync">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Origen</th>
                                    <th>Estado</th>
                                    <th>Registros SAP</th>
                                    <th>Nuevos</th>
                                    <th>Actualizados</th>
                                    <th>Bajas</th>
                                    <th data-tip="Áreas / sub-áreas / puestos nuevos">Estructura</th>
                                    <th>Usuarios</th>
                                    <th>Detalle</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <div class="mx-tabla-pie" id="paginadorHistorialSync"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="vistas/com/Colaborador/colaborador.js"></script>
</body>

</html>
