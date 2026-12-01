<html lang="es">

<head>
    <script>
        altura();
    </script>
    <style>
        /* Filtros: período, búsqueda, área, sub-área y evaluaciones (lista del período y modal de registro) */
        .prp-total {
            align-self: center;
            margin-left: auto;
            font-size: 12.5px;
        }

        #tablaPRP td:last-child {
            width: 1%;
            white-space: nowrap;
        }

        #tablaNoRegistrados td:first-child {
            width: 1%;
        }

        .prp-aviso-acciones {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 14px;
            margin-top: 8px;
        }
    </style>
</head>

<body>
    <div class="mx-page" id="PRPContenedor">
        <div class="mx-migas">Ev. Desempeño &rsaquo; <b>Registro de participantes</b></div>
        <h1 class="mx-titulo">Registro de participantes</h1>
        <p class="mx-subtitulo">Colaboradores que participan en las evaluaciones del período. Al registrarlos se generan sus evaluaciones según la composición del período.</p>

        <div class="mx-acciones">
            <button type="button" class="mx-btn primario" onclick="nuevoParticipante()" id="btnNuevo"><i class="fa fa-user-plus"></i> Registrar participantes</button>
        </div>

        <!-- Evaluaciones que se habilitan según la composición del período -->
        <div id="composicionPeriodo"></div>

        <!-- Avance de la generación de evaluaciones (mxAvance) y avisos de participantes sin evaluaciones -->
        <div id="avanceGeneracion"></div>
        <div id="avisoEvaluaciones"></div>

        <div class="mx-tarjeta sin-relleno">
            <div class="mx-filtros">
                <select class="mx-control" id="cboPeriodo" aria-label="Período"></select>
                <div class="mx-buscador">
                    <i class="fa fa-search"></i>
                    <input type="search" class="mx-control" id="txtBuscarParticipante" placeholder="Buscar por nombre, documento, puesto o área..." aria-label="Buscar participante">
                </div>
                <select class="mx-control" id="cboFiltroArea" aria-label="Área"></select>
                <select class="mx-control" id="cboFiltroSubArea" aria-label="Sub-área"></select>
                <select class="mx-control" id="cboFiltroEvaluaciones" aria-label="Evaluaciones"></select>
                <span class="mx-texto-tenue prp-total" id="lblTotalParticipantes"></span>
            </div>
            <div class="table-responsive">
                <table id="tablaPRP" class="mx-tabla mx-tabla-movil">
                    <thead>
                        <tr>
                            <th>Participante</th>
                            <th>Puesto</th>
                            <th>Categoría</th>
                            <th>Área / Sub-área</th>
                            <th data-tip="Evaluaciones asignadas en el período (objetivos y competencias). Solo funciones: no le corresponden (operarios sin evaluación de competencias). Falta configurar: no hay evaluación para su puesto o categoría en Configuración > Evaluaciones. Por generar: configurada, aún no generada.">Evaluaciones</th>
                            <th>Estado</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Registro de participantes: colaboradores aún no registrados en el período -->
    <div id="modalNuevoParticipante" class="modal fade mx-modal" role="dialog" aria-labelledby="modalEvaluacionesTitulo">
        <div class="modal-dialog" style="width: 960px; max-width: 95%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="modalEvaluacionesTitulo"><i class="fa fa-user-plus"></i> Registrar participantes</h4>
                </div>
                <div class="modal-body" style="padding: 0;">
                    <div class="mx-filtros">
                        <div class="mx-buscador">
                            <i class="fa fa-search"></i>
                            <input type="search" class="mx-control" id="txtBuscarNoRegistrado" placeholder="Buscar por nombre, documento, puesto o área..." aria-label="Buscar colaborador">
                        </div>
                        <select class="mx-control" id="cboModalArea" aria-label="Área"></select>
                        <select class="mx-control" id="cboModalSubArea" aria-label="Sub-área"></select>
                        <span class="mx-texto-tenue prp-total" id="lblTotalNoRegistrados"></span>
                    </div>
                    <div class="table-responsive">
                        <table id="tablaNoRegistrados" class="mx-tabla mx-tabla-movil">
                            <thead>
                                <tr>
                                    <th></th>
                                    <th>Colaborador</th>
                                    <th>Puesto</th>
                                    <th>Área / Sub-área</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cerrar</button>
                    <button type="button" class="mx-btn primario" id="btnActivarTodos" onclick="activarTodosUsuarios()"><i class="fa fa-users"></i> Registrar a todos</button>
                </div>
            </div>
        </div>
    </div>

    <script src="vistas/com/PRP/registro_prp.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
</body>

</html>
