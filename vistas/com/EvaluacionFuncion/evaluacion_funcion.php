<html lang="es">

<head>
    <link href="vistas/com/EvaluacionFuncion/visor_funcion.css" rel="stylesheet" />
    <link href="vistas/com/EvaluacionFuncion/evaluacion_funcion.css" rel="stylesheet" />
    <script>
        altura();
    </script>
    <style>
        #tablaEvaluaciones td:last-child {
            white-space: nowrap;
        }
    </style>
</head>

<body>
    <div class="mx-page">
        <div class="mx-migas">Ev. Desempeño &rsaquo; <b>Ev. Funciones</b></div>
        <h1 class="mx-titulo">Evaluación de funciones</h1>
        <p class="mx-subtitulo" id="lblSubtitulo">Califica las funciones del puesto de cada participante del período.</p>
        <div class="ef-composicion" id="lblComposicion"></div>

        <div class="mx-indicadores">
            <div class="mx-indicador">
                <div class="mx-indicador-icono verde"><i class="fa fa-check-circle"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Finalizadas</div>
                    <div class="mx-indicador-valor"><span id="indFinalizadas">0</span> <span class="mx-tendencia" id="indFinalizadasPct">0%</span></div>
                    <div class="mx-indicador-pie">de <span id="indTotal">0</span> participantes</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono"><i class="fa fa-pencil"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">En proceso</div>
                    <div class="mx-indicador-valor" id="indEnProceso">0</div>
                    <div class="mx-indicador-pie">con funciones por calificar</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono ambar"><i class="fa fa-clock-o"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Sin calificar</div>
                    <div class="mx-indicador-valor" id="indPendientes">0</div>
                    <div class="mx-indicador-pie"><span id="indSinFunciones">0</span> con puesto sin funciones</div>
                </div>
            </div>
            <div class="mx-indicador" data-tip="Evaluaciones finalizadas por el líder que Talento Humano ya calibró (revisión por función con el líder). El resultado vigente de una evaluación calibrada es el calibrado.">
                <div class="mx-indicador-icono violeta"><i class="fa fa-balance-scale"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Calibradas</div>
                    <div class="mx-indicador-valor"><span id="indCalibradas">0</span> <span class="mx-tendencia" id="indCalibradasPct">0%</span></div>
                    <div class="mx-indicador-pie"><span id="indPorCalibrar">0</span> finalizadas por calibrar</div>
                </div>
            </div>
            <div class="mx-indicador" data-tip="Promedio del cumplimiento vigente (calibrado si existe; si no, el del líder) de las evaluaciones finalizadas, con el nivel de la escala en cuyo rango cae.">
                <div class="mx-indicador-icono violeta"><i class="fa fa-line-chart"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Cumplimiento promedio</div>
                    <div class="mx-indicador-valor" id="indPromedio">-</div>
                    <div class="mx-indicador-pie"><span id="indPromedioNivel">de las evaluaciones finalizadas</span></div>
                </div>
            </div>
        </div>

        <div class="mx-acciones">
            <button type="button" class="mx-btn" id="btnExportar" onclick="exportarExcel()"><i class="fa fa-file-excel-o"></i> Exportar reporte</button>
            <button type="button" class="mx-btn" id="btnExportarAuditoria" onclick="exportarAuditoria()" data-tip="Quién inició, abrió, modificó, finalizó o reabrió cada evaluación del período"><i class="fa fa-shield"></i> Exportar auditoría</button>
        </div>

        <div id="avisoPeriodo"></div>

        <div class="mx-tarjeta sin-relleno">
            <div class="mx-filtros">
                <select class="mx-control" id="cboPeriodo" aria-label="Período"></select>
                <div class="mx-buscador">
                    <i class="fa fa-search"></i>
                    <input type="search" class="mx-control" id="txtBuscar" placeholder="Buscar por nombre, documento, puesto, área o líder..." aria-label="Buscar">
                </div>
                <select class="mx-control" id="cboFiltroEstado" aria-label="Estado de la evaluación">
                    <option value="">Todos los estados</option>
                    <option value="SIN_INICIAR">Sin iniciar</option>
                    <option value="PENDIENTE">Pendiente</option>
                    <option value="EN_PROCESO">En proceso</option>
                    <option value="FINALIZADA">Finalizada</option>
                </select>
                <select class="mx-control" id="cboFiltroCalibracion" aria-label="Calibración de Talento Humano">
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
                            <th>Líder directo</th>
                            <th>Avance</th>
                            <th>Cumplimiento</th>
                            <th>Estado</th>
                            <th style="width: 120px;">Acciones</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>

    <!-- Evaluación de un colaborador -->
    <div id="modalEvaluacion" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalEvaluacion">
        <div class="modal-dialog" style="width: 1120px; max-width: 96%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalEvaluacion"><i class="fa fa-check-square-o"></i> Evaluación de funciones</h4>
                </div>
                <div class="modal-body">
                    <!-- Visor compartido con los reportes (visor_funcion.js) -->
                    <div id="visorEvaluacion"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn" id="btnReabrir" onclick="reabrirEvaluacion()" style="margin-right: auto;"><i class="fa fa-unlock"></i> Reabrir</button>
                    <button type="button" class="mx-btn" id="btnQuitarCalibracion" onclick="quitarCalibracion()" style="margin-right: auto;" data-tip="Vuelve a la calificación del líder. Lo calibrado queda en la auditoría."><i class="fa fa-undo"></i> Quitar calibración</button>
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cerrar</button>
                    <button type="button" class="mx-btn" id="btnGuardar" onclick="guardarEvaluacion(false)"><i class="fa fa-save"></i> Guardar avance</button>
                    <button type="button" class="mx-btn primario" id="btnFinalizar" onclick="guardarEvaluacion(true)"><i class="fa fa-check"></i> Finalizar evaluación</button>
                    <button type="button" class="mx-btn primario" id="btnCalibrar" onclick="calibrarEvaluacion()"><i class="fa fa-balance-scale"></i> Guardar calibración</button>
                </div>
            </div>
        </div>
    </div>

    <script src="vistas/com/EvaluacionFuncion/visor_funcion.js"></script>
    <script src="vistas/com/EvaluacionFuncion/evaluacion_funcion.js"></script>
</body>

</html>
