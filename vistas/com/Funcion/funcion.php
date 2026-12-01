<html lang="es">

<head>
    <script>
        altura();
    </script>
    <style>
        .fn-numero {
            color: var(--mx-primario);
            font-weight: 700;
            margin-right: 4px;
        }

        .fn-expandir {
            transition: transform .15s;
        }

        tr.shown .fn-expandir {
            transform: rotate(90deg);
        }

        .mx-filtros .ts-wrapper.fn-filtro-puesto {
            flex: 1 1 280px;
        }

        .fn-funcion {
            color: var(--mx-texto);
            font-weight: 500;
        }

        #tablaFunciones td:last-child {
            white-space: nowrap;
        }

        /* Escala: rango del promedio y porcentaje fuera de su rango */
        .fn-rango {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .fn-rango span {
            color: var(--mx-tenue);
            font-size: 12px;
        }

        .mx-control.fn-fuera-rango {
            border-color: var(--mx-ambar);
            box-shadow: 0 0 0 3px var(--mx-ambar-suave);
        }

        .fn-detalle-completo {
            padding: 6px 4px 6px 46px;
            white-space: pre-wrap;
            color: var(--mx-texto-2);
            line-height: 1.5;
        }

        .fn-ultima-carga .mx-lista li > i.fa-check-circle { color: var(--mx-verde); }
        .fn-ultima-carga .mx-lista li > i.fa-times-circle { color: var(--mx-rojo); }
        .fn-ultima-carga .mx-lista li > i.fa-refresh { color: var(--mx-primario); }
    </style>
</head>

<body>
    <div class="mx-page">
        <div class="mx-migas">Configuración &rsaquo; <b>Funciones por puesto</b></div>
        <h1 class="mx-titulo">Funciones por Puesto</h1>
        <p class="mx-subtitulo" id="lblSubtitulo">Registra las funciones de cada puesto; los colaboradores las toman de su puesto.</p>

        <div class="mx-indicadores">
            <div class="mx-indicador">
                <div class="mx-indicador-icono"><i class="fa fa-briefcase"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Puestos con funciones</div>
                    <div class="mx-indicador-valor"><span id="indPuestosConFunciones">0</span> <span class="mx-tendencia" id="indPuestosPorcentaje">0%</span></div>
                    <div class="mx-indicador-pie">de <span id="indPuestos">0</span> puestos activos</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono"><i class="fa fa-file-text-o"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Funciones registradas</div>
                    <div class="mx-indicador-valor" id="indFunciones">0</div>
                    <div class="mx-indicador-pie">Promedio: <span id="indPromedio">0</span> por puesto</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono ambar"><i class="fa fa-clock-o"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Pendientes de carga</div>
                    <div class="mx-indicador-valor"><span id="indPendientes">0</span> <span class="mx-tendencia ambar mx-oculto" id="indExceden"></span></div>
                    <div class="mx-indicador-pie">Puestos sin funciones</div>
                </div>
            </div>
            <div class="mx-indicador">
                <div class="mx-indicador-icono"><i class="fa fa-cloud-upload"></i></div>
                <div>
                    <div class="mx-indicador-etiqueta">Última importación</div>
                    <div class="mx-indicador-valor texto"><span id="indUltimaFecha">Sin cargas</span> <span id="indUltimaEstado"></span></div>
                    <div class="mx-indicador-pie" id="indUltimaDetalle">&nbsp;</div>
                </div>
            </div>
        </div>

        <div class="mx-acciones">
            <button type="button" class="mx-btn primario" onclick="nuevaFuncion()"><i class="fa fa-plus"></i> Nueva función</button>
            <button type="button" class="mx-btn" onclick="enfocarCargaMasiva()"><i class="fa fa-upload"></i> Carga masiva</button>
            <button type="button" class="mx-btn" onclick="descargarFormato()"><i class="fa fa-download"></i> Descargar plantilla</button>
            <button type="button" class="mx-btn" onclick="exportarExcel()" id="btnExportar"><i class="fa fa-file-excel-o"></i> Exportar</button>
            <button type="button" class="mx-btn neutro" onclick="abrirLimite()"><i class="fa fa-sliders"></i> Límite por puesto: <b id="lblLimite">-</b></button>
            <button type="button" class="mx-btn neutro" onclick="abrirEscala()" data-tip="Niveles con que el líder califica cada función en Ev. Funciones y rango del promedio que alcanza cada nivel"><i class="fa fa-signal"></i> Escala de evaluación</button>
        </div>

        <div class="mx-distribucion">
            <div class="mx-tarjeta sin-relleno">
                <div class="mx-filtros">
                    <div class="mx-buscador">
                        <i class="fa fa-search"></i>
                        <input type="search" class="mx-control" id="txtBuscar" placeholder="Buscar por puesto, función o detalle..." aria-label="Buscar">
                    </div>
                    <select class="mx-control" id="cboFiltroEmpresa" aria-label="Empresa">
                        <option value="">Todas las empresas</option>
                    </select>
                    <select class="mx-control fn-filtro-puesto" id="cboFiltroPuesto" aria-label="Puesto"></select>
                    <select class="mx-control" id="cboFiltroEstado" aria-label="Estado">
                        <option value="">Todos los estados</option>
                        <option value="1">Activas</option>
                        <option value="0">Inactivas</option>
                    </select>
                    <select class="mx-control" id="cboFiltroLimite" aria-label="Cantidad de funciones">
                        <option value="">Cualquier cantidad</option>
                        <option value="excede">Exceden el límite</option>
                    </select>
                </div>
                <div class="table-responsive">
                    <table id="tablaFunciones" class="mx-tabla">
                        <thead>
                            <tr>
                                <th style="width: 28px;"></th>
                                <th>Puesto</th>
                                <th>Función</th>
                                <th>Detalle de función</th>
                                <th style="width: 80px;">Estado</th>
                                <th style="width: 110px;">Acciones</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>

            <div>
                <div class="mx-tarjeta" id="panelCargaMasiva">
                    <div class="mx-tarjeta-titulo"><i class="fa fa-upload"></i> Carga masiva</div>
                    <p class="mx-tarjeta-sub">Carga las funciones de cada puesto con la plantilla de cada empresa (Descriptivos de Puesto).</p>
                    <div class="mx-zona-carga" id="zonaCarga" tabindex="0" role="button" aria-label="Seleccionar archivo Excel">
                        <i class="fa fa-cloud-upload"></i>
                        <b>Arrastra tu archivo aquí</b>
                        <small>o haz clic para seleccionar</small>
                        <small>Solo archivos .xlsx / .xls (máx. 4 MB)</small>
                        <input type="file" id="fileImportar" accept=".xlsx,.xls">
                    </div>
                    <div class="mx-archivo-elegido" id="archivoElegido"><i class="fa fa-file-excel-o"></i><span></span>
                        <button type="button" class="mx-btn-icono" onclick="quitarArchivo()" title="Quitar archivo"><i class="fa fa-times"></i></button>
                    </div>
                    <label class="mx-casilla"><input type="checkbox" id="chkCrearPuestos"> Registrar los puestos que no existan en la empresa</label>
                    <label class="mx-casilla"><input type="checkbox" id="chkReemplazar"> Reemplazar las funciones actuales de los puestos del archivo</label>
                    <button type="button" class="mx-btn primario mx-mt" style="width: 100%;" id="btnImportar" onclick="importarExcel()" disabled>
                        <i class="fa fa-upload"></i> Importar funciones
                    </button>
                    <div class="mx-aviso">
                        <i class="fa fa-info-circle"></i>
                        <div>
                            <b>Usa la plantilla de cada empresa</b>
                            Una fila por puesto, con sus funciones en las columnas Función 1, Función 2... Cada fila se aplica solo al puesto de su empresa y, si ya tiene la función, no se duplica.
                            <div style="margin-top: 8px;"><button type="button" class="mx-btn chico" onclick="descargarFormato()"><i class="fa fa-download"></i> Descargar plantilla Excel</button></div>
                        </div>
                    </div>
                </div>

                <div class="mx-tarjeta fn-ultima-carga">
                    <div class="mx-tarjeta-titulo" style="font-size: 14px;">Última carga realizada</div>
                    <div id="ultimaCarga"><div class="mx-vacio"><i class="fa fa-inbox"></i>Aún no se han importado funciones.</div></div>
                    <button type="button" class="mx-btn neutro mx-mt" style="width: 100%;" onclick="abrirHistorial()"><i class="fa fa-list"></i> Ver historial de cargas</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Nueva / editar función -->
    <div id="modalFuncion" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalFuncion">
        <div class="modal-dialog" style="width: 640px; max-width: 95%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalFuncion"><i class="fa fa-briefcase"></i> <span>Nueva función</span></h4>
                </div>
                <div class="modal-body">
                    <div class="mx-campo">
                        <label for="cboPuesto">Puesto <span class="mx-requerido">*</span></label>
                        <select id="cboPuesto" style="width: 100%;"></select>
                        <div class="mx-ayuda"><span id="lblCupoPuesto">&nbsp;</span></div>
                    </div>
                    <div class="mx-campo">
                        <label for="txtDescripcion">Función <span class="mx-requerido">*</span></label>
                        <textarea class="mx-control" id="txtDescripcion" maxlength="1000" rows="4" autocomplete="off"></textarea>
                        <div class="mx-ayuda"><span>El punto final se quita al guardar.</span><span id="cntDescripcion">0/1000</span></div>
                    </div>
                    <div class="mx-campo">
                        <label for="txtDetalle">Detalle de función</label>
                        <textarea class="mx-control" id="txtDetalle" maxlength="4000" rows="6"></textarea>
                        <div class="mx-ayuda"><span>&nbsp;</span><span id="cntDetalle">0/4000</span></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="mx-btn primario" id="btnGuardarFuncion" onclick="guardarFuncion()"><i class="fa fa-save"></i> Guardar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Límite por puesto -->
    <div id="modalLimite" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalLimite">
        <div class="modal-dialog" style="width: 440px; max-width: 95%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalLimite"><i class="fa fa-sliders"></i> Límite de funciones por puesto</h4>
                </div>
                <div class="modal-body">
                    <div class="mx-campo">
                        <label for="txtLimite">Máximo de funciones activas por puesto</label>
                        <input type="number" class="mx-control" id="txtLimite" min="0" max="99" step="1">
                        <div class="mx-ayuda"><span>Ingrese 0 para no tener límite.</span></div>
                    </div>
                    <div class="mx-aviso ambar">
                        <i class="fa fa-exclamation-triangle"></i>
                        <div>Bajar el límite no elimina funciones: los puestos que lo superen se marcan para revisión y no podrán recibir funciones nuevas.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="mx-btn primario" id="btnGuardarLimite" onclick="guardarLimite()"><i class="fa fa-save"></i> Guardar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Escala para calificar funciones -->
    <div id="modalEscala" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalEscala">
        <div class="modal-dialog" style="width: 1080px; max-width: 96%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalEscala"><i class="fa fa-signal"></i> Escala de evaluación de funciones</h4>
                </div>
                <div class="modal-body">
                    <p class="mx-texto-tenue" style="margin-top: 0;">El líder elige un nivel por función y cada función vale el <b>porcentaje</b> de su nivel. El resultado de la evaluación es el promedio
                        y se muestra con el <b>nivel alcanzado</b>: el nivel en cuyo <b>rango</b> cae el promedio. La <b>letra</b> es la clase del nivel en la campana de Gauss del tablero.</p>
                    <div class="table-responsive">
                        <table class="mx-tabla" id="tablaEscala">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">Nivel</th>
                                    <th style="width: 180px;">Nombre</th>
                                    <th>Descripción</th>
                                    <th style="width: 95px;" data-tip="Lo que vale una función calificada con este nivel">Porcentaje</th>
                                    <th style="width: 190px;" data-tip="Un promedio dentro de este rango alcanza el nivel. Van de 0 a 100%, sin superponerse ni dejar vacíos">Rango del promedio (%)</th>
                                    <th style="width: 60px;" data-tip="Clase del nivel en la campana de Gauss (A el más alto)">Letra</th>
                                    <th style="width: 60px;">Color</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <div id="avisoEscala"></div>
                    <div class="mx-aviso">
                        <i class="fa fa-info-circle"></i>
                        <div>Los porcentajes deben crecer con el nivel. Las funciones ya calificadas conservan el porcentaje con que se guardaron.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="mx-btn primario" id="btnGuardarEscala" onclick="guardarEscala()"><i class="fa fa-save"></i> Guardar escala</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Resultado de importación -->
    <div id="modalResultado" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalResultado">
        <div class="modal-dialog" style="width: 480px; max-width: 95%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalResultado"><i class="fa fa-check-circle"></i> Resultado de la importación</h4>
                </div>
                <div class="modal-body" id="resultadoImportacion"></div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn primario" data-dismiss="modal">Aceptar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Historial de cargas -->
    <div id="modalHistorial" class="modal fade mx-modal" role="dialog" aria-labelledby="tituloModalHistorial">
        <div class="modal-dialog" style="width: 820px; max-width: 95%;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloModalHistorial"><i class="fa fa-list"></i> Historial de cargas</h4>
                </div>
                <div class="modal-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="mx-tabla" id="tablaHistorial">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Archivo</th>
                                    <th>Usuario</th>
                                    <th>Nuevas</th>
                                    <th>Actualizadas</th>
                                    <th>Puestos creados</th>
                                    <th>Errores</th>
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

    <script src="vistas/com/Funcion/funcion.js"></script>
</body>

</html>
