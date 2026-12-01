<?php

/**
 * Configurations: Constantes que comparten tanto la vista como el controlador
 * @version 1.0
 * @author Christopher Heredia <cheredia@imaginatecperu.com>
 */

class Configuraciones 
{
    // *******************************************************************************
    // - CONFIGURACION A CAMBIAR EN CADA SITIO WEB.
    // *******************************************************************************
//    const COOKIE_NAME_SID = "imaginatecperu_sid";
    const COOKIE_NAME_SID = "imaginatecperu_saa_sid";
    // Zona horaria de la operacion (Peru). El php.ini del servidor esta en UTC: sin esto, despues de las 19:00 PHP
    // toma la fecha del dia siguiente (hitos vencidos, validaciones contra hoy). La base de datos ya usa la hora local.
    const ZONA_HORARIA = 'America/Lima';
    // Nombre de la plataforma (pestaña del navegador, barra lateral, login, correos y PDF). Se muestra tal como está
    // escrito. Antes era 'Box' (junto al ícono "9" se leía "9Box"); desde el 27/11/2026, a pedido del cliente,
    // "EDD - Individual". La matriz de talento conserva su nombre de metodología ("Matriz 9Box").
    const NOMBRE_PLATAFORMA = 'PTE - Individual';
    // Acceso al sistema. false: se ingresa desde el portal /main de Olympic, que crea la sesión (como siempre).
    // true: login propio (login.php), para un servidor sin el portal /main: cada uno ingresa con su usuario del 9Box
    // y la clave general, la misma para todos.
    const LOGIN_PROPIO = true;
    // Clave general del login propio. Vacía = nadie puede ingresar por login.php.
    const CLAVE_GENERAL = '123';
    // *******************************************************************************
    
    const TIME_OUT = 2592000; //60*60*24*30 = 2'592,000 = 30 dias
    const TIPO_SUPERUSUARIO = 0;
    const SBS_DEBUG = "itc-debug";
    const PARAM_SID = "param_sid";
    const PARAM_USU = "param_usu";
    const PARAM_TAG = "tag";
    const PARAM_COD_AD = "param_cod_ad";
    
    const DEFAULT_CULTURE = 'es_pe';
    
    const PARAM_ACCION_NAME = "action_name";
    const PARAM_OPCION_ID = "param_opcion_id";
    
    const PARAM_CRITERIOS_BUSQUEDA = "criterios_busqueda";
    
    const PAGE_NUMBER = 'pageNumber';
    const PAGE_SIZE = 'pageSize';
    
    const PARAM_CONTEXT_FUNCTIONS = 'contextFunctions';
    const PATH_IMG_PDF = "controlador/commons/generadorPdf/plantillas/images/";
    const PARAM_COMPONENT_ID = 'componentId'; // Id del componente generado por el desarrollador
    
    // Representan los parametros que se usaran para obtener los labels dinamicamente
    const PARAM_GET_LABELS = "get_labels";
    const RESPONSE_LABELS = 'labels';
    
    // Parametros para obtener los labels de varios controles
    const PARAM_GET_LABELS_CONTROLS = 'get_labels_controls'; // parametro donde se pasaran los codigos de los controles de los que se quiere obtener sus labels.
    const PARAM_LABELS_CONTROLS = 'labels_controls'; // parametro donde se pasaran los LABELS de los controles que se especificaron sus codigos.
    
    const PARAM_GET_ACCIONES_SEGURIDAD = 'get_acciones_seguridad'; // parámetro que se le pasa al controlador para que me devuelva las acciones por el rol de usuario
    const PARAM_CAMPOS_GRILLA = 'configuraciones_campos_grilla'; // Configuraciones del espacio del Control por Espacio de Trabajo que contiene los  Campos a mostrar en la grilla
    const PARAM_CAMPOS_FORMULARIO = 'configuraciones_campos_formulario'; // Configuraciones del espacio del Control por Espacio de Trabajo que contiene los  Campos a mostrar en el formulario
    const PARAM_CONTROLES_MOSTRAR = 'configuraciones_controles_mostrar';  // Configuraciones del espacio del Control por Espacio de Trabajo que contiene los  Controles dependientes a mostrar
    const RESPONSE_CONFIGURACIONES_ESPACIO_TRABAJO = 'configuraciones_espacio_trabajo';
    const RESPONSE_ACCIONES_SEGURIDAD = 'acciones_seguridad';
    
    const PARAM_TIME_ZONE = 'param_time_zone';
    
    const CLASIFICACION_TICKET_ESTUDIO = 51; // Enumerado de la clasificaion del ticket
    const CLASIFICACION_TICKET_EVENTO = 46; // Enumerado de la clasificaion del ticket
    const MODO_ESTUDIO_ID = 39;
    const MODO_EVENTO_ID = 38;
    
    const MENSAJE_ERROR = 'error';
    const MENSAJE_WARNING = 'warning';
    const MENSAJE_INFORMATION = 'info';
    const MENSAJE_OK = 'success';
    
    const RESPONSE_MENSAJE_EMERGENTE = "response_mensaje_emergente";
    const RESPONSE_MENSAJE_EMERGENTE_MODAL = "response_mensaje_emergente_modal";
    const RESPONSE_MENSAJE_EMERGENTE_MENSAJE = "response_mensaje_emergente_mensaje";
    const UPLOAD_FOLDER = "uploads";
    const UPLOAD_NAME = "upload_file";
    const IMG_PDF_DIR = "vistas/images/netafimboletas.jpg";

    // const K9BOX_B1 = "EL LIDERAZGO - DEBE INVERTIR EN EL SEGUIMIENTO Y ENTRENAMIENTO MUY CERCANO AL EMPLEADO, ATENDIENDO A CUALQUIER SEÑAL DE EVOLUCIÓN. SI NO SE PRESENTA EVOLUCIÓN, EL EMPLEADO DEBE SER DESPEDIDO. QUIZÁS EL EMPLEADO ESTÁ EN LA POSICIÓN INCORRECTA. ANALIZAR LA POSIBILIDAD Y REEMPLAZARLO.";
    // const K9BOX_B2 = "EL EMPLEADO - NO ENTREGA LO QUE SE ESPERA DE ÉL / ELLA, PERO HAY EVIDENCIA DE POTENCIAL DE DESARROLLO. ASÍ, SE RECOMIENDA INVERTIR EN LA FORMACIÓN DEL EMPLEADO.";
    // const K9BOX_B3 = "USUALMENTE,- ESTA ES LA SITUACIÓN DE UN EMPLEADO QUE ES ENIGMA. POR LO TANTO, ELLA PRESENTA BAJO RENDIMIENTO - DEBIDO A SU / SU ADAPTACIÓN - PERO ALTO POTENCIAL. SI EL EMPLEADO NO ES ENIGMA, ES IMPORTANTE INVESTIGAR LOS FACTORES INTERNOS Y EXTERNOS QUE PUEDEN INTERFERIR EN SU RENDIMIENTO. ES NECESARIO DEFINIR UN PLAN DE ACCIÓN PARA RESOLVER CUALQUIER PROBLEMA.";
    // const K9BOX_B4 = "ESTE EMPLEADO- SE ENFOCA EN LA EJECUCIÓN DE SUS / SUS ACTIVIDADES, PERO TIENE POCO POTENCIAL PARA CRECER. AQUÍ, ES IMPORTANTE ESTAR ATENTOS A LA AMBICIÓN DEL EMPLEADO PARA CRECER. SI ELLA TIENE AMBICIÓN, PERO SIN ACCIÓN, ESO PUEDE SER UN PROBLEMA DEBIDO A SU RENDIMIENTO PROMEDIO Y BAJO POTENCIAL. ALTA AMBICIÓN + BAJO POTENCIAL = FRUSTRACIÓN. EL GERENTE DEBE SEGUIR AL EMPLEADO EN ESTE CASO.";
    // const K9BOX_B5 = "EL EMPLEADO- ESTÁ EN LA PISTA CORRECTA, PERO ES NECESARIO VOLVER EL POTENCIAL AL ​​RENDIMIENTO, PARA MERECER EL CRECIMIENTO Y EL RECONOCIMIENTO. UNA VEZ MÁS, LA IMPORTANCIA DEL SEGUIMIENTO Y ORIENTACIÓN DEL LÍDER ES ENORME.";
    // const K9BOX_B6 = "EL EMPLEADO- TIENE POTENCIAL, PERO HAY EVIDENCIA DE MEJORAS NECESARIAS EN SU / SU RENDIMIENTO. POR LO TANTO, EL EMPLEADO TIENE LA POSIBILIDAD DE PROGRESAR EN SU / SU CUIDADOSO, PERO CUIDADOSO, PERO SU CUIDADOSO, PERO SU CUIDADO, MISMO. CLAROS SIGNOS DE SER CONVERTIR TAL POTENCIAL EN RENDIMIENTO.";
    // const K9BOX_B7 = "SIMILAR A B4,-- TENEMOS UN EMPLEADO ORIENTADO A LA TAREA, QUE NO TIENE UN ALTO RENDIMIENTO Y PROBABLEMENTE ES DIFÍCIL REEMPLAZARLO. Dado que su potencial es bajo, su gerente debe estar atento para identificar los factores que lo mantienen motivado. SE RECOMIENDA PROPORCIONAR AL EMPLEADO CON RECONOCIMIENTO DE SALARIO, COMO PARTE DE UN PLAN DE POSICIÓN Y SALARIO, PERO NO ES EL CAMBIO A UN PAPEL MÁS COMPLEJO.";
    // const K9BOX_B8 = "EL EMPLEADO- TIENE ALTO RENDIMIENTO Y POTENCIAL MEDIO. ESTO SIGNIFICA QUE, ADEMÁS DE SER RECOMENDADO PARA PROPORCIONAR AL EMPLEADO CON RECONOCIMIENTO SALARIO, COMO PARTE DE UNA POSICIÓN Y PLAN DE SALARIO, PUEDE HABER UN CAMBIO POSICIONAL, COMO TRANSFERIR AL EMPLEADO A OTRA POSICIÓN CON EL MISMO NIVEL DE COMPLEJIDAD.";
    // const K9BOX_B9 = "AQUÍ ESTÁN -LOS PROFESIONALES DE ALTO POTENCIAL, ESOS, LOS GRANDES TALENTOS DE LA COMPAÑÍA. ADEMÁS DE SU ALTO RENDIMIENTO, PUEDEN CRECER AÚN MÁS. AQUELLOS PROFESIONALES ESTÁN LISTOS PARA TOMAR NUEVAS POSICIONES CON MAYOR COMPLEJIDAD.";


    const K9BOX_B1 = "Evaluar permanencia en la empresa";
    const K9BOX_B2 = "Ofrecerle entrenamiento para mejorar su rol actual";
    const K9BOX_B3 = "Revisar reubicación de puesto y/o evaluar verdadera vocación";
    const K9BOX_B4 = "Puede mejorar, asistir con entrenamiento";
    const K9BOX_B5 = "Con potencial para seguir creciendo";
    const K9BOX_B6 = "Talento valioso. Desarrollarle en el puesto actual";
    const K9BOX_B7 = "Muy valioso pero aún no promocionable. Puede ayudar al desarrollo de otros.";
    const K9BOX_B8 = "Trabajador valioso. Motivarle para que aún apunte más alto";
    const K9BOX_B9 = "Listo para promocionar y afrontar nuevos desafíos";


    const COLOR_AZUL = 'A6C9EC';
    const COLOR_ROJO = 'FF7C80';
    const COLOR_VERDE_CLARO = 'B5E6A2';
    const COLOR_VERDE_OSCURO = '8ED973';

    
    const K9BOX_CAT_CAR = 'CAR';  // CAT = CATEGORIA |  CAR = CARGO


    const KOPERATIVO  = 4;
    // Metodos 
    public static function url_base(){
        $url = "http://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
        $parse = parse_url($url);
        return "http://".$parse['host']."/olympicpte/";
    }
     public static function url_host(){
        $url = "http://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
        $parse = parse_url($url);
        return "http://".$parse['host']."/";
    }
    // Página de ingreso y de cierre de sesión según el acceso (LOGIN_PROPIO): las del sistema o las del portal /main
    public static function url_login(){
        return self::url_base() . (self::LOGIN_PROPIO ? 'login.php' : '../main/index.php');
    }
    public static function url_logout(){
        return self::url_base() . (self::LOGIN_PROPIO ? 'logout.php' : '../main/logout.php');
    }



}

date_default_timezone_set(Configuraciones::ZONA_HORARIA);
?>