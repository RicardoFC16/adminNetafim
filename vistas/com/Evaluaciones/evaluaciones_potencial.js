/* 
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
var main = null;
var combos;
var listaPreguntaEliminada = [];
var listaPeriodoEliminado = [];
var dataCopia;
var tipoEvaluacion = 2;
$(document).ready(function () {
    select2.iniciar();
    loaderShow("#EvaluacionesContenedor");
    ax.setSuccess("successTalent");
    obtenerEvaluaciones();
});

function activarConfiguraciones() {
    $('.multi-select').multiSelect({
        selectableOptgroup: true
    });
}

function successTalent(response) {
    if (response.status == 'ok') {
        if (response.data == null)
            response.data = [];
        switch (response[PARAM_ACCION_NAME]) {
            case 'obtenerConfiguracionesIniciales':
                onResponseObtenerConfiguracionesIniciales(response.data);
                loaderClose();
                break;
            case 'obtenerConfiguracionesEvaluacion':
                onResponseObtenerConfiguracionesEvaluacion(response.data);
                loaderClose();
                break;
            case 'obtenerPeriodo':
                onResponseObtenerPeriodo(response.data);
                loaderClose('modalEvaluaciones');
                break;
            case 'guardarEvaluacion':
                $('#txtDescripcion').prop('disabled', false);
                onResponseGuardarEvaluaciones(response.data);
                loaderClose('#modalEvaluaciones');
                break;
            case 'obtenerEvaluacionesXCategoria':
                onResponseObtenerEvaluacionesXCategoria(response.data);
                loaderClose('modalEvaluaciones');
                break;
            case 'eliminarEvaluacion':
                onResponseEliminarEvaluacion(response.data);
                loaderClose();
                break;
            case 'obtenerEvaluacionXPeriodoXCategoria':
                onResponseObtenerEvaluacionXPeriodo(response.data);
                loaderClose();
                break;
            case 'activarEvaluacionPeriodo':
                onResponseActivarEvaluacionPeriodo(response.data);
                loaderClose();
                break;
            case 'desactivarEvaluacionPeriodo':
                onResponseDesactivarEvaluacionPeriodo(response.data);
                loaderClose();
                break;
            case 'cerrarEvaluacionPeriodo':
                onResponseCerrarEvaluacionPeriodo(response.data);
                loaderClose();
                break;
        }
    }
}
function obtenerEvaluaciones() {
    ax.setAccion('obtenerConfiguracionesIniciales');
    ax.addParamTmp('tipoEvaluacion', tipoEvaluacion);
    ax.consumir();
}
function obtenerEvaluacionesXCategoria() {
    var categoriaId = select2.obtenerValor('cboCategoria');
    if (!isEmpty(categoriaId) && categoriaId * 1 != -1) {
        loaderShow();
        ax.setAccion('obtenerEvaluacionesXCategoria');
        ax.addParamTmp('categoriaId', categoriaId);
        ax.addParamTmp('tipoEvaluacion', tipoEvaluacion);
        ax.consumir();
    } else {
        obtenerEvaluaciones();
    }
}
function onResponseObtenerEvaluacionesXCategoria(data) {
    var editar = '';
    var eliminar = '';
    var desactivar = '';
    var activar = '';
    if (!isEmpty(data.evaluacion)) {
        $('#tablaEvaluaciones').dataTable({
            //        "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">',
            "data": data.evaluacion,
            "order": [0, "asc"],
            "columns": [
                { "data": "codigo", "width": "80px", "sClass": "text-center" },
                { "data": "descripcion", "width": "80px", "sClass": "text-center" },
                { "data": "categoria", "width": "80px", "sClass": "text-center" },
                { "data": "cargo_descripcion", "width": "80px", "sClass": "text-center" },
                { "data": "periodo", "width": "120px", "sClass": "text-center" },
                { "data": "evaluacion_estado", "width": "120px", "sClass": "text-center" },
                { "data": "evaluacion_id", "width": "120px", "sClass": "text-center" }
            ],
            "columnDefs": [
                {
                    "render": (data, type, row) => {
                        switch (data) {
                            case 1:
                                return 'Activo';
                                break;
                            case 2:
                                return 'Inactivo';
                                break;
                        }
                    },
                    "targets": 5
                },
                {
                    "render": (data, type, row) => {
                        editar = '<a onclick="nuevoEvaluaciones(' + data + ')" class="accionEditar" title="Editar"><i class="fa fa-pencil-square-o"></i></a>';
                        eliminar = '<a onclick="eliminarEvaluacion(' + data + ',\'' + row.codigo + '\')" class="accionEliminar" title="Eliminar"><i class="fa  fa-trash"></i></a>';
                        activar = '<a onclick="activarArea(' + data + ')" title="Activar"><i style="color:green;" class="fa fa-check-circle"></i></a>';
                        switch (row.evaluacion_estado) {
                            case 1:
                                return editar + ' ' + eliminar;
                                break;
                            case 2:
                                return activar;
                                break;
                        }
                    },
                    "targets": 6
                }],
            "destroy": true
        });
    } else {
        var table = $('#tablaEvaluaciones').DataTable();
        table.clear().draw();
    }
}
var dataConfiguracionInicial;

function onResponseObtenerConfiguracionesIniciales(data) {
    
    dataConfiguracionInicial=data;

    onResponseObtenerEvaluacionXPeriodo(data);
    var periodoActivo;
    $.each(data.periodo, (i, item) => {
        if (item.estado * 1 == 1) {
            periodoActivo = item.periodo_id;
        }
    })
    select2.cargarSeleccione('cboCategoria', data.categoria, 'id', ['descripcion'], 'Seleccione categoría');
    select2.cargarSeleccione('cboCategoriaInsertar', data.categoria, 'id', ['descripcion'], 'Seleccione categoría');
    select2.cargarSeleccione('cboCargoInsertar', data.cargo, 'id', ['descripcion'], 'Seleccione cargo');
    select2.cargarSeleccione('cboCategoriaXPeriodo', data.categoria, 'id', ['descripcion'], 'Seleccione categoría');
    select2.cargarSeleccione('cboPeriodoXPeriodo', data.periodo, 'periodo_id', ['periodo'], 'Seleccione periodo');
    select2.asignarValor('cboCategoria', -1);
    select2.asignarValor('cboPeriodoXPeriodo', periodoActivo);
}
var idEvaluacion;
function nuevoEvaluaciones(id) {
    
    dataCopia = null;
    var footer = '';
    if (!isEmpty(id)) {
        idEvaluacion = id;
        $('#modalEvaluacionesTitulo').html('Editar evaluación');
        $('#cboCategoriaInsertar').prop('disabled', true);
        $('#cboCargoInsertar').prop('disabled', true);
        $("input[type='radio'][id='radioCategoria']").prop('disabled',true);
        $("input[type='radio'][id='radioCargo']").prop('disabled',true);
        footer += '<button type="button" class="btn btn-warning" onclick="generarCopia()"><i class="ion-ios7-copy-outline"></i> Generar copia</button>';
        footer += '<button type="button" class="btn btn-info" onclick="guardarEvaluaciones()" data-toggle="reload"><i class="fa fa-save"></i> Guardar</button>';
        footer += '<button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cancelar</button>';
    } else {
        $('#cboCategoriaInsertar').prop('disabled', false);
        $('#cboCargoInsertar').prop('disabled', false);
        $("input[type='radio'][id='radioCategoria']").prop('disabled',false);
        $("input[type='radio'][id='radioCargo']").prop('disabled',false);
        footer += '<button type="button" class="btn btn-info" onclick="guardarEvaluaciones()" data-toggle="reload"><i class="fa fa-save"></i> Guardar</button>';
        footer += '<button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa ion-android-close"></i> Cancelar</button>';
        $('#modalEvaluacionesTitulo').html('Nueva evaluación');
        idEvaluacion = null;
    }
    $('#botonesFooter').html(footer);
    $('#selectPeriodo').html('');
    loaderShow();
    ax.setAccion('obtenerConfiguracionesEvaluacion');
    ax.addParamTmp('id', id);
    ax.consumir();
    select2.asignarValor('cboCategoriaInsertar', -1);
    select2.asignarValor('cboCargoInsertar', -1);
    

}

function onResponseObtenerConfiguracionesEvaluacion(data) {
    dataCopia = data;
    listaPreguntaEliminada = [];
    listaPeriodoEliminado = [];
    var listaPeriodo = '';
    var listaPregunta = '';
    $('#txtDescripcion').val('');
    $('#evaluacion-acordion').html('');
    if (!isEmpty(data.anio)) {
        listaPeriodo += '<select multiple="multiple" class="multi-select" id="my_multi_select2" name="my_multi_select2[]">';
        $.each(data.anio, (i, item) => {
            listaPeriodo += '<optgroup label="' + item.nombre + '">';
            var periodoExiste = data.periodo.filter(anio => anio.anio_id == item.id * 1);
            if (!isEmpty(periodoExiste)) {
                $.each(periodoExiste, (i, periodo) => {
                    listaPeriodo += '<option id="' + periodo.periodo_id + '">' + periodo.periodo + '</option>'
                })
            }
        })
        listaPeriodo += '</select>';
        $('#selectPeriodo').append(listaPeriodo);
        activarConfiguraciones();
    }
 

    if (!isEmpty(data.evaluacion)) {        

        $('#txtDescripcion').val(data.evaluacion[0]['descripcion']);
        $.each(data.evaluacion, (i, item) => {
            $("#" + item.periodo_id + "-selectable").click();
        })
        
        if(data.evaluacion[0]['categoria_id'] != null){
            $("input[type='radio'][id='radioCategoria']").prop('checked',true);
            $("input[type='radio'][id='radioCargo']").prop('checked',false);
            select2.asignarValor('cboCategoriaInsertar', data.evaluacion[0]['categoria_id']);
            $('#divCategoria').show();

        }else{
            $('#divCategoria').hide();
            select2.asignarValor('cboCategoriaInsertar', null);

        }
        if(data.evaluacion[0]['cargo_id'] != null){
            $("input[type='radio'][id='radioCargo']").prop('checked',true);
            $("input[type='radio'][id='radioCategoria']").prop('checked',false);
            select2.asignarValor('cboCargoInsertar', data.evaluacion[0]['cargo_id']);
            $('#divCargo').show();
        }else{
            select2.asignarValor('cboCargoInsertar', null);
            $('#divCargo').hide();
        }


    }else{
        $('#divCategoria').hide();
        $('#divCargo').hide();
        $('input[name="example-radios1"]').prop('checked', false);
    }
    if (!isEmpty(data.pregunta)) {
        $.each(data.pregunta, (i, item) => {
            listaPregunta += '<div id="panel-' + item.numero + '" idPregunta="' + item.id + '"  class="panel panel-default panel-pregunta"> <div class="panel-heading" style="display:flex; justify-content: space-between;"> <h4 class="panel-title">';
            listaPregunta += '<a id="titulo-' + item.numero + '" data-toggle="collapse" data-parent="#accordion-test" href="#collapse' + item.numero + '" class="collapsed" aria-expanded="false">Pregunta #' + item.numero + ' </a> ';
            listaPregunta += '</h4>';
            listaPregunta += agregarCompetenciaFormulario(item.numero);
            listaPregunta += '<a id="eliminar-' + item.numero + '" onclick="eliminarPregunta(' + item.numero + ',' + item.id + ')" class="accionEliminar" title="Eliminar"><i class="fa  fa-trash"></i></a></div><div id="collapse' + item.numero + '" class="panel-collapse collapse" aria-expanded="false"><div class="panel-body">';
            listaPregunta += '<textarea maxlength="512" placeholder="Máximo 512 caracteres" numero="' + item.numero + '" id="' + item.id + '" class="form-control pregunta" rows="3" >' + item.descripcion + '</textarea>'
            listaPregunta += '</div> </div> </div> ';


        });
    }
    $('#evaluacion-acordion').append(listaPregunta);
    $('#modalEvaluaciones').modal('show');
    
    // aggregar competencias 
    if (!isEmpty(data.pregunta)) {
        $.each(data.pregunta, (i, item) => { 
            

            select2.cargarSeleccione('cboCompetencia-'+item.numero, dataConfiguracionInicial.competencia, 'id', ['descripcion'], 'Seleccione competencia');
            
            select2.asignarValor('cboCompetencia-'+item.numero, isEmpty(item.competencia_id)?'-1':item.competencia_id);
            $('#cboCompetencia-' + item.numero).on('change', function() {
                
                var selectedOption = $(this).find("option:selected").text(); 
                $('textarea[id="'+ item.id+'"]' ).val(selectedOption); 
            });
            $('#s2id_cboCompetencia-' + item.numero).on('change', function() {
                
                var selectedOption = $(this).find("option:selected").text(); 
                $('textarea[id="'+ item.id+'"]' ).val(selectedOption); 
            });
        })
    
    }
   
}

function obtenerPeriodo(element) {
    var id = $(element).val();
    if (element) {
        loaderShow('modalLoader');
        ax.setAccion('obtenerPeriodo');
        ax.addParamTmp('id', id);
        ax.consumir();
    }
}
function onResponseObtenerPeriodo(data) {
    select2.cargar('cboPeriodo', data, 'id', ['periodo']);
}
function listarPeriodo(id) {
    ax.setAccion('listarPeriodo');
    ax.addParamTmp('id', id);
}

function guardarEvaluaciones() {
    var listaPeriodo = obtenerPeriodosAsignados();
    var listaPregunta = obtenerPreguntas();
    var descripcion = $('#txtDescripcion').val();
    var categoriaId = select2.obtenerValor('cboCategoriaInsertar');
    var cargoId = select2.obtenerValor('cboCargoInsertar');
    var preguntas = validarPreguntas(listaPregunta);
    //    if (listaPeriodo != false && categoriaId * 1 != -1 && !isEmpty(descripcion)) {
    var cabecera = validarCabecera(descripcion, listaPeriodo, categoriaId)
    if (cabecera == true && preguntas == true) {
        $('#txtDescripcion').prop('disabled', true);
        loaderShow('#modalLoader');
        ax.setAccion('guardarEvaluacion');
        ax.addParamTmp('descripcion', descripcion);
        ax.addParamTmp('listaPeriodo', listaPeriodo);
        ax.addParamTmp('listaPregunta', listaPregunta);
        ax.addParamTmp('idEvaluacion', idEvaluacion);
        ax.addParamTmp('listaPreguntaEliminada', listaPreguntaEliminada);
        ax.addParamTmp('listaPeriodoEliminado', listaPeriodoEliminado);
        ax.addParamTmp('categoriaId', categoriaId == -1 ? null :categoriaId );
        ax.addParamTmp('tipoEvaluacion', tipoEvaluacion);
        ax.addParamTmp('cargoId', cargoId == -1 ? null :cargoId );
        ax.consumir();
    }

}
function validarPreguntas(listaPregunta) {
    var bandera = true;
    if (isEmpty(listaPregunta)) {
        mostrarAdvertencia('Ingrese al menos una pregunta');
        bandera = false;
    } else {
        $.each(listaPregunta, (i, item) => {
            if (isEmpty(item.descripcion)) {
                mostrarAdvertencia('Ingrese una descripción en la pregunta N° ' + item.numero);
                bandera = false;
            }
        })
    }
    return bandera;
}

function validarCabecera(descripcion, periodo, categoria) {
    var bandera = true;
    if (isEmpty(descripcion)) {
        mostrarError('Ingrese una descripción');
        bandera = false;
    }
    if (periodo == false) {
        mostrarError('Seleccione al menos un periodo');
        bandera = false;
    }
    //    if (categoria == -1) {
    //        mostrarError('Seleccione al menos una categoría');
    //        bandera = false;
    //    }

    return bandera;
}
function onResponseGuardarEvaluaciones(data) {
    $('#txtDescripcion').prop('disabled', false);
    $('#modalEvaluaciones').modal('hide');
    $('#selectPeriodo').html('');
    listaPreguntaEliminada = [];
    listaPeriodoEliminado = [];
    //    if (!isEmpty(data)) {
    //        var id = data[0]['id'];
    //        loaderShow('#modalEvaluaciones');
    //        ax.setAccion('obtenerConfiguracionesEvaluacion');
    //        ax.addParamTmp('id', id);
    //        ax.consumir();
    //    }
    obtenerEvaluaciones();
    $('#modalEvaluaciones').modal('hide');
}

function obtenerPeriodosAsignados() {
    var cantidad = 0;
    var listaPeriodo = [];
    var elementos = $('.ms-elem-selection').map((i, item) => {
        return item.id;
    }).get();
    var objetoDetalle = {};
    $.each(elementos, (i, item) => {
        objetoDetalle = {}
        var bandera = ($('#' + item).is(":visible"));
        if (bandera == true) {
            objetoDetalle.id = ('#' + item).slice(1, -10);
            listaPeriodo.push(objetoDetalle);
            cantidad++;
        } else {
            listaPeriodoEliminado.push(('#' + item).slice(1, -10));
        }
    })
    if (cantidad > 0) {
        return listaPeriodo;
    } else {
        return false;
    }
}

function obtenerPreguntas() {
    var listaPregunta = [];
    var elementos = $('.pregunta').each((index) => {
        return this;
    }).get();
    var objetoDetalle = {};
    $.each(elementos, (i, item) => {
        objetoDetalle = {};
        objetoDetalle.id = elementos[i]['id'];
        objetoDetalle.descripcion = elementos[i]['value'];
        objetoDetalle.numero = elementos[i]['attributes']['numero'].value;
        objetoDetalle.competenciaId = select2.obtenerValor('cboCompetencia-'+objetoDetalle.numero);  // agregar competencias
        listaPregunta.push(objetoDetalle);
    })
    return listaPregunta;
}

function agregarPregunta() {
    var nuevaPregunta = '';
    var ultimaPregunta = obtenerUltimaPregunta();
    var nuevoNumero = ultimaPregunta + 1;
    nuevaPregunta += '<div id="panel-' + nuevoNumero + '" class="panel panel-default panel-pregunta"> <div class="panel-heading" style="display:flex; justify-content: space-between;"> <h4 class="panel-title">';
    nuevaPregunta += '<a id="titulo-' + nuevoNumero + '" data-toggle="collapse" data-parent="#accordion-test" href="#collapse' + nuevoNumero + '" class="collapsed" aria-expanded="false">Pregunta #' + nuevoNumero + ' </a> ';
    nuevaPregunta += '</h4>';
    nuevaPregunta += agregarCompetenciaFormulario(nuevoNumero);
    nuevaPregunta += '<a id="eliminar-' + nuevoNumero + '" onclick="eliminarPregunta(' + nuevoNumero + ')" class="accionEliminar" title="Eliminar"><i class="fa  fa-trash"></i></a></div><div id="collapse' + nuevoNumero + '" class="panel-collapse collapse" aria-expanded="false"><div class="panel-body">';
    nuevaPregunta += '<textarea maxlength="512" placeholder="Max 512 caracteres" id="nuevaPregunta-' + nuevoNumero + '" numero="' + nuevoNumero + '" class="form-control pregunta" rows="3" ></textarea>'
    nuevaPregunta += '</div> </div> </div> ';
    $('#evaluacion-acordion').append(nuevaPregunta);
    $('#titulo-' + nuevoNumero).click();
    // agregar competencias
    select2.cargarSeleccione('cboCompetencia-'+nuevoNumero, dataConfiguracionInicial.competencia, 'id', ['descripcion'], 'Seleccione competencia');
    select2.asignarValor('cboCompetencia-'+nuevoNumero, -1);
    // Escuchar cambios en el select y actualizar el textarea
    
    $('#cboCompetencia-' + nuevoNumero).on('change', function() {
        
        var seelct = select2.obtenerText('cboCompetencia-'+nuevoNumero);
        var selectedOption = $(this).find("option:selected").text();  // Obtener el texto de la opción seleccionada
        $('#nuevaPregunta-' + nuevoNumero).val(selectedOption); 
    });
}

function agregarCompetenciaFormulario(nuevoNumero){
    html = '<div class="col-lg-6">'
    html += '<div class="row">'
    html += '    <div class="col-lg-12">'
    /* html += '        <label>Categoría *</label>' */
    html += '        <select class="select2" data-placeholder="Seleccione competencia" id="cboCompetencia-' + nuevoNumero + '"></select>'
    html += '    </div>'
    html += '    <br>'
    html += '</div>'
    html += '</div>';

    return html;
}


function obtenerUltimaPregunta() {
    var elementos = $('.pregunta').map((i, item) => {
        return i;
    }).get();
    if (!isEmpty(elementos)) {
        var ultimo = elementos[elementos.length - 1] + 1;
    } else {
        var ultimo = 0;
    }
    return ultimo;
}

function eliminarPregunta(numero, id) {
    listaPreguntaEliminada.push(id);
    $('#panel-' + numero).remove();
    ordenarPreguntas();
}
function ordenarPreguntas() {
    var elementos = $('.panel-pregunta').map((i, item) => {
        return item.id;
    }).get();
    $.each(elementos, (i, item) => {
        var numero = item.slice(6);
        var nuevoNumero = i + 1;
        var idPregunta = $('#' + item).attr('idPregunta');
        $('#' + item).attr({ id: 'panel-' + nuevoNumero });
        $('#titulo-' + numero).html('Pregunta #' + nuevoNumero);
        $('#titulo-' + numero).attr({ id: 'titulo-' + nuevoNumero, href: '#collapse' + nuevoNumero });
        $('#eliminar-' + numero).attr({ id: 'eliminar-' + nuevoNumero, onclick: 'eliminarPregunta(' + nuevoNumero + ',' + idPregunta + ')' });
        $('textarea[numero=' + numero + ']').attr({ numero: nuevoNumero });
        $('#collapse' + numero).attr({ id: 'collapse' + nuevoNumero });
    })
}

function generarCopia() {
    idEvaluacion = null;
    $('#evaluacion-acordion').html('');
    $('#cboCategoriaInsertar').prop('disabled', false);
    copiarPreguntas();
}
function copiarPreguntas() {
    var data = dataCopia;
    $('#txtDescripcion').val('Copia de ' + data.evaluacion[0]['descripcion']);
    $.each(data.pregunta, (i, item) => {
        var nuevaPregunta = '';
        var ultimaPregunta = obtenerUltimaPregunta();
        var nuevoNumero = ultimaPregunta + 1;
        nuevaPregunta += '<div id="panel-' + nuevoNumero + '" class="panel panel-default panel-pregunta"> <div class="panel-heading" style="display:flex; justify-content: space-between;"> <h4 class="panel-title">';
        nuevaPregunta += '<a id="titulo-' + nuevoNumero + '" data-toggle="collapse" data-parent="#accordion-test" href="#collapse' + nuevoNumero + '" class="collapsed" aria-expanded="false">Pregunta #' + nuevoNumero + ' </a> ';
        nuevaPregunta += '</h4>';
        nuevaPregunta += agregarCompetenciaFormulario(nuevoNumero);
        nuevaPregunta += '<a id="eliminar-' + nuevoNumero + '" onclick="eliminarPregunta(' + nuevoNumero + ')" class="accionEliminar" title="Eliminar"><i class="fa  fa-trash"></i></a></div><div id="collapse' + nuevoNumero + '" class="panel-collapse collapse" aria-expanded="false"><div class="panel-body">';
        nuevaPregunta += '<textarea maxlength="512" placeholder="Max 512 caracteres" id="nuevaPregunta" numero="' + nuevoNumero + '" class="form-control pregunta" rows="3">' + item.descripcion + '</textarea>'
        nuevaPregunta += '</div> </div> </div> ';
        $('#evaluacion-acordion').append(nuevaPregunta);
    });
    // aggregar competencias 
    if (!isEmpty(data.pregunta)) {
        $.each(data.pregunta, (i, item) => { 
            var ultimaPregunta = obtenerUltimaPregunta();
            var nuevoNumero = ultimaPregunta + 1;
            select2.cargarSeleccione('cboCompetencia-'+nuevoNumero, dataConfiguracionInicial.competencia, 'id', ['descripcion'], 'Seleccione competencia');
            
            select2.asignarValor('cboCompetencia-'+nuevoNumero, isEmpty(item.competencia_id)?'-1':item.competencia_id);
            $('#cboCompetencia-' + nuevoNumero).on('change', function() {
                
                var selectedOption = $(this).find("option:selected").text(); 
                $('textarea[id="'+ nuevoNumero+'"]' ).val(selectedOption); 
            });
            $('#s2id_cboCompetencia-' + nuevoNumero).on('change', function() {
                
                var selectedOption = $(this).find("option:selected").text(); 
                $('textarea[id="'+ nuevoNumero+'"]' ).val(selectedOption); 
            });
        })

    }


    mostrarOk('Copia lista para editar');
}

function eliminarEvaluacion(id, codigo) {
    swal({
        title: "¿Está seguro?",
        text: "Se eliminará la evaluación: " + codigo,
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
            ax.setAccion('eliminarEvaluacion');
            ax.addParam("id", id);
            ax.consumir();
        } else {
            swal("Cancelado", "La Acción fue cancelada", "error");
        }
    });
}

function onResponseEliminarEvaluacion(data) {
    if (data[0].vout_exito * 1 == 1) {
        swal("Aceptado", "Se eliminó correctamente", "success");
        obtenerEvaluacionesXCategoria();
    } else {
        swal("Cancelado", data, "error");
    }
}

function evaluacionXPeriodo() {
    $('#modalEvaluacionXPeriodoTitulo').html('Activar evaluación por periodos');
    //    select2.asignarValor('cboCategoriaXPeriodo', select2.obtenerValor('cboCategoria'));
    $('#modalEvaluacionXPeriodo').modal('show');
    obtenerEvaluacionXPeriodoXCategoria();

}
function obtenerEvaluacionXPeriodoXCategoria() {
    var categoria = select2.obtenerValor('cboCategoria');
    //    var categoria = select2.obtenerValor('cboCategoriaXPeriodo');
    // var periodo = select2.obtenerValor('cboPeriodoXPeriodo');
    // if (periodo != -1) {
        loaderShow();
        ax.setAccion('obtenerEvaluacionXPeriodoXCategoria');
        ax.addParamTmp('periodoId', null);
        ax.addParamTmp('categoriaId', categoria == -1? null:categoria);
        ax.addParamTmp('tipoEvaluacion', tipoEvaluacion);
        ax.consumir();
    // } else {
    //     var table = $('#tablaEvaluacionesXPeriodo').DataTable();
    //     table.clear().draw();
    // }
}
function onResponseObtenerEvaluacionXPeriodo(data) {
    if (!isEmpty(data.evaluacion)) {
        $('#tablaEvaluaciones').dataTable({
            //        "dom": '<"top"><"toolbar">rt<"bottom"<"col-md-3"l><"col-md-9"p><"col-md-12"i>><"clear">',
            "data": data.evaluacion,
            "order": [0, "asc"],
            "columns": [
                { "data": "codigo", "width": "80px", "sClass": "text-center" },
                { "data": "descripcion", "width": "80px", "sClass": "text-center" },
                {"data": "categoria", "width": "80px", "sClass": "text-center"},
                {"data": "cargo_descripcion", "width": "80px", "sClass": "text-center"},
                { "data": "periodo", "width": "120px", "sClass": "text-center" },
                { "data": "id", "width": "120px", "sClass": "text-center" },
                { "data": "evaluacion_id", "width": "120px", "sClass": "text-center" }
            ],
            "columnDefs": [
                {
                    "render": (data, type, row) => {
                        eliminar = '<a onclick="desactivarEvaluacionPeriodo(' + data + ',' + row.categoria_id + ',' + row.periodo_id + ')" class="accionEliminar" title="Desactivar"><i class="ion-flash-off"></i></a>';
                        activar = '<a onclick="activarEvaluacionPeriodo(' + data + ',' + row.categoria_id + ',' + row.periodo_id + ',' +row.cargo_id +')" title="Activar"><i style="color:green;" class="fa fa-check-circle"></i></a>';
                        cerrar = '<a onclick="cerrarEvaluacionPeriodo(' + data + ',' + row.categoria_id + ',' + row.periodo_id + ')" title="Cerrar"><i style="color:red;" class="ion-locked"></i></a>';
                        switch (row.estado) {
                            case 1:
                                return eliminar + ' ' + cerrar;
                                break;
                            case 2:
                                return activar;
                                break;
                            case 3:
                                return '';
                                break;
                        }

                        // switch (data) {
                        //     case '1':
                        //         return 'Activo';
                        //         break;
                        //     case '2':
                        //         return 'Inactivo';
                        //         break;
                        // }
                    },
                    "targets": 5
                },
                {
                    "render": (data, type, row) => {
                        editar = '<a onclick="nuevoEvaluaciones(' + data + ')" class="accionEditar" title="Editar"><i class="fa fa-pencil-square-o"></i></a>';
                        eliminar = '<a onclick="eliminarEvaluacion(' + data + ',\'' + row.codigo + '\')" class="accionEliminar" title="Eliminar"><i class="fa  fa-trash"></i></a>';
                        activar = '<a onclick="activarArea(' + data + ')" title="Activar"><i style="color:green;" class="fa fa-check-circle"></i></a>';
                        switch (row.estado) {
                            case 1:
                                return editar + ' ' + eliminar;
                                break;
                            case 2:
                                return editar + ' ' + '';
                                break;
                            case 3:
                                return '';
                                break;
                        }
                    },
                    "targets": 6
                },
                {
                    "render": (data, type, row) => {
                        return data == null ? '-' : data;
                    },
                    "targets": 2
                },
                {
                    "render": (data, type, row) => {
                        return data == null ? '-' : data;
                    },
                    "targets": 3
                }
            ],
            "destroy": true
        });
    } else {
        var table = $('#tablaEvaluaciones').DataTable();
        table.clear().draw();
    }
}

function activarEvaluacionPeriodo(id, categoria, periodo,cargo) {
    loaderShow('#modalEvaluacionXPeriodo');
    ax.setAccion('activarEvaluacionPeriodo');
    ax.addParamTmp('id', id);
    ax.addParamTmp('categoriaId', categoria);
    ax.addParamTmp('periodoId', periodo);
    ax.addParamTmp('tipoEvaluacion', tipoEvaluacion);
    ax.addParamTmp('cargo', cargo);
    ax.consumir();
}
function onResponseActivarEvaluacionPeriodo(data) {
    obtenerEvaluacionXPeriodoXCategoria();
}
function desactivarEvaluacionPeriodo(id, categoria, periodo) {
    loaderShow('#modalEvaluacionXPeriodo');
    ax.setAccion('desactivarEvaluacionPeriodo');
    ax.addParamTmp('id', id);
    ax.consumir();
}
function onResponseDesactivarEvaluacionPeriodo(data) {
    obtenerEvaluacionXPeriodoXCategoria();
}
function cerrarEvaluacionPeriodo(id, categoria, periodo) {
    loaderShow('#modalEvaluacionXPeriodo');
    ax.setAccion('cerrarEvaluacionPeriodo');
    ax.addParamTmp('id', id);
    ax.consumir();
}
function onResponseCerrarEvaluacionPeriodo(data) {
    obtenerEvaluacionXPeriodoXCategoria();
}


// Función que maneja la visibilidad de los selects según el radio button seleccionado
function mostrarSelectSeleccionado() {
    const radioHTML = document.getElementById('radioCategoria');
    const radioCSS = document.getElementById('radioCargo');
    const divCategoria = document.getElementById('divCategoria');
    const divCargo = document.getElementById('divCargo');
    
    if (radioHTML.checked) {
        // divCategoria.style.display = 'block';  // Mostrar el select de Categoría
        // divCargo.style.display = 'none';  // Ocultar el select de Cargo
        select2.asignarValor('cboCategoriaInsertar',-1);
        select2.asignarValor('cboCargoInsertar',-1);
        $('#divCategoria').fadeIn();
        $('#divCargo').hide();

    } else if (radioCSS.checked) {
        // divCategoria.style.display = 'none';  // Ocultar el select de Categoría
        // divCargo.style.display = 'block';  // Mostrar el select de Cargo
        select2.asignarValor('cboCategoriaInsertar',-1);
        select2.asignarValor('cboCargoInsertar',-1);
        $('#divCategoria').hide();
        $('#divCargo').fadeIn();
    }
}
