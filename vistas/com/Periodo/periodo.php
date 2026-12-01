<html lang="es">

<head>
    <script>
        altura();
    </script>
    <style>
        .pe-fila {
            display: grid;
            grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr);
            gap: 14px;
            align-items: start;
        }

        @media (max-width: 1100px) {
            .pe-fila {
                grid-template-columns: minmax(0, 1fr);
            }
        }

        .pe-vigencia {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .pe-estado {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            min-height: 36px;
        }

        /* Tarjetas de periodos */
        .pe-periodos {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
            gap: 10px;
            max-height: 330px;
            overflow-y: auto;
            padding: 2px;
        }

        .pe-periodo {
            border: 2px solid var(--mx-borde);
            border-radius: 10px;
            padding: 12px;
            cursor: pointer;
            background: #fff;
            transition: border-color .15s, background-color .15s;
            text-align: left;
            width: 100%;
        }

        .pe-periodo:hover {
            border-color: #9cc9ec;
        }

        .pe-periodo.seleccionado {
            border-color: var(--mx-primario);
            background: var(--mx-primario-suave);
        }

        .pe-periodo .pe-anio {
            font-size: 16px;
            font-weight: 700;
            color: var(--mx-texto);
        }

        .pe-periodo .pe-modelo {
            font-weight: 600;
            color: var(--mx-texto);
            margin: 6px 0 2px;
        }

        .pe-periodo .pe-componentes {
            display: flex;
            gap: 6px;
            align-items: center;
            font-size: 12px;
            color: var(--mx-texto-2);
            margin-top: 8px;
        }

        /* Ejes */
        .pe-ejes {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        @media (max-width: 900px) {
            .pe-ejes {
                grid-template-columns: minmax(0, 1fr);
            }
        }

        .pe-eje {
            border: 1px solid var(--mx-borde);
            border-radius: 10px;
            padding: 12px;
        }

        .pe-eje-titulo {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .pe-eje-titulo i {
            font-size: 18px;
        }

        .pe-cortes {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }

        .pe-cortes .mx-campo {
            margin-bottom: 0;
        }

        .pe-cortes label {
            font-size: 11.5px !important;
        }

        /* Composicion del eje */
        .pe-composicion {
            margin-top: 12px;
            border-top: 1px dashed var(--mx-borde);
            padding-top: 10px;
        }

        .pe-composicion-titulo {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            font-weight: 700;
            color: var(--mx-texto);
            margin-bottom: 6px;
        }

        .pe-componente {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 76px auto;
            gap: 8px;
            align-items: center;
            padding: 5px 0;
        }

        .pe-componente span {
            font-size: 12.5px;
            color: var(--mx-texto);
        }

        .pe-componente input[type=number] {
            height: 30px;
            padding: 4px 8px;
            text-align: right;
        }

        .pe-componente .mx-casilla {
            margin: 0;
            white-space: nowrap;
        }

        .pe-suma.error {
            color: var(--mx-rojo);
        }

        /* Reglas */
        .pe-regla {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 0;
            border-bottom: 1px solid #eef1f6;
        }

        .pe-regla:last-child {
            border-bottom: 0;
        }

        .pe-regla-icono {
            width: 36px;
            height: 36px;
            flex: 0 0 36px;
            border-radius: 9px;
            background: var(--mx-primario-suave);
            color: var(--mx-primario);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
        }

        .pe-regla b {
            display: block;
            color: var(--mx-texto);
        }

        .pe-regla small {
            color: var(--mx-tenue);
        }

        .pe-regla .mx-interruptor {
            margin-left: auto;
        }

        /* Matriz 9Box */
        .pe-orientacion {
            max-width: 460px;
            margin-bottom: 12px;
        }

        .pe-matriz {
            display: grid;
            grid-template-columns: 34px 56px repeat(3, minmax(0, 1fr));
            grid-template-rows: repeat(3, minmax(78px, auto)) auto auto;
            gap: 8px;
            align-items: stretch;
        }

        .pe-eje-y {
            grid-column: 1;
            grid-row: 1 / span 3;
            writing-mode: vertical-rl;
            transform: rotate(180deg);
            text-align: center;
            font-weight: 700;
            color: var(--mx-texto-2);
            border-left: 2px solid var(--mx-texto-2);
            padding-left: 6px;
        }

        .pe-nivel-y {
            grid-column: 2;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            font-size: 12px;
            color: var(--mx-tenue);
            padding-right: 4px;
        }

        .pe-celda {
            border-radius: 10px;
            border: 1px solid rgba(0, 0, 0, .06);
            padding: 10px 8px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 6px;
            text-align: center;
            cursor: pointer;
            transition: transform .12s, box-shadow .12s;
            font-weight: 600;
            color: var(--mx-texto);
            background: #fff;
        }

        .pe-celda:hover,
        .pe-celda:focus-visible {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(15, 30, 60, .12);
            outline: none;
        }

        .pe-celda .pe-total {
            background: #fff;
            border-radius: 999px;
            padding: 1px 10px;
            font-size: 12px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, .08);
        }

        .pe-celda small {
            font-weight: 500;
            color: var(--mx-texto-2);
            font-size: 11px;
        }

        .pe-nivel-x {
            grid-row: 4;
            text-align: center;
            font-size: 12px;
            color: var(--mx-tenue);
        }

        .pe-eje-x {
            grid-row: 5;
            grid-column: 3 / span 3;
            text-align: center;
            font-weight: 700;
            color: var(--mx-texto-2);
            border-top: 2px solid var(--mx-texto-2);
            padding-top: 4px;
        }

        /* Comparativo */
        .pe-comparativo th,
        .pe-comparativo td {
            text-align: center;
            font-size: 12px !important;
        }

        .pe-comparativo td:first-child,
        .pe-comparativo th:first-child {
            text-align: left;
        }

        .pe-modelo-nuevo {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }

        .pe-opcion {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            border: 2px solid var(--mx-borde);
            border-radius: 8px;
            padding: 10px 12px;
            cursor: pointer;
            margin: 0;
            font-weight: normal;
        }

        .pe-opcion.seleccionado {
            border-color: var(--mx-primario);
            background: var(--mx-primario-suave);
        }

        .pe-opcion input {
            margin-top: 3px;
        }

        .pe-opcion b {
            display: block;
            color: var(--mx-texto);
        }

        .pe-opcion small {
            color: var(--mx-tenue);
        }

        .pe-color {
            width: 60px;
            height: 36px;
            padding: 2px;
            border: 1px solid var(--mx-borde);
            border-radius: 7px;
            cursor: pointer;
        }
    </style>
</head>

<body>
    <div class="mx-page">
        <div class="mx-migas">Configuración &rsaquo; <b>Configuración por período y Matriz 9Box</b></div>
        <h1 class="mx-titulo">Configuración por Período y Matriz 9Box</h1>
        <p class="mx-subtitulo">Define el modelo de evaluación de cada período y configura los ejes, cuadrantes y reglas del 9Box.</p>

        <div class="mx-indicadores">
            <div class="mx-indicador">
                <div class="mx-indicador-icono"><i class="fa fa-calendar"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Períodos configurados</div>
                    <div class="mx-indicador-valor" id="indPeriodos">0</div>
                    <div class="mx-indicador-pie" id="indAnios">&nbsp;</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono"><i class="fa fa-file-text-o"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Modelo activo</div>
                    <div class="mx-indicador-valor texto" id="indModeloActivo">Sin período abierto</div>
                    <div class="mx-indicador-pie" id="indPeriodoActivo">&nbsp;</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono violeta"><i class="fa fa-cog"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Ejes configurados</div>
                    <div class="mx-indicador-valor" id="indEjes">0</div>
                    <div class="mx-indicador-pie" id="indEjesNombres">&nbsp;</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono ambar"><i class="fa fa-bullhorn"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Publicación del período seleccionado</div>
                    <div class="mx-indicador-valor texto"><span id="indPublicacion">-</span> <span id="indPublicacionEstado"></span></div>
                    <div class="mx-indicador-pie" id="indPublicacionUsuario">&nbsp;</div>
                </div>
            </div>
        </div>

        <div class="mx-acciones">
            <button type="button" class="mx-btn primario" onclick="nuevoPeriodo()"><i class="fa fa-plus"></i> Nuevo período</button>
            <button type="button" class="mx-btn" id="btnPublicar" onclick="publicarConfiguracion()"><i class="fa fa-paper-plane"></i> Publicar configuración</button>
            <button type="button" class="mx-btn" id="btnDuplicar" onclick="duplicarPeriodo()"><i class="fa fa-copy"></i> Duplicar período</button>
            <button type="button" class="mx-btn" onclick="abrirHistorial()"><i class="fa fa-history"></i> Historial</button>
        </div>

        <!-- Fila 1: periodo seleccionado y modelos -->
        <div class="pe-fila">
            <div class="mx-tarjeta">
                <div class="mx-tarjeta-titulo"><i class="fa fa-calendar"></i> Configuración del período</div>
                <p class="mx-tarjeta-sub">Seleccione el período a configurar. Los cambios quedan en borrador hasta publicarlos.</p>
                <div class="row">
                    <div class="col-sm-5 mx-campo">
                        <label for="cboPeriodo">Período</label>
                        <select id="cboPeriodo"></select>
                    </div>
                    <div class="col-sm-7 mx-campo">
                        <label for="txtFechaInicio">Vigencia</label>
                        <div class="pe-vigencia">
                            <input type="text" class="mx-control" id="txtFechaInicio" placeholder="dd/mm/aaaa" autocomplete="off" aria-label="Fecha de inicio">
                            <span>a</span>
                            <input type="text" class="mx-control" id="txtFechaFin" placeholder="dd/mm/aaaa" autocomplete="off" aria-label="Fecha de fin">
                        </div>
                    </div>
                    <div class="col-sm-7 mx-campo">
                        <label for="cboModeloEvaluacion">Modelo de evaluación <i class="fa fa-info-circle mx-texto-tenue" data-tip="Define qué alimenta el eje de desempeño del 9Box. No se puede cambiar si el período ya tiene participantes o evaluaciones."></i></label>
                        <select id="cboModeloEvaluacion"></select>
                    </div>
                    <div class="col-sm-5 mx-campo">
                        <label>Estado</label>
                        <div class="pe-estado" id="estadoPeriodo"></div>
                    </div>
                </div>
                <div class="mx-flex" style="justify-content: flex-end;">
                    <button type="button" class="mx-btn peligro chico" id="btnEliminarPeriodo" onclick="eliminarPeriodo()"><i class="fa fa-trash-o"></i> Eliminar</button>
                    <button type="button" class="mx-btn primario chico" id="btnGuardarPeriodo" onclick="guardarPeriodoSeleccionado()"><i class="fa fa-save"></i> Guardar período</button>
                </div>
            </div>

            <div class="mx-tarjeta">
                <div class="mx-tarjeta-titulo"><i class="fa fa-th-large"></i> Modelo de evaluación por período</div>
                <p class="mx-tarjeta-sub">Haga clic en un período para configurarlo.</p>
                <div class="pe-periodos" id="listaPeriodos"></div>
            </div>
        </div>

        <!-- Fila 2: ejes y reglas -->
        <div class="pe-fila">
            <div class="mx-tarjeta">
                <div class="mx-tarjeta-titulo"><i class="fa fa-bar-chart"></i> Configuración de ejes del 9Box
                    <button type="button" class="mx-btn primario chico mx-derecha" id="btnGuardarEjes" onclick="guardarEjes()"><i class="fa fa-save"></i> Guardar ejes</button>
                </div>
                <p class="mx-tarjeta-sub">Nombre, cortes y composición de cada eje. Un valor desde el corte "medio" es medio y desde el corte "alto" es alto.
                    El valor del eje es el promedio ponderado de sus componentes, escalado a su máximo.</p>
                <div class="pe-ejes" id="ejes"></div>
            </div>

            <div class="mx-tarjeta">
                <div class="mx-tarjeta-titulo"><i class="fa fa-list-alt"></i> Reglas del período</div>
                <p class="mx-tarjeta-sub">Funcionalidades habilitadas para este período. Reportes y preguntas por período están siempre disponibles.</p>
                <div id="reglas"></div>
            </div>
        </div>

        <!-- Fila 3: matriz y comparativo -->
        <div class="pe-fila">
            <div class="mx-tarjeta">
                <div class="mx-tarjeta-titulo"><i class="fa fa-th"></i> <span id="tituloMatriz">Vista previa: Matriz 9Box</span>
                    <button type="button" class="mx-btn chico mx-derecha" id="btnConteo" onclick="actualizarConteo()" data-tip="Cuenta a los evaluados del período en cada cuadrante con los cortes configurados"><i class="fa fa-refresh"></i> Actualizar conteo</button>
                </div>
                <p class="mx-tarjeta-sub"><span id="lblConteo">Sin conteo.</span> Haga clic en un cuadrante para editar su nombre, recomendación y color.</p>
                <div class="mx-campo pe-orientacion">
                    <label for="cboOrientacion" data-tip="Solo cambia cómo se dibuja la matriz en las pantallas, reportes y PDF; el cálculo de los cuadrantes es el mismo.">Eje vertical de la matriz</label>
                    <select id="cboOrientacion" class="mx-control">
                        <option value="X">Desempeño en vertical, potencial en horizontal (matriz de Talento Humano)</option>
                        <option value="Y">Potencial en vertical, desempeño en horizontal (matriz original)</option>
                    </select>
                </div>
                <div class="pe-matriz" id="matriz"></div>
            </div>

            <div class="mx-tarjeta">
                <div class="mx-tarjeta-titulo"><i class="fa fa-columns"></i> Comparativo entre períodos</div>
                <div class="row mx-mt">
                    <div class="col-xs-6 mx-campo"><select id="cboComparaA" aria-label="Período A"></select></div>
                    <div class="col-xs-6 mx-campo"><select id="cboComparaB" aria-label="Período B"></select></div>
                </div>
                <div class="table-responsive">
                    <table class="mx-tabla pe-comparativo" id="tablaComparativo"></table>
                </div>
            </div>
        </div>
    </div>

    <!-- Nuevo período -->
    <div id="modalPeriodo" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalPeriodo">
        <div class="modal-dialog" style="width: 600px; max-width: 95%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalPeriodo"><i class="fa fa-calendar"></i> Nuevo período</h4>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-sm-6 mx-campo">
                            <label for="txtNuevoInicio">Fecha de inicio <span class="mx-requerido">*</span></label>
                            <input type="text" class="mx-control" id="txtNuevoInicio" placeholder="dd/mm/aaaa" autocomplete="off">
                        </div>
                        <div class="col-sm-6 mx-campo">
                            <label for="txtNuevoFin">Fecha de fin <span class="mx-requerido">*</span></label>
                            <input type="text" class="mx-control" id="txtNuevoFin" placeholder="dd/mm/aaaa" autocomplete="off">
                        </div>
                    </div>
                    <div class="mx-campo">
                        <label>Modelo de evaluación <span class="mx-requerido">*</span></label>
                        <div class="pe-modelo-nuevo" id="opcionesModeloNuevo" role="radiogroup" aria-label="Modelo de evaluación"></div>
                    </div>
                    <div class="mx-campo">
                        <label>Al crear el período</label>
                        <div class="pe-modelo-nuevo" role="radiogroup" aria-label="Estado inicial">
                            <label class="pe-opcion seleccionado"><input type="radio" name="estadoNuevo" value="0" checked>
                                <span><b>Dejarlo programado</b><small>Se configura con anticipación; el período abierto no cambia.</small></span></label>
                            <label class="pe-opcion"><input type="radio" name="estadoNuevo" value="1">
                                <span><b>Abrirlo ahora</b><small>Queda abierto y el período abierto actual se cierra.</small></span></label>
                        </div>
                    </div>
                    <div class="mx-aviso" style="margin-bottom: 0;"><i class="fa fa-info-circle"></i>
                        <div>Se copian los ejes, cuadrantes y reglas del período más reciente; luego puede ajustarlos.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="mx-btn primario" id="btnCrearPeriodo" onclick="crearPeriodo()"><i class="fa fa-save"></i> Crear período</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Cuadrante -->
    <div id="modalCuadrante" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalCuadrante">
        <div class="modal-dialog" style="width: 520px; max-width: 95%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalCuadrante"><i class="fa fa-th"></i> <span>Cuadrante</span></h4>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-xs-9 mx-campo">
                            <label for="txtCuadranteTitulo">Nombre <span class="mx-requerido">*</span></label>
                            <input type="text" class="mx-control" id="txtCuadranteTitulo" maxlength="80">
                        </div>
                        <div class="col-xs-3 mx-campo">
                            <label for="txtCuadranteColor">Color</label>
                            <input type="color" class="pe-color" id="txtCuadranteColor">
                        </div>
                    </div>
                    <div class="mx-campo">
                        <label for="txtCuadranteRecomendacion">Recomendación</label>
                        <textarea class="mx-control" id="txtCuadranteRecomendacion" maxlength="300" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="mx-btn primario" id="btnGuardarCuadrante" onclick="guardarCuadrante()"><i class="fa fa-save"></i> Guardar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Historial -->
    <div id="modalHistorial" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalHistorial">
        <div class="modal-dialog" style="width: 860px; max-width: 95%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalHistorial"><i class="fa fa-history"></i> Historial de cambios</h4>
                </div>
                <div class="modal-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="mx-tabla" id="tablaHistorial">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Período</th>
                                    <th>Cambio</th>
                                    <th>Detalle</th>
                                    <th>Usuario</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="vistas/com/util/nine_box.js"></script>
    <script src="vistas/com/Periodo/periodo.js"></script>
</body>

</html>
