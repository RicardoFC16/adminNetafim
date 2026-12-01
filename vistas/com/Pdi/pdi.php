<html lang="es">

<head>
    <link href="vistas/com/Pdi/pdi.css" rel="stylesheet" />
    <script>
        altura();
    </script>
</head>

<body>
    <div class="mx-page">
        <div class="mx-migas">Inicio &rsaquo; <b>PDI 70-20-10</b></div>
        <div class="pd-cabecera">
            <div>
                <h1 class="mx-titulo">Plan de Desarrollo Individual (PDI 70-20-10)</h1>
                <p class="mx-subtitulo">Diseña, aprueba y realiza seguimiento a los planes de desarrollo de colaboradores elegibles.</p>
            </div>
            <div class="pd-disponible" id="lblDisponible"></div>
        </div>

        <div class="mx-indicadores">
            <div class="mx-indicador">
                <div class="mx-indicador-icono"><i class="fa fa-list-alt"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">PDI activos</div>
                    <div class="mx-indicador-valor" id="indActivos">0</div>
                    <div class="mx-indicador-pie">de <span id="indElegibles">0</span> colaboradores elegibles</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono violeta"><i class="fa fa-users"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Colaboradores elegibles</div>
                    <div class="mx-indicador-valor" id="indElegibles2">0</div>
                    <div class="mx-indicador-pie" id="lblCiclo">para el período</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono ambar"><i class="fa fa-clock-o"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Con seguimiento pendiente</div>
                    <div class="mx-indicador-valor" id="indPendientes">0</div>
                    <div class="mx-indicador-pie">planes vigentes fuera del plazo de seguimiento</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono verde"><i class="fa fa-bar-chart"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Cumplimiento promedio</div>
                    <div class="mx-indicador-valor" id="indCumplimiento">-</div>
                    <div class="mx-indicador-pie">de avance en planes activos</div>
                </div>
            </div>
        </div>

        <div class="mx-acciones pd-barra">
            <button type="button" class="mx-btn pd-btn-destacado" id="btnAprobar" onclick="aprobarPlan()"><i class="fa fa-check-circle-o"></i> Aprobar plan</button>
            <button type="button" class="mx-btn pd-btn-destacado" id="btnSeguimiento" onclick="abrirSeguimiento()"><i class="fa fa-pencil-square-o"></i> Registrar seguimiento</button>
            <button type="button" class="mx-btn" id="btnFormatoPdf" onclick="descargarFormato('PDF')" data-tip="Formato del PDI abierto en PDF"><i class="fa fa-file-pdf-o"></i> PDI en PDF</button>
            <button type="button" class="mx-btn" id="btnFormatoExcel" onclick="descargarFormato('EXCEL')" data-tip="Formato del PDI abierto en Excel"><i class="fa fa-file-excel-o"></i> PDI en Excel</button>
            <button type="button" class="mx-btn" id="btnExportar" onclick="exportarExcel()"><i class="fa fa-download"></i> Exportar</button>
            <div class="pd-barra-periodo"><select class="mx-control" id="cboPeriodo" aria-label="Período"></select></div>
        </div>

        <div id="avisoPeriodo"></div>

        <!-- Espacio del plan: solo se muestra al abrir o registrar el plan de un colaborador -->
        <div class="pd-espacio" id="espacioPlan" style="display: none;">
            <div>
                <section class="mx-tarjeta" id="tarjetaPlan">
                    <div id="planContenido">
                        <div class="pd-totales">
                            <div class="pd-total"><div><b>Peso total del PDI</b>La suma de los pesos debe ser 100%.</div><span class="pd-total-valor" id="lblPesoTotal">0%</span></div>
                            <div class="pd-total"><div><b>Estado general del PDI</b><span id="lblEstadoPlan"></span></div>
                                <div class="mx-progreso"><span id="barraAvance" style="width: 0;"></span></div><b id="lblAvance">0%</b></div>
                        </div>
                        <div class="pd-aprobaciones" id="aprobaciones"></div>
                        <div id="avisoFlujo"></div>

                        <h2 class="pd-tarjeta-titulo">Información del colaborador</h2>
                        <div id="datosColaborador"></div>

                        <div id="dimensiones"></div>

                        <div class="pd-pie-plan">
                            <button type="button" class="mx-btn neutro" onclick="cancelarPlan()">Cancelar</button>
                            <button type="button" class="mx-btn peligro" id="btnEliminar" onclick="eliminarBorrador()"><i class="fa fa-trash-o"></i> Eliminar borrador</button>
                            <button type="button" class="mx-btn" id="btnReabrir" onclick="reabrirPlan()"><i class="fa fa-undo"></i> Volver a editar</button>
                            <button type="button" class="mx-btn" id="btnCerrarPdi" onclick="abrirCierre()"><i class="fa fa-flag-checkered"></i> Cerrar PDI</button>
                            <span class="pd-espaciador"></span>
                            <button type="button" class="mx-btn" id="btnGuardarBorrador" onclick="guardarPlan(false)"><i class="fa fa-save"></i> Guardar borrador</button>
                            <button type="button" class="mx-btn primario" id="btnRegistrar" onclick="guardarPlan(true)"><i class="fa fa-paper-plane"></i> Enviar a Talento Humano</button>
                        </div>
                    </div>
                </section>

            </div>

            <aside>
                <section class="mx-tarjeta">
                    <h3 class="pd-tarjeta-titulo">Seguimiento del PDI</h3>
                    <div id="graficoAvance"></div>
                </section>
                <section class="mx-tarjeta">
                    <h3 class="pd-tarjeta-titulo">Seguimientos registrados <span id="lblTotalSeguimientos" style="margin-left: auto;"></span></h3>
                    <div class="pd-seguimientos" id="listaSeguimientos"></div>
                </section>
                <section class="mx-tarjeta">
                    <h3 class="pd-tarjeta-titulo">Historial del PDI <span id="lblTotalHistorial" style="margin-left: auto;"></span></h3>
                    <ul class="pd-historial" id="listaHistorial"></ul>
                </section>
                <section class="mx-tarjeta">
                    <h3 class="pd-tarjeta-titulo">Recordatorios</h3>
                    <div class="pd-recordatorios" id="listaRecordatorios"></div>
                </section>
                <section class="mx-tarjeta">
                    <h3 class="pd-tarjeta-titulo">Documentos del PDI</h3>
                    <div id="listaDocumentos"></div>
                </section>
            </aside>
        </div>

        <!-- Colaboradores elegibles -->
        <section class="mx-tarjeta sin-relleno">
            <h2 class="pd-tarjeta-titulo" style="padding: 14px 16px 0;"><i class="fa fa-users"></i> Colaboradores elegibles</h2>
            <p class="mx-texto-tenue pd-ayuda-lista">Use <b>Abrir</b> o <b>Registrar plan</b> para trabajar el PDI de un colaborador.</p>
            <div class="mx-filtros">
                <div class="mx-buscador">
                    <i class="fa fa-search"></i>
                    <input type="search" class="mx-control" id="txtBuscar" placeholder="Buscar por nombre, documento, puesto, área o líder..." aria-label="Buscar">
                </div>
                <select class="mx-control" id="cboFiltroEstado" aria-label="Estado del PDI"></select>
                <div class="pd-filtro-rango" role="group" aria-label="Avance del plan">
                    <span>Avance</span>
                    <input type="number" class="mx-control" id="txtAvanceDesde" min="0" max="100" step="1" placeholder="0" aria-label="Avance desde (%)">
                    <span>a</span>
                    <input type="number" class="mx-control" id="txtAvanceHasta" min="0" max="100" step="1" placeholder="100" aria-label="Avance hasta (%)">
                    <span>%</span>
                </div>
            </div>
            <div id="avisoPerdida" class="pd-aviso-lista"></div>
            <div class="table-responsive">
                <table id="tablaColaboradores" class="mx-tabla mx-tabla-movil">
                    <thead>
                        <tr>
                            <th>Colaborador</th>
                            <th>Puesto / Área</th>
                            <th>Líder directo</th>
                            <th>Resultado</th>
                            <th>Estado del PDI</th>
                            <th>Avance</th>
                            <th style="width: 120px;">Acciones</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </section>
    </div>

    <!-- Registrar seguimiento -->
    <div id="modalSeguimiento" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalSeguimiento">
        <div class="modal-dialog" style="width: 980px; max-width: 96%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalSeguimiento"><i class="fa fa-pencil-square-o"></i> Registrar seguimiento</h4>
                </div>
                <div class="modal-body">
                    <div class="mx-columnas-2">
                        <div class="mx-campo">
                            <label for="txtFechaSeguimiento">Fecha del seguimiento <span class="mx-requerido">*</span></label>
                            <input type="text" class="mx-control" id="txtFechaSeguimiento" placeholder="dd/mm/aaaa" autocomplete="off">
                        </div>
                        <div class="mx-campo">
                            <label>Plazo de seguimiento</label>
                            <div class="pd-plazo" id="lblPlazoSeguimiento"></div>
                        </div>
                    </div>
                    <h3 class="pd-tarjeta-titulo" style="font-size: 13.5px;">Avance de cada actividad</h3>
                    <div id="seguimientoActividades"></div>
                    <div class="mx-campo mx-mt">
                        <label for="txtComentarioSeguimiento">Comentario del seguimiento</label>
                        <textarea class="mx-control" id="txtComentarioSeguimiento" maxlength="1000" rows="2" placeholder="Logros, dificultades y acuerdos de la revisión"></textarea>
                    </div>
                    <h3 class="pd-tarjeta-titulo" style="font-size: 13.5px;">Evidencias</h3>
                    <div id="evidenciasSeguimiento"></div>
                    <div class="mx-flex" style="gap: 8px; flex-wrap: wrap;">
                        <select class="mx-control" id="cboEvidenciaActividad" style="flex: 1 1 260px;" aria-label="Actividad de la evidencia"></select>
                        <label class="mx-btn chico" style="margin: 0;"><i class="fa fa-paperclip"></i> Adjuntar archivo
                            <input type="file" id="fileEvidencia" style="display: none;"></label>
                    </div>
                    <div class="mx-ayuda"><span id="lblFormatosEvidencia"></span></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="mx-btn primario" id="btnGuardarSeguimiento" onclick="guardarSeguimiento()"><i class="fa fa-save"></i> Registrar seguimiento</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Revisión de Talento Humano / cierre -->
    <div id="modalTexto" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalTexto">
        <div class="modal-dialog" style="width: 560px; max-width: 95%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalTexto"></h4>
                </div>
                <div class="modal-body">
                    <p class="mx-texto-tenue" id="lblModalTexto"></p>
                    <div class="mx-campo">
                        <label for="txtModalTexto" id="lblCampoTexto">Comentario</label>
                        <textarea class="mx-control" id="txtModalTexto" maxlength="1000" rows="4"></textarea>
                    </div>
                </div>
                <div class="modal-footer" id="pieModalTexto"></div>
            </div>
        </div>
    </div>

    <!-- Evidencias de una actividad -->
    <div id="modalEvidencias" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalEvidencias">
        <div class="modal-dialog" style="width: 560px; max-width: 95%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalEvidencias"><i class="fa fa-paperclip"></i> Evidencias</h4>
                </div>
                <div class="modal-body">
                    <p class="mx-texto-tenue" id="lblActividadEvidencias"></p>
                    <div id="avisoEvidencias"></div>
                    <div id="listaEvidencias"></div>
                    <label class="mx-btn chico mx-mt" id="btnAdjuntarEvidencia" style="margin-bottom: 0;"><i class="fa fa-upload"></i> Cargar evidencia
                        <input type="file" id="fileEvidenciaSuelta" style="display: none;"></label>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <datalist id="listaCompetencias"></datalist>

    <script src="vistas/com/Pdi/pdi_comun.js"></script>
    <script src="vistas/com/Pdi/pdi.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
</body>

</html>
