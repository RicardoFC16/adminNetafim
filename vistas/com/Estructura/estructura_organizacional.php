<html lang="es">

<head>
    <script>
        altura();
    </script>
    <style>
        #tablaAreas td:last-child,
        #tablaSubAreas td:last-child {
            white-space: nowrap;
        }

        /* Jefe o gerente fijado por Talento Humano (la sincronización con SAP no lo cambia) */
        .eo-manual {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin: 10px 0 0;
            font-weight: 500;
            cursor: pointer;
        }

        .eo-contador {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 22px;
            height: 20px;
            padding: 0 6px;
            border-radius: 999px;
            background: var(--mx-primario-suave);
            color: var(--mx-primario);
            font-size: 11px;
            font-weight: 700;
        }
    </style>
</head>

<body>
    <div class="mx-page">
        <div class="mx-migas">Configuración &rsaquo; <b>Estructura organizacional</b></div>
        <h1 class="mx-titulo">Estructura Organizacional</h1>
        <p class="mx-subtitulo">Administra las áreas y sub-áreas con su gerente y jefe: definen el líder directo de cada colaborador.</p>

        <div class="mx-indicadores">
            <div class="mx-indicador">
                <div class="mx-indicador-icono"><i class="fa fa-sitemap"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Áreas activas</div>
                    <div class="mx-indicador-valor" id="indAreas">0</div>
                    <div class="mx-indicador-pie"><span id="indAreasSinGerente">0</span> sin gerente · <span id="indAreasRevisar">0</span> por revisar</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono violeta"><i class="fa fa-th-list"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Sub-áreas activas</div>
                    <div class="mx-indicador-valor" id="indSubAreas">0</div>
                    <div class="mx-indicador-pie"><span id="indSubAreasSinJefe">0</span> sin jefe · <span id="indSubAreasRevisar">0</span> por revisar</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono verde"><i class="fa fa-users"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Colaboradores con área</div>
                    <div class="mx-indicador-valor" id="indColaboradores">0</div>
                    <div class="mx-indicador-pie"><span id="indAreasVacias">0</span> áreas sin colaboradores</div>
                </div>
            </div>
        </div>

        <div class="mx-acciones">
            <button type="button" class="mx-btn primario" onclick="nuevaArea()"><i class="fa fa-plus"></i> Nueva área</button>
            <button type="button" class="mx-btn" onclick="nuevaSubArea()"><i class="fa fa-plus"></i> Nueva sub-área</button>
        </div>

        <div class="mx-tarjeta sin-relleno">
            <div class="mx-pestanas" id="pestanasEstructura" role="tablist">
                <button type="button" class="mx-pestana activa" data-panel="panelAreas" role="tab" aria-selected="true"><i class="fa fa-sitemap"></i> Áreas <span class="eo-contador" id="cntAreas">0</span></button>
                <button type="button" class="mx-pestana" data-panel="panelSubAreas" role="tab" aria-selected="false"><i class="fa fa-th-list"></i> Sub-áreas <span class="eo-contador" id="cntSubAreas">0</span></button>
            </div>

            <!-- Áreas -->
            <div class="mx-panel-pestana activo" id="panelAreas" data-grupo="pestanasEstructura" role="tabpanel">
                <div class="mx-filtros">
                    <div class="mx-buscador">
                        <i class="fa fa-search"></i>
                        <input type="search" class="mx-control" id="txtBuscarArea" placeholder="Buscar por área, empresa o gerente..." aria-label="Buscar área">
                    </div>
                    <select class="mx-control" id="cboFiltroEmpresa" aria-label="Empresa"></select>
                    <select class="mx-control" id="cboFiltroGerente" aria-label="Gerente">
                        <option value="">Con y sin gerente</option>
                        <option value="sin">Sin gerente</option>
                        <option value="revisar">Por revisar (SAP)</option>
                    </select>
                    <select class="mx-control" id="cboFiltroEstadoArea" aria-label="Estado">
                        <option value="1">Activas</option>
                        <option value="2">Inactivas</option>
                        <option value="">Todos los estados</option>
                    </select>
                </div>
                <div class="table-responsive">
                    <table id="tablaAreas" class="mx-tabla">
                        <thead>
                            <tr>
                                <th>Área</th>
                                <th>Gerente</th>
                                <th style="width: 100px;">Sub-áreas</th>
                                <th style="width: 110px;">Colaboradores</th>
                                <th style="width: 90px;">Estado</th>
                                <th style="width: 90px;">Acciones</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>

            <!-- Sub-áreas -->
            <div class="mx-panel-pestana" id="panelSubAreas" data-grupo="pestanasEstructura" role="tabpanel">
                <div class="mx-filtros">
                    <div class="mx-buscador">
                        <i class="fa fa-search"></i>
                        <input type="search" class="mx-control" id="txtBuscarSubArea" placeholder="Buscar por sub-área, área o jefe..." aria-label="Buscar sub-área">
                    </div>
                    <select class="mx-control" id="cboFiltroArea" aria-label="Área"></select>
                    <select class="mx-control" id="cboFiltroJefe" aria-label="Jefe">
                        <option value="">Con y sin jefe</option>
                        <option value="sin">Sin jefe</option>
                        <option value="revisar">Por revisar (SAP)</option>
                    </select>
                    <select class="mx-control" id="cboFiltroEstadoSubArea" aria-label="Estado">
                        <option value="1">Activas</option>
                        <option value="2">Inactivas</option>
                        <option value="">Todos los estados</option>
                    </select>
                </div>
                <div class="table-responsive">
                    <table id="tablaSubAreas" class="mx-tabla">
                        <thead>
                            <tr>
                                <th>Sub-área</th>
                                <th>Área</th>
                                <th>Jefe</th>
                                <th style="width: 110px;">Colaboradores</th>
                                <th style="width: 90px;">Estado</th>
                                <th style="width: 90px;">Acciones</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Área -->
    <div id="modalArea" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalArea">
        <div class="modal-dialog" style="width: 560px; max-width: 95%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalArea"><i class="fa fa-sitemap"></i> <span>Nueva área</span></h4>
                </div>
                <div class="modal-body">
                    <div class="mx-campo">
                        <label for="txtNombreArea">Nombre <span class="mx-requerido">*</span></label>
                        <input type="text" class="mx-control" id="txtNombreArea" maxlength="200" autocomplete="off">
                    </div>
                    <div class="mx-campo">
                        <label for="cboEmpresaArea">Empresa <span class="mx-requerido">*</span></label>
                        <select id="cboEmpresaArea"></select>
                    </div>
                    <div class="mx-aviso ambar" id="avisoRevisarArea" style="display: none;">
                        <i class="fa fa-exclamation-triangle"></i>
                        <div><b>Por revisar (SAP)</b><span></span></div>
                    </div>
                    <div class="mx-campo">
                        <label for="cboGerente">Gerente del área</label>
                        <select id="cboGerente"></select>
                        <div class="mx-ayuda"><span>Es el líder directo de los jefes de sus sub-áreas.</span></div>
                        <label class="eo-manual" for="chkGerenteManual">
                            <span class="mx-interruptor"><input type="checkbox" id="chkGerenteManual"><span></span></span> Lo define Talento Humano
                        </label>
                        <div class="mx-ayuda"><span>Marcado: la sincronización con SAP no cambia este gerente (salvo que deje de estar activo). Sin marcar: se toma de SAP (la cabeza de la gerencia).</span></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="mx-btn primario" id="btnGuardarArea" onclick="guardarArea()"><i class="fa fa-save"></i> Guardar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Sub-área -->
    <div id="modalSubArea" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalSubArea">
        <div class="modal-dialog" style="width: 560px; max-width: 95%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalSubArea"><i class="fa fa-th-list"></i> <span>Nueva sub-área</span></h4>
                </div>
                <div class="modal-body">
                    <div class="mx-campo">
                        <label for="txtNombreSubArea">Nombre <span class="mx-requerido">*</span></label>
                        <input type="text" class="mx-control" id="txtNombreSubArea" maxlength="200" autocomplete="off">
                    </div>
                    <div class="mx-campo">
                        <label for="cboAreaSubArea">Área <span class="mx-requerido">*</span></label>
                        <select id="cboAreaSubArea"></select>
                        <div class="mx-ayuda"><span id="lblCambioArea"></span></div>
                    </div>
                    <div class="mx-aviso ambar" id="avisoRevisarSubArea" style="display: none;">
                        <i class="fa fa-exclamation-triangle"></i>
                        <div><b>Por revisar (SAP)</b><span></span></div>
                    </div>
                    <div class="mx-campo">
                        <label for="cboJefe">Jefe de la sub-área</label>
                        <select id="cboJefe"></select>
                        <div class="mx-ayuda"><span>Es el líder directo de los colaboradores de la sub-área.</span></div>
                        <label class="eo-manual" for="chkJefeManual">
                            <span class="mx-interruptor"><input type="checkbox" id="chkJefeManual"><span></span></span> Lo define Talento Humano
                        </label>
                        <div class="mx-ayuda"><span>Marcado: la sincronización con SAP no cambia este jefe (salvo que deje de estar activo). Sin marcar: se toma de SAP (la cabeza de la sección).</span></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="mx-btn primario" id="btnGuardarSubArea" onclick="guardarSubArea()"><i class="fa fa-save"></i> Guardar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="vistas/com/Estructura/estructura_organizacional.js"></script>
</body>

</html>
