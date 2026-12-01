<html lang="es">

<head>
    <link href="vistas/com/Feedback/feedback.css" rel="stylesheet" />
    <script>
        altura();
    </script>
</head>

<body>
    <div class="mx-page">
        <div class="mx-migas">Configuración &rsaquo; <b>Preguntas de feedback</b></div>
        <h1 class="mx-titulo">Preguntas de Feedback</h1>
        <p class="mx-subtitulo">Configura el catálogo de preguntas y elige las que se harán en cada período.</p>

        <div class="mx-indicadores">
            <div class="mx-indicador">
                <div class="mx-indicador-icono"><i class="fa fa-question-circle"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Preguntas activas</div>
                    <div class="mx-indicador-valor" id="indActivas">0</div>
                    <div class="mx-indicador-pie"><span id="indAbiertas">0</span> abiertas · <span id="indEscala">0</span> de escala · <span id="indOpciones">0</span> de opciones</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono violeta"><i class="fa fa-calendar"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Preguntas del período</div>
                    <div class="mx-indicador-valor" id="indPeriodo">0</div>
                    <div class="mx-indicador-pie" id="indPeriodoNombre">&nbsp;</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono verde"><i class="fa fa-comments-o"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Feedback registrados en el período</div>
                    <div class="mx-indicador-valor" id="indFeedbacks">0</div>
                    <div class="mx-indicador-pie" id="indFeedbacksNota">&nbsp;</div>
                </div>
            </div>
        </div>

        <div class="mx-acciones">
            <button type="button" class="mx-btn primario" onclick="nuevaPregunta()"><i class="fa fa-plus"></i> Nueva pregunta</button>
        </div>

        <div class="fb-fila">
            <div class="mx-tarjeta sin-relleno">
                <div style="padding: 16px 16px 0;">
                    <div class="mx-tarjeta-titulo"><i class="fa fa-book"></i> Catálogo de preguntas</div>
                </div>
                <div class="mx-filtros">
                    <div class="mx-buscador">
                        <i class="fa fa-search"></i>
                        <input type="search" class="mx-control" id="txtBuscar" placeholder="Buscar pregunta..." aria-label="Buscar pregunta">
                    </div>
                    <select class="mx-control" id="cboFiltroTipo" aria-label="Tipo">
                        <option value="">Todos los tipos</option>
                        <option value="ABIERTA">Abiertas</option>
                        <option value="ESCALA">Escala 1 a 5</option>
                        <option value="OPCIONES">Opción múltiple</option>
                    </select>
                    <select class="mx-control" id="cboFiltroEstado" aria-label="Estado">
                        <option value="1">Activas</option>
                        <option value="0">Inactivas</option>
                        <option value="">Todos los estados</option>
                    </select>
                </div>
                <div id="listaCatalogo" class="fb-lista"></div>
                <div class="mx-tabla-pie" id="paginadorCatalogo"></div>
            </div>

            <div>
                <div class="mx-tarjeta">
                    <div class="mx-tarjeta-titulo"><i class="fa fa-list-ol"></i> Preguntas del período</div>
                    <p class="mx-tarjeta-sub">Arrastre <i class="fa fa-bars"></i> para ordenar. Se copian al feedback cuando el líder lo registra.</p>
                    <div class="mx-campo">
                        <label for="cboPeriodo">Período</label>
                        <select id="cboPeriodo"></select>
                    </div>
                    <div id="avisoPeriodo"></div>
                    <div id="listaPeriodo" class="fb-lista-periodo"></div>
                    <div class="mx-campo mx-mt">
                        <label for="cboAgregar">Agregar pregunta del catálogo</label>
                        <div class="mx-flex">
                            <div style="flex: 1; min-width: 0;"><select id="cboAgregar"></select></div>
                            <button type="button" class="mx-btn primario chico" onclick="agregarPregunta()"><i class="fa fa-plus"></i> Agregar</button>
                        </div>
                    </div>
                </div>

                <div class="mx-tarjeta">
                    <div class="mx-tarjeta-titulo"><i class="fa fa-eye"></i> Así lo verá el colaborador</div>
                    <div id="vistaPrevia"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Pregunta -->
    <div id="modalPregunta" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalPregunta">
        <div class="modal-dialog" style="width: 620px; max-width: 95%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalPregunta"><i class="fa fa-question-circle"></i> <span>Nueva pregunta</span></h4>
                </div>
                <div class="modal-body">
                    <div class="mx-campo">
                        <label for="txtTexto">Pregunta <span class="mx-requerido">*</span></label>
                        <textarea class="mx-control" id="txtTexto" maxlength="300" rows="2"></textarea>
                        <div class="mx-ayuda"><span>&nbsp;</span><span id="cntTexto">0/300</span></div>
                    </div>
                    <div class="mx-campo">
                        <label>Tipo de respuesta <span class="mx-requerido">*</span></label>
                        <div class="fb-tipos" role="radiogroup" aria-label="Tipo de respuesta">
                            <label class="fb-tipo seleccionado"><input type="radio" name="tipoPregunta" value="ABIERTA" checked>
                                <i class="fa fa-align-left"></i><span><b>Abierta</b><small>Respuesta de texto libre</small></span></label>
                            <label class="fb-tipo"><input type="radio" name="tipoPregunta" value="ESCALA">
                                <i class="fa fa-star-o"></i><span><b>Escala de 1 a 5</b><small>Calificación con estrellas</small></span></label>
                            <label class="fb-tipo"><input type="radio" name="tipoPregunta" value="OPCIONES">
                                <i class="fa fa-check-square-o"></i><span><b>Opción múltiple</b><small>Marcar una o varias opciones</small></span></label>
                        </div>
                    </div>
                    <div class="mx-campo">
                        <label for="txtAyuda">Texto de ayuda</label>
                        <input type="text" class="mx-control" id="txtAyuda" maxlength="300" placeholder="Ej.: Comparte los principales logros del período.">
                    </div>
                    <div id="camposOpciones">
                        <div class="mx-campo">
                            <label for="txtOpciones">Opciones <span class="mx-requerido">*</span></label>
                            <textarea class="mx-control" id="txtOpciones" rows="5" placeholder="Una opción por línea&#10;Ej.: Capacitación Técnica&#10;Taller de Habilidades Blandas"></textarea>
                            <div class="mx-ayuda"><span>Una opción por línea (mínimo 2).</span></div>
                        </div>
                        <label class="mx-casilla"><input type="checkbox" id="chkPermiteOtra"> Permitir "Otras" con texto libre</label>
                    </div>
                    <div class="row" id="camposEscala">
                        <div class="col-sm-6 mx-campo">
                            <label for="txtEtiquetaMinima">Significado del 1</label>
                            <input type="text" class="mx-control" id="txtEtiquetaMinima" maxlength="60" placeholder="Ej.: Muy insatisfecho">
                        </div>
                        <div class="col-sm-6 mx-campo">
                            <label for="txtEtiquetaMaxima">Significado del 5</label>
                            <input type="text" class="mx-control" id="txtEtiquetaMaxima" maxlength="60" placeholder="Ej.: Muy satisfecho">
                        </div>
                    </div>
                    <div class="mx-aviso" id="avisoEdicion" style="margin-bottom: 0;"><i class="fa fa-info-circle"></i>
                        <div>Los feedback ya registrados conservan el texto con el que se hicieron.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="mx-btn primario" id="btnGuardarPregunta" onclick="guardarPregunta()"><i class="fa fa-save"></i> Guardar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="vistas/com/Feedback/feedback_comun.js"></script>
    <script src="vistas/com/Feedback/preguntas.js"></script>
</body>

</html>
