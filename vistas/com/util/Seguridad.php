<?php
include_once __DIR__ . '/../../../util/Configuraciones.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Sin sesión: al login del sistema o al portal /main (Configuraciones::LOGIN_PROPIO). Se detiene la ejecución para no
// seguir armando la página sin usuario.
if (!isset($_SESSION['ldap_user'])) {
    header('Location: ' . Configuraciones::url_login());
    exit;
}
