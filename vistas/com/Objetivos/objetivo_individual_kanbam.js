/* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */

var idEvaluacionObjetivoIndividual;
var KanbanTestInitialized = false;
let KanbanTest;
let globalPeso;
$(document).ready(function () {
    idEvaluacionObjetivoIndividual = $("#evaluacion_objetivo_id").val();
    select2.iniciar();
    ax.setSuccess("successKanban");
    datePiker.iniciar('#txtFechaVencimiento');

    obtenerConfiguracionesInicialesEvaluacionObjetivoDetalle();

    $("#btn-eliminar").hide();

    $('#btn-enviar').off('click').on('click', function () {

        var $btn = $(this);
        // Deshabilitar el botón para evitar múltiples clics
        $btn.prop('disabled', true);


        $('#btn-eliminar').prop('disabled', true);
        $('#btn-enviar i')
            .removeClass('fa-save')
            .addClass('fa-circle-o-notch fa-spin fa-lg fa-fw');
        guardarObjetivoDetalle();
    });
    $('#btn-EnviarDesaprobacion').on('click', function () {
        enviarMotivoDesaprobacion();
    });
    $('#btn-EnviarDesaprobacionRRHH').on('click', function () {
        enviarMotivoDesaprobacionRRHH();
    });




    $('#contenedorIconoHistorial').hide();
    $('#contenedor_boton_enviar').hide();
    $('#contenedor_boton_aprobar').hide();
    $('#contenedor_boton_rechazo').hide();
    $('#contenedor_boton_aprobar_rrhh').hide();
    $('#contenedor_boton_desaaprobar_rrhh').hide();
    // form ocultar y ver 
    $('#contenedorPuntajeObtenido').hide();
    $('#contenedorFile').hide();
    $('#contenedorComentario').hide();
    $('#contenedorRevisionAnual').hide();
    $('#contenedorCheck').hide();



    // ocultar contenedor de enviar evaluación a pendiente de evaluacion a RRHH
    $('#contenedor_boton_enviarEvaluacionARRHH').hide();


    // ocultar contenedor de finalizar evaluacion por RRHHH
    $('#contenedor_boton_finalizarEvaluacionPorRRHH').hide();


    $(document).off('click', '.item_handle').on('click', '.item_handle', function (event) {
        event.stopImmediatePropagation(); // Prevent the event from triggering multiple times
        alert('Icon clicked!');
    });


    cargarFiles();





});




function successKanban(response) {
    if (response.status == 'ok') {
        if (response.data == null)
            response.data = [];
        switch (response[PARAM_ACCION_NAME]) {
            case 'obtenerConfiguracionesInicialesEvaluacionObjetivoDetalle':

                onResponseObtenerConfiguracionesIniciales(response.data);
                break;
            case 'guardarEvaluacionObjetivoIndividual':
                if (response.data[0]['vout_exito'] == 1) {
                    loaderShow();
                    $('#modalObjetivo').modal('hide');
                    mostrarOk('Registro correctamente');
                    obtenerConfiguracionesInicialesEvaluacionObjetivoDetalle();
                    loaderClose();

                    $('#btn-enviar').prop('disabled', false);
                    $('#btn-enviar i')
                        .removeClass('fa-circle-o-notch fa-spin fa-lg fa-fw')
                        .addClass('fa-save');
                    $('#btn-eliminar').prop('disabled', false);
                } else if (response.data[0]['vout_exito'] == 0) {
                    loaderShow();
                    mostrarAdvertencia('Objetivo duplicado, ingrese un objetivo diferente');
                    loaderClose();
                    $('#btn-enviar').prop('disabled', false);
                    $('#btn-enviar i')
                        .removeClass('fa-circle-o-notch fa-spin fa-lg fa-fw')
                        .addClass('fa-save');
                    $('#btn-eliminar').prop('disabled', false);

                }
                else {
                    mostrarError('No se guardo correctamente!');
                    obtenerConfiguracionesInicialesEvaluacionObjetivoDetalle();
                    loaderClose();
                    $('#btn-enviar').prop('disabled', false);
                    $('#btn-enviar i')
                        .removeClass('fa-circle-o-notch fa-spin fa-lg fa-fw')
                        .addClass('fa-save');
                    $('#btn-eliminar').prop('disabled', false);

                }

                break;
            case 'eliminarEvaluacionObjetivoIndividualDetalle':

                if (response.data[0]['vout_exito'] == 1) {
                    loaderShow();
                    $('#modalObjetivo').modal('hide');
                    mostrarOk('Se elimino correctamente');
                    obtenerConfiguracionesInicialesEvaluacionObjetivoDetalle();
                    loaderClose();
                } else {
                    mostrarError('No se pudo eliminar!');
                    obtenerConfiguracionesInicialesEvaluacionObjetivoDetalle();
                    loaderClose();

                }

                break;
            case 'enviarNotificacionEmailAJefe':
                if (response.data[0]['vout_exito'] == 1) {
                    mostrarOk('Correo enviado correctamente');

                    cambiarEstadoEvaluacionAPendienteDeAprobacion();
                    $('#contenedor_boton_enviar').fadeOut();

                    loaderClose();

                } else {
                    mostrarError('No se envió correctamente el correo');
                    loaderClose();

                }
                break;


            case 'enviarNotificacionEmailRechazoAColaborador':
                if (response.data[0]['vout_exito'] == 1) {

                    mostrarOk('Se desaprobó correctamente');
                    loaderClose();
                    var url = URL_BASE + "vistas/com/Objetivos/aprobacion_evaluacion_objetivo.php";
                    cargarDiv("#window", url);
                    // obtenerConfiguracionesInicialesEvaluacionObjetivoDetalle();
                } else {
                    mostrarError('No se realizo correctamente !');
                    obtenerConfiguracionesInicialesEvaluacionObjetivoDetalle();
                    loaderClose();

                }

                break;

            case 'enviarCorreoAprobacionARRHH':

                if (response.data[0]['vout_exito'] == 1) {

                    mostrarOk('Se envió correctamente');
                    loaderClose();
                    var url = URL_BASE + "vistas/com/Objetivos/aprobacion_evaluacion_objetivo.php";
                    cargarDiv("#window", url);
                    // obtenerConfiguracionesInicialesEvaluacionObjetivoDetalle();
                } else {
                    mostrarError('No se envió la evaluación a talento humano !');
                    obtenerConfiguracionesInicialesEvaluacionObjetivoDetalle();
                    loaderClose();

                }

                break;

            case 'enviarNotificacionEmailRechazoAColaboradorPorRRHH':
                if (response.data[0]['vout_exito'] == 1) {

                    mostrarOk('Se desaprobó correctamente');
                    loaderClose();
                    var url = URL_BASE + "vistas/com/Objetivos/aprobacion_evaluacion_objetivo.php";
                    cargarDiv("#window", url);
                    // obtenerConfiguracionesInicialesEvaluacionObjetivoDetalle();
                } else {
                    mostrarError('No se realizo correctamente !');
                    obtenerConfiguracionesInicialesEvaluacionObjetivoDetalle();
                    loaderClose();

                }

                break;


            case 'enviarCorreoAprobacionAColaboradorPorRRHH':
                if (response.data[0]['vout_exito'] == 1) {

                    mostrarOk('Se realizó correctamente la aprobación');
                    loaderClose();
                    var url = URL_BASE + "vistas/com/Objetivos/aprobacion_evaluacion_objetivo.php";
                    cargarDiv("#window", url);
                    // obtenerConfiguracionesInicialesEvaluacionObjetivoDetalle();
                } else {
                    mostrarError('No se realizo correctamente !');
                    obtenerConfiguracionesInicialesEvaluacionObjetivoDetalle();
                    loaderClose();

                }

                break;
            case 'actualizarEstadoObjetivoDetalle':

                if (response.data[0]['vout_exito'] == 1) {
                    obtenerConfiguracionesInicialesEvaluacionObjetivoDetalle();
                } else {
                    mostrarError('No se actualizo su estado correctamente!');
                    obtenerConfiguracionesInicialesEvaluacionObjetivoDetalle();

                }

                break;

            case 'guardarEvidencia':
                // if (response.data[0]['vout_exito'] == 1) {
                if (response.data[0]['dataComentariosActualizados']) {
                    limpiarInputFiles();


                    obtenerConfiguracionesInicialesEvaluacionObjetivoDetalle();
                    actualizarComentariosEvidencias(response.data[0]['dataComentariosActualizados']);
                    // Terminar animación y restablecer botón
                    document.getElementById('botonDisable').disabled = false;
                    document.getElementById('textoBoton').textContent = 'Agregar estatus';
                    document.getElementById('iconoAgregar').style.display = 'inline-block';
                    document.getElementById('spinner').style.display = 'none'; // Ocultar spinner

                } else {
                    mostrarError('No se guardo su evidencia correctamente!');
                }
                break;

            case 'eliminarEvidencia':

                if (response.data[0]['dataComentariosActualizados']) {
                    // if (response.data[0]['vout_exito'] == 1) {

                    mostrarOk('Se elimino correctamente su evidencia');
                    obtenerConfiguracionesInicialesEvaluacionObjetivoDetalle();
                    actualizarComentariosEvidencias(response.data[0]['dataComentariosActualizados']);
                } else {
                    mostrarError('No se elimino su evidencia correctamente');
                }

                break;
            case 'actualizarEstado2EvaluacionObjetivo':

                if (response.data[0]['vout_exito'] == 1) {
                    loaderClose();
                    var url = URL_BASE + "vistas/com/Objetivos/evaluacion_objetivo.php";
                    cargarDiv("#window", url);
                } else {
                    mostrarError('No se actualizo su estado correctamente!');
                    obtenerConfiguracionesInicialesEvaluacionObjetivoDetalle();

                }

                break;


            case 'enviarCorreoEvaluacionColaboradorARRHH':

                if (response.data[0]['vout_exito'] == 1) {

                    mostrarOk('Se envió correctamente al área de talento humano');
                    loaderClose();

                    obtenerConfiguracionesInicialesEvaluacionObjetivoDetalle();
                } else {
                    mostrarError('No se envió correctamente al área de talento humano !');
                    obtenerConfiguracionesInicialesEvaluacionObjetivoDetalle();
                    loaderClose();

                }

                break;
            case 'enviarCorreoEvaluacionFinalizadaAColaboradorPorRRHH':

                if (response.data[0]['vout_exito'] == 1) {

                    mostrarOk('Se finalizó correctamente la evaluación');
                    loaderClose();
                    var url = URL_BASE + "vistas/com/Objetivos/aprobacion_evaluacion_objetivo.php";
                    cargarDiv("#window", url);
                } else {
                    mostrarError('No se finalizó correctamente la evaluación!');
                    obtenerConfiguracionesInicialesEvaluacionObjetivoDetalle();
                    loaderClose();

                }

                break;
            case 'actualizarOrdenObjetivoDetalle':
                if (response.data[0]['vout_exito'] == 1) {

                } else {
                    mostrarError('No se realizó correctamente el ordenamiento!');
                    obtenerConfiguracionesInicialesEvaluacionObjetivoDetalle();

                }



        }


    }
}



function obtenerConfiguracionesInicialesEvaluacionObjetivoDetalle() {
    loaderShow();

    ax.setAccion('obtenerConfiguracionesInicialesEvaluacionObjetivoDetalle');
    ax.addParamTmp('idEvaluacionObjetivo', idEvaluacionObjetivoIndividual);
    ax.consumir();
}


function onResponseObtenerConfiguracionesIniciales(data) {
    dataGlobal = data;
    objetivoCabecera = data.evaluacionOjetivo;
    DataUsuarioLogeado = data.dataUsuario;
    dataEstados = data.estados;
    dataEstadosLog = data.estadosLog;



    $("#periodoDesc").val(data['evaluacionOjetivo']['0']['periodo']).prop('disabled', true);





    $('#cbo_progreso').prop('disabled', true); // Deshabilita el select2

    usuarioNombre = data['evaluacionOjetivo'][0]['nombre_apellido'];
    $("#txtUsuario").html(usuarioNombre);
    // cargar data modal predifinido
    usuario_cargo = data['evaluacionOjetivo']['0']['cargo_descripcion'];
    usuario_empresa = data['evaluacionOjetivo']['0']['alias'];
    periodoEncontrado = data['evaluacionOjetivo']['0']['periodo'];
    $("#txtDescUsuario").html(periodoEncontrado + ' | ' + usuario_cargo + ' | ' + usuario_empresa);
    $("#txtUsuarioModal").html(usuarioNombre);

    if (dataEstadosLog) {
        $('#contenedorIconoHistorial').show();

        $("#ultimaModificacion").html('Ultima modificación de ' + dataEstadosLog[0]['nombres']);
    }


    if (!KanbanTestInitialized) {
        KanbanTest = new jKanban({
            element: "#myKanban",
            gutter: "7.5px",
            widthBoard: "700px",
            responsive: '700',
            responsivePercentage: true,
            dragBoards: false,
            itemHandleOptions: {
                enabled: true
            },
            // para dar click
            click: function (el) {

                console.log("Seleccione un items : ", el);
                var otraClaseElems = $(el).find("#id_detalle");
                var idEvaluacionObjetivoDetalle = otraClaseElems.val();
                console.log("Seleccione un ítem : ", idEvaluacionObjetivoDetalle);




            },
            context: function (el, e) {

                console.log("¡Activa todos los elementos con el botón derecho!");
                console.log(el);
                console.log(e);
            },
            dropEl: function (el, target, source, sibling) {

                var id_detalle = el.querySelector('#id_detalle').value; // id del detalle_objetivo
                var estadoId = el.querySelector('#estadoId').value; // estado del detalle_objetivo
                IdObjCabecera = objetivoCabecera[0]['estado'];  // id del detalle_objetivo

                if (estadoId >= 2) {

                    // Intentar obtener el tablero destino por ID
                    // var targetBoardId = targetBoard ? targetBoard.getAttribute('data-id') : 'desconocido';
                    // console.log('ID del tablero destino (data-id):', targetBoardId);
                    if (IdObjCabecera >= 6 && IdObjCabecera <= 7) {

                        var targetBoard = target.closest('.kanban-board'); // Ajusta la clase según la estructura real
                        var posicionTablero = targetBoard ? targetBoard.getAttribute('data-order') : 'desconocido';

                        // si el objetivo  pasa cumplido a la posicion del tablero 3 que me levante el modal para cargar archivo


                        console.log('Orden del tablero destino (data-order):', posicionTablero);
                        console.log('estadoId :', estadoId);

                        actualizarEstadoObjetivoDetalle(id_detalle, posicionTablero);

                    }


                }

                // Obtener la posición del elemento en el tablero destino
                var targetItems = Array.from(target.children);
                var targetPosition = targetItems.indexOf(el) + 1;
                actualizarorden(id_detalle, targetPosition);

                if (posicionTablero == 3) {
                    setTimeout(function () {
                        editar(id_detalle);
                    }, 2850);
                }
            },
            buttonClick: function (el, boardId) {

                if (globalPeso >= 80) {
                    mostrarAdvertencia('El total de peso de los Objetivos llego al limite!')
                    return;
                }
                cargarModalObjetivo(null);
                $("#modalObjetivo").modal('show');
                console.log("abriendo modal");
            },
            itemAddOptions: {
                enabled: true,
                content: ' +  Agregar objetivo',
                class: 'custom-button btn-white'
            },
            boards: [
                {
                    id: "_todo",
                    title: "Planificados",
                    class: "transparent-board", /* Añadir clase personalizada */
                    dragTo: ["_working"],
                    item: []
                },
                {
                    id: "_working",
                    title: "Proceso",
                    class: "transparent-board", /* Añadir clase personalizada */
                    item: []
                },
                {
                    id: "_done",
                    title: "Cumplido",
                    class: "transparent-board", /* Añadir clase personalizada */
                    dragTo: ["_working"],
                    item: []
                }
            ]
        });
        KanbanTestInitialized = true;
        btnDisableWork();
        btnDisableDone();

    }

    // Actualizar Kanban con los nuevos datos
    actualizarKanban(data);
    loaderClose();
    cargarModalHistorialDeObjetivos(dataEstadosLog);
    // actualizarModalInterno

}
var dataGlobal = [];

var objetivosDetalle = [];
var objetivoCabecera = [];
var DataUsuarioLogeado = [];
var dataEstadosLog = [];
function actualizarKanban(data) {

    let totalPeso = 0;
    let totalPesoEjecucion = 0;
    let totalPesoCulminado = 0;

    // // Limpiar tableros existentes
    KanbanTest.removeBoard("_todo");
    KanbanTest.removeBoard("_working");
    KanbanTest.removeBoard("_done");

    // // Añadir de nuevo los tableros
    objetivoCabeceraEstado = objetivoCabecera[0].estado;
    objetivosDetalle = data.evaluacion_objetivo_detalles;

    if (objetivoCabeceraEstado >= 1 && objetivoCabeceraEstado <= 5) {
        KanbanTest.addBoards([
            {
                id: "_todo",
                title: "Planificados",
                class: "transparent-board",
                // dragTo: ["_working"],
                dragTo: [],
                item: []
            },
            {
                id: "_working",
                title: "Proceso",
                class: "transparent-board",
                dragTo: [],
                item: []
            },
            {
                id: "_done",
                title: "Cumplido",

                class: "transparent-board",
                dragTo: [],
                // dragTo: ["_working"],
                item: []
            }

        ]);
    } else if (objetivoCabeceraEstado === 6) {
        KanbanTest.addBoards([
            {
                id: "_todo",
                title: "Planificados",
                class: "transparent-board",
                dragTo: ["_todo", "_working", "_done"],
                item: []
            },
            {
                id: "_working",
                title: "En proceso",
                class: "transparent-board",
                dragTo: ["_todo", "_working", "_done"],
                item: []
            },
            {
                id: "_done",
                title: "Cumplido",

                class: "transparent-board",
                dragTo: ["_todo", "_working", "_done"],
                item: []
            }

        ]);
    } else if (objetivoCabeceraEstado === 7) {
        KanbanTest.addBoards([
            {
                id: "_todo",
                title: "Planificados",
                class: "transparent-board",
                dragTo: [],
                item: []
            },
            {
                id: "_working",
                title: "En proceso",
                class: "transparent-board",
                dragTo: [],

                item: []
            },
            {
                id: "_done",
                title: "Cumplido",

                class: "transparent-board",
                dragTo: [],
                item: []
            }

        ]);
    } else if (objetivoCabeceraEstado >= 8) {
        KanbanTest.addBoards([
            {
                id: "_todo",
                title: "Planificados",
                class: "transparent-board",
                item: []
            },
            {
                id: "_working",
                title: "En proceso",
                class: "transparent-board",
                item: []
            },
            {
                id: "_done",
                title: "Cumplido",

                class: "transparent-board",
                item: []
            }

        ]);



    }




    // llenar cards
    if (objetivosDetalle && objetivosDetalle.length > 0) {

        data.evaluacion_objetivo_detalles.forEach(detalle => {

            // totalPeso += parseFloat(detalle.peso);

            if (detalle.estado <= 2) {
                totalPeso += parseFloat(detalle.peso);
            } else if (detalle.estado === 3) {
                totalPesoEjecucion += parseFloat(detalle.peso);
            } else if (detalle.estado === 4) {
                totalPesoCulminado += parseFloat(detalle.peso);
            }




            // if(detalle.estado >= 7){ desc_estado  =   `<span class="label label-info" style="padding-top: 6px;"> ${detalle.desc_estado}</span>`}else{desc_estado = ''}
            // ${desc_estado}

            detallePeso = parseInt(detalle.peso);
            detalleMetaEsperada = parseInt(detalle.meta_esperada);

            detalleFechaCumplimiento = formatearFechaBDCadena(detalle.meta_fecha_cumplimiento);

            const fechaActual = new Date();
            const fechaMeta = new Date(detalle.meta_fecha_cumplimiento);
            const diferenciaDias = Math.ceil((fechaMeta - fechaActual) / (1000 * 60 * 60 * 24));
            let estiloColor = '';

            if (diferenciaDias > 15) {
                estiloColor = 'color: green; border: 1px solid green;';
            } else if (diferenciaDias <= 15 && diferenciaDias >= 0) {
                estiloColor = 'color: #E5BE01; border: 1px solid #E5BE01;'; // Amarillo
            } else {
                estiloColor = 'color: red; border: 1px solid red;'; // Rojo
            }

            var contentHTML = `
                <div class="card card-per">
                    <div class="card-body" id="items-card">
                        <input type="hidden" id="id_detalle" value="${detalle.id}">
                        <input type="hidden" id="estadoId" value="${detalle.estadoId}">
                        <div class="d-flex align-items-center" style="gap:5px;">
                            <i class="fa fa-pencil" style="color:#E5BE01;cursor:pointer;font-size:20px;" onclick="editar(${detalle.id})"></i>
                            <h4 class="card-title overflow-ellipsis font-weight-bold align-bottom" style="color:black;">${detalle.descripcion}</h4>
                        </div>
                        <div class="responsive-grid" style="gap:5px;">
                           
                            <span class="label" style="padding-top: 6px;background-color:#1E90FF;">Peso ${detallePeso} %</span>
                            <span class="label" style="padding-top: 6px;background-color:#27AE60;;">Meta ${detalleMetaEsperada} %</span>
                            <span class="label" style="padding-top: 6px;${estiloColor}"> ${detalleFechaCumplimiento}</span>
                
    
                        </div>
                        <br>
                        <div class="d-flex align-items-center" style="gap:10px;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20px" height="20px" viewBox="0 0 32 32"> <rect width="32" height="32" fill="none" /> <path fill="black" d="M7.667 27.503L2 22.448l1.331-1.492l5.641 5.031l7.69-7.445a1.93 1.93 0 0 1 2.674-.008l3.624 3.464l5.58-5.973L30 17.39l-5.581 5.975a1.996 1.996 0 0 1-2.838.08l-3.577-3.419l-7.666 7.42a1.963 1.963 0 0 1-2.671.056M30 11h-4l2-3zm-8-7h-4v2h4v2h-3v2h3v2h-4v2h4a2.003 2.003 0 0 0 2-2V6a2 2 0 0 0-2-2m-6 10h-6v-4a2 2 0 0 1 2-2h2V6h-4V4h4a2 2 0 0 1 2 2v2a2 2 0 0 1-2 2h-2v2h4zM6 12V4H4v1H2v2h2v5H2v2h6v-2z" /></svg>
                            <span>${detalle.indicador}</span>
                        </div>
                        <div class="d-flex align-items-center" style="gap:10px;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20px" height="20px" viewBox="0 0 28 28"><rect width="28" height="28" fill="none" /><path fill="black" d="M18.45 4h1.8A2.75 2.75 0 0 1 23 6.75v8.142a1.75 1.75 0 0 0-.962-1.455l-.068-.034c-2.24-1.125-4.88.224-5.357 2.597h-.363a1.75 1.75 0 1 0 0 3.5h.072l-.356 4.766a.25.25 0 0 1-.362.205l-.069-.035A1.75 1.75 0 0 0 13 26H7.75A2.75 2.75 0 0 1 5 23.25V6.75A2.75 2.75 0 0 1 7.75 4h1.8A2.5 2.5 0 0 1 12 2h4a2.5 2.5 0 0 1 2.45 2M11 4.5a1 1 0 0 0 1 1h4a1 1 0 1 0 0-2h-4a1 1 0 0 0-1 1m11.066 15.742a1.57 1.57 0 0 0-2.254-.445a.75.75 0 1 0 .877 1.217a.07.07 0 0 1 .103.02l1 1.608l-2.072 2.072a.75.75 0 1 0 1.06 1.06l1.826-1.824l.815 1.31a1.566 1.566 0 0 0 2.28.418a.75.75 0 1 0-.91-1.192a.066.066 0 0 1-.096-.018l-1-1.608l2.08-2.08a.75.75 0 0 0-1.06-1.06l-1.834 1.833zm-4.521-3.693c.145-1.952 2.227-3.131 3.976-2.253l.069.035a.75.75 0 1 1-.673 1.34l-.069-.034a1.25 1.25 0 0 0-1.807 1.024l-.026.339h1.235a.75.75 0 0 1 0 1.5h-1.347l-.444 5.952c-.146 1.952-2.227 3.131-3.977 2.253l-.068-.035a.75.75 0 1 1 .673-1.34l.068.034a1.25 1.25 0 0 0 1.808-1.024l.436-5.84H16.25a.75.75 0 0 1 0-1.5h1.261z" /></svg>
                            <span>${detalle.indicador_formula}</span>
                        </div>
                        <br>
                        <div class="" style="text-align: right; display:flex;justify-content: flex-end;gap:5px">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20px" height="20px" viewBox="0 0 24 24"><rect width="20" height="20" fill="none" /><path fill="black" d="M12 4a4 4 0 0 1 4 4a4 4 0 0 1-4 4a4 4 0 0 1-4-4a4 4 0 0 1 4-4m0 10c4.42 0 8 1.79 8 4v2H4v-2c0-2.21 3.58-4 8-4" /></svg>
                            <p class="text-right" style="    font-size: 12px;background-color: #80808063;padding: 3px;border-radius: 4px;color: black;font-weight: 600;">${detalle.nombres}</p>
                        </div>
                    </div>
                </div>
            `;

            // Aquí debes definir en qué tablero debe ir cada objetivo. 
            if (detalle.estado === 1 || detalle.estado === 2) {
                KanbanTest.addElement('_todo', { title: contentHTML }, 0);
            } else if (detalle.estado === 3) {
                KanbanTest.addElement('_working', { title: contentHTML }, 0);
            } else if (detalle.estado === 4) {
                KanbanTest.addElement('_done', { title: contentHTML }, 0);
            }


        });
    }
    agregarProgressBar(totalPeso, totalPesoEjecucion, totalPesoCulminado);
    btnDisableWork();
    btnDisableDone();

}


{/* <span class="label label-danger">${detalle.desc_estado}</span>
<span class="label label-success">${detalle.meta_esperada} %</span>

<span class="badge bg-danger">${detalle.desc_estado}</span>
<span class="badge bg-success">${detalle.meta_esperada} %</span> */}

function guardarObjetivoDetalle() {
     
    var id_evaluacion_objetivo_detalle = $("#id_evaluacion_objetivo_detalle").val();
    var txtObjetivo = $("#txtObjetivo").val().trim();
    var txtPeso = $("#txtPeso").val();
    var txtIndicador = $("#txtIndicador").val();
    var txtIndicadorFormula = $("#txtIndicadorFormula").val();
    var txtMeta = $("#txtMeta").val();
    var txtFechaVencimiento = $("#txtFechaVencimiento").val();
    var cbo_progreso = $("#cbo_progreso").val();

    // Para la revision anual
    estadoCabeceraObjetivo = objetivoCabecera[0]['estado'];
    
    if (estadoCabeceraObjetivo == 7 || estadoCabeceraObjetivo == 8  ) {
        var txtMetaLograda = $("#txtMetaLograda").val();
        
        // if (parseFloat(txtMetaLograda) <= 0 || txtMetaLograda == '' ) {
        //     mostrarAdvertencia('La meta lograda debe ser mayor a 0.');
        //     $('#btn-enviar i')
        //         .removeClass('fa-circle-o-notch fa-spin fa-lg fa-fw')
        //         .addClass('fa-save');
        //     $('#btn-enviar').prop('disabled', false);
        //     $('#btn-eliminar').prop('disabled', false);
        //     return; // Se detiene la ejecución si la meta lograda es menor o igual a 0
        // }
    } else {
        var txtMetaLograda = $("#txtMetaLograda").val();
    }
    var txtPuntaje = $("#txtPuntaje").val();
    var txtComentarioRevision = $("#txtComentarioRevision").val();




    // Validar Datos Llenos del modal
    var validaDatosObjetivos = validarDatos(txtObjetivo, txtPeso, txtIndicador, txtIndicadorFormula, txtMeta, txtFechaVencimiento);

    // Validar el total de peso
    globalPeso;
    var pesoActual = globalPeso;
    if (id_evaluacion_objetivo_detalle) {
        var pesoItemExistente = obtenerPesoItemExistente(id_evaluacion_objetivo_detalle); // Necesitas implementar esta función
        pesoActual -= pesoItemExistente;
    }
    var nuevoPesoTotal = pesoActual + Number(txtPeso);
    if (nuevoPesoTotal > 80) {
        mostrarAdvertencia('El total de peso no puede superar el 80 %.');
        $('#btn-enviar i')
            .removeClass('fa-circle-o-notch fa-spin fa-lg fa-fw')
            .addClass('fa-save');
        $('#btn-enviar').prop('disabled', false);
        $('#btn-eliminar').prop('disabled', false);
        return; // se detiene la ejecución si el peso es mayor a 80
        ;
    }

    // Asignar la posición inicial para nuevos objetivos
    var orden = 1;
    if (!id_evaluacion_objetivo_detalle) {
        orden = obtenerNuevaorden();
    }

    // Crear el contenido HTML del elemento
    if (validaDatosObjetivos == 1) {
        loaderShow();

        ax.setAccion('guardarEvaluacionObjetivoIndividual');
        ax.addParamTmp('id', idEvaluacionObjetivoIndividual);
        ax.addParamTmp('txtObjetivo', txtObjetivo);
        ax.addParamTmp('txtPeso', txtPeso);
        ax.addParamTmp('txtIndicador', txtIndicador);
        ax.addParamTmp('txtIndicadorFormula', txtIndicadorFormula);
        ax.addParamTmp('txtMeta', txtMeta);
        ax.addParamTmp('txtFechaVencimiento', txtFechaVencimiento);
        ax.addParamTmp('cbo_progreso', cbo_progreso);
        ax.addParamTmp('orden', orden); // Agregar la posición aquí
        ax.addParamTmp('txtMetaLograda', txtMetaLograda); // Agregar el puntaje obtenido por rrhh
        ax.addParamTmp('txtPuntaje', txtPuntaje); // Agregar el puntaje obtenido por rrhh
        ax.addParamTmp('txtComentarioRevision', txtComentarioRevision); // Agregar el puntaje obtenido por rrhh

        // Si id_evaluacion_objetivo_detalle tiene valor, es una edición
        if (id_evaluacion_objetivo_detalle) {
            ax.addParamTmp('id_evaluacion_objetivo_detalle', id_evaluacion_objetivo_detalle);
        }
        ax.consumir();
    } else {
        $('#btn-enviar i')
            .removeClass('fa-circle-o-notch fa-spin fa-lg fa-fw')
            .addClass('fa-save');
        $('#btn-enviar').prop('disabled', false);
        $('#btn-eliminar').prop('disabled', false);

    }

}

function cargarModalObjetivo(data) {

    $("#contenedorComentarios").empty();
    if (data) {

         
        select2.cargarSeleccione('cbo_progreso', dataEstados, 'id', ['descripcion'], 'Seleccione Progreso');


        select2.asignarValor('cbo_progreso', data['estadoId']);

        $("#id_evaluacion_objetivo_detalle").val(data['id']);
        $("#txtObjetivo").val(data['descripcion']);
        $("#txtPeso").val(data['peso']);
        $("#txtIndicador").val(data['indicador']);
        $("#txtIndicadorFormula").val(data['indicador_formula']);
        $("#txtMeta").val(data['meta_esperada']);

        $("#txtFechaVencimiento").val(formatearFechaDB_JS(data['meta_fecha_cumplimiento']));

        // Campos para la revsion anual
        $("#txtMetaLograda").val(data['meta_lograda'] == null ? 0.00 : data['meta_lograda']);

        $("#txtPuntaje").val(data['meta_puntaje_obtenido']);

        $("#txtComentarioRevision").val(data['meta_comentario_revision']);


        var estadoObjetivoDetalle = $("#cbo_progreso").val();

        if (estadoObjetivoDetalle === "4") {
            $('#contenedorCheck').show();
        } else {
            $('#contenedorCheck').hide();

        }
        $('#contenedorCheck input[type="checkbox"]').prop('checked', false);




        if (data['comentarios'] && data['comentarios'].length > 0) {
            // if (data['comentarios'] && data['comentarios'].length > 0  && data['comentarios'][0]['evidencias'] !=null) {
            data['comentarios'].forEach(function (comentario) {
                let fechaCreacion = comentario.fecha_creacion;
                let comentarioRow = $('<div>').addClass('row ');
                let comentarioFecha = $('<p>').addClass('col-md-3 colorFecha text-center').text(fechaCreacion);
                let comentarioText = $('<p>').addClass('comentario-texto col-md-8').text(comentario.comentario + ' ');

                if (comentario.evidencias && comentario.evidencias.length > 0) {
                    comentario.evidencias.forEach(function (evidencia, index) {
                        let rutaArchivo = '/olympic9Box/vistas/com/Objetivos/documentos/' + evidencia.archivo;
                        let evidenciaLink = $('<a>')
                            .attr('href', rutaArchivo)
                            .attr('target', '_blank')

                            .addClass('text-primary')  // Agregamos la clase text-primary aquí
                            .text(evidencia.nombre || 'Evidencia ' + (index + 1));

                        comentarioText.append(evidenciaLink);

                        // Añadir coma y espacio si no es la última evidencia
                        if (index < comentario.evidencias.length - 1) {
                            comentarioText.append(', ');
                        }
                    });
                }

                // Crear el icono de eliminar
                let deleteIcon = $('<a>')
                    .addClass('delete-comment ml-2 botonEliminarEvidencia')
                    .attr('href', '#')
                    .attr('onclick', 'eliminarEvidencia(' + comentario.id + '); return false;')
                    .html('<i class="fa fa-trash text-danger"></i>'); // Asumiendo que estás usando Font Awesome

                comentarioText.append(' ').append(deleteIcon);
                // Añadir indicador de estatus final si corresponde
                if (comentario.bandera_estatus === 1) {
                    let estatusFinalIndicator = $('<span>').addClass('estatus-final-indicator')
                        .text('  Estatus final')  // Puedes ajustar el texto según tus necesidades
                        .css('color', 'green'); // Cambiar el color según tus preferencias
                    comentarioText.append(' ').append(estatusFinalIndicator);
                }


                comentarioRow.append(comentarioFecha);
                comentarioRow.append(comentarioText);
                $("#contenedorComentarios").append(comentarioRow);
            });
        } else {
            $("#contenedorComentarios").append('<p>No hay comentarios disponibles.</p>');
        }





        if (data['estado'] === 2) {
            $("#btn-eliminar").hide();
        } else if (data['estado'] === 3) {
            $("#btn-eliminar").hide();
        } else if (data['estado'] === 4) {
            $("#btn-eliminar").hide();
        } else {
            $("#btn-eliminar").show();

        }

    }
    else {
        limpiarDatosModal();

        $("#id_evaluacion_objetivo_detalle").val('');
        select2.cargarSeleccione('cbo_progreso', dataEstados, 'id', ['descripcion'], 'Seleccione Progreso');
        select2.asignarValor('cbo_progreso', 1);
        $("#btn-eliminar").hide();

    }


}

function formatearFechaDB_JS(fechaCompleta) {
    // Extraer la parte de la fecha (YYYY-MM-DD) de la cadena
    var fecha = fechaCompleta.split(' ')[0]; // "2024-07-24"
    // Dividir la fecha en partes
    var partes = fecha.split('-'); // ["2024", "07", "24"]
    // Rearmar la fecha en formato "DD/MM/YYYY"
    var fechaFormateada = partes[2] + '/' + partes[1] + '/' + partes[0];

    return fechaFormateada;
}
function limpiarDatosModal() {
    $("#txtObjetivo").val('');
    $("#txtPeso").val(0);
    $("#txtIndicador").val('');
    $("#txtIndicadorFormula").val('');
    $("#txtMeta").val(100);
    establecerFechaActual();
}
function agregarProgressBar(totalPeso, totalPesoEjecucion, totalPesoCulminado) {

    const progressBarValue = (totalPeso * 100) / 80;
    const progressBarValueEjecucion = (totalPesoEjecucion * 100) / 80;
    const progressBarValueCulminado = (totalPesoCulminado * 100) / 80;


    const estadoObjetivo = objetivoCabecera[0]['estado'];
    // boton aprobar y desaprobar solo por jefe o gerente se puede visualizar 

    const estadoBotonAccionGerente = DataUsuarioLogeado[0]['bandera_gerente'];
    const estadoBotonAccionJefe = DataUsuarioLogeado[0]['bandera_jefe'];
    const estadoBotonAccionRRHH = DataUsuarioLogeado[0]['bandera_RRHH'];

    const personaIdLogeadaSistema = DataUsuarioLogeado[0]["empleado_id"];
    const personaIdEvaluacionObjetivo = objetivoCabecera[0]["persona_id"];


    $('#myKanban').find('.kanban-container').find('[data-id="_todo"]').find("header").append(` <div class="progress progress-md">
        <div class="progress-bar progress-bar-striped active  "  role="progressbar" aria-valuenow="60" aria-valuemin="0" aria-valuemax="80" style="background-color:#005ccc;border-radius:5px;width: ${progressBarValue}%;">
            ${totalPeso}% 
        </div>
    </div>`);

    $('#myKanban').find('.kanban-container').find('[data-id="_working"]').find("header").append(` <div class="progress progress-md">
        <div class="progress-bar progress-bar-striped active  "  role="progressbar" aria-valuenow="60" aria-valuemin="0" aria-valuemax="80" style="background-color:#005ccc;border-radius:5px;width: ${progressBarValueEjecucion}%;">
            ${totalPesoEjecucion}% 
        </div>
    </div>`);

    $('#myKanban').find('.kanban-container').find('[data-id="_done"]').find("header").append(` <div class="progress progress-md">
        <div class="progress-bar progress-bar-striped active  "  role="progressbar" aria-valuenow="60" aria-valuemin="0" aria-valuemax="80" style="background-color:#005ccc;border-radius:5px;width: ${progressBarValueCulminado}%;">
            ${totalPesoCulminado}% 
        </div>
    </div>`);
    globalPeso = totalPeso;
    peso = globalPeso;



    // Finalizado 
    if (estadoObjetivo === 8) {
        btnDisableTodo();

        $('#btn-eliminar').fadeOut();
        $('#contenedor_boton_aprobar_rrhh').fadeOut();
        $('#contenedor_boton_desaaprobar_rrhh').fadeOut();
        $('#contenedor_boton_enviar').fadeOut();
        $('#contenedor_boton_aprobar').fadeOut();
        $('#contenedor_boton_rechazo').fadeOut();

        // Para la parte de evidencia y comentario
        $('#contenedorFile').show();
        $('#contenedorComentario').show();

        // ocultar enviar a RRHH
        $('#contenedor_boton_enviarEvaluacionARRHH').fadeOut();

        $('#btn-enviar').hide();



        if (estadoBotonAccionRRHH == 1) {
            // mostrar para RRHH y puede editar!
            $('#contenedorRevisionAnual').show();
            $('#contenedor_boton_finalizarEvaluacionPorRRHH').hide();
            $('#btn-enviar').show();
            $("#txtPuntaje").prop('disabled', true);

        } else {

            $('#contenedorRevisionAnual').hide();

            $('#contenedor_boton_aprobar_rrhh').fadeOut();
            $('#contenedor_boton_desaaprobar_rrhh').fadeOut();

            // Mostrar pero estan desactivados para el usuario y jefes
            $('#contenedorRevisionAnual').show();
            // Desactivar todos los campos para trabajador y jefe
            $("#txtMetaLograda").prop('disabled', true);
            $("#txtPuntaje").prop('disabled', true);
            $("#txtComentarioRevision").prop('disabled', true);
            $("#botonDisable").prop('disabled', true);


        }

        // Pendiente de evaluacion 
    } else if (estadoObjetivo === 7) {
        btnDisableTodo();


        $('#btn-eliminar').fadeOut();
        $('#contenedor_boton_aprobar_rrhh').fadeOut();
        $('#contenedor_boton_desaaprobar_rrhh').fadeOut();
        $('#contenedor_boton_enviar').fadeOut();
        $('#contenedor_boton_aprobar').fadeOut();
        $('#contenedor_boton_rechazo').fadeOut();

        // Para la parte de evidencia y comentario
        $('#contenedorFile').show();
        $('#contenedorComentario').show();

        // ocultar enviar a RRHH
        $('#contenedor_boton_enviarEvaluacionARRHH').fadeOut();
        $("#txtPuntaje").prop('disabled', true);

        $('#contenedorCheck').show();

        // Determina si el jefe está siendo evaluado por su propio gerente
        var esJefeSiendoEvaluadoPorGerente = estadoBotonAccionJefe == 1 && estadoBotonAccionGerente == 1;

        // Determina si el jefe está evaluando a un colaborador
        var esJefeEvaluandoColaborador = estadoBotonAccionJefe == 1 && estadoBotonAccionGerente == 0;

        // if (estadoBotonAccionRRHH == 1 || 
        //     estadoBotonAccionGerente == 1 || 
        //     (esJefeEvaluandoColaborador && !esJefeSiendoEvaluadoPorGerente)) {

        if (estadoBotonAccionRRHH == 1 ||
            estadoBotonAccionGerente == 1 ||
            (estadoBotonAccionJefe == 1 && esJefeEvaluandoColaborador && !esJefeSiendoEvaluadoPorGerente)) {

            if (estadoBotonAccionJefe == 1) {
                if (personaIdLogeadaSistema == personaIdEvaluacionObjetivo) {
                    $('#contenedorRevisionAnual').show();
                    $("#txtMetaLograda").prop('disabled', true);
                    $("#txtPuntaje").prop('disabled', true);
                    $("#txtComentarioRevision").prop('disabled', true);
                    $("#txtComentario").prop('disabled', true);
                    $("#botonDisable").prop('disabled', true);
                    $('botonEliminarEvidencia').addClass('oculto');
                    $('#checkStatus').prop('disabled', true);
                    $('#contenedor_boton_finalizarEvaluacionPorRRHH').hide();
                }
                else {
                    $('#contenedorRevisionAnual').show();
                    $('#contenedor_boton_finalizarEvaluacionPorRRHH').show();
                }
            } else {
                $('#contenedorRevisionAnual').show();
                $('#contenedor_boton_finalizarEvaluacionPorRRHH').show();
            }



        } else {
            $('#contenedorRevisionAnual').hide();
            $('#contenedor_boton_aprobar_rrhh').fadeOut();
            $('#contenedor_boton_desaaprobar_rrhh').fadeOut();

            // Mostrar pero estan desactivados para el usuario 
            $('#contenedorRevisionAnual').show();

            $("#txtMetaLograda").prop('disabled', true);
            $("#txtPuntaje").prop('disabled', true);
            $("#txtComentarioRevision").prop('disabled', true);
            $("#txtComentario").prop('disabled', true);
            $("#botonDisable").prop('disabled', true);
            $('botonEliminarEvidencia').addClass('oculto');
            $('#checkStatus').prop('disabled', true);

        }

        // Estado donde se encuentra en ejecucioón 
    } else if (estadoObjetivo === 6) { // 
        btnDisableTodo();



        $('#btn-eliminar').fadeOut();

        $('#contenedor_boton_aprobar_rrhh').fadeOut();
        $('#contenedor_boton_desaaprobar_rrhh').fadeOut();
        $('#contenedor_boton_enviar').fadeOut();
        $('#contenedor_boton_aprobar').fadeOut();
        $('#contenedor_boton_rechazo').fadeOut();



        // Para la parte de evidencia y comentario
        $('#contenedorFile').show();
        $('#contenedorComentario').show();

        // Para la parte de la revision anual ocultar
        $('#contenedorRevisionAnual').fadeOut();

        // ocultar boton de enviar 
        $('#btn-enviar').hide();

        // Mostrar boton cuando el colaborador se sienta dispuesto a enviar/notificar su evaluacion a RRHH 

        if (totalPesoEjecucion > 0 || totalPesoCulminado) {
            $('#contenedor_boton_enviarEvaluacionARRHH').fadeIn();

        } else {
            $('#contenedor_boton_enviarEvaluacionARRHH').hide();

        }


        // pendiente de aprobacion por Talento humano 
    } else if (estadoObjetivo === 5) {

        // Mostrar botón de aprobar si el objetivo está en estado 5 y es talento humano
        if (peso < 80) {
            $('#contenedor_boton_aprobar_rrhh').fadeOut();
            $('#contenedor_boton_desaaprobar_rrhh').fadeIn();
        } else {
            // Mostrar botón de aprobar si el objetivo está en estado 5 y es talento humano
            if (estadoBotonAccionRRHH == 1) {
                $('#contenedor_boton_aprobar_rrhh').fadeIn();
                $('#contenedor_boton_desaaprobar_rrhh').fadeIn();
            } else {
                $('#contenedor_boton_aprobar_rrhh').fadeOut();
                $('#contenedor_boton_desaaprobar_rrhh').fadeOut();
            }
        }
        // Siempre ocultar los botones de enviar, aprobar y rechazo cuando el estado es 5
        $('#contenedor_boton_enviar').fadeOut();
        $('#contenedor_boton_aprobar').fadeOut();
        $('#contenedor_boton_rechazo').fadeOut();
        // Para la parte de la revision anual ocultar

        $('#contenedorRevisionAnual').fadeOut();

    } else if (estadoObjetivo === 2) {


        // Mostrar botones de aprobar y rechazo si el estado del objetivo es 2 y es Jefe o Gerente
        if (estadoBotonAccionJefe == 1 || estadoBotonAccionGerente == 1) {
            $('#contenedor_boton_aprobar').fadeIn();
            $('#contenedor_boton_rechazo').fadeIn();
            $('#contenedor_boton_aprobar_rrhh').fadeOut();
            $('#contenedor_boton_desaaprobar_rrhh').fadeOut();


        } else {
            $('#contenedor_boton_aprobar').fadeOut();
            $('#contenedor_boton_rechazo').fadeOut();

        }
        // Siempre ocultar el botón de enviar cuando el estado es 2
        $('#contenedor_boton_enviar').fadeOut();
        $('#contenedor_boton_aprobar_rrhh').fadeOut();
        $('#contenedor_boton_desaaprobar_rrhh').fadeOut();
        // Para la parte de la revision anual ocultar

        $('#contenedorRevisionAnual').fadeOut();



    } else if (estadoObjetivo === 1 || estadoObjetivo === 3 || estadoObjetivo === 4) {

        // Para otros estados, verificar si el peso es >= 80
        if (peso >= 80) {
            swal("¡Enhorabuena!",
                "Ha completado el 80% del peso total de los objetivos!",
                "success");
            $('#contenedor_boton_enviar').fadeIn();
        } else {
            $('#contenedor_boton_enviar').fadeOut();
        }
        // En todos los otros estados, ocultar botones de aprobar y rechazo
        $('#contenedor_boton_aprobar').fadeOut();
        $('#contenedor_boton_rechazo').fadeOut();
        $('#contenedor_boton_aprobar_rrhh').fadeOut();  // Asegúrate de ocultar el botón de aprobar de talento humano si no aplica
        // Para la parte de la revision anual ocultar
        $('#contenedorRevisionAnual').fadeOut();

    }


}

function btnDisableTodo() {

    addObjectiveWork = $('#myKanban').find('.kanban-container').find('[data-id="_todo"]').find("header").find("button");
    addObjectiveWork.prop('disabled', true);
    addObjectiveWork.addClass('btn-disable');
}
function btnDisableWork() {

    addObjectiveWork = $('#myKanban').find('.kanban-container').find('[data-id="_working"]').find("header").find("button");
    addObjectiveWork.prop('disabled', true);
    addObjectiveWork.addClass('btn-disable');
}
function btnDisableDone() {

    addObjectiveWork = $('#myKanban').find('.kanban-container').find('[data-id="_done"]').find("header").find("button");
    addObjectiveWork.prop('disabled', true);
    addObjectiveWork.addClass('btn-disable');
}

function establecerFechaActual() {
    var inputFecha = document.getElementById('txtFechaVencimiento');
    var fechaActual = new Date();

    var dia = String(fechaActual.getDate()).padStart(2, '0');
    var mes = String(fechaActual.getMonth() + 1).padStart(2, '0'); // Enero es 0
    var anio = fechaActual.getFullYear();

    var fechaFormateada = `${dia}/${mes}/${anio}`;
    inputFecha.value = fechaFormateada;
}




function validarDatos(txtObjetivo, peso, indicador, indicadorFormula, meta, fechaVencimiento) {
    var val = 1;

    if (isEmpty(txtObjetivo)) {
        mostrarAdvertencia('Debe ingresar el objetivo');
        val = 0;

        return false;
    }
    if (peso <= 0) {
        mostrarAdvertencia('ingrese un peso correcto');
        val = 0;

        return false;
    }
    if (isEmpty(indicador)) {
        mostrarAdvertencia('Debe ingresar  indicador');
        val = 0;

        return false;
    }
    if (isEmpty(indicadorFormula)) {
        mostrarAdvertencia('Debe ingresar el indicador de su formula');
        val = 0;

        return false;
    }
    if (meta <= 0) {
        mostrarAdvertencia('La meta deberia ser mayor a cero');
        val = 0;

        return false;
    }
    if (meta > 100) {
        mostrarAdvertencia('La meta no puede ser mayor a 100%');
        val = 0;

        return false;
    }
    if (isEmpty(fechaVencimiento)) {
        mostrarAdvertencia('Debe ingresar la fecha de vencimiento del objetivo');
        val = 0;

        return false;
    }

    return val;
}

function mostrarModalEditar(data) {

    cargarModalObjetivo(data);
    $("#modalObjetivo").modal('show');
}
function desactivarBoton() {

}

function editar(id) {



    var estadoObjetivoCabecera = objetivoCabecera[0]['estado'];

    // validar el estado si esta en Ejecución no poder modificar dicho datos!
    if (estadoObjetivoCabecera >= 6) {
        // Poner los campos disables input
        $("#txtObjetivo").prop('disabled', true);
        $("#txtPeso").prop('disabled', true);
        $("#txtIndicador").prop('disabled', true);
        $("#txtIndicadorFormula").prop('disabled', true);
        $("#txtMeta").prop('disabled', true);
        $("#txtFechaVencimiento").prop('disabled', true);
        fileData = [];

        document.getElementById('file-input').value = ''; // Resetea el input de archivos
        document.getElementById('file-name').value = ''; // Limpiar el campo de nombres de archivos
        document.getElementById('file-base64').value = ''; // Limpiar el campo de base64

        // También puedes actualizar el texto visible si es necesario
        document.getElementById('file-name').textContent = 'No se ha seleccionado ningún archivo';
        document.getElementById('file-base64').textContent = '';
        document.getElementById('txtComentario').value = ''; // limpiar el input de comentario


    }


    var idNumber = Number(id);

    var objetivo = null;

    const objetivoEncontrado = obtenerObjetivoArray(objetivosDetalle, idNumber);
    if (objetivoEncontrado) {
        // Hacer algo con el objetivo encontrado
        mostrarModalEditar(objetivoEncontrado);
    } else {
        mostrarAdvertencia('Objetivo no encontrado');
    }

}

function obtenerObjetivoArray(objetivosDetalle, idNumber) {
    const objetivo = objetivosDetalle.find(item => item.id === idNumber);
    if (objetivo) {
        return objetivo;
    } else {
        return null;
    }
}
var objetivo2 = null;
function obtenerPesoItemExistente(idNumber) {
    // Buscar el objetivo por id
    var idNumb = Number(idNumber);
    const objetivo2 = objetivosDetalle.find(item => item.id === idNumb);
    if (objetivo2) {
        // Retornar el peso del objetivo encontrado
        return objetivo2.peso || 0;
    } else {
        // Si no se encuentra, retornar 0 o algún valor por defecto
        return 0;
    }
}

function obtenerNuevaorden() {

    var maxorden = 0;
    // Verificar si objetivosDetalle no está definido o está vacío
    if (objetivosDetalle && objetivosDetalle.length > 0) {
        for (let i = 0; i < objetivosDetalle.length; i++) {
            if (objetivosDetalle[i].orden > maxorden) {
                maxorden = objetivosDetalle[i].orden;
            }
        }
    }


    return maxorden + 1;
}


function actualizarorden(id_detalle, targetPosition) {
    ax.setAccion('actualizarOrdenObjetivoDetalle');
    ax.addParamTmp('id', id_detalle);
    ax.addParamTmp('orden', targetPosition);

    ax.consumir();
}

function eliminarObjetivoDetalle() {
    idObjetivoDetalle = $("#id_evaluacion_objetivo_detalle").val();
    nomObjetivoDetalle = $("#txtObjetivo").val();

    swal({
        title: "¿Está seguro?",
        text: "Se eliminara el objetivo  " + nomObjetivoDetalle,
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#DD6B55",
        confirmButtonText: "Si, eliminar",
        cancelButtonText: "No, cancelar",
        closeOnConfirm: false,
        closeOnCancel: false
    }, function (isConfirm) {
        if (isConfirm) {
            loaderShow();
            ax.setAccion('eliminarEvaluacionObjetivoIndividualDetalle');
            ax.addParamTmp('id', idObjetivoDetalle);
            ax.consumir();
            swal("Aceptado", "Objetivo Eliminado", "success");

        } else {
            swal("Cancelado", "La eliminación fue cancelada", "error");
        }
    });


}

function notificarAJefe() {
    loaderShow();
    dataObjCabecera = objetivoCabecera;
    ax.setAccion('enviarNotificacionEmailAJefe');
    ax.addParamTmp('dataObjCabecera', dataObjCabecera);
    ax.consumir();
}
function cambiarEstadoEvaluacionAPendienteDeAprobacion() {

    idOjetivoCabecera = objetivoCabecera[0]['id'];
    ax.setAccion('actualizarEstado2EvaluacionObjetivo');
    ax.addParamTmp('id', idOjetivoCabecera);
    ax.consumir();
}
function rechazarObjetivoColaborador() {

    swal({
        title: "¿Está seguro?",
        text: "Se desaprobará el objetivo",
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#DD6B55",
        confirmButtonText: "Sí, desaprobar",
        cancelButtonText: "No, cancelar",
        closeOnConfirm: true,
        closeOnCancel: false
    }, function (isConfirm) {
        if (isConfirm) {
            $("#modalMotivo").modal('show');
            $("#txtMotivo").val('');
        } else {
            swal("Cancelado", "La desaprobación fue cancelada", "error");
        }
    });


}



function enviarMotivoDesaprobacion() {
    loaderShow();
    dataObjCabecera = objetivoCabecera;
    IdObjCabecera = objetivoCabecera[0]['id'];
    motivo = $("#txtMotivo").val();
    if (!motivo) {
        // Muestra un mensaje de error si el motivo está vacío
        swal("Error", "¡El motivo no puede estar vacío!", "error");
        loaderClose();
        return; // Detiene la ejecución de la función si el motivo es vacío
    }
    ax.setAccion('enviarNotificacionEmailRechazoAColaborador');
    ax.addParamTmp('IdObjCabecera', IdObjCabecera);
    ax.addParamTmp('dataObjCabecera', dataObjCabecera);
    ax.addParamTmp('motivo', motivo);
    ax.consumir();
    $("#modalMotivo").modal('hide');

}


function envioAprobacionRRHH() {
    dataObjCabecera = objetivoCabecera;
    IdObjCabecera = objetivoCabecera[0]['id'];
    loaderShow();

    swal({
        title: "¿Está seguro?",
        text: "Se notificará su aprobación a talento humano.",
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#33b86c",
        confirmButtonText: "Sí, enviar",
        cancelButtonText: "No, cancelar",
        closeOnConfirm: true,
        closeOnCancel: false
    }, function (isConfirm) {
        if (isConfirm) {
            ax.setAccion('enviarCorreoAprobacionARRHH');
            ax.addParamTmp('IdObjCabecera', IdObjCabecera);
            ax.addParamTmp('dataObjCabecera', dataObjCabecera);
            ax.consumir();
        } else {
            swal("Cancelado", "La aprobación fue cancelada", "error");
            loaderClose();

        }
    });



}

function desaAprobarPorRRHH() {

    swal({
        title: "¿Está seguro?",
        text: "Se desaprobará el objetivo",
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#DD6B55",
        confirmButtonText: "Sí, desaprobar",
        cancelButtonText: "No, cancelar",
        closeOnConfirm: true,
        closeOnCancel: false
    }, function (isConfirm) {
        if (isConfirm) {
            $("#modalMotivoRRHH").modal('show');
            $("#txtMotivoRRHH").val('');
        } else {
            swal("Cancelado", "La desaprobación fue cancelada", "error");
        }
    });


}

function enviarMotivoDesaprobacionRRHH() {
    loaderShow();
    dataObjCabecera = objetivoCabecera;
    IdObjCabecera = objetivoCabecera[0]['id'];
    motivo = $("#txtMotivoRRHH").val();
    if (!motivo) {
        swal("Error", "¡El motivo de desaprobación no puede estar vacío!", "error");
        loaderClose();
        return; // Detiene la ejecución de la función si el motivo es vacío
    }
    ax.setAccion('enviarNotificacionEmailRechazoAColaboradorPorRRHH');
    ax.addParamTmp('IdObjCabecera', IdObjCabecera);
    ax.addParamTmp('dataObjCabecera', dataObjCabecera);
    ax.addParamTmp('motivo', motivo);
    ax.consumir();
    $("#modalMotivoRRHH").modal('hide');

}
function aprobarPorRRHH() {

    dataObjCabecera = objetivoCabecera;
    IdObjCabecera = objetivoCabecera[0]['id'];
    loaderShow();

    swal({
        title: "¿Está seguro?",
        text: "Se notificará su aprobación al colaborador",
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#33b86c",
        confirmButtonText: "Sí, enviar",
        cancelButtonText: "No, cancelar",
        closeOnConfirm: true,
        closeOnCancel: false
    }, function (isConfirm) {
        if (isConfirm) {
            ax.setAccion('enviarCorreoAprobacionAColaboradorPorRRHH');
            ax.addParamTmp('IdObjCabecera', IdObjCabecera);
            ax.addParamTmp('dataObjCabecera', dataObjCabecera);
            ax.consumir();
        } else {
            swal("Cancelado", "La aprobación fue cancelada", "error");
            loaderClose();

        }
    });
}

function actualizarEstadoObjetivoDetalle(id_detalle, posicionTablero) {

    ax.setAccion('actualizarEstadoObjetivoDetalle');
    ax.addParamTmp('idDetalle', id_detalle);
    ax.addParamTmp('posicionTablero', posicionTablero);
    ax.consumir();
}

function cargarFiles() {
    const fileInput = document.getElementById('file-input');
    const fileNameDisplay = document.getElementById('file-name');
    const fileBase64Display = document.getElementById('file-base64');
    const secretFileInput = document.getElementById('secretFile');

    // Adjuntar el listener solo si no se ha agregado antes
    if (fileInput.dataset.listenerAdded !== 'true') {
        fileInput.addEventListener('change', function (event) {
            const files = event.target.files;
            fileData = []; // Limpiar fileData al seleccionar nuevos archivos

            if (files.length > 0) {
                const fileNames = [];
                fileNameDisplay.textContent = '';
                fileBase64Display.textContent = '';

                Array.from(files).forEach(file => {
                    fileNames.push(file.name);
                    const reader = new FileReader();

                    reader.onload = function (e) {
                        const base64 = e.target.result.split(',')[1];
                        fileData.push({
                            name: file.name,
                            base64: base64
                        });

                        // Mostrar nombres de archivos y datos base64
                        fileNameDisplay.textContent = fileNames.join(', ');
                        fileBase64Display.textContent = fileData.map(f => `${f.name}: ${f.base64}`).join('\n');

                        // Actualizar input hidden
                        secretFileInput.value = fileData.map(f => `${f.name}: ${f.base64}`).join('|');
                    };

                    reader.readAsDataURL(file);
                });
            } else {
                fileNameDisplay.textContent = 'No se ha seleccionado ningún archivo';
                fileBase64Display.textContent = '';
                secretFileInput.value = '';
            }
        });

        // Marcar el listener como agregado
        fileInput.dataset.listenerAdded = 'true';
    }
}

function guardarEvidencia() {
    // if (fileData.length > 0) {

    var idEvaluacionObjetivoDetalle = $("#id_evaluacion_objetivo_detalle").val();
    var comentario = $("#txtComentario").val();

    var progreso = $("#cbo_progreso").val();

    // Output file data to the console or perform any other action
    console.log('File Data:', fileData);
    if ((!fileData || fileData.length === 0) && comentario.trim() === "") {
        mostrarAdvertencia('Debe agregar un archivo o un comentario antes de guardar.');
        return; // Detener la ejecución de la función
    }

    if (progreso === "4") {
        if (comentario.trim() === "" || isEmpty(comentario) || fileData.length === 0) {
            mostrarAdvertencia('En el estado "Cumplido", debe agregar un archivo y un comentario antes de guardar.');
            return;
        }
    }

    var isChecked = $('#checkStatus').prop('checked') ? 1 : 0;


    // Mostrar animación de carga
    document.getElementById('botonDisable').disabled = true;
    document.getElementById('textoBoton').innerHTML = '<i class="ion-ios7-cloud-upload-outline"></i> <span style="font-size:14px;"> Subiendo ...</span>';
    document.getElementById('iconoAgregar').style.display = 'none';
    document.getElementById('spinner').style.display = 'inline-block'; // Mostrar spinner

    ax.setAccion('guardarEvidencia');
    ax.addParamTmp('comentario', comentario);
    ax.addParamTmp('fileData', fileData);
    ax.addParamTmp('idEvaluacionObjetivoDetalle', idEvaluacionObjetivoDetalle);
    ax.addParamTmp('isChecked', isChecked);
    ax.consumir();

    // } else {
    //     mostrarAdvertencia('No se han seleccionado archivos. Por favor, elija uno o más archivos para cargar.');
    // }
}

function limpiarInputFiles() {
    fileData = [];

    document.getElementById('file-input').value = ''; // Resetea el input de archivos
    document.getElementById('file-name').value = ''; // Limpiar el campo de nombres de archivos
    document.getElementById('file-base64').value = ''; // Limpiar el campo de base64

    // También puedes actualizar el texto visible si es necesario
    document.getElementById('file-name').textContent = 'No se ha seleccionado ningún archivo';
    document.getElementById('file-base64').textContent = '';
}





function actualizarComentariosEvidencias(data) {

    $("#contenedorComentarios").empty();
    $("#txtComentario").val('');
    // mostrar check al actualizar los comentarios por el estado  y ponerlo en cero

    var estadoObjetivoDetalle = $("#cbo_progreso").val();
    if (estadoObjetivoDetalle === "4") {
        $('#contenedorCheck').show();
    } else {
        $('#contenedorCheck').hide();
    }
    $('#contenedorCheck input[type="checkbox"]').prop('checked', false);

    if (data) {




        if (data['comentarios'] && data['comentarios'].length > 0) {
            // if (data['comentarios'] && data['comentarios'].length > 0  && data['comentarios'][0]['evidencias'] !=null) {
            data['comentarios'].forEach(function (comentario) {

                let fechaCreacion = comentario.fecha_creacion;
                let comentarioRow = $('<div>').addClass('row ');
                let comentarioFecha = $('<p>').addClass('col-md-3 colorFecha text-center').text(fechaCreacion);
                // let comentarioFecha = $('<p>').addClass('col-md-3 colorFecha text-center').text(formatearFechaBDCadena(comentario.fecha_creacion) + ' ');
                let comentarioText = $('<p>').addClass('comentario-texto col-md-8').text(comentario.comentario + ' ');

                if (comentario.evidencias && comentario.evidencias.length > 0) {
                    comentario.evidencias.forEach(function (evidencia, index) {
                        let rutaArchivo = '/olympic9Box/vistas/com/Objetivos/documentos/' + evidencia.archivo;
                        let evidenciaLink = $('<a>')
                            .attr('href', rutaArchivo)
                            .attr('target', '_blank')

                            .addClass('text-primary')  // Agregamos la clase text-primary aquí
                            .text(evidencia.nombre || 'Evidencia ' + (index + 1));

                        comentarioText.append(evidenciaLink);

                        // Añadir coma y espacio si no es la última evidencia
                        if (index < comentario.evidencias.length - 1) {
                            comentarioText.append(', ');
                        }
                    });
                }

                // Crear el icono de eliminar
                let deleteIcon = $('<a>')
                    .addClass('delete-comment ml-2 botonEliminarEvidencia')
                    .attr('href', '#')
                    .attr('onclick', 'eliminarEvidencia(' + comentario.id + '); return false;')
                    .html('<i class="fa fa-trash text-danger"></i>'); // Asumiendo que estás usando Font Awesome

                comentarioText.append(' ').append(deleteIcon);


                // Añadir indicador de estatus final si corresponde
                if (comentario.bandera_estatus === 1) {
                    let estatusFinalIndicator = $('<span>').addClass('estatus-final-indicator')
                        .text(' Estatus Final')  // Puedes ajustar el texto según tus necesidades
                        .css('color', 'green'); // Cambiar el color según tus preferencias
                    comentarioText.append(' ').append(estatusFinalIndicator);
                }

                comentarioRow.append(comentarioFecha);
                comentarioRow.append(comentarioText);
                $("#contenedorComentarios").append(comentarioRow);
            });
        } else {
            $("#contenedorComentarios").append('<p>No hay comentarios disponibles.</p>');
        }





    }


}

function eliminarEvidencia(id) {
    var idEvaluacionObjetivoDetalle = $("#id_evaluacion_objetivo_detalle").val();

    swal({
        title: "¿Está seguro?",
        text: "Se eliminará tu evidencia ",
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#DD6B55",
        confirmButtonText: "Sí, eliminar",
        cancelButtonText: "No, cancelar",
        closeOnConfirm: true,
        closeOnCancel: false
    }, function (isConfirm) {
        if (isConfirm) {
            ax.setAccion('eliminarEvidencia');
            ax.addParamTmp('id', id);
            ax.addParamTmp('idEvaluacionObjetivoDetalle', idEvaluacionObjetivoDetalle);
            ax.consumir();
        } else {
            swal("Cancelado", "La eliminación fue cancelada", "error");
        }
    });

}


function abrirHistorialDeObjetivos() {
    $("#modalHistorico").modal('show');
}



function cargarModalHistorialDeObjetivos(dataEstadosLog) {
    var contadorModificaciones = 0;
    var contenido = '<ul class="list-group">';

    if (dataEstadosLog) {


        dataEstadosLog.forEach(function (cambio) {

            contadorModificaciones++;
            if (!isEmpty(cambio.motivo)) {
                motivo = ', MOTIVO :  <b>' + cambio.motivo + '</b>';
            } else {
                motivo = '.';
            }
            // contenido += `
            //     <li class="list-group-item">
            //         <span>  ${cambio.nombres} cambio el estado de la evaluación de ${cambio.estado_anterior} a ${cambio.estado_nuevo} ${motivo}  </span>
            //         <span class="badge bg-primary rounded-pill">${cambio.fecha_creacion}</span>
            //     </li>
            // `;
            contenido += `
            <li class="list-group-item" style=" padding: 30px;">
                <span><strong>${cambio.nombres}</strong> cambió el estado de la evaluación</span> 
                <span><em>de <span >${cambio.estado_anterior}</span> a <span >${cambio.estado_nuevo}</span><span>${motivo}</span> </em></span><br>
                
                <span class="badge bg-primary rounded-pill" style="float:right;">${cambio.fecha_creacion}</span>
            </li>
        `;



        });

        contenido += '</ul>';



    } else {
        contenido += `
            <li class="list-group-item">
                <span> No existe cambios de estados en la evaluación</span>
            </li>
        `;

        contenido += '</ul>';

    }
    $('#contenedor-historial').html(contenido);
    $("#contadoMmodificaciones").html(contadorModificaciones);



}




function notificarEvaluacionARRHH() {

    dataObjCabecera = objetivoCabecera;
    IdObjCabecera = objetivoCabecera[0]['id'];

    let puedeNotificar = true;
    let mensajeError = "Para continuar debe agregar el estatus final a los siguientes objetivos:\n";

    objetivosDetalle.forEach(function (objetivo) {
        // if (objetivo.estado === 4) { // Verificar si el estado es 4 (cumplido)
        //     if (!objetivo.comentarios || objetivo.comentarios.length === 0 || objetivo.comentarios[0]['comentario'].trim() === "") {
        //         puedeNotificar = false;
        //         mensajeError += `- ${objetivo.descripcion} no tiene estatus.\n`;
        //     } else {
        //         let tieneEvidencia = false;
        //         objetivo.comentarios.forEach(function (comentario) {
        //             if (comentario && comentario.evidencias && comentario.evidencias.length > 0) {
        //                 tieneEvidencia = true;
        //             }
        //         });
        //         if (!tieneEvidencia) {
        //             puedeNotificar = false;
        //             mensajeError += `- ${objetivo.descripcion} tiene status sin evidencias.\n`;
        //         }
        //     }
        // }

        if (objetivo.estado === 4) { // Verificar si el estado es 4 (cumplido)
            // Verificar si el objetivo tiene comentarios
            if (!objetivo.comentarios || objetivo.comentarios.length === 0) {
                puedeNotificar = false;
                mensajeError += `- ${objetivo.descripcion} no tiene comentarios.\n`;
            } else {
                // Verificar si al menos un comentario tiene bandera_estatus_final igual a 1
                let comentarioConEstatusFinal = objetivo.comentarios.some(function (comentario) {
                    return comentario.bandera_estatus === 1;
                });

                if (!comentarioConEstatusFinal) {
                    puedeNotificar = false;
                    mensajeError += `- ${objetivo.descripcion} no posee un estatus final.\n`;
                }
            }
        }
    });



    if (puedeNotificar) {
        swal({
            title: "¿Está seguro?",
            text: "Se notificará al área de Talento Humano sobre su evaluación objetivo. Su evaluación objetivo pasará al estado 'Pendiente de evaluación', donde se registrarán la meta lograda, el puntaje obtenido y los comentarios correspondientes.",
            type: "warning",
            showCancelButton: true,
            confirmButtonColor: "#33b86c",
            confirmButtonText: "Sí, enviar",
            cancelButtonText: "No, cancelar",
            closeOnConfirm: true,
            closeOnCancel: false
        }, function (isConfirm) {
            if (isConfirm) {
                loaderShow();

                ax.setAccion('enviarCorreoEvaluacionColaboradorARRHH');
                ax.addParamTmp('IdObjCabecera', IdObjCabecera);
                ax.addParamTmp('dataObjCabecera', dataObjCabecera);
                ax.consumir();
            } else {
                swal("Cancelado", "La notificación fue cancelada", "error");
                loaderClose();
            }
        });
    } else {
        swal("Advertencia", mensajeError, "warning");
    }
}





















function finalizarEvaluacionPorRRHH() {
    dataObjCabecera = objetivoCabecera;
    IdObjCabecera = objetivoCabecera[0]['id'];

    loaderShow();
    swal({
        title: "¿Está seguro?",
        text: "Se finalizará la evaluación objetivo del usuario",
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#33b86c",
        confirmButtonText: "Sí, finalizar",
        cancelButtonText: "No, cancelar",
        closeOnConfirm: true,
        closeOnCancel: false
    }, function (isConfirm) {
        if (isConfirm) {
            ax.setAccion('enviarCorreoEvaluacionFinalizadaAColaboradorPorRRHH');
            ax.addParamTmp('IdObjCabecera', IdObjCabecera);
            ax.addParamTmp('dataObjCabecera', dataObjCabecera);
            ax.consumir();
        } else {
            swal("Cancelado", "Se canceló la operación", "error");
            loaderClose();

        }
    });
}



function obtenerPuntajeObtenido() {
 
    // Obtener los valores de los inputs y convertirlos a números
    var metaLograda = parseFloat($("#txtMetaLograda").val()) || 0;
    var meta = parseFloat($("#txtMeta").val()) || 0;
    var peso = parseFloat($("#txtPeso").val()) || 0;

    // Realizar el cálculo
    var puntajeObtenido = (meta !== 0) ? (metaLograda / meta) * peso : 0;

    if (puntajeObtenido > peso) {
        puntajeObtenido = peso;
    }

    // Establecer el valor calculado en el input de puntaje obtenido
    $("#txtPuntaje").val(puntajeObtenido);

    // Opcional: Verificar los valores en la consola
    console.log("Meta Lograda:", metaLograda);
    console.log("Meta:", meta);
    console.log("Peso:", peso);
    console.log("Puntaje Obtenido:", puntajeObtenido);
}
