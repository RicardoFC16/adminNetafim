<html lang="es">

<head>
    <script>
        altura();
    </script>
    <style>
        .cp-nivel-1 { --cp-color: #2563eb; --cp-suave: #e8f0fe; }
        .cp-nivel-2 { --cp-color: #d97706; --cp-suave: #fff4e0; }
        .cp-nivel-3 { --cp-color: #ea580c; --cp-suave: #ffedd5; }
        .cp-nivel-4 { --cp-color: #16a34a; --cp-suave: #e7f6ec; }
        .cp-nivel-5 { --cp-color: #7c3aed; --cp-suave: #f1eafe; }

        .cp-numero {
            width: 30px;
            height: 30px;
            flex: 0 0 30px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: var(--cp-color, #1d6ae5);
            background: var(--cp-suave, #eaf2fe);
            border: 2px solid var(--cp-color, #1d6ae5);
        }

        .cp-tabla-wrap {
            overflow-x: auto;
        }

        .cp-diccionario {
            min-width: 820px;
            table-layout: fixed;
        }

        .cp-diccionario th:nth-child(2) {
            width: 190px;
        }

        .cp-diccionario th.cp-col-nivel {
            text-align: center;
            white-space: normal !important;
            min-width: 120px;
            border-top: 3px solid var(--cp-color) !important;
            line-height: 1.3;
        }

        .cp-diccionario th.cp-col-nivel small {
            display: block;
            font-weight: 500;
            color: var(--mx-tenue);
        }

        .cp-diccionario th.cp-col-nivel .mx-chip {
            margin-top: 4px;
            background: var(--cp-suave);
            color: var(--cp-color);
        }

        .cp-diccionario tbody tr {
            cursor: pointer;
        }

        .cp-diccionario tbody tr.seleccionada td {
            background: var(--mx-primario-suave);
        }

        .cp-diccionario tbody tr.seleccionada td:first-child {
            box-shadow: inset 3px 0 0 var(--mx-primario);
        }

        .cp-texto {
            display: -webkit-box;
            -webkit-line-clamp: 5;
            -webkit-box-orient: vertical;
            overflow: hidden;
            line-height: 1.4;
            font-size: 12px;
        }

        .cp-detalle {
            position: sticky;
            top: 10px;
        }

        .cp-detalle-nav {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            color: var(--mx-tenue);
            margin-bottom: 10px;
        }

        .cp-detalle h3 {
            font-size: 17px;
            font-weight: 700;
            margin: 0 0 4px;
            color: var(--mx-texto);
            line-height: 1.3;
        }

        .cp-seccion {
            font-weight: 700;
            font-size: 13px;
            color: var(--mx-texto);
            margin: 14px 0 6px;
        }

        .cp-nivel-item {
            border: 1px solid var(--mx-borde);
            border-left: 4px solid var(--cp-color);
            border-radius: 8px;
            padding: 8px 10px;
            margin-bottom: 6px;
        }

        .cp-nivel-item summary {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            list-style: none;
        }

        .cp-nivel-item summary::-webkit-details-marker {
            display: none;
        }

        .cp-nivel-item summary .fa-angle-right {
            margin-left: auto;
            transition: transform .15s;
            color: var(--mx-tenue);
        }

        .cp-nivel-item[open] summary .fa-angle-right {
            transform: rotate(90deg);
        }

        .cp-nivel-item p {
            margin: 8px 0 2px 40px;
            font-size: 12.5px;
            color: var(--mx-texto-2);
            line-height: 1.45;
        }

        .cp-tarjetas {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 12px;
            padding: 16px;
        }

        .cp-tarjeta {
            border: 1px solid var(--mx-borde);
            border-top: 4px solid var(--cp-color, #1d6ae5);
            border-radius: 10px;
            padding: 14px;
            background: #fff;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .cp-tarjeta h4 {
            font-size: 14px;
            font-weight: 700;
            margin: 0;
            color: var(--mx-texto);
            line-height: 1.35;
        }

        .cp-tarjeta .cp-pie {
            margin-top: auto;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 12px;
            color: var(--mx-tenue);
        }

        .cp-tarjeta .cp-pie .mx-derecha {
            margin-left: auto;
        }

        .cp-barra-masiva {
            display: none;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            padding: 10px 14px;
            background: var(--mx-primario-suave);
            border-bottom: 1px solid #c8dcfb;
            font-size: 13px;
        }

        .cp-barra-masiva.visible {
            display: flex;
        }

        .cp-barra-masiva .ts-wrapper {
            min-width: 260px;
        }

        .cp-niveles-form .mx-campo label .cp-numero {
            width: 22px;
            height: 22px;
            flex-basis: 22px;
            font-size: 11px;
            margin-right: 6px;
            border-width: 1px;
        }

        .cp-niveles-form .mx-campo label {
            display: flex;
            align-items: center;
        }

        .cp-barra-masiva .cp-separador {
            width: 1px;
            align-self: stretch;
            background: #c8dcfb;
            margin: 0 4px;
        }

        /* Posiciones estratégicas (solo POSICIONES_ESTRATEGICAS_PERFILES) */
        .cp-posiciones {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            padding: 8px 12px;
            background: var(--mx-violeta-suave);
            border-bottom: 1px solid #e4d8fb;
            font-size: 13px;
        }

        .cp-posiciones-titulo {
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: 600;
            color: var(--mx-violeta);
        }

        .cp-posiciones-acciones {
            display: flex;
            gap: 8px;
            margin-left: auto;
        }

        #resultadoPosiciones:not(:empty) {
            padding: 12px 12px 0;
        }

        .cp-filtro-posicion {
            flex: 0 1 220px;
            min-width: 180px;
        }

        .cp-marca {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Combo de categoría de cada puesto (Tom Select compacto) */
        #tablaPuestos .ts-wrapper.cp-select-categoria {
            width: 230px;
            min-height: 30px;
        }

        #tablaPuestos .cp-select-categoria .ts-control {
            min-height: 30px;
            padding: 4px 8px;
            font-size: 12px;
        }

        /* Historial de cambios (pestaña y modal de un elemento) */
        .cp-filtro-fecha {
            flex: 0 0 140px;
        }

        .cp-hist {
            list-style: none;
            margin: 0;
            padding: 14px 16px 4px;
        }

        .cp-hist-item {
            --cp-hist-color: var(--mx-primario);
            position: relative;
            display: flex;
            gap: 12px;
            padding-bottom: 14px;
        }

        .cp-hist-item:not(:last-child)::before {
            content: '';
            position: absolute;
            left: 14px;
            top: 30px;
            bottom: 0;
            width: 2px;
            background: var(--mx-borde);
        }

        .cp-hist-item.verde { --cp-hist-color: var(--mx-verde); }
        .cp-hist-item.ambar { --cp-hist-color: var(--mx-ambar); }
        .cp-hist-item.rojo { --cp-hist-color: var(--mx-rojo); }
        .cp-hist-item.violeta { --cp-hist-color: var(--mx-violeta); }

        .cp-hist-punto {
            width: 30px;
            height: 30px;
            flex: 0 0 30px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--cp-hist-color);
            background: #fff;
            border: 2px solid var(--cp-hist-color);
            font-size: 12px;
        }

        .cp-hist-cuerpo {
            flex: 1;
            min-width: 0;
            border: 1px solid var(--mx-borde);
            border-radius: 10px;
            padding: 10px 12px;
            background: #fff;
        }

        .cp-hist-cabecera {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            font-size: 12.5px;
        }

        .cp-hist-fecha {
            margin-left: auto;
            font-size: 12px;
            white-space: nowrap;
        }

        .cp-hist-nota {
            margin-top: 6px;
            font-size: 12px;
            color: var(--mx-texto-2);
        }

        .cp-hist-cambios {
            list-style: none;
            margin: 8px 0 0;
            padding: 0;
        }

        .cp-hist-cambios li {
            padding: 5px 0;
            border-top: 1px dashed #eef1f6;
            font-size: 12.5px;
            color: var(--mx-texto-2);
            overflow-wrap: anywhere;
        }

        .cp-hist-campo {
            font-weight: 700;
            color: var(--mx-texto);
            margin-right: 6px;
        }

        .cp-hist-antes {
            color: #b91c1c;
            text-decoration: line-through;
            text-decoration-color: rgba(185, 28, 28, .45);
        }

        .cp-hist-despues {
            color: #15803d;
            font-weight: 600;
        }

        .cp-hist-comparar {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
            gap: 8px;
            margin-top: 6px;
        }

        .cp-hist-comparar > div {
            border-radius: 8px;
            padding: 6px 8px;
            line-height: 1.45;
            text-decoration: none;
            font-weight: 400;
        }

        .cp-hist-comparar .cp-hist-antes { background: var(--mx-rojo-suave); }
        .cp-hist-comparar .cp-hist-despues { background: var(--mx-verde-suave); }

        .cp-hist-comparar small {
            display: block;
            font-weight: 700;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .3px;
            margin-bottom: 2px;
        }

        .cp-hist-color {
            display: inline-block;
            width: 11px;
            height: 11px;
            border-radius: 50%;
            margin-right: 4px;
            vertical-align: -1px;
            border: 1px solid rgba(0, 0, 0, .15);
        }

        @media (max-width: 700px) {
            .cp-hist-comparar {
                grid-template-columns: minmax(0, 1fr);
            }
        }
    </style>
</head>

<body>
    <div class="mx-page">
        <div class="mx-migas">Configuración &rsaquo; <b>Competencias</b></div>
        <h1 class="mx-titulo">Competencias y Niveles</h1>
        <p class="mx-subtitulo">Configura el diccionario de competencias por nivel, y el nivel que corresponde a cada puesto.</p>

        <div class="mx-indicadores">
            <div class="mx-indicador">
                <div class="mx-indicador-icono"><i class="fa fa-book"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Competencias activas</div>
                    <div class="mx-indicador-valor" id="indActivas">0</div>
                    <div class="mx-indicador-pie">de <span id="indTotal">0</span> competencias</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono"><i class="fa fa-signal"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Niveles configurados</div>
                    <div class="mx-indicador-valor" id="indNiveles">0</div>
                    <div class="mx-indicador-pie"><span id="indPuestosConNivel">0</span> de <span id="indPuestos">0</span> puestos con nivel</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono verde"><i class="fa fa-users"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Colaboradores con nivel asignado</div>
                    <div class="mx-indicador-valor"><span id="indConNivel">0</span> <span class="mx-tendencia" id="indConNivelPct">0%</span></div>
                    <div class="mx-indicador-pie">de <span id="indColaboradores">0</span> colaboradores activos</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono ambar"><i class="fa fa-clock-o"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta" data-tip="Último cambio registrado en el diccionario, los niveles de competencias, los niveles o la asignación de nivel por puesto, y quién lo hizo.">Última actualización <i class="fa fa-question-circle-o mx-texto-tenue"></i></div>
                    <div class="mx-indicador-valor texto" id="indUltima">-</div>
                    <div class="mx-indicador-pie"><span id="indUltimoUsuario">&nbsp;</span> <button type="button" class="mx-enlace" onclick="verHistorial()">Ver historial</button></div>
                </div>
            </div>
        </div>

        <div class="mx-acciones">
            <button type="button" class="mx-btn primario" onclick="nuevaCompetencia()"><i class="fa fa-plus"></i> Nueva competencia</button>
            <button type="button" class="mx-btn" onclick="exportarDiccionario()" id="btnExportar"><i class="fa fa-file-excel-o"></i> Exportar diccionario</button>
        </div>

        <div class="mx-tarjeta sin-relleno">
            <div class="mx-pestanas" id="pestanasCompetencia" role="tablist">
                <button type="button" class="mx-pestana activa" data-panel="panelDiccionario" role="tab" aria-selected="true"><i class="fa fa-book"></i> Diccionario de competencias</button>
                <button type="button" class="mx-pestana" data-panel="panelNiveles" role="tab" aria-selected="false"><i class="fa fa-signal"></i> Niveles de competencias</button>
                <button type="button" class="mx-pestana" data-panel="panelCategorias" role="tab" aria-selected="false"><i class="fa fa-tags"></i> Niveles y jerarquía</button>
                <button type="button" class="mx-pestana" data-panel="panelAsignacion" role="tab" aria-selected="false"><i class="fa fa-sitemap"></i> Asignación por puesto</button>
                <button type="button" class="mx-pestana" data-panel="panelHistorial" role="tab" aria-selected="false"><i class="fa fa-history"></i> Historial de cambios</button>
            </div>

            <!-- Diccionario -->
            <div class="mx-panel-pestana activo" id="panelDiccionario" data-grupo="pestanasCompetencia" role="tabpanel">
                <div class="mx-filtros">
                    <div class="mx-buscador">
                        <i class="fa fa-search"></i>
                        <input type="search" class="mx-control" id="txtBuscarCompetencia" placeholder="Buscar competencia..." aria-label="Buscar competencia">
                    </div>
                    <select class="mx-control" id="cboFiltroCategoria" aria-label="Tipo de competencia"></select>
                    <select class="mx-control" id="cboFiltroEstadoCompetencia" aria-label="Estado">
                        <option value="1">Activas</option>
                        <option value="0">Inactivas</option>
                        <option value="">Todos los estados</option>
                    </select>
                </div>
                <div class="mx-distribucion" style="padding: 12px; grid-template-columns: minmax(0, 1fr) 340px;">
                    <div class="cp-tabla-wrap">
                        <table class="mx-tabla cp-diccionario" id="tablaDiccionario">
                            <thead></thead>
                            <tbody></tbody>
                        </table>
                        <div class="mx-tabla-pie" id="paginadorDiccionario"></div>
                    </div>
                    <div class="mx-tarjeta cp-detalle" id="panelDetalle">
                        <div class="mx-vacio"><i class="fa fa-info-circle"></i>Seleccione una competencia para ver su detalle.</div>
                    </div>
                </div>
            </div>

            <!-- Niveles -->
            <div class="mx-panel-pestana" id="panelNiveles" data-grupo="pestanasCompetencia" role="tabpanel">
                <div class="mx-aviso" style="margin: 16px 16px 0;">
                    <i class="fa fa-info-circle"></i>
                    <div><b>El nivel de competencias lo define el nivel del puesto</b>Cada nivel tiene su nivel de competencias (pestaña "Niveles y jerarquía"); el puesto y sus colaboradores lo toman de él.</div>
                </div>
                <div class="cp-tarjetas" id="listaNiveles"></div>
            </div>

            <!-- Niveles y jerarquía (tabla categoria) -->
            <div class="mx-panel-pestana" id="panelCategorias" data-grupo="pestanasCompetencia" role="tabpanel">
                <div class="mx-filtros">
                    <span class="mx-texto-tenue" style="flex: 1; align-self: center;">Cada nivel define el nivel de competencias de sus puestos y su jerarquía en las evaluaciones. El nivel de cada puesto se asigna en "Asignación por puesto".</span>
                    <button type="button" class="mx-btn primario chico" onclick="nuevaCategoria()"><i class="fa fa-plus"></i> Nuevo nivel</button>
                </div>
                <div class="table-responsive">
                    <table class="mx-tabla" id="tablaCategorias">
                        <thead>
                            <tr>
                                <th>Nivel</th>
                                <th>Nivel de competencias</th>
                                <th>Jerarquía en evaluaciones</th>
                                <th style="width: 90px;">Puestos</th>
                                <th style="width: 110px;">Colaboradores</th>
                                <th style="width: 110px;">Evaluaciones</th>
                                <th style="width: 90px;">Estado</th>
                                <th style="width: 120px;">Acciones</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>

            <!-- Asignación por puesto -->
            <div class="mx-panel-pestana" id="panelAsignacion" data-grupo="pestanasCompetencia" role="tabpanel">
                <!-- Posiciones estratégicas: solo Talento Humano (POSICIONES_ESTRATEGICAS_PERFILES); el colaborador y su jefe no lo ven -->
                <div class="mx-oculto" id="seccionPosiciones">
                    <div class="cp-posiciones">
                        <span class="cp-posiciones-titulo" data-tip="Sus colaboradores se filtran con &quot;Posiciones estratégicas&quot; en el Tablero de seguimiento, el Reporte y el Gráfico Talento Humano. El colaborador y su jefe no ven la marca."><i class="fa fa-star"></i> Posiciones estratégicas <i class="fa fa-question-circle-o mx-texto-tenue"></i></span>
                        <span class="mx-chip violeta" id="lblPosicionesMarcadas">0 puestos marcados</span>
                        <div class="cp-posiciones-acciones">
                            <button type="button" class="mx-btn chico" id="btnExportarPosiciones" onclick="exportarPosiciones()" data-tip="Descarga los puestos activos con la columna Posición estratégica (SÍ / NO) para completarla e importarla"><i class="fa fa-file-excel-o"></i> Exportar puestos</button>
                            <button type="button" class="mx-btn chico" id="btnImportarPosiciones" onclick="elegirArchivoPosiciones()" data-tip="Importa el Excel exportado: solo cambian los puestos del archivo"><i class="fa fa-upload"></i> Importar puestos</button>
                        </div>
                        <input type="file" id="filePosiciones" accept=".xlsx,.xls" style="display: none;">
                    </div>
                    <div id="resultadoPosiciones"></div>
                </div>
                <div class="mx-filtros">
                    <div class="mx-buscador">
                        <i class="fa fa-search"></i>
                        <input type="search" class="mx-control" id="txtBuscarPuesto" placeholder="Buscar puesto o empresa..." aria-label="Buscar puesto">
                    </div>
                    <select class="mx-control" id="cboFiltroEmpresaPuesto" aria-label="Empresa"></select>
                    <select class="mx-control" id="cboFiltroNivelPuesto" aria-label="Nivel de competencias"></select>
                    <select class="mx-control" id="cboFiltroCategoriaPuesto" aria-label="Nivel del puesto"></select>
                    <div class="cp-filtro-posicion mx-oculto" id="filtroPosicionPuesto">
                        <select class="mx-control" id="cboFiltroPosicionPuesto" aria-label="Posición estratégica">
                            <option value="">Todas las posiciones</option>
                            <option value="1">Solo posiciones estratégicas</option>
                            <option value="0">No estratégicas</option>
                        </select>
                    </div>
                </div>
                <div class="cp-barra-masiva" id="barraMasiva">
                    <b><span id="lblSeleccionados">0</span> puestos seleccionados</b>
                    <span>Asignar nivel:</span>
                    <select id="cboCategoriaMasiva" aria-label="Nivel a asignar"></select>
                    <button type="button" class="mx-btn primario chico" id="btnAsignarCategoriaMasivo" onclick="asignarCategoriaSeleccionados()"><i class="fa fa-check"></i> Aplicar</button>
                    <span class="cp-separador mx-oculto cp-posicion-masiva"></span>
                    <button type="button" class="mx-btn chico mx-oculto cp-posicion-masiva" id="btnMarcarPosiciones" onclick="marcarSeleccionados(1)"><i class="fa fa-star"></i> Marcar posición estratégica</button>
                    <button type="button" class="mx-btn chico neutro mx-oculto cp-posicion-masiva" id="btnDesmarcarPosiciones" onclick="marcarSeleccionados(0)"><i class="fa fa-star-o"></i> Quitar marca</button>
                    <button type="button" class="mx-enlace" onclick="limpiarSeleccion()">Quitar selección</button>
                </div>
                <div class="table-responsive">
                    <table class="mx-tabla" id="tablaPuestos">
                        <thead>
                            <tr>
                                <th style="width: 30px;"><input type="checkbox" id="chkTodosPuestos" aria-label="Seleccionar todos"></th>
                                <th>Puesto</th>
                                <th style="width: 230px;">Nivel</th>
                                <th style="width: 110px;">Colaboradores</th>
                                <th style="width: 230px;">Nivel de competencias</th>
                                <th style="width: 170px;">Posición estratégica</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>

            <!-- Historial de cambios -->
            <div class="mx-panel-pestana" id="panelHistorial" data-grupo="pestanasCompetencia" role="tabpanel">
                <div class="mx-filtros">
                    <div class="mx-buscador">
                        <i class="fa fa-search"></i>
                        <input type="search" class="mx-control" id="txtBuscarHistorial" placeholder="Buscar por competencia, nivel o puesto..." aria-label="Buscar en el historial">
                    </div>
                    <select class="mx-control" id="cboHistorialEntidad" aria-label="Tipo de elemento"></select>
                    <select class="mx-control" id="cboHistorialUsuario" aria-label="Usuario"></select>
                    <div class="cp-filtro-fecha"><input type="text" class="mx-control" id="txtHistorialDesde" placeholder="Desde" aria-label="Desde (dd/mm/aaaa)" autocomplete="off"></div>
                    <div class="cp-filtro-fecha"><input type="text" class="mx-control" id="txtHistorialHasta" placeholder="Hasta" aria-label="Hasta (dd/mm/aaaa)" autocomplete="off"></div>
                    <button type="button" class="mx-enlace" onclick="limpiarFiltrosHistorial()">Limpiar filtros</button>
                </div>
                <div class="mx-aviso" style="margin: 16px 16px 0;">
                    <i class="fa fa-info-circle"></i>
                    <div><b>Quién cambió qué y cuándo</b>Cada cambio del diccionario, los niveles de competencias, los niveles y el nivel de los puestos queda registrado con su usuario, la fecha y los valores antes y después. Las ediciones que no cambian nada no se registran.</div>
                </div>
                <ul class="cp-hist" id="listaHistorial"></ul>
                <div class="mx-tabla-pie" id="paginadorHistorial"></div>
            </div>
        </div>
    </div>

    <!-- Historial de un elemento -->
    <div id="modalHistorialElemento" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalHistorialElemento">
        <div class="modal-dialog" style="width: 760px; max-width: 95%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalHistorialElemento"><i class="fa fa-history"></i> <span>Historial de cambios</span></h4>
                </div>
                <div class="modal-body" style="padding: 0;">
                    <ul class="cp-hist" id="listaHistorialElemento"></ul>
                    <div class="mx-tabla-pie" id="paginadorHistorialElemento"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Competencia -->
    <div id="modalCompetencia" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalCompetencia">
        <div class="modal-dialog" style="width: 860px; max-width: 95%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalCompetencia"><i class="fa fa-book"></i> <span>Nueva competencia</span></h4>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-12 mx-campo">
                            <label for="txtNombreCompetencia">Competencia <span class="mx-requerido">*</span></label>
                            <input type="text" class="mx-control" id="txtNombreCompetencia" maxlength="200" autocomplete="off">
                            <!-- Puntos: dato heredado que no interviene en ningún cálculo; se conserva oculto -->
                            <input type="hidden" id="txtPuntos">
                        </div>
                        <div class="col-md-12 mx-campo">
                            <label for="cboCategoria">Tipo de competencia</label>
                            <select id="cboCategoria"></select>
                        </div>
                        <div class="col-md-12 mx-campo">
                            <label for="txtDefinicion">Definición</label>
                            <textarea class="mx-control" id="txtDefinicion" maxlength="800" rows="3"></textarea>
                            <div class="mx-ayuda"><span>&nbsp;</span><span id="cntDefinicion">0/800</span></div>
                        </div>
                    </div>
                    <div class="cp-seccion" style="margin-top: 0;">Comportamientos por nivel</div>
                    <div class="row cp-niveles-form" id="camposNiveles"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="mx-btn primario" id="btnGuardarCompetencia" onclick="guardarCompetencia()"><i class="fa fa-save"></i> Guardar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Nivel -->
    <div id="modalNivel" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalNivel">
        <div class="modal-dialog" style="width: 520px; max-width: 95%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalNivel"><i class="fa fa-signal"></i> <span>Editar nivel de competencias</span></h4>
                </div>
                <div class="modal-body">
                    <div class="mx-campo">
                        <label for="txtNivelNombre">Puestos a los que aplica <span class="mx-requerido">*</span></label>
                        <input type="text" class="mx-control" id="txtNivelNombre" maxlength="150">
                    </div>
                    <div class="row">
                        <div class="col-sm-6 mx-campo">
                            <label for="txtNivelGrado">Grado <span class="mx-requerido">*</span></label>
                            <input type="text" class="mx-control" id="txtNivelGrado" maxlength="60">
                        </div>
                        <div class="col-sm-6 mx-campo">
                            <label for="txtNivelVerbo">Verbo clave</label>
                            <input type="text" class="mx-control" id="txtNivelVerbo" maxlength="60">
                        </div>
                    </div>
                    <div class="mx-campo">
                        <label for="txtNivelDescripcion">Descripción</label>
                        <textarea class="mx-control" id="txtNivelDescripcion" maxlength="500" rows="3"></textarea>
                    </div>
                    <div class="mx-campo">
                        <label for="txtNivelColor">Color en la evaluación de competencias</label>
                        <input type="color" class="mx-control" id="txtNivelColor" style="max-width: 120px; height: 38px; padding: 4px;">
                        <div class="mx-ayuda"><span>Los niveles activos son la escala con que el jefe y el evaluador asignado califican cada competencia.</span></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="mx-btn primario" id="btnGuardarNivel" onclick="guardarNivel()"><i class="fa fa-save"></i> Guardar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Nivel (tabla categoria) -->
    <div id="modalCategoria" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalCategoria">
        <div class="modal-dialog" style="width: 520px; max-width: 95%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalCategoria"><i class="fa fa-tags"></i> <span>Nuevo nivel</span></h4>
                </div>
                <div class="modal-body">
                    <div class="mx-campo">
                        <label for="txtCategoriaNombre">Nombre <span class="mx-requerido">*</span></label>
                        <input type="text" class="mx-control" id="txtCategoriaNombre" maxlength="100" autocomplete="off">
                    </div>
                    <div class="mx-campo">
                        <label for="cboCategoriaNivel">Nivel de competencias <span class="mx-requerido">*</span></label>
                        <select id="cboCategoriaNivel"></select>
                        <div class="mx-ayuda"><span id="lblCategoriaImpacto">&nbsp;</span></div>
                    </div>
                    <div class="mx-campo">
                        <label for="cboCategoriaJerarquia">Jerarquía en las evaluaciones <span class="mx-requerido">*</span></label>
                        <select id="cboCategoriaJerarquia"></select>
                        <div class="mx-ayuda"><span id="lblCategoriaJerarquia">Define quién evalúa a quién: un colaborador evalúa como jefe a los niveles de menor jerarquía.</span></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="mx-btn primario" id="btnGuardarCategoria" onclick="guardarCategoria()"><i class="fa fa-save"></i> Guardar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="vistas/com/Competencia/competencia.js"></script>
</body>

</html>
