<html lang="es">

<head>
    <link href="vistas/com/Pdi/pdi.css" rel="stylesheet" />
    <script>
        altura();
    </script>
</head>

<body>
    <div class="mx-page">
        <div class="mx-migas">PDI &rsaquo; <b>Seguimiento PDI</b></div>
        <div class="pd-cabecera">
            <div>
                <h1 class="mx-titulo">Seguimiento del PDI</h1>
                <p class="mx-subtitulo" id="lblSubtitulo">Estado del plan de desarrollo de los colaboradores elegibles (solo consulta).</p>
            </div>
            <div class="pd-disponible" id="lblDisponible"></div>
        </div>

        <div class="mx-indicadores">
            <div class="mx-indicador">
                <div class="mx-indicador-icono violeta"><i class="fa fa-users"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Colaboradores elegibles</div>
                    <div class="mx-indicador-valor" id="indElegibles">0</div>
                    <div class="mx-indicador-pie"><span id="indSinPlan">0</span> aún sin plan</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono ambar"><i class="fa fa-clock-o"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Planes por aprobar</div>
                    <div class="mx-indicador-valor" id="indPorAprobar">0</div>
                    <div class="mx-indicador-pie"><span id="indBorradores">0</span> en borrador · <span id="indRevision">0</span> en Talento Humano</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono"><i class="fa fa-list-alt"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">PDI vigentes</div>
                    <div class="mx-indicador-valor" id="indVigentes">0</div>
                    <div class="mx-indicador-pie"><span id="indPendientes">0</span> con seguimiento pendiente</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono verde"><i class="fa fa-bar-chart"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Cumplimiento promedio</div>
                    <div class="mx-indicador-valor" id="indCumplimiento">-</div>
                    <div class="mx-indicador-pie"><span id="indCerrados">0</span> planes cerrados</div>
                </div>
            </div>
        </div>

        <div class="mx-acciones pd-barra">
            <button type="button" class="mx-btn" id="btnExportar" onclick="exportarExcel()"><i class="fa fa-download"></i> Exportar</button>
            <div class="pd-barra-periodo"><select class="mx-control" id="cboPeriodo" aria-label="Período"></select></div>
        </div>

        <div id="avisoPeriodo"></div>

        <section class="mx-tarjeta sin-relleno">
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
                <label class="mx-casilla" style="align-self: center; margin: 0;"><input type="checkbox" id="chkPendientes"> Solo con seguimiento pendiente</label>
                <label class="mx-casilla" style="align-self: center; margin: 0;"><input type="checkbox" id="chkPerdida"> Solo perdió clasificación</label>
            </div>
            <div id="avisoPerdida" class="pd-aviso-lista"></div>
            <div class="table-responsive">
                <table id="tablaSeguimiento" class="mx-tabla mx-tabla-movil">
                    <thead>
                        <tr>
                            <th>Colaborador</th>
                            <th>Puesto / Área</th>
                            <th>Líder directo</th>
                            <th>Resultado</th>
                            <th>Estado del PDI</th>
                            <th>Aprobaciones</th>
                            <th>Avance</th>
                            <th>Seguimiento</th>
                            <th style="width: 70px;">Ver</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </section>
    </div>

    <!-- Seguimientos registrados del plan: avance de cada actividad y evidencias -->
    <div id="modalSeguimientos" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalSeguimientos">
        <div class="modal-dialog" style="width: 640px; max-width: 95%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalSeguimientos"><i class="fa fa-line-chart"></i> Seguimientos del PDI</h4>
                </div>
                <div class="modal-body">
                    <p class="mx-texto-tenue" id="lblPlanSeguimientos"></p>
                    <div class="pd-seguimientos" id="listaSeguimientos"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="vistas/com/Pdi/pdi_comun.js"></script>
    <script src="vistas/com/Pdi/seguimiento.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
</body>

</html>
