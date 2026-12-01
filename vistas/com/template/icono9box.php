<?php
// Ícono de la aplicación 9Box: favicon, apple-touch-icon, logo de la barra lateral y cabecera de los PDF.
// Para cambiar de propuesta basta con cambiar la carpeta: vistas/images/icono9box/propuesta1 .. propuesta4
// (ver docs/icono/Propuestas_icono_9Box.pdf). Opción elegida: propuesta 2 "Monograma 9".
// Cada propuesta trae la versión "claro" (para fondos claros) y la "oscuro" (para fondos oscuros).
// El nombre que acompaña al ícono es Configuraciones::NOMBRE_PLATAFORMA.
include_once __DIR__ . '/../../../util/Configuraciones.php';
if (!defined('ICONO_9BOX')) {
    define('ICONO_9BOX_CARPETA', 'propuesta2');
    // Ruta web (relativa a la raíz del sistema) y ruta en disco (para los PDF)
    define('ICONO_9BOX', 'vistas/images/icono9box/' . ICONO_9BOX_CARPETA . '/');
    define('ICONO_9BOX_RUTA', __DIR__ . '/../../images/icono9box/' . ICONO_9BOX_CARPETA . '/');
    // Ícono junto al nombre en el logo (barra lateral y login). Desde el 27/11/2026, a pedido del cliente, el logo
    // es solo el nombre ("EDD - Individual"); el ícono se mantiene en el favicon y en la cabecera de los PDF.
    // true = vuelve a mostrarse el ícono junto al nombre.
    define('ICONO_9BOX_EN_LOGO', false);
}
