<html lang="es">

<head>
    <link href="vistas/com/Feedback/feedback.css" rel="stylesheet" />
    <script>
        altura();
    </script>
</head>

<body>
    <div class="mx-page">
        <div class="mx-migas">Inicio &rsaquo; Feedback &rsaquo; <b>Reporte de feedback</b></div>
        <h1 class="mx-titulo">Reporte de feedback</h1>
        <p class="mx-subtitulo">Avance y resultados del feedback del período por empresa, área y líder (Talento Humano).</p>

        <div class="mx-indicadores">
            <div class="mx-indicador">
                <div class="mx-indicador-icono"><i class="fa fa-paper-plane"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Feedback entregados <i class="fa fa-info-circle" data-tip="Colaboradores cuyo líder ya les envió el feedback (enviado, visto o con lectura confirmada). El porcentaje es sobre todos los colaboradores del reporte: registro de participantes del período y quienes ya tienen feedback, con los filtros elegidos."></i></div>
                    <div class="mx-indicador-valor"><span id="indEntregados">0</span> <span class="mx-tendencia" id="indPctEntregados">0%</span></div>
                    <div class="mx-indicador-pie">de <span id="indTotal">0</span> colaboradores</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono verde"><i class="fa fa-check-circle"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Lectura confirmada <i class="fa fa-info-circle" data-tip="Feedback cuya lectura confirmó el colaborador en Mi feedback. El porcentaje es sobre los feedback entregados."></i></div>
                    <div class="mx-indicador-valor"><span id="indConfirmados">0</span> <span class="mx-tendencia" id="indPctConfirmados">0%</span></div>
                    <div class="mx-indicador-pie"><span id="indSinConfirmar">0</span> entregados aún sin confirmar</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono ambar"><i class="fa fa-clock-o"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Pendientes por jefe <i class="fa fa-info-circle" data-tip="Feedback que los jefes aún deben hacer: colaboradores sin iniciar (ya pueden recibir feedback) y feedback en borrador. El porcentaje es sobre los colaboradores que ya pueden recibir feedback; no incluye a quienes aún tienen la evaluación del período pendiente."></i></div>
                    <div class="mx-indicador-valor"><span id="indPendientes">0</span> <span class="mx-tendencia ambar" id="indPctPendientes">0%</span></div>
                    <div class="mx-indicador-pie"><span id="indSinIniciar">0</span> sin iniciar · <span id="indBorradores">0</span> en borrador · <span id="indEvaluacionPendiente">0</span> con evaluación pendiente</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono violeta"><i class="fa fa-hourglass-half"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Días hasta confirmar <i class="fa fa-info-circle" data-tip="Promedio de días entre el envío del feedback y la lectura confirmada por el colaborador. Avisos por correo: el aviso al enviar el feedback y los recordatorios para confirmar la lectura."></i></div>
                    <div class="mx-indicador-valor" id="indDias">-</div>
                    <div class="mx-indicador-pie"><span id="indAvisos">0</span> avisos por correo · <span id="indComentarios">0</span> con comentario</div>
                </div>
            </div>
        </div>

        <div class="mx-acciones fb-barra">
            <button type="button" class="mx-btn" id="btnExportar" onclick="exportarExcel()"><i class="fa fa-download"></i> Exportar Excel</button>
            <div class="fb-barra-periodo"><select class="mx-control" id="cboPeriodo" aria-label="Período"></select></div>
        </div>

        <div id="avisoPeriodo"></div>

        <section class="mx-tarjeta sin-relleno">
            <div class="mx-filtros">
                <select class="mx-control fbr-filtro" id="cboEmpresa" aria-label="Empresa"></select>
                <select class="mx-control fbr-filtro" id="cboArea" aria-label="Área"></select>
                <select class="mx-control fbr-filtro" id="cboLider" aria-label="Líder directo"></select>
                <select class="mx-control fbr-filtro" id="cboEstado" aria-label="Estado"></select>
                <button type="button" class="mx-enlace" id="btnQuitarFiltros" onclick="quitarFiltros()" style="display: none;"><i class="fa fa-times"></i> Quitar filtros</button>
            </div>
            <div class="fbr-estados" id="distribucionEstados"></div>
        </section>

        <section class="mx-tarjeta sin-relleno">
            <div class="mx-pestanas" id="pestanasReporte" role="tablist">
                <button type="button" class="mx-pestana activa" data-panel="panelLideres" role="tab" aria-selected="true"><i class="fa fa-user"></i> Por líder</button>
                <button type="button" class="mx-pestana" data-panel="panelAreas" role="tab" aria-selected="false"><i class="fa fa-sitemap"></i> Por área</button>
                <button type="button" class="mx-pestana" data-panel="panelPreguntas" role="tab" aria-selected="false"><i class="fa fa-question-circle"></i> Resultados de las preguntas</button>
                <button type="button" class="mx-pestana" data-panel="panelDetalle" role="tab" aria-selected="false"><i class="fa fa-list"></i> Detalle por colaborador</button>
            </div>

            <!-- Por líder: avance de cada líder con sus colaboradores, de más a menos pendientes -->
            <div class="mx-panel-pestana activo" id="panelLideres" data-grupo="pestanasReporte" role="tabpanel">
                <div class="table-responsive">
                    <table id="tablaLideres" class="mx-tabla mx-tabla-movil">
                        <thead>
                            <tr>
                                <th>Líder directo</th>
                                <th style="width: 110px;">Colaboradores</th>
                                <th style="width: 110px;">Pendientes</th>
                                <th style="width: 110px;">Entregados</th>
                                <th style="width: 120px;">Confirmados</th>
                                <th style="width: 190px;">Avance</th>
                                <th style="width: 110px;">Días a confirmar</th>
                                <th style="width: 60px;">Filtrar</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>

            <!-- Por área -->
            <div class="mx-panel-pestana" id="panelAreas" data-grupo="pestanasReporte" role="tabpanel">
                <div class="table-responsive">
                    <table id="tablaAreas" class="mx-tabla mx-tabla-movil">
                        <thead>
                            <tr>
                                <th>Área</th>
                                <th style="width: 110px;">Colaboradores</th>
                                <th style="width: 110px;">Pendientes</th>
                                <th style="width: 110px;">Entregados</th>
                                <th style="width: 120px;">Confirmados</th>
                                <th style="width: 190px;">Avance</th>
                                <th style="width: 110px;">Días a confirmar</th>
                                <th style="width: 60px;">Filtrar</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>

            <!-- Resultados de las preguntas de los feedback entregados -->
            <div class="mx-panel-pestana" id="panelPreguntas" data-grupo="pestanasReporte" role="tabpanel">
                <p class="mx-texto-tenue fbr-nota"><i class="fa fa-info-circle"></i> Respuestas de los feedback entregados (enviados, vistos o con lectura confirmada) con los filtros elegidos. Las respuestas de texto libre están en el Excel (hoja Detalle).</p>
                <div class="fbr-preguntas" id="listaPreguntas"></div>
            </div>

            <!-- Detalle por colaborador -->
            <div class="mx-panel-pestana" id="panelDetalle" data-grupo="pestanasReporte" role="tabpanel">
                <div class="mx-filtros">
                    <div class="mx-buscador">
                        <i class="fa fa-search"></i>
                        <input type="search" class="mx-control" id="txtBuscar" placeholder="Buscar por nombre, documento, puesto, área o líder..." aria-label="Buscar colaborador">
                    </div>
                </div>
                <div class="table-responsive">
                    <table id="tablaDetalle" class="mx-tabla mx-tabla-movil">
                        <thead>
                            <tr>
                                <th>Colaborador</th>
                                <th>Puesto / Área</th>
                                <th>Líder directo</th>
                                <th style="width: 150px;">Estado</th>
                                <th style="width: 110px;">Reunión</th>
                                <th style="width: 130px;">Entregado</th>
                                <th style="width: 150px;">Lectura</th>
                                <th style="width: 70px;">Avisos</th>
                                <th style="width: 60px;"></th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </section>
    </div>

    <!-- Feedback completo de un colaborador (consultarlo no lo marca como visto) -->
    <div id="modalFeedback" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalFeedback">
        <div class="modal-dialog" style="width: 760px; max-width: 96%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalFeedback"><i class="fa fa-eye"></i> Feedback del colaborador</h4>
                </div>
                <div class="modal-body" id="contenidoFeedback"></div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="vistas/com/Feedback/feedback_comun.js"></script>
    <script src="vistas/com/Feedback/reporte.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
</body>

</html>
