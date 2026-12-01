<html lang="es">

<head>
    <link href="vistas/com/Evaluaciones/visor_competencias.css" rel="stylesheet" />
    <link href="vistas/com/Evaluaciones/asignar_evaluacion_potencial.css" rel="stylesheet" />
    <script>
        altura();
    </script>
</head>

<body>
    <div class="mx-page">
        <div class="mx-migas">Ev. Desempeño &rsaquo; <b>Ev. Comp. personales</b></div>
        <h1 class="mx-titulo">Evaluación de competencias</h1>
        <p class="mx-subtitulo" id="lblSubtitulo">Evalúa las competencias de tus colaboradores y de quienes te asignaron como evaluador.</p>
        <div class="ec-composicion" id="lblComposicion"></div>

        <div class="mx-indicadores">
            <div class="mx-indicador">
                <div class="mx-indicador-icono"><i class="fa fa-users"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Colaboradores</div>
                    <div class="mx-indicador-valor" id="indTotal">0</div>
                    <div class="mx-indicador-pie">en el período</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono ambar"><i class="fa fa-pencil"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Por evaluar</div>
                    <div class="mx-indicador-valor" id="indPorEvaluar">0</div>
                    <div class="mx-indicador-pie">esperan tu evaluación</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono violeta"><i class="fa fa-user-plus"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Sin evaluador asignado</div>
                    <div class="mx-indicador-valor" id="indSinAsignado">0</div>
                    <div class="mx-indicador-pie" id="indSinAsignadoPie">puedes asignar uno</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono verde"><i class="fa fa-check-circle"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Finalizadas</div>
                    <div class="mx-indicador-valor"><span id="indFinalizadas">0</span> <span class="mx-tendencia" id="indFinalizadasPct">0%</span></div>
                    <div class="mx-indicador-pie">jefe y evaluador asignado</div>
                </div>
            </div>
            <div class="mx-indicador" id="indicadorCalibracion" style="display: none;" data-tip="Evaluaciones de competencias finalizadas (jefe y evaluador asignado) que Talento Humano ya calibró. El resultado del período usa la calificación calibrada.">
                <div class="mx-indicador-icono violeta"><i class="fa fa-balance-scale"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Calibradas</div>
                    <div class="mx-indicador-valor"><span id="indCalibradas">0</span> <span class="mx-tendencia" id="indCalibradasPct">0%</span></div>
                    <div class="mx-indicador-pie"><span id="indPorCalibrar">0</span> finalizadas por calibrar</div>
                </div>
            </div>
        </div>

        <div class="mx-tarjeta sin-relleno">
            <div class="mx-filtros">
                <select class="mx-control" id="cboPeriodo" aria-label="Período"></select>
                <div class="mx-buscador">
                    <i class="fa fa-search"></i>
                    <input type="search" class="mx-control" id="txtBuscar" placeholder="Buscar por colaborador, puesto, área o código..." aria-label="Buscar">
                </div>
                <select class="mx-control" id="cboFiltroEstado" aria-label="Estado de la evaluación"></select>
                <select class="mx-control" id="cboFiltroRelacion" aria-label="Relación con el colaborador"></select>
                <select class="mx-control" id="cboFiltroCalibracion" aria-label="Calibración de Talento Humano" style="display: none;">
                    <option value="">Calibración: todas</option>
                    <option value="POR_CALIBRAR">Por calibrar</option>
                    <option value="CALIBRADA">Calibradas</option>
                </select>
            </div>
            <div class="table-responsive">
                <table id="tablaEvaluaciones" class="mx-tabla mx-tabla-movil">
                    <thead>
                        <tr>
                            <th>Colaborador</th>
                            <th>Puesto / Área</th>
                            <th>Relación</th>
                            <th>Estado</th>
                            <th style="width: 220px;">Acciones</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>

    <!-- Evaluación: calificar o ver -->
    <div id="modalEvaluacion" class="modal fade mx-modal" role="dialog" data-backdrop="static" aria-labelledby="tituloModalEvaluacion">
        <div class="modal-dialog" style="width: 1080px; max-width: 96%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalEvaluacion"><i class="fa fa-star-half-o"></i> Evaluación de competencias</h4>
                </div>
                <div class="modal-body">
                    <div class="ec-registro">
                        <div>
                            <div id="datosColaborador"></div>
                            <div class="ec-aviso-evaluacion" id="avisoEvaluacion"></div>
                            <div class="ec-seccion">Competencias <small id="lblIndicacion"></small></div>
                            <div id="listaCompetencias"></div>

                            <div class="ec-seccion">Comentario</div>
                            <div id="contenedorComentario"></div>

                            <div id="seccionArchivos">
                                <div class="ec-seccion"><i class="fa fa-paperclip"></i> Archivos de sustento <small id="lblArchivos"></small></div>
                                <div id="listaArchivos"></div>
                                <div class="mx-zona-carga mx-mt" id="zonaArchivo" tabindex="0" role="button" aria-label="Adjuntar archivo de sustento">
                                    <i class="fa fa-cloud-upload"></i>
                                    <b>Arrastra el archivo aquí</b>
                                    <small>o haz clic para seleccionar</small>
                                    <small id="lblFormatosArchivo"></small>
                                    <input type="file" id="fileArchivo">
                                </div>
                                <div class="mx-archivo-elegido" id="archivoElegido"><i class="fa fa-file-o"></i><span></span></div>
                            </div>

                            <div id="seccionCapacitaciones">
                                <div class="ec-seccion"><i class="fa fa-graduation-cap"></i> Plan de capacitaciones <small id="lblCapacitaciones"></small></div>
                                <div id="listaCapacitaciones"></div>
                                <button type="button" class="mx-btn chico" id="btnAgregarCapacitacion" onclick="agregarCapacitacion()"><i class="fa fa-plus"></i> Agregar capacitación</button>
                            </div>
                        </div>
                        <div>
                            <div class="mx-tarjeta">
                                <div class="mx-tarjeta-titulo" style="font-size: 14px;"><i class="fa fa-tasks"></i> Avance</div>
                                <div class="ec-resultado">
                                    <div class="ec-resultado-valor" id="lblAvance">0 / 0</div>
                                    <small id="lblAvanceDetalle">competencias calificadas</small>
                                    <div class="mx-progreso mx-mt"><span id="barraAvance" style="width: 0;"></span></div>
                                </div>
                            </div>
                            <div class="mx-tarjeta ec-tarjeta-escala" style="margin-bottom: 0;">
                                <div class="mx-tarjeta-titulo" style="font-size: 14px;"><i class="fa fa-sliders"></i> Escala</div>
                                <ul class="mx-lista ec-leyenda" id="leyendaEscala"></ul>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal" id="btnCerrarEvaluacion">Cancelar</button>
                    <button type="button" class="mx-btn" id="btnQuitarCalibracionCompetencias" onclick="quitarCalibracionCompetencias()" style="margin-right: auto;" data-tip="Vuelve a las calificaciones originales."><i class="fa fa-undo"></i> Quitar calibración</button>
                    <button type="button" class="mx-btn primario" id="btnCalibrarCompetencias" onclick="guardarCalibracionCompetencias()"><i class="fa fa-balance-scale"></i> Guardar calibración</button>
                    <button type="button" class="mx-btn primario" id="btnEnviar" onclick="enviarEvaluacion()"><i class="fa fa-paper-plane"></i> Enviar evaluación</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Asignar evaluador -->
    <div id="modalAsignarEvaluador" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloAsignarEvaluador">
        <div class="modal-dialog" style="width: 560px; max-width: 96%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloAsignarEvaluador"><i class="fa fa-user-plus"></i> Asignar evaluador</h4>
                </div>
                <div class="modal-body">
                    <p class="mx-texto-tenue" id="lblAsignarEvaluador"></p>
                    <div class="mx-campo">
                        <label for="cboUsuario">Evaluador <span class="mx-requerido">*</span></label>
                        <select id="cboUsuario" aria-label="Evaluador"></select>
                        <div class="mx-ayuda"><span>Evaluará las competencias del colaborador en esta evaluación; recibirá un aviso por correo.
                            El segundo evaluador permanente de cada colaborador lo registra Talento Humano en Colaboradores.</span></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="mx-btn primario" id="btnAsignar" onclick="guardarEvaluador()"><i class="fa fa-check"></i> Asignar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="vistas/com/Evaluaciones/visor_competencias.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
    <script src="vistas/com/Evaluaciones/asignar_evaluacion_potencial.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
</body>

</html>
