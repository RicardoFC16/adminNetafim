<html lang="es">

<head>
    <link href="vistas/com/Pdi/pdi.css" rel="stylesheet" />
    <script>
        altura();
    </script>
</head>

<body>
    <div class="mx-page">
        <div class="mx-migas">Configuración &rsaquo; <b>Configuración PDI</b></div>
        <h1 class="mx-titulo">Configuración del PDI 70-20-10</h1>
        <p class="mx-subtitulo">Define por período quiénes pueden tener plan de desarrollo, el peso de cada dimensión, el plazo de seguimiento y los documentos de apoyo.</p>

        <div class="mx-acciones pd-barra">
            <div class="pd-barra-periodo" style="margin-left: 0;"><select class="mx-control" id="cboPeriodo" aria-label="Período"></select></div>
            <span class="mx-chip ambar pd-sin-guardar" id="lblSinGuardar" style="display: none;"><i class="fa fa-exclamation-circle"></i> Cambios sin guardar</span>
            <button type="button" class="mx-btn primario" id="btnGuardar" onclick="guardarConfiguracion()" style="margin-left: auto;"><i class="fa fa-save"></i> Guardar configuración</button>
        </div>

        <div class="mx-columnas-2" style="align-items: start;">
            <div>
                <section class="mx-tarjeta">
                    <h2 class="pd-tarjeta-titulo"><i class="fa fa-check-circle-o"></i> Habilitación y elegibilidad
                        <label class="mx-interruptor" style="margin-left: auto;" aria-label="PDI habilitado en el período"><input type="checkbox" id="chkHabilitado"><span></span></label></h2>
                    <p class="mx-texto-tenue" style="margin-top: -6px;">Con el PDI habilitado, se registra el plan de los colaboradores elegibles y Talento Humano lo aprueba.</p>
                    <div class="pd-criterios" role="radiogroup" aria-label="Criterio de elegibilidad">
                        <label class="pd-criterio" data-criterio="CUADRANTE"><input type="radio" name="criterio" value="CUADRANTE">
                            <span><b>Cuadrantes del 9Box</b><small>Elegible si su resultado del 9Box está en los cuadrantes marcados.</small></span></label>
                        <label class="pd-criterio" data-criterio="FUNCION"><input type="radio" name="criterio" value="FUNCION">
                            <span><b>Nivel de evaluación de funciones</b><small>Elegible si su evaluación de funciones finalizada alcanza los niveles marcados.</small></span></label>
                    </div>
                    <div class="mx-campo">
                        <label id="lblValores">Resultados elegibles</label>
                        <div class="pd-valores" id="listaValores"></div>
                        <div class="mx-ayuda"><span id="lblDisponible"></span></div>
                    </div>
                </section>

                <section class="mx-tarjeta">
                    <h2 class="pd-tarjeta-titulo"><i class="fa fa-pie-chart"></i> Dimensiones 70-20-10
                        <span class="pd-total-config" id="lblTotalPesos" style="margin-left: auto;">100%</span></h2>
                    <div class="table-responsive">
                        <table class="mx-tabla pd-dimensiones-config">
                            <thead>
                                <tr>
                                    <th>Dimensión</th>
                                    <th>Descripción</th>
                                    <th style="width: 100px;">Peso (%)</th>
                                </tr>
                            </thead>
                            <tbody id="tablaDimensiones"></tbody>
                        </table>
                    </div>
                    <div class="mx-ayuda"><span>Las actividades de cada dimensión deben sumar su peso; el plan suma 100%.</span></div>
                </section>
            </div>

            <div>
                <section class="mx-tarjeta">
                    <h2 class="pd-tarjeta-titulo"><i class="fa fa-clock-o"></i> Seguimiento del plan</h2>
                    <p class="mx-texto-tenue" style="margin-top: -6px;">Con el plan vigente, el líder o el colaborador registran el avance de las actividades. Si pasa el plazo sin un seguimiento, el plan queda con seguimiento pendiente.</p>
                    <div class="mx-campo">
                        <label for="txtDiasSeguimiento">Días máximos entre seguimientos <span class="mx-requerido">*</span></label>
                        <input type="number" class="mx-control" id="txtDiasSeguimiento" min="1" step="1" style="max-width: 140px;">
                        <div class="mx-ayuda"><span id="lblEjemploSeguimiento"></span></div>
                    </div>
                </section>

                <section class="mx-tarjeta">
                    <h2 class="pd-tarjeta-titulo"><i class="fa fa-folder-open-o"></i> Documentos del PDI</h2>
                    <div id="listaDocumentos"></div>
                    <div class="mx-zona-carga mx-mt" id="zonaDocumento" tabindex="0" role="button" aria-label="Seleccionar documento">
                        <i class="fa fa-cloud-upload"></i>
                        <b>Arrastra el documento aquí</b>
                        <small>o haz clic para seleccionar</small>
                        <small id="lblFormatos"></small>
                        <input type="file" id="fileDocumento">
                    </div>
                    <div class="mx-archivo-elegido" id="documentoElegido"><i class="fa fa-file-o"></i><span></span></div>
                    <label class="mx-casilla"><input type="checkbox" id="chkTodosPeriodos"> Disponible en todos los períodos</label>
                    <button type="button" class="mx-btn chico mx-mt" id="btnSubir" onclick="subirDocumento()"><i class="fa fa-upload"></i> Subir documento</button>
                </section>
            </div>
        </div>
    </div>

    <script src="vistas/com/Pdi/pdi_comun.js"></script>
    <script src="vistas/com/Pdi/configuracion.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
</body>

</html>
