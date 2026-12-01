/*
 * Utilidades del kit visual moderno (moderno.css).
 */

var MX_IDIOMA_TABLA = {
    "sProcessing": "Procesando...",
    "sLengthMenu": "Filas por página _MENU_",
    "sZeroRecords": "No se encontraron resultados",
    "sEmptyTable": "No hay registros",
    "sInfo": "Mostrando _START_ a _END_ de _TOTAL_",
    "sInfoEmpty": "Mostrando 0 de 0",
    "sInfoFiltered": "(filtrado de _MAX_)",
    "sSearch": "Buscar:",
    "oPaginate": {"sFirst": "«", "sLast": "»", "sNext": "›", "sPrevious": "‹"}
};

/**
 * Crea (o recrea) una tabla DataTables con el pie del kit: información, filas por página y paginación.
 * Cada celda lleva el título de su columna en data-label: con la clase mx-tabla-movil la tabla se muestra
 * como tarjetas en pantallas angostas (moderno.css).
 */
function mxTabla(selector, opciones) {
    var titulos = $(selector).find('thead th').map(function () {
        return $.trim($(this).text());
    }).get();
    var alCrearFila = opciones && opciones.createdRow;
    var configuracion = $.extend({
        "dom": 'rt<"mx-tabla-pie"i<"mx-flex"lp>>',
        "language": MX_IDIOMA_TABLA,
        "pageLength": 12,
        "lengthMenu": [12, 25, 50, 100],
        "destroy": true,
        "autoWidth": false
    }, opciones, {
        "createdRow": function (fila, datos, indice) {
            $(fila).children('td').each(function (i) {
                if (titulos[i]) {
                    this.setAttribute('data-label', titulos[i]);
                }
            });
            if (alCrearFila) {
                alCrearFila.apply(this, arguments);
            }
        }
    });
    return $(selector).DataTable(configuracion);
}

/** Número con separador de miles. */
function mxNumero(valor) {
    var numero = parseFloat(valor);
    if (isNaN(numero)) {
        return '0';
    }
    return numero.toLocaleString('es-PE');
}

/** Porcentaje entero de parte sobre total (0 si total es 0). */
function mxPorcentaje(parte, total) {
    parte = parseFloat(parte) || 0;
    total = parseFloat(total) || 0;
    return total > 0 ? Math.round(parte * 100 / total) : 0;
}

/** Texto en minúsculas y sin tildes, para búsquedas. */
function mxNormalizar(texto) {
    return String(texto || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
}

/** Retrasa la ejecución mientras el usuario sigue escribiendo. */
function mxRetrasar(funcion, milisegundos) {
    var temporizador;
    return function () {
        var contexto = this, argumentos = arguments;
        clearTimeout(temporizador);
        temporizador = setTimeout(function () {
            funcion.apply(contexto, argumentos);
        }, milisegundos || 250);
    };
}

/**
 * Zona para arrastrar o elegir un archivo. Llama a alElegir(archivo) con un archivo válido y muestra su nombre en
 * el elemento .mx-archivo-elegido indicado. opciones: {extensiones: ['xlsx', 'xls'], maximoMb: 4} (por defecto, Excel).
 */
function mxIniciarZonaCarga(zona, elegido, alElegir, opciones) {
    var $zona = $(zona);
    var $input = $zona.find('input[type=file]');
    opciones = $.extend({extensiones: ['xlsx', 'xls'], maximoMb: 4}, opciones);

    function validar(archivo) {
        if (!archivo) {
            return;
        }
        var extension = String(archivo.name.split('.').pop() || '').toLowerCase();
        if (archivo.name.indexOf('.') === -1 || opciones.extensiones.indexOf(extension) === -1) {
            mostrarAdvertencia('Tipo de archivo no permitido. Use: .' + opciones.extensiones.join(', .') + '.');
            return;
        }
        if (archivo.size > opciones.maximoMb * 1024 * 1024) {
            mostrarAdvertencia('El archivo supera el tamaño máximo de ' + opciones.maximoMb + ' MB.');
            return;
        }
        $(elegido).css('display', 'flex').find('span').text(archivo.name);
        alElegir(archivo);
    }

    $zona.on('click', function (e) {
        if (e.target !== $input[0]) {
            $input.trigger('click');
        }
    }).on('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            $input.trigger('click');
        }
    }).on('dragover dragenter', function (e) {
        e.preventDefault();
        $zona.addClass('arrastrando');
    }).on('dragleave dragend drop', function (e) {
        e.preventDefault();
        $zona.removeClass('arrastrando');
    }).on('drop', function (e) {
        var archivos = e.originalEvent.dataTransfer.files;
        validar(archivos && archivos[0]);
    });
    $input.on('click', function (e) {
        e.stopPropagation();
    }).on('change', function () {
        validar(this.files[0]);
    });
}

/** Lee un archivo y devuelve su contenido en base64 (sin el prefijo data:). */
function mxLeerBase64(archivo, alTerminar) {
    var lector = new FileReader();
    lector.onload = function (e) {
        alTerminar(e.target.result.split(',')[1]);
    };
    lector.readAsDataURL(archivo);
}

/** Pone un botón en estado de carga (deshabilitado con spinner) o lo restaura. */
function mxBotonCargando(selector, cargando) {
    var $boton = $(selector);
    if (cargando) {
        if (!$boton.data('mx-html')) {
            $boton.data('mx-html', $boton.html());
        }
        $boton.prop('disabled', true).html('<i class="fa fa-circle-o-notch fa-spin"></i> Procesando...');
    } else if ($boton.data('mx-html')) {
        $boton.prop('disabled', false).html($boton.data('mx-html'));
        $boton.removeData('mx-html');
    }
}

/** Activa la pestaña indicada dentro de un contenedor con .mx-pestana[data-panel]. */
function mxIniciarPestanas(contenedor, alCambiar) {
    $(contenedor).on('click', '.mx-pestana', function () {
        var panel = $(this).data('panel');
        $(contenedor).find('.mx-pestana').removeClass('activa').attr('aria-selected', 'false');
        $(this).addClass('activa').attr('aria-selected', 'true');
        $('.mx-panel-pestana[data-grupo="' + $(contenedor).attr('id') + '"]').removeClass('activo');
        $('#' + panel).addClass('activo');
        if (alCambiar) {
            alCambiar(panel);
        }
    });
}

/** Contador de caracteres para un textarea/input: actualiza el elemento destino con "n/max". */
function mxContador(campo, destino, maximo) {
    $(campo).on('input', function () {
        $(destino).text($(this).val().length + '/' + maximo);
    });
}

/**
 * Avance de un proceso largo (p. ej. por tandas) dentro del contenedor: anillo con el porcentaje, contador animado
 * ("50 de 102 participantes"), barra, tiempo transcurrido y estimado restante. Sin total queda en espera (el anillo
 * gira y la barra se desliza). Se dibuja una vez: cada actualización anima el contador y la barra.
 * opciones: {titulo, texto, unidad: 'participantes', nota: 'No cierre esta pantalla...', avisarAlSalir: false,
 *            alCerrar: function () {} (al cerrar la tarjeta, p. ej. para devolver el foco)}
 * Devuelve {actualizar({titulo, texto, actual, total}), terminar(texto, titulo), detener(texto, titulo), activo()}.
 * Al terminar o detenerse la tarjeta queda con el resultado y se puede cerrar. El reloj se detiene solo si el
 * contenedor se vuelve a dibujar.
 */
function mxAvance(contenedor, opciones) {
    opciones = $.extend({titulo: 'Procesando', texto: '', unidad: '', nota: '', avisarAlSalir: false, alCerrar: null}, opciones);
    var radio = 21;
    var circunferencia = 2 * Math.PI * radio;
    var sinMovimiento = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    // Espacio de nombres propio: cerrar un avance no quita el aviso al salir de otro
    var eventoSalida = 'beforeunload.mxAvance' + Date.now() + Math.floor(Math.random() * 1000);
    var estado = {inicio: Date.now(), actual: 0, total: null, mostrado: 0, restante: null, calculado: null,
        reloj: null, cuadro: null, enCurso: true};

    var $raiz = $('<div class="mx-avance espera">' +
        '<div class="mx-avance-anillo" aria-hidden="true"><svg viewBox="0 0 52 52">' +
        '<circle class="mx-avance-pista" cx="26" cy="26" r="' + radio + '"></circle>' +
        '<circle class="mx-avance-arco" cx="26" cy="26" r="' + radio + '"></circle></svg>' +
        '<span class="mx-avance-porcentaje"></span></div>' +
        '<div class="mx-avance-cuerpo">' +
        '<div class="mx-avance-cabecera"><span class="mx-avance-titulo"></span><span class="mx-avance-contador"></span></div>' +
        '<div class="mx-avance-texto" aria-live="polite"></div>' +
        '<div class="mx-avance-barra" role="progressbar" aria-valuemin="0" aria-valuemax="100"><span></span></div>' +
        '<div class="mx-avance-pie"><span><i class="fa fa-clock-o"></i><span class="mx-avance-reloj">0:00</span></span>' +
        '<span class="mx-avance-restante"></span>' +
        '<span class="mx-avance-nota"><i class="fa fa-info-circle"></i><span></span></span></div>' +
        '</div></div>');
    var $arco = $raiz.find('.mx-avance-arco');
    var $barra = $raiz.find('.mx-avance-barra');
    // Nace en la espera (un cuarto): sin esto el arco aparece lleno y se desenrolla
    $arco.css({'stroke-dasharray': circunferencia, 'stroke-dashoffset': circunferencia * 0.75});
    $raiz.find('.mx-avance-nota').toggle(opciones.nota !== '').children('span').text(opciones.nota);
    $(contenedor).empty().append($raiz);

    if (opciones.avisarAlSalir) {
        $(window).on(eventoSalida, function (e) {
            var mensaje = 'El proceso sigue en curso. Si sale de la página se detendrá.';
            (e.originalEvent || e).returnValue = mensaje;
            return mensaje;
        });
    }

    function enPantalla() {
        return $.contains(document.documentElement, $raiz[0]);
    }

    function cancelarConteo() {
        if (window.cancelAnimationFrame) {
            cancelAnimationFrame(estado.cuadro);
        }
    }

    /** Detiene el reloj, el aviso al salir y (salvo conservarConteo) la animación del contador. */
    function soltar(conservarConteo) {
        estado.enCurso = false;
        clearInterval(estado.reloj);
        if (!conservarConteo) {
            cancelarConteo();
        }
        $(window).off(eventoSalida);
    }

    function ponerTexto(texto, titulo) {
        if (titulo !== undefined) {
            $raiz.find('.mx-avance-titulo').text(titulo);
            $barra.attr('aria-label', titulo);
        }
        if (texto !== undefined) {
            $raiz.find('.mx-avance-texto').text(texto).toggle(texto !== '');
        }
    }

    /** Al terminar o detenerse, la tarjeta queda con su resultado y se puede cerrar. */
    function permitirCerrar() {
        $raiz.addClass('con-cerrar');
        $('<button type="button" class="mx-btn-icono mx-avance-cerrar" aria-label="Cerrar"><i class="fa fa-times"></i></button>')
            .on('click', function () {
                $raiz.remove();
                if (opciones.alCerrar) {
                    opciones.alCerrar();
                }
            })
            .appendTo($raiz);
    }

    function porcentaje(valor) {
        return estado.total > 0 ? Math.min(100, Math.floor(valor * 100 / estado.total)) : 0;
    }

    function pintarContador(valor) {
        estado.mostrado = valor;
        $raiz.find('.mx-avance-contador').html('<b>' + mxNumero(valor) + '</b> de ' + mxNumero(estado.total) +
            (opciones.unidad ? ' ' + escaparHtml(opciones.unidad) : ''));
        // Terminado, el centro del anillo muestra el check aunque el conteo final siga
        if (!$raiz.hasClass('terminado')) {
            $raiz.find('.mx-avance-porcentaje').text(porcentaje(valor) + '%');
        }
    }

    /** Lleva el contador del valor mostrado al nuevo, con un conteo breve. */
    function animarContador(hasta) {
        var desde = estado.mostrado;
        var comienzo = null;
        cancelarConteo();
        if (sinMovimiento || !window.requestAnimationFrame || desde >= hasta) {
            pintarContador(hasta);
            return;
        }
        function paso(tiempo) {
            comienzo = comienzo === null ? tiempo : comienzo;
            var avance = Math.min(1, (tiempo - comienzo) / 700);
            pintarContador(Math.round(desde + (hasta - desde) * (1 - Math.pow(1 - avance, 3))));
            if (avance < 1) {
                estado.cuadro = requestAnimationFrame(paso);
            }
        }
        estado.cuadro = requestAnimationFrame(paso);
    }

    function pintarTiempos() {
        var transcurrido = (Date.now() - estado.inicio) / 1000;
        $raiz.find('.mx-avance-reloj').text((estado.enCurso ? 'Transcurrido: ' : 'Duración: ') + mxDuracion(transcurrido));
        var texto = '';
        if (estado.enCurso && estado.restante !== null) {
            // Si el estimado se agota antes de la siguiente actualización, se recalcula con ella
            var restante = estado.restante - (Date.now() - estado.calculado) / 1000;
            texto = restante >= 1 ? 'Quedan ' + mxDuracionAproximada(restante) : 'Calculando...';
        }
        $raiz.find('.mx-avance-restante').text(texto).toggle(texto !== '');
    }

    function actualizar(datos) {
        datos = datos || {};
        if (!estado.enCurso) {
            return;
        }
        ponerTexto(datos.texto, datos.titulo);
        estado.total = datos.total === undefined ? estado.total : (parseInt(datos.total, 10) || null);
        estado.actual = datos.actual === undefined ? estado.actual : Math.max(0, parseInt(datos.actual, 10) || 0);

        var conTotal = estado.total !== null && estado.total > 0;
        $raiz.toggleClass('espera', !conTotal);
        if (!conTotal) {
            // En espera: arco de un cuarto girando y barra deslizándose (las clases de moderno.css)
            cancelarConteo();
            $arco.css('stroke-dashoffset', circunferencia * 0.75);
            $barra.removeAttr('aria-valuenow').children('span').css('width', '');
            $raiz.find('.mx-avance-contador, .mx-avance-porcentaje').empty();
            estado.restante = null;
        } else {
            var hasta = Math.min(estado.actual, estado.total);
            var valor = porcentaje(hasta);
            $arco.css('stroke-dashoffset', circunferencia * (1 - valor / 100));
            $barra.attr('aria-valuenow', valor).children('span').css('width', valor + '%');
            animarContador(hasta);
            // Estimado restante con el ritmo desde el inicio del proceso (con al menos 2 s de datos)
            var segundos = (Date.now() - estado.inicio) / 1000;
            estado.restante = hasta > 0 && hasta < estado.total && segundos >= 2
                ? (estado.total - hasta) / (hasta / segundos) : null;
            estado.calculado = Date.now();
        }
        pintarTiempos();
    }

    /** Proceso completo: anillo y barra llenos en verde, el contador sube hasta el total y queda el tiempo que tomó. */
    function terminar(texto, titulo) {
        if (!estado.enCurso) {
            return;
        }
        soltar(true);
        ponerTexto(texto, titulo);
        $raiz.removeClass('espera').addClass('terminado');
        $arco.css('stroke-dashoffset', 0);
        $barra.attr('aria-valuenow', 100).children('span').css('width', '100%');
        $raiz.find('.mx-avance-porcentaje').html('<i class="fa fa-check"></i>');
        if (estado.total > 0) {
            estado.actual = estado.total;
            animarContador(estado.total);
        }
        $raiz.find('.mx-avance-nota').hide();
        pintarTiempos();
        permitirCerrar();
    }

    /** Proceso interrumpido (p. ej. un error): queda en ámbar con el avance alcanzado. */
    function detener(texto, titulo) {
        if (!estado.enCurso) {
            return;
        }
        soltar();
        ponerTexto(texto, titulo);
        $raiz.removeClass('espera').addClass('detenido');
        if (estado.total > 0) {
            pintarContador(Math.min(estado.actual, estado.total));
        } else {
            // Detenido antes de conocer el total: anillo vacío como la barra (un cuarto parecería un 25 %)
            $arco.css('stroke-dashoffset', circunferencia);
            $barra.attr('aria-valuenow', 0);
        }
        $raiz.find('.mx-avance-nota').hide();
        pintarTiempos();
        permitirCerrar();
    }

    estado.reloj = setInterval(function () {
        if (!enPantalla()) {
            soltar();
            return;
        }
        pintarTiempos();
    }, 1000);

    actualizar({titulo: opciones.titulo, texto: opciones.texto});
    return {
        actualizar: actualizar,
        terminar: terminar,
        detener: detener,
        activo: function () {
            return estado.enCurso && enPantalla();
        }
    };
}

/** Duración en m:ss (o h:mm:ss) a partir de segundos. */
function mxDuracion(segundos) {
    segundos = Math.max(0, Math.floor(segundos));
    var horas = Math.floor(segundos / 3600);
    var minutos = Math.floor(segundos % 3600 / 60);
    var resto = ('0' + segundos % 60).slice(-2);
    return horas > 0 ? horas + ':' + ('0' + minutos).slice(-2) + ':' + resto : minutos + ':' + resto;
}

/** Duración aproximada para un estimado: "unos 40 s", "unos 3 min", "más de 1 h". */
function mxDuracionAproximada(segundos) {
    if (segundos < 60) {
        return 'unos ' + Math.max(5, Math.ceil(segundos / 5) * 5) + ' s';
    }
    if (segundos < 3600) {
        return 'unos ' + Math.ceil(segundos / 60) + ' min';
    }
    return 'más de ' + Math.floor(segundos / 3600) + ' h';
}

/**
 * Desglose de un total en grupos que lo suman (p. ej. el resultado de un proceso): barra segmentada y una fila por
 * grupo con su cantidad, porcentaje, explicación y detalle. Los grupos sin cantidad no se muestran. Devuelve el HTML.
 * grupos: [{cantidad, titulo, texto, color: 'verde' | 'azul' | 'ambar' | 'rojo' | '', icono: 'fa-check', detalle: html}]
 * (titulo y texto se escapan; detalle es HTML).
 */
function mxDesglose(grupos) {
    var visibles = $.grep(grupos, function (g) {
        return (parseInt(g.cantidad, 10) || 0) > 0;
    });
    var total = 0;
    $.each(visibles, function (i, g) {
        total += parseInt(g.cantidad, 10);
    });
    var barra = $.map(visibles, function (g) {
        return '<span class="' + (g.color || '') + '" style="flex-grow: ' + parseInt(g.cantidad, 10) + ';"></span>';
    });
    var filas = $.map(visibles, function (g) {
        return '<li class="' + (g.color || '') + '">' +
            '<span class="mx-desglose-icono"><i class="fa ' + (g.icono || 'fa-circle') + '"></i></span>' +
            '<div class="mx-desglose-cuerpo">' +
            '<div class="mx-desglose-titulo"><b>' + mxNumero(g.cantidad) + '</b> ' + escaparHtml(g.titulo) +
            (visibles.length > 1 ? '<span class="mx-desglose-porcentaje">' + mxPorcentaje(g.cantidad, total) + '%</span>' : '') + '</div>' +
            (g.texto ? '<div class="mx-desglose-texto">' + escaparHtml(g.texto) + '</div>' : '') +
            (g.detalle || '') +
            '</div></li>';
    });
    // La barra repite lo que dicen las filas: se oculta a los lectores de pantalla
    return '<div class="mx-desglose">' +
        (visibles.length > 1 ? '<div class="mx-desglose-barra" aria-hidden="true">' + barra.join('') + '</div>' : '') +
        '<ul class="mx-desglose-grupos">' + filas.join('') + '</ul></div>';
}

/* ---------------------------------------------------------------------------
 * Librerías modernas (vistas/libs/moderno). Si una librería no está cargada,
 * se usa el comportamiento anterior del sistema.
 * ------------------------------------------------------------------------- */

/** Confirmación con SweetAlert2. Devuelve una promesa que resuelve true si el usuario acepta. */
function mxConfirmar(opciones) {
    opciones = $.extend({titulo: '¿Confirmar?', texto: '', boton: 'Sí, continuar', peligro: false}, opciones);
    if (window.Swal && Swal.fire) {
        return Swal.fire({
            title: opciones.titulo,
            text: opciones.texto,
            icon: opciones.peligro ? 'warning' : 'question',
            showCancelButton: true,
            confirmButtonText: opciones.boton,
            cancelButtonText: 'Cancelar',
            reverseButtons: true,
            focusCancel: opciones.peligro,
            customClass: {popup: 'mx-swal', confirmButton: 'mx-btn primario' + (opciones.peligro ? ' mx-swal-peligro' : ''), cancelButton: 'mx-btn neutro'},
            buttonsStyling: false
        }).then(function (resultado) {
            return resultado.isConfirmed === true;
        });
    }
    return $.Deferred().resolve(window.confirm(opciones.titulo + (opciones.texto ? '\n' + opciones.texto : ''))).promise();
}

/**
 * Mensaje con contenido HTML (p. ej. el resumen de un proceso) con SweetAlert2. tipo: success | warning | info | error;
 * ancho en px (opcional). Devuelve una promesa que se resuelve al cerrarlo.
 */
function mxMensaje(opciones) {
    opciones = $.extend({titulo: '', html: '', tipo: 'info', boton: 'Entendido', ancho: null}, opciones);
    var html = '<div class="mx-swal-cuerpo">' + opciones.html + '</div>';
    if (window.Swal && Swal.fire) {
        var configuracion = {
            title: opciones.titulo,
            html: html,
            icon: opciones.tipo,
            confirmButtonText: opciones.boton,
            customClass: {popup: 'mx-swal', confirmButton: 'mx-btn primario'},
            buttonsStyling: false
        };
        if (opciones.ancho) {
            configuracion.width = opciones.ancho;
        }
        return Swal.fire(configuracion);
    }
    swal({title: opciones.titulo, text: html, html: true, type: opciones.tipo});
    return $.Deferred().resolve().promise();
}

/** Aviso breve en la esquina (toast). tipo: success | error | warning | info. */
function mxToast(texto, tipo) {
    if (window.Swal && Swal.mixin) {
        Swal.mixin({toast: true, position: 'top-end', showConfirmButton: false, timer: 3200, timerProgressBar: true})
            .fire({icon: tipo || 'success', title: texto});
        return;
    }
    if (tipo === 'error' || tipo === 'warning') {
        mostrarAdvertencia(texto);
    } else {
        mostrarOk(texto);
    }
}

/** Combo con buscador (Tom Select). Devuelve la instancia; reutiliza la existente si ya se creó. */
function mxSelect(selector, opciones) {
    var elemento = $(selector)[0];
    if (!elemento || !window.TomSelect) {
        return null;
    }
    if (elemento.tomselect) {
        return elemento.tomselect;
    }
    return new TomSelect(elemento, $.extend({
        allowEmptyOption: true,
        maxOptions: 1000,
        create: false,
        plugins: elemento.multiple ? ['remove_button'] : [],
        render: {no_results: function () {
            return '<div class="no-results">Sin resultados</div>';
        }}
    }, opciones));
}

/** Recarga las opciones de un combo Tom Select (o nativo) conservando el valor. */
function mxSelectOpciones(selector, opciones, valor, textoVacio) {
    var $combo = $(selector);
    var instancia = $combo[0] && $combo[0].tomselect;
    var actual = valor !== undefined ? valor : $combo.val();
    if (instancia) {
        instancia.clear(true);
        instancia.clearOptions();
        if (textoVacio !== undefined) {
            instancia.addOption({value: '', text: textoVacio});
        }
        instancia.addOptions(opciones);
        instancia.refreshOptions(false);
        instancia.setValue(actual === null || actual === undefined ? '' : actual, true);
        return;
    }
    $combo.empty();
    if (textoVacio !== undefined) {
        $combo.append($('<option>').val('').text(textoVacio));
    }
    $.each(opciones, function (i, o) {
        $combo.append($('<option>').val(o.value).text(o.text));
    });
    $combo.val(actual);
}

/** Asigna valor a un combo Tom Select o nativo sin disparar change. Acepta una lista para selects múltiples. */
function mxSelectValor(selector, valor) {
    var elemento = $(selector)[0];
    var normalizado = $.isArray(valor)
        ? $.map(valor, function (v) {
            return String(v);
        })
        : (valor === null || valor === undefined ? '' : String(valor));
    if (elemento && elemento.tomselect) {
        elemento.tomselect.setValue(normalizado, true);
    } else {
        $(selector).val(normalizado);
    }
}

/** Fecha aaaa-mm-dd (con o sin hora) a dd/mm/aaaa; "-" si está vacía o no es fecha. */
function mxFechaTexto(valor) {
    var partes = /^(\d{4})-(\d{2})-(\d{2})/.exec(valor || '');
    return partes ? partes[3] + '/' + partes[2] + '/' + partes[1] : '-';
}

/**
 * Calendario (flatpickr) en formato dd/mm/aaaa.
 * Se crea junto al campo (static) y no en el <body>: el sistema reemplaza la pantalla con $(div).load()
 * y un calendario en el <body> quedaría huérfano y sin estilos en las demás pantallas.
 * Si el campo está dentro de un contenedor que recorta (tabla con scroll), el calendario flota mientras está abierto.
 */
function mxFecha(selector, opciones) {
    if (!window.flatpickr) {
        return null;
    }
    mxLimpiarCalendariosHuerfanos();
    var propias = opciones || {};
    return flatpickr(selector, $.extend({
        dateFormat: 'd/m/Y',
        allowInput: true,
        static: true,
        locale: (flatpickr.l10ns && flatpickr.l10ns.es) ? flatpickr.l10ns.es : 'default'
    }, propias, {
        onOpen: [mxFechaFlotar].concat(propias.onOpen || []),
        onClose: [mxFechaSoltar].concat(propias.onClose || [])
    }));
}

/**
 * Calendario abierto dentro de un contenedor que recorta (overflow): se muestra fijo junto al campo, por encima
 * del contenedor, y se reubica al desplazar la página o la tabla y al cambiar el tamaño de la ventana.
 */
function mxFechaFlotar(fechas, texto, fp) {
    var contenedor = mxFechaContenedor(fp.input);
    if (!contenedor.recorta) {
        return;
    }
    fp._mxReubicar = function () {
        mxFechaUbicar(fp, contenedor.base);
    };
    $(fp.calendarContainer).addClass('mx-fecha-flotante');
    fp._mxReubicar();
    window.addEventListener('scroll', fp._mxReubicar, true);
    window.addEventListener('resize', fp._mxReubicar);
}

function mxFechaSoltar(fechas, texto, fp) {
    if (!fp._mxReubicar) {
        return;
    }
    window.removeEventListener('scroll', fp._mxReubicar, true);
    window.removeEventListener('resize', fp._mxReubicar);
    fp._mxReubicar = null;
    $(fp.calendarContainer).removeClass('mx-fecha-flotante arrowBottom').css({top: '', left: ''});
}

/**
 * Si algún contenedor del campo recorta su contenido y el elemento respecto del cual se ubica un position: fixed
 * (el primero con transform, como el diálogo de un modal; si no hay, la ventana).
 */
function mxFechaContenedor(input) {
    var recorta = false;
    for (var el = input.parentElement; el && el !== document.body; el = el.parentElement) {
        var estilo = window.getComputedStyle(el);
        if (estilo.transform && estilo.transform !== 'none') {
            return {recorta: recorta, base: el};
        }
        if (/(auto|scroll|hidden)/.test(estilo.overflowX + ' ' + estilo.overflowY)) {
            recorta = true;
        }
    }
    return {recorta: recorta, base: null};
}

/** Debajo del campo (o arriba si no entra) y sin salirse de la ventana. */
function mxFechaUbicar(fp, base) {
    var campo = fp.input.getBoundingClientRect();
    var calendario = fp.calendarContainer;
    var origen = base ? base.getBoundingClientRect() : {top: 0, left: 0};
    var alto = calendario.offsetHeight;
    var arriba = campo.bottom + alto + 4 > window.innerHeight && campo.top - alto - 4 > 0;
    var top = arriba ? campo.top - alto - 2 : campo.bottom + 2;
    var left = Math.max(8, Math.min(campo.left, window.innerWidth - calendario.offsetWidth - 8));
    $(calendario).toggleClass('arrowTop', !arriba).toggleClass('arrowBottom', arriba);
    calendario.style.top = (top - origen.top) + 'px';
    calendario.style.left = (left - origen.left) + 'px';
}

/** Quita calendarios que quedaron en el <body> de pantallas anteriores. */
function mxLimpiarCalendariosHuerfanos() {
    $('body > .flatpickr-calendar').remove();
}

/** Tooltips (tippy) para los elementos con data-tip dentro del contenedor, incluidos los que se agreguen después. */
function mxTooltips(contenedor) {
    if (!window.tippy || !tippy.delegate) {
        return;
    }
    var elemento = $(contenedor)[0];
    if (!elemento || elemento._mxTooltips) {
        return;
    }
    elemento._mxTooltips = tippy.delegate(elemento, {
        target: '[data-tip]',
        content: function (referencia) {
            return referencia.getAttribute('data-tip');
        },
        // Lee el texto en cada aparición: si la pantalla cambia el data-tip, el tooltip muestra el texto vigente
        onShow: function (instancia) {
            var texto = instancia.reference.getAttribute('data-tip');
            if (!texto) {
                return false;
            }
            instancia.setContent(texto);
        },
        delay: [250, 0],
        theme: 'mx'
    });
}

/** Lista ordenable arrastrando (SortableJS). alTerminar recibe el arreglo de data-id en el nuevo orden. */
function mxOrdenable(selector, alTerminar) {
    var elemento = $(selector)[0];
    if (!elemento || !window.Sortable) {
        return null;
    }
    return Sortable.create(elemento, {
        handle: '.mx-arrastrar',
        animation: 150,
        ghostClass: 'mx-arrastrando',
        onEnd: function () {
            var ids = $(elemento).children('[data-id]').map(function () {
                return $(this).data('id');
            }).get();
            alTerminar(ids);
        }
    });
}

/**
 * Paginador para listas que no usan DataTables. Dibuja "Mostrando a-b de n", el selector de
 * filas por página y los botones de página dentro del contenedor (.mx-tabla-pie).
 * alCambiar(pagina, tamanio) se llama al elegir otra página o tamaño (páginas desde 0).
 */
function mxPaginador(contenedor, total, pagina, tamanio, alCambiar, opcionesTamanio) {
    var paginas = Math.max(1, Math.ceil(total / tamanio));
    pagina = Math.min(Math.max(0, pagina), paginas - 1);
    var desde = total === 0 ? 0 : pagina * tamanio + 1;
    var hasta = Math.min(total, (pagina + 1) * tamanio);

    var botones = '<li class="' + (pagina === 0 ? 'disabled' : '') + '"><a href="#" data-pagina="' + (pagina - 1) + '" aria-label="Anterior">‹</a></li>';
    $.each(mxPaginasVisibles(pagina, paginas), function (i, numero) {
        botones += numero === null
            ? '<li class="disabled"><a href="#">…</a></li>'
            : '<li class="' + (numero === pagina ? 'active' : '') + '"><a href="#" data-pagina="' + numero + '">' + (numero + 1) + '</a></li>';
    });
    botones += '<li class="' + (pagina >= paginas - 1 ? 'disabled' : '') + '"><a href="#" data-pagina="' + (pagina + 1) + '" aria-label="Siguiente">›</a></li>';

    var selector = '<select class="mx-paginador-tamanio" aria-label="Filas por página">';
    $.each(opcionesTamanio || [5, 10, 20], function (i, opcion) {
        selector += '<option value="' + opcion + '"' + (opcion === tamanio ? ' selected' : '') + '>' + opcion + '</option>';
    });
    selector += '</select>';

    $(contenedor).html('<span>Mostrando ' + desde + ' a ' + hasta + ' de ' + total + '</span>' +
        '<span class="mx-flex"><span class="dataTables_length"><label>Filas por página ' + selector + '</label></span>' +
        '<ul class="pagination">' + botones + '</ul></span>')
        .off('.mxPaginador')
        .on('click.mxPaginador', 'a[data-pagina]', function (e) {
            e.preventDefault();
            var destino = parseInt($(this).data('pagina'), 10);
            if (!$(this).parent().hasClass('disabled') && destino !== pagina) {
                alCambiar(destino, tamanio);
            }
        })
        .on('change.mxPaginador', '.mx-paginador-tamanio', function () {
            alCambiar(0, parseInt($(this).val(), 10));
        });
    return pagina;
}

/** Números de página a mostrar (desde 0); null representa "…". */
function mxPaginasVisibles(pagina, paginas) {
    if (paginas <= 7) {
        return $.map(new Array(paginas), function (v, i) {
            return i;
        });
    }
    var lista = [0];
    var inicio = Math.max(1, pagina - 1);
    var fin = Math.min(paginas - 2, pagina + 1);
    if (inicio > 1) {
        lista.push(null);
    }
    for (var i = inicio; i <= fin; i++) {
        lista.push(i);
    }
    if (fin < paginas - 2) {
        lista.push(null);
    }
    lista.push(paginas - 1);
    return lista;
}
