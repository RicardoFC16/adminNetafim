<?php
/*
 * Login propio (Configuraciones::LOGIN_PROPIO), para un servidor sin el portal /main de Olympic.
 * Crea la misma sesión y cookie que el portal, así el resto del sistema no cambia:
 *   - $_SESSION['ldap_user']: la valida vistas/com/util/Seguridad.php y arma el menú;
 *   - cookie Configuraciones::COOKIE_NAME_SID con el usuario cifrado: la valida el enrutador de los controladores.
 * Se ingresa con el usuario del 9Box (activo y con opciones de menú) y la clave general (Configuraciones::CLAVE_GENERAL).
 */
include_once __DIR__ . '/util/Configuraciones.php';
include_once __DIR__ . '/util/Util.php';
include_once __DIR__ . '/modelo/itec/Usuario.php';
include_once __DIR__ . '/vistas/com/template/icono9box.php';

if (!Configuraciones::LOGIN_PROPIO) {
    header('Location: ' . Configuraciones::url_login());
    exit;
}

session_start();
if (isset($_SESSION['ldap_user'])) {
    header('Location: index.php');
    exit;
}

/**
 * Valida el ingreso. Devuelve el id del usuario o un mensaje de error.
 */
function validarIngreso($usuario, $clave)
{
    if ($usuario === '' || $clave === '') {
        return 'Ingrese su usuario y la clave.';
    }
    if (Configuraciones::CLAVE_GENERAL === '' || strlen($usuario) > 45 || !hash_equals(Configuraciones::CLAVE_GENERAL, $clave)) {
        return 'Usuario o clave incorrectos.';
    }
    $datos = Usuario::create()->getUsuarioID($usuario);
    $usuarioId = empty($datos) ? 0 : (int) $datos[0]['id'];
    if ($usuarioId <= 0) {
        return 'Usuario o clave incorrectos.';
    }
    if (empty(Usuario::create()->getMenuPadre($usuario))) {
        return 'Su usuario no tiene opciones asignadas en el sistema. Comuníquese con Talento Humano.';
    }
    return $usuarioId;
}

function iniciarSesion($usuario, $usuarioId)
{
    session_regenerate_id(true);
    $_SESSION['ldap_user'] = $usuario;
    $_SESSION['usuario'] = $usuario;
    $_SESSION['usuario_id'] = $usuarioId;
    $_SESSION['estado'] = 'Autenticado';
    Util::crearCookie($usuario);
}

$usuario = '';
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = isset($_POST['usuario']) ? trim((string) $_POST['usuario']) : '';
    $clave = isset($_POST['clave']) ? (string) $_POST['clave'] : '';
    try {
        $resultado = validarIngreso($usuario, $clave);
    } catch (Exception $e) {
        // Falla de la base de datos (conexión o procedimiento). Se muestra el motivo: la base solo se consulta después
        // de validar la clave general, así que solo lo ve quien ya la conoce. También queda en el log de PHP.
        error_log('login.php: ' . $e->getMessage());
        $resultado = 'No se pudo validar el ingreso: ' . $e->getMessage();
    }
    if (is_int($resultado)) {
        iniciarSesion($usuario, $resultado);
        header('Location: index.php');
        exit;
    }
    // Pausa ante un intento fallido: hace lento probar claves
    sleep(1);
    $error = $resultado;
}

function h($texto)
{
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo h(Configuraciones::NOMBRE_PLATAFORMA); ?> · Ingreso</title>
    <link rel="icon" href="<?php echo ICONO_9BOX; ?>favicon-claro.ico" sizes="16x16 32x32 48x48">
    <link rel="icon" href="<?php echo ICONO_9BOX; ?>icono-claro.svg" type="image/svg+xml">
    <link href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:400,600,700" rel="stylesheet">
    <style>
        :root {
            --mx-primario: #1d6ae5;
            --mx-primario-oscuro: #1557c4;
            --mx-texto: #13213c;
            --mx-tenue: #7a879c;
            --mx-borde: #e3e8f0;
            --mx-fondo: #f5f7fb;
            --mx-rojo: #dc2626;
            --mx-rojo-suave: #fdecec;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            background: var(--mx-fondo);
            font-family: 'Source Sans Pro', 'Segoe UI', Arial, sans-serif;
            color: var(--mx-texto);
        }
        .ingreso {
            width: 100%;
            max-width: 380px;
        }
        .tarjeta {
            background: #fff;
            border: 1px solid var(--mx-borde);
            border-radius: 14px;
            padding: 32px 28px 28px;
            box-shadow: 0 10px 30px rgba(19, 33, 60, .06);
        }
        .marca {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 22px;
        }
        .marca img { width: 40px; height: 40px; }
        .marca strong { font-size: 24px; letter-spacing: -.3px; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        .subtitulo { color: var(--mx-tenue); font-size: 14px; margin: 0 0 22px; }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; }
        .campo { margin-bottom: 16px; }
        .control { position: relative; }
        input[type=text], input[type=password] {
            width: 100%;
            height: 42px;
            padding: 0 12px;
            border: 1px solid var(--mx-borde);
            border-radius: 8px;
            font: inherit;
            font-size: 15px;
            color: var(--mx-texto);
            background: #fff;
        }
        input:focus {
            outline: none;
            border-color: var(--mx-primario);
            box-shadow: 0 0 0 3px rgba(29, 106, 229, .15);
        }
        .control input[type=password], .control input.con-boton { padding-right: 64px; }
        .ver {
            position: absolute;
            right: 6px;
            top: 6px;
            height: 30px;
            padding: 0 10px;
            border: 0;
            border-radius: 6px;
            background: transparent;
            color: var(--mx-primario);
            font: inherit;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
        .ver:hover { background: #eaf2fe; }
        .error {
            background: var(--mx-rojo-suave);
            color: var(--mx-rojo);
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 14px;
            margin-bottom: 16px;
        }
        .ingresar {
            width: 100%;
            height: 44px;
            margin-top: 4px;
            border: 0;
            border-radius: 8px;
            background: var(--mx-primario);
            color: #fff;
            font: inherit;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
        }
        .ingresar:hover { background: var(--mx-primario-oscuro); }
        .empresa {
            display: block;
            margin: 22px auto 0;
            max-width: 120px;
            height: auto;
            opacity: .85;
        }
    </style>
</head>
<body>
    <main class="ingreso">
        <div class="tarjeta">
            <div class="marca">
                <?php if (ICONO_9BOX_EN_LOGO) { ?>
                    <img src="<?php echo ICONO_9BOX; ?>icono-claro.svg" alt="">
                <?php } ?>
                <strong><?php echo h(Configuraciones::NOMBRE_PLATAFORMA); ?></strong>
            </div>
            <h1>Iniciar sesión</h1>
            <p class="subtitulo">Ingrese con su usuario del sistema.</p>

            <?php if ($error !== null) { ?>
                <div class="error" role="alert"><?php echo h($error); ?></div>
            <?php } ?>

            <form method="post" action="login.php" autocomplete="on">
                <div class="campo">
                    <label for="usuario">Usuario</label>
                    <input type="text" id="usuario" name="usuario" value="<?php echo h($usuario); ?>"
                           autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="45" required
                           <?php echo $usuario === '' ? 'autofocus' : ''; ?>>
                </div>
                <div class="campo">
                    <label for="clave">Clave</label>
                    <div class="control">
                        <input type="password" id="clave" name="clave" autocomplete="current-password" required
                               <?php echo $usuario !== '' ? 'autofocus' : ''; ?>>
                        <button type="button" class="ver" id="verClave" aria-controls="clave">Ver</button>
                    </div>
                </div>
                <button type="submit" class="ingresar">Ingresar</button>
            </form>
        </div>
        <img class="empresa" src="vistas/images/logoOlympic.png" alt="Olympic">
    </main>
    <script>
        document.getElementById('verClave').addEventListener('click', function () {
            var clave = document.getElementById('clave');
            var mostrar = clave.type === 'password';
            clave.type = mostrar ? 'text' : 'password';
            clave.classList.toggle('con-boton', mostrar);
            this.textContent = mostrar ? 'Ocultar' : 'Ver';
        });
    </script>
</body>
</html>
