<?php
// Cierre de sesión del login propio (Configuraciones::LOGIN_PROPIO): borra la sesión y la cookie y vuelve al ingreso.
include_once __DIR__ . '/util/Configuraciones.php';
include_once __DIR__ . '/util/Util.php';

session_start();
$_SESSION = array();
session_destroy();
Util::borrarCookie();

header('Location: ' . Configuraciones::url_login());
exit;
