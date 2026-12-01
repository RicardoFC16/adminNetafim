<html lang="es">

<head>
    <link href="vistas/com/Indicadores/tablero.css?<?php echo date('Y.m.d.H') ?>" rel="stylesheet" />
    <script>
        altura();
    </script>
</head>

<body>
    <div class="mx-page tb-page">
        <div class="mx-migas">Inicio &rsaquo; Indicadores &rsaquo; <b>Indicadores y Tablero de Seguimiento</b></div>
        <div class="tb-cabecera">
            <div>
                <h1 class="mx-titulo">Indicadores y Tablero de Seguimiento</h1>
                <p class="mx-subtitulo">Visualiza el estado integral del proceso de evaluación, feedback y PDI.</p>
            </div>
            <div class="tb-actualizado">
                <span id="lblGenerado"></span>
                <button type="button" class="mx-btn-icono" id="btnActualizar" data-tip="Actualizar" aria-label="Actualizar" onclick="cargarTablero()"><i class="fa fa-refresh"></i></button>
            </div>
        </div>

        <!-- Filtros -->
        <div class="tb-filtros">
            <div class="tb-filtro"><i class="fa fa-calendar"></i><span>Período<select class="mx-control" id="cboPeriodo"></select></span></div>
            <div class="tb-filtro"><i class="fa fa-building-o"></i><span><span>Empresa <i class="fa fa-info-circle tb-ayuda"
                data-tip="Empresa del colaborador (la que llega de SAP).&#10;Todas las empresas: tablero consolidado, con el comparativo por empresa."></i></span><select class="mx-control" id="cboEmpresa"></select></span></div>
            <div class="tb-filtro"><i class="fa fa-sitemap"></i><span><span>Gerencia <i class="fa fa-info-circle tb-ayuda"
                data-tip="Gerencia del área del colaborador (la que llega de SAP). Muestra las gerencias de la empresa elegida.&#10;Sin gerencia: áreas que aún no tienen gerencia."></i></span><select class="mx-control" id="cboGerencia"></select></span></div>
            <div class="tb-filtro"><i class="fa fa-th-large"></i><span>Área<select class="mx-control" id="cboArea"></select></span></div>
            <div class="tb-filtro"><i class="fa fa-briefcase"></i><span>Puesto<select class="mx-control" id="cboPuesto"></select></span></div>
            <div class="tb-filtro"><i class="fa fa-list-ul"></i><span><span>Estado de la evaluación <i class="fa fa-info-circle tb-ayuda" id="ayudaFiltroEstado"
                data-tip="Estado del resultado del período o de una evaluación en particular."></i></span><select class="mx-control" id="cboEstado"></select></span></div>
            <div class="tb-filtro"><i class="fa fa-signal"></i><span>Nivel<select class="mx-control" id="cboNivel"></select></span></div>
            <div class="tb-filtro mx-oculto" id="filtroEstrategica"><i class="fa fa-star"></i><span><span>Posiciones estratégicas <i class="fa fa-info-circle tb-ayuda"
                data-tip="Solo los colaboradores que hoy ocupan un puesto marcado como posición estratégica (Configuración > Competencias > Asignación por puesto).&#10;Solo lo ve Talento Humano."></i></span><select class="mx-control" id="cboEstrategica">
                    <option value="">Todos los puestos</option>
                    <option value="1">Solo posiciones estratégicas</option>
                </select></span></div>
        </div>
        <div id="avisoFiltros"></div>

        <!-- Indicadores principales -->
        <div class="tb-kpis" id="kpis"></div>

        <div class="tb-fila tb-fila-3">
            <section class="tb-tarjeta">
                <header><h2>Matriz 9-box de talento <i class="fa fa-info-circle" data-tip="Colaboradores con resultado completo en el período, según los cortes y cuadrantes de Configuración por período."></i></h2>
                    <a class="tb-enlace" data-enlace="matriz">Ver detalle <i class="fa fa-arrow-right"></i></a></header>
                <div id="matriz"></div>
            </section>
            <section class="tb-tarjeta">
                <header><h2>Distribución por nivel organizacional <i class="fa fa-info-circle" data-tip="Nivel de competencias de la categoría del puesto de cada colaborador."></i></h2>
                    <a class="tb-enlace" data-enlace="niveles">Ver detalle <i class="fa fa-arrow-right"></i></a></header>
                <div id="niveles"></div>
            </section>
            <section class="tb-tarjeta">
                <header><h2>Evaluaciones por estado <i class="fa fa-info-circle" id="ayudaEstados" data-tip="Estado del resultado del período de cada colaborador."></i></h2>
                    <a class="tb-enlace" data-enlace="evaluaciones">Ver detalle <i class="fa fa-arrow-right"></i></a></header>
                <div id="estados"></div>
            </section>
        </div>

        <div class="tb-fila tb-fila-2" id="filaGauss">
            <section class="tb-tarjeta">
                <header><h2>Campana de Gauss del desempeño <i class="fa fa-info-circle" id="ayudaGauss" data-tip="Distribución de los colaboradores por clase de desempeño."></i></h2>
                    <span class="tb-tenue tb-cabecera-dato" id="lblGauss"></span></header>
                <div id="gauss"></div>
            </section>
            <section class="tb-tarjeta" id="tarjetaEmpresas">
                <header><h2>Comparativo por empresa <i class="fa fa-info-circle" data-tip="Los indicadores principales de cada empresa con los demás filtros aplicados.&#10;Haga clic en una empresa para ver solo su tablero."></i></h2></header>
                <div id="empresas"></div>
            </section>
        </div>

        <div class="tb-fila tb-fila-3b">
            <section class="tb-tarjeta">
                <header><h2>Feedback por período <i class="fa fa-info-circle" data-tip="Barras: feedback enviados al colaborador en cada mes del período (izquierda, en cantidad).
Línea: porcentaje acumulado de participantes con feedback enviado (derecha).
Ambos ejes usan la misma escala: el total de participantes es el 100%, así la línea es la suma acumulada de las barras."></i></h2>
                    <a class="tb-enlace" data-enlace="feedback">Ver detalle <i class="fa fa-arrow-right"></i></a></header>
                <div id="feedback"></div>
            </section>
            <section class="tb-tarjeta">
                <header><h2>Planes de Desarrollo Individual (PDI)</h2>
                    <a class="tb-enlace" data-enlace="pdi">Ver detalle <i class="fa fa-arrow-right"></i></a></header>
                <div id="pdi"></div>
            </section>
            <section class="tb-tarjeta">
                <header><h2>Estado de integración de datos</h2><span id="chipIntegracion"></span></header>
                <div id="integracion"></div>
            </section>
        </div>

        <div class="tb-fila tb-fila-3b">
            <section class="tb-tarjeta">
                <header><h2>Top 5 áreas con menor avance de evaluaciones <i class="fa fa-info-circle" data-tip="Avance: colaboradores con evaluación completa sobre los participantes del área."></i></h2>
                    <a class="tb-enlace" onclick="verAreas()">Ver todas <i class="fa fa-arrow-right"></i></a></header>
                <div id="areas"></div>
            </section>
            <section class="tb-tarjeta">
                <header><h2>Alertas y pendientes críticos <i class="fa fa-info-circle" data-tip="Haga clic en una alerta para ver a los colaboradores."></i></h2>
                    <a class="tb-enlace" onclick="verAlerta(null)">Ver todas <i class="fa fa-arrow-right"></i></a></header>
                <div id="alertas"></div>
            </section>
            <section class="tb-tarjeta">
                <header><h2><i class="fa fa-file-text-o tb-icono-titulo"></i> Descargar reportes</h2></header>
                <p class="tb-tenue">Genera reportes ejecutivos y operativos del proceso de gestión del desempeño, con los filtros aplicados.</p>
                <div class="tb-descargas">
                    <button type="button" class="tb-descarga" id="btnEjecutivo" onclick="descargar('EJECUTIVO')"><i class="fa fa-file-pdf-o pdf"></i> Reporte ejecutivo (PDF)</button>
                    <button type="button" class="tb-descarga" id="btnConsolidado" onclick="descargar('CONSOLIDADO')"><i class="fa fa-file-excel-o excel"></i> Datos consolidados (Excel)</button>
                    <button type="button" class="tb-descarga" id="btnMatriz" onclick="descargar('MATRIZ')"><i class="fa fa-file-pdf-o pdf"></i> Matriz 9-box (PDF)</button>
                    <button type="button" class="tb-descarga" id="btnPdi" onclick="descargar('PDI')"><i class="fa fa-file-excel-o excel"></i> PDI y planes de desarrollo (Excel)</button>
                </div>
            </section>
        </div>
    </div>

    <!-- Detalle: todas las áreas o los colaboradores de una alerta -->
    <div class="modal fade mx-modal" id="modalDetalle" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <h4 class="modal-title" id="tituloDetalle"></h4>
                </div>
                <div class="modal-body" id="cuerpoDetalle"></div>
                <div class="modal-footer">
                    <button type="button" class="mx-btn neutro" data-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="vistas/com/Indicadores/tablero.js?<?php echo date('Y.m.d.H.i.s') ?>"></script>
</body>

</html>
