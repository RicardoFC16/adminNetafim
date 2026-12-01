<html lang="es">

<head>
    <script>
        altura();
    </script>
    <style>
        .ev-contador {
            margin-left: 6px;
        }

        .ev-tabla td:last-child {
            white-space: nowrap;
        }

        .ev-codigo {
            font-weight: 700;
            color: var(--mx-primario);
            white-space: nowrap;
        }

        /* Formulario */
        .ev-destino {
            display: flex;
            gap: 18px;
            margin-bottom: 8px;
        }

        .ev-destino .mx-casilla {
            margin: 0;
        }

        .ev-periodos {
            display: flex;
            flex-direction: column;
            gap: 8px;
            border: 1px solid var(--mx-borde);
            border-radius: 8px;
            padding: 10px 12px;
            max-height: 170px;
            overflow-y: auto;
        }

        .ev-periodos-anio {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px 14px;
        }

        .ev-periodos-anio > b {
            width: 48px;
            font-size: 12px;
            color: var(--mx-texto);
        }

        .ev-periodos-anio .mx-casilla {
            margin: 0;
        }

        .ev-preguntas-cabecera {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 6px 0 10px;
        }

        .ev-preguntas-cabecera .cp-titulo {
            font-weight: 700;
            font-size: 13px;
            color: var(--mx-texto);
            flex: 1;
        }

        .ev-preguntas {
            display: flex;
            flex-direction: column;
            gap: 8px;
            max-height: 46vh;
            overflow-y: auto;
            padding-right: 4px;
        }

        .ev-pregunta {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            border: 1px solid var(--mx-borde);
            border-radius: 8px;
            padding: 8px 10px;
            background: #fff;
        }

        .ev-pregunta .mx-arrastrar {
            margin-top: 6px;
        }

        .ev-numero {
            width: 26px;
            height: 26px;
            flex: 0 0 26px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 12px;
            color: var(--mx-primario);
            background: var(--mx-primario-suave);
            margin-top: 3px;
        }

        .ev-pregunta-cuerpo {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 6px;
            min-width: 0;
        }

        .ev-pregunta-cuerpo textarea.mx-control {
            min-height: 54px;
        }

        .ev-pregunta-pie {
            display: flex;
            justify-content: flex-end;
            font-size: 11px;
            color: var(--mx-tenue);
        }
    </style>
</head>

<body>
    <div class="mx-page">
        <div class="mx-migas">Configuración &rsaquo; <b>Evaluaciones</b></div>
        <h1 class="mx-titulo">Evaluaciones</h1>
        <p class="mx-subtitulo">Configura las evaluaciones de objetivos, competencias y periodo de prueba: sus preguntas y los períodos en que se aplican.</p>

        <div class="mx-indicadores">
            <div class="mx-indicador">
                <div class="mx-indicador-icono"><i class="fa fa-bullseye"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Evaluaciones de objetivos</div>
                    <div class="mx-indicador-valor" id="indTipo1">0</div>
                    <div class="mx-indicador-pie"><span id="indTipo1Activas">0</span> activas en algún período</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono violeta"><i class="fa fa-star"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Evaluaciones de competencias</div>
                    <div class="mx-indicador-valor" id="indTipo2">0</div>
                    <div class="mx-indicador-pie"><span id="indTipo2Activas">0</span> activas en algún período</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono verde"><i class="fa fa-check-square-o"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Periodo de prueba</div>
                    <div class="mx-indicador-valor" id="indTipo3">0</div>
                    <div class="mx-indicador-pie" id="indTipo3Activa">Ninguna activa</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono ambar"><i class="fa fa-calendar"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Período activo</div>
                    <div class="mx-indicador-valor texto" id="indPeriodo">-</div>
                    <div class="mx-indicador-pie" id="indPeriodoFechas">&nbsp;</div>
                </div>
            </div>
        </div>

        <div class="mx-acciones">
            <button type="button" class="mx-btn" id="btnCopiarPeriodo" onclick="abrirCopia()"><i class="fa fa-files-o"></i> Copiar de otro período</button>
            <button type="button" class="mx-btn primario" id="btnNuevaEvaluacion" onclick="nuevaEvaluacion()"><i class="fa fa-plus"></i> <span>Nueva evaluación de objetivos</span></button>
        </div>

        <div class="mx-tarjeta sin-relleno">
            <div class="mx-pestanas" id="pestanasEvaluaciones" role="tablist">
                <button type="button" class="mx-pestana activa" data-panel="panelTipo1" role="tab" aria-selected="true"><i class="fa fa-bullseye"></i> Objetivos <span class="mx-chip azul ev-contador" id="cntTipo1">0</span></button>
                <button type="button" class="mx-pestana" data-panel="panelTipo2" role="tab" aria-selected="false"><i class="fa fa-star"></i> Competencias <span class="mx-chip azul ev-contador" id="cntTipo2">0</span></button>
                <button type="button" class="mx-pestana" data-panel="panelTipo3" role="tab" aria-selected="false"><i class="fa fa-check-square-o"></i> Periodo de prueba <span class="mx-chip azul ev-contador" id="cntTipo3">0</span></button>
            </div>

            <!-- Objetivos -->
            <div class="mx-panel-pestana activo" id="panelTipo1" data-grupo="pestanasEvaluaciones" role="tabpanel">
                <div class="mx-filtros">
                    <div class="mx-buscador">
                        <i class="fa fa-search"></i>
                        <input type="search" class="mx-control ev-buscar" data-tipo="1" placeholder="Buscar por código, evaluación o nivel..." aria-label="Buscar evaluación">
                    </div>
                    <select class="mx-control ev-filtro-periodo" data-tipo="1" aria-label="Período"></select>
                    <select class="mx-control ev-filtro-destino" data-tipo="1" aria-label="Nivel"></select>
                    <select class="mx-control ev-filtro-estado" data-tipo="1" aria-label="Estado"></select>
                </div>
                <div class="table-responsive">
                    <table id="tablaTipo1" class="mx-tabla ev-tabla">
                        <thead>
                            <tr>
                                <th style="width: 90px;">Código</th>
                                <th>Evaluación</th>
                                <th>Nivel</th>
                                <th style="width: 90px;">Período</th>
                                <th style="width: 90px;">Estado</th>
                                <th style="width: 150px;">Acciones</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>

            <!-- Competencias -->
            <div class="mx-panel-pestana" id="panelTipo2" data-grupo="pestanasEvaluaciones" role="tabpanel">
                <div class="mx-filtros">
                    <div class="mx-buscador">
                        <i class="fa fa-search"></i>
                        <input type="search" class="mx-control ev-buscar" data-tipo="2" placeholder="Buscar por código, evaluación, nivel o puesto..." aria-label="Buscar evaluación">
                    </div>
                    <select class="mx-control ev-filtro-periodo" data-tipo="2" aria-label="Período"></select>
                    <select class="mx-control ev-filtro-destino" data-tipo="2" aria-label="Aplica a"></select>
                    <select class="mx-control ev-filtro-estado" data-tipo="2" aria-label="Estado"></select>
                </div>
                <div class="table-responsive">
                    <table id="tablaTipo2" class="mx-tabla ev-tabla">
                        <thead>
                            <tr>
                                <th style="width: 90px;">Código</th>
                                <th>Evaluación</th>
                                <th>Aplica a</th>
                                <th style="width: 90px;">Período</th>
                                <th style="width: 90px;">Estado</th>
                                <th style="width: 150px;">Acciones</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>

            <!-- Periodo de prueba -->
            <div class="mx-panel-pestana" id="panelTipo3" data-grupo="pestanasEvaluaciones" role="tabpanel">
                <div class="mx-aviso" style="margin: 12px 12px 0;">
                    <i class="fa fa-info-circle"></i>
                    <div><b>Solo una evaluación activa</b>La evaluación de periodo de prueba no se asigna por período: al guardar una evaluación, las demás se desactivan.</div>
                </div>
                <div class="mx-filtros">
                    <div class="mx-buscador">
                        <i class="fa fa-search"></i>
                        <input type="search" class="mx-control ev-buscar" data-tipo="3" placeholder="Buscar por código o evaluación..." aria-label="Buscar evaluación">
                    </div>
                    <select class="mx-control ev-filtro-estado" data-tipo="3" aria-label="Estado"></select>
                </div>
                <div class="table-responsive">
                    <table id="tablaTipo3" class="mx-tabla ev-tabla">
                        <thead>
                            <tr>
                                <th style="width: 90px;">Código</th>
                                <th>Evaluación</th>
                                <th style="width: 150px;">Fecha de registro</th>
                                <th style="width: 90px;">Estado</th>
                                <th style="width: 150px;">Acciones</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Nueva / editar evaluación -->
    <!-- Copiar las evaluaciones activas de un período a otro -->
    <div id="modalCopia" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalCopia">
        <div class="modal-dialog" style="width: 560px; max-width: 96%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalCopia"><i class="fa fa-files-o"></i> Copiar evaluaciones de otro período</h4>
                </div>
                <div class="modal-body">
                    <p class="mx-texto-tenue" id="lblCopia"></p>
                    <div class="mx-columnas-2">
                        <div class="mx-campo">
                            <label for="cboCopiaOrigen">Copiar desde <span class="mx-requerido">*</span></label>
                            <select class="mx-control" id="cboCopiaOrigen"></select>
                        </div>
                        <div class="mx-campo">
                            <label for="cboCopiaDestino">Hacia <span class="mx-requerido">*</span></label>
                            <select class="mx-control" id="cboCopiaDestino"></select>
                        </div>
                    </div>
                    <div class="mx-aviso"><i class="fa fa-info-circle"></i><div>Se activan en el período destino las mismas plantillas activas del origen
                        (si el origen está cerrado, las que estaban activas al cerrarse).
                        Los puestos y niveles que ya tienen una evaluación activa en el destino no cambian.</div></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="mx-btn primario" id="btnCopiar" onclick="copiarEvaluaciones()"><i class="fa fa-files-o"></i> Copiar</button>
                </div>
            </div>
        </div>
    </div>

    <div id="modalEvaluacion" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalEvaluacion">
        <div class="modal-dialog" style="width: 860px; max-width: 95%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalEvaluacion"><i class="fa fa-file-text-o"></i> <span>Nueva evaluación</span></h4>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <!-- Destino: nivel (objetivos), nivel o puesto (competencias); el nivel es la tabla categoria -->
                        <div class="col-md-6 mx-campo" id="campoDestino">
                            <label id="lblDestino">Nivel <span class="mx-requerido">*</span></label>
                            <div class="ev-destino" id="opcionesDestino">
                                <label class="mx-casilla"><input type="radio" name="rdbDestino" value="categoria" id="rdbDestinoCategoria"> Nivel</label>
                                <label class="mx-casilla"><input type="radio" name="rdbDestino" value="cargo" id="rdbDestinoCargo"> Puesto</label>
                            </div>
                            <div id="campoCategoria"><select id="cboCategoriaEvaluacion" aria-label="Nivel"></select></div>
                            <div id="campoCargo" style="display: none;"><select id="cboCargoEvaluacion" aria-label="Puesto"></select></div>
                        </div>
                        <div class="col-md-6 mx-campo" id="campoDescripcion">
                            <label for="txtDescripcionEvaluacion">Descripción <span class="mx-requerido">*</span></label>
                            <input type="text" class="mx-control" id="txtDescripcionEvaluacion" maxlength="200" autocomplete="off">
                            <div class="mx-ayuda"><span>&nbsp;</span><span id="cntDescripcionEvaluacion">0/200</span></div>
                        </div>
                        <div class="col-md-12 mx-campo" id="campoPeriodos">
                            <label>Períodos en que se aplica <span class="mx-requerido">*</span></label>
                            <div class="ev-periodos" id="listaPeriodos"></div>
                        </div>
                    </div>

                    <div class="ev-preguntas-cabecera">
                        <span class="cp-titulo"><i class="fa fa-list-ol"></i> Preguntas (<span id="cntPreguntas">0</span>)</span>
                        <small class="mx-texto-tenue">Arrastre <i class="fa fa-bars"></i> para ordenar</small>
                        <button type="button" class="mx-btn chico" onclick="agregarPregunta()"><i class="fa fa-plus"></i> Agregar pregunta</button>
                    </div>
                    <div class="ev-preguntas" id="listaPreguntas"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn" id="btnGenerarCopia" onclick="generarCopia()" style="float: left;"><i class="fa fa-copy"></i> Generar copia</button>
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="mx-btn primario" id="btnGuardarEvaluacion" onclick="guardarEvaluacion()"><i class="fa fa-save"></i> Guardar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="vistas/com/Evaluaciones/evaluaciones.js"></script>
</body>

</html>
