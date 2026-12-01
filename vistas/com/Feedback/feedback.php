<html lang="es">

<head>
    <link href="vistas/com/Feedback/feedback.css" rel="stylesheet" />
    <script>
        altura();
    </script>
</head>

<body>
    <div class="mx-page">
        <div class="mx-migas">Inicio &rsaquo; Feedback &rsaquo; <b>Proceso de Feedback</b></div>
        <h1 class="mx-titulo">Proceso de Feedback</h1>
        <p class="mx-subtitulo" id="lblSubtitulo">Registra la reunión de feedback y gestiona preguntas configurables por período.</p>

        <div class="mx-indicadores">
            <div class="mx-indicador">
                <div class="mx-indicador-icono"><i class="fa fa-calendar"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Feedback programados <i class="fa fa-info-circle" data-tip="Colaboradores del registro de participantes del período con feedback registrado (en borrador, enviado, visto o con lectura confirmada), sobre el total de colaboradores de la lista."></i></div>
                    <div class="mx-indicador-valor"><span id="indProgramados">0</span> <span id="tndProgramados"></span></div>
                    <div class="mx-indicador-pie">de <span id="indTotal">0</span> colaboradores</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono verde"><i class="fa fa-check-circle"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Completados <i class="fa fa-info-circle" data-tip="Feedback enviados al colaborador (enviado, visto o con lectura confirmada). El porcentaje es sobre los feedback programados."></i></div>
                    <div class="mx-indicador-valor"><span id="indCompletados">0</span> <span id="tndCompletados"></span></div>
                    <div class="mx-indicador-pie"><span id="indCompletadosPct">0%</span> de los programados · <span id="indConfirmados">0</span> con lectura confirmada</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono ambar"><i class="fa fa-clock-o"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Pendientes por jefe <i class="fa fa-info-circle" data-tip="Feedback que el jefe aún debe hacer: colaboradores sin feedback registrado que ya pueden recibirlo (su evaluación del período está completa) y feedback en borrador (registrado pero no enviado). No incluye a quienes aún tienen la evaluación pendiente. El porcentaje es sobre los colaboradores que ya pueden recibir feedback."></i></div>
                    <div class="mx-indicador-valor"><span id="indPendientes">0</span> <span id="tndPendientes"></span></div>
                    <div class="mx-indicador-pie"><span id="indPendientesPct">0%</span> de los habilitados · <span id="indSinIniciar">0</span> sin iniciar · <span id="indBorradores">0</span> en borrador</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono violeta"><i class="fa fa-question-circle"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Preguntas activas del período <i class="fa fa-info-circle" data-tip="Preguntas configuradas para el feedback del período: abiertas (respuesta de texto) y cerradas (escala u opciones)."></i></div>
                    <div class="mx-indicador-valor" id="indPreguntas">0</div>
                    <div class="mx-indicador-pie"><span id="indAbiertas">0</span> abiertas · <span id="indCerradas">0</span> cerradas</div>
                </div>
            </div>
        </div>

        <div class="mx-acciones fb-barra">
            <button type="button" class="mx-btn primario" onclick="abrirSeleccion()"><i class="fa fa-plus"></i> Registrar feedback</button>
            <button type="button" class="mx-btn" id="btnConfigurar" onclick="configurarPreguntas()"><i class="fa fa-cog"></i> Configurar preguntas</button>
            <button type="button" class="mx-btn" id="btnNotificarPendientes" onclick="notificarPendientes()"><i class="fa fa-paper-plane-o"></i> Enviar notificación</button>
            <button type="button" class="mx-btn" id="btnExportar" onclick="exportarExcel()"><i class="fa fa-download"></i> Exportar reporte</button>
            <div class="fb-barra-periodo"><select class="mx-control" id="cboPeriodo" aria-label="Período"></select></div>
        </div>

        <div id="avisoPeriodo"></div>

        <!-- Espacio del registro: solo se muestra mientras se hace el feedback de un colaborador -->
        <div class="fb-espacio" id="espacioRegistro" style="display: none;">
            <div class="fb-espacio-principal">
                <!-- Registro del colaborador elegido -->
                <section class="mx-tarjeta" id="tarjetaRegistro">
                    <div class="fb-tarjeta-cabecera">
                        <h2 class="fb-tarjeta-titulo">Registro de Feedback</h2>
                        <div id="pasosRegistro"></div>
                    </div>
                    <div id="registroContenido">
                        <div class="fb-seccion" style="margin-top: 0;">Información del colaborador</div>
                        <div id="datosColaborador"></div>

                        <div class="fb-seccion">Información de la reunión</div>
                        <div class="fb-reunion-preguntas">
                            <div class="mx-campo fb-campo-fecha">
                                <label for="txtFechaReunion">¿En qué fecha se realizó la reunión de feedback? <span class="mx-requerido">*</span></label>
                                <input type="text" class="mx-control" id="txtFechaReunion" placeholder="dd/mm/aaaa" autocomplete="off">
                            </div>
                            <div class="mx-campo fb-campo-fecha">
                                <label for="txtFechaSeguimiento">Indique la fecha de la reunión de seguimiento <span class="mx-requerido">*</span></label>
                                <input type="text" class="mx-control" id="txtFechaSeguimiento" placeholder="dd/mm/aaaa" autocomplete="off">
                            </div>
                        </div>

                        <div id="seccionPreguntas">
                            <div class="fb-seccion">Preguntas de feedback del período</div>
                            <p class="mx-texto-tenue fb-nota"><i class="fa fa-info-circle"></i> Estas preguntas son configurables por período y se muestran al colaborador.</p>
                            <div id="preguntasRegistro"></div>
                        </div>
                        <div id="comentarioColaborador"></div>

                        <div class="fb-pie-registro">
                            <button type="button" class="mx-btn neutro" onclick="cancelarRegistro()">Cancelar</button>
                            <button type="button" class="mx-btn peligro fb-solo-borrador" id="btnEliminarBorrador" onclick="eliminarBorrador()"><i class="fa fa-trash-o"></i> Eliminar borrador</button>
                            <span class="fb-espaciador"></span>
                            <button type="button" class="mx-btn fb-solo-borrador" id="btnGuardarBorrador" onclick="guardarFeedback(false)"><i class="fa fa-save"></i> Guardar borrador</button>
                            <button type="button" class="mx-btn primario fb-solo-borrador" id="btnEnviar" onclick="guardarFeedback(true)"><i class="fa fa-paper-plane"></i> Enviar al colaborador</button>
                        </div>
                    </div>
                </section>

                <!-- Historial del colaborador elegido -->
                <section class="mx-tarjeta sin-relleno" id="tarjetaHistorial" style="display: none;">
                    <div class="fb-tarjeta-cabecera fb-con-relleno">
                        <h2 class="fb-tarjeta-titulo"><i class="fa fa-user"></i> Historial de feedback</h2>
                    </div>
                    <div class="table-responsive">
                        <table class="mx-tabla mx-tabla-movil" id="tablaHistorial">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Período</th>
                                    <th>Líder directo</th>
                                    <th>Estado</th>
                                    <th>Resultado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </section>
            </div>

            <aside class="fb-espacio-lateral">
                <section class="mx-tarjeta">
                    <h3 class="fb-lateral-titulo"><i class="fa fa-bell-o"></i> Estado de notificaciones</h3>
                    <div id="estadoNotificaciones"></div>
                </section>

                <section class="mx-tarjeta">
                    <h3 class="fb-lateral-titulo"><i class="fa fa-eye"></i> Vista del colaborador
                        <a class="mx-enlace fb-lateral-enlace" id="lnkVistaCompleta" onclick="abrirVistaCompleta()" style="display: none;">Ver vista completa <i class="fa fa-external-link"></i></a></h3>
                    <div id="vistaColaborador"></div>
                </section>

                <section class="mx-tarjeta">
                    <h3 class="fb-lateral-titulo"><i class="fa fa-question-circle"></i> Preguntas activas del período
                        <a class="mx-enlace fb-lateral-enlace" id="lnkConfigurar" onclick="configurarPreguntas()">Configurar <i class="fa fa-arrow-right"></i></a></h3>
                    <ol class="fb-preguntas-activas" id="preguntasActivas"></ol>
                </section>
            </aside>
        </div>

        <!-- Colaboradores del período -->
        <section class="mx-tarjeta sin-relleno">
            <div class="fb-tarjeta-cabecera fb-con-relleno">
                <h2 class="fb-tarjeta-titulo"><i class="fa fa-users"></i> Colaboradores del período</h2>
            </div>
            <p class="mx-texto-tenue fb-ayuda-lista">Use <b>Registrar feedback</b> o las acciones de la lista para hacer el feedback de un colaborador.<span id="lblRequisitoFeedback"></span></p>
            <div class="mx-filtros">
                <div class="mx-buscador">
                    <i class="fa fa-search"></i>
                    <input type="search" class="mx-control" id="txtBuscar" placeholder="Buscar por nombre, documento, puesto, área o líder..." aria-label="Buscar">
                </div>
                <select class="mx-control" id="cboFiltroEstado" aria-label="Estado del feedback">
                    <option value="">Todos los estados</option>
                    <option value="PENDIENTE_JEFE">Pendientes por jefe</option>
                    <option value="SIN_REGISTRAR">Sin registrar</option>
                    <option value="BORRADOR">Borrador</option>
                    <option value="ENVIADO">Enviado</option>
                    <option value="VISTO">Visto</option>
                    <option value="CONFIRMADO">Lectura confirmada</option>
                </select>
            </div>
            <div class="table-responsive">
                <table id="tablaFeedback" class="mx-tabla mx-tabla-movil">
                    <thead>
                        <tr>
                            <th>Colaborador</th>
                            <th>Puesto / Área</th>
                            <th>Líder directo</th>
                            <th>Estado</th>
                            <th>Fecha de reunión</th>
                            <th style="width: 120px;">Acciones</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </section>
    </div>

    <!-- Selección del colaborador -->
    <div id="modalSeleccion" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalSeleccion">
        <div class="modal-dialog" style="width: 520px; max-width: 95%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalSeleccion"><i class="fa fa-user"></i> Registrar feedback</h4>
                </div>
                <div class="modal-body">
                    <div class="mx-campo">
                        <label for="cboColaborador">Colaborador</label>
                        <select id="cboColaborador"></select>
                        <div class="mx-ayuda"><span>Se listan los colaboradores sin feedback o en borrador del período.</span></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="mx-btn primario" onclick="confirmarSeleccion()"><i class="fa fa-arrow-right"></i> Continuar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Vista completa del colaborador (lo que verá en Mi feedback) -->
    <div id="modalVista" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalVista">
        <div class="modal-dialog" style="width: 760px; max-width: 96%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalVista"><i class="fa fa-eye"></i> Vista del colaborador</h4>
                </div>
                <div class="modal-body">
                    <div class="mx-aviso"><i class="fa fa-info-circle"></i><div>Así verá el colaborador este feedback en <b>Feedback &gt; Mi feedback</b>.</div></div>
                    <div id="contenidoVista"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="vistas/com/Feedback/feedback_comun.js"></script>
    <script src="vistas/com/Feedback/feedback.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
</body>

</html>
