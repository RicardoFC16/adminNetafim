<?php
include_once __DIR__.'/../../../util/Configuraciones.php';
include_once __DIR__.'/../../../modelo/itec/Usuario.php';
include_once __DIR__.'/../../../modeloNegocio/9box/PdiNegocio.php';
include_once __DIR__.'/../../../modeloNegocio/9box/MiEvaluacionNegocio.php';
?>
<nav class="navigation">
    <ul class="list-unstyled">
        <?php
//        echo $_SESSION['ldap_user'];
       $menuPadre = Usuario::create()->getMenuPadre($_SESSION['ldap_user']);
        // $menuPadre = Usuario::create()->getMenuPadre($_SESSION['usuario']);
//        var_dump($menuPadre);
        if (ObjectUtil::isEmpty($menuPadre)){
        ?>
        <script src="<?php echo $url_libs_imagina;?>js/jquery.js"></script>
        <script src="<?php echo $url_libs_imagina;?>assets/notifications/notify.min.js"></script>
        <script src="<?php echo $url_libs_imagina;?>assets/notifications/notify-metro.js"></script>
        <script src="<?php echo $url_libs_imagina;?>assets/notifications/notifications.js"></script>
        <script type="text/javascript">
            $.Notification.autoHideNotify("error", 'top right', "Validación", "No tiene permisos para acceder al sistema");
            setTimeout(function(){
                // Con login propio se cierra la sesión (volver al login la reabriría); con /main, al portal como siempre
                window.location.replace("<?php echo Configuraciones::LOGIN_PROPIO ? Configuraciones::url_logout() : Configuraciones::url_login(); ?>");
            }, 1500)
        </script>
        <?php
        }
        ?>
        <li id="home" class="has-submenu">
            <a href="<?php echo Configuraciones::LOGIN_PROPIO ? Configuraciones::url_base() : '../main/index.php'; ?>">
                <i class="ion-home"></i>
                <span class="nav-label"><?php echo Configuraciones::LOGIN_PROPIO ? 'Inicio' : 'Menú principal'; ?></span>
            </a>
        </li>
        
        <?php
//        var_dump($menuPadre);
        // "PDI 70-20-10" solo a quienes lo realizan según su resultado (PdiNegocio::puedeMostrarMenu); la respuesta
        // se guarda en la sesión unos minutos (PdiNegocio::MENU_VIGENCIA_SEGUNDOS)
        $pdiMenu = isset($_SESSION['pdi_menu']) ? $_SESSION['pdi_menu'] : null;
        $pdiVisible = $pdiMenu !== null && $pdiMenu['usuario'] === $_SESSION['ldap_user'] && $pdiMenu['hasta'] > time() ? $pdiMenu['visible'] : null;
        // "Mi evaluación" solo a quienes ya iniciaron su feedback (MiEvaluacionNegocio::puedeMostrarMenu)
        $usuarioMenuId = function () {
            $usuarioMenu = Usuario::create()->getUsuarioID($_SESSION['ldap_user']);
            return ObjectUtil::isEmpty($usuarioMenu) ? null : $usuarioMenu[0]['id'];
        };
        $mostrarOpcion = function ($opcion) use (&$pdiVisible, $usuarioMenuId) {
            if ($opcion['url'] === MiEvaluacionNegocio::OPCION_MENU) {
                $usuarioId = $usuarioMenuId();
                return $usuarioId !== null && MiEvaluacionNegocio::create()->puedeMostrarMenu($usuarioId);
            }
            if ($opcion['url'] !== PdiNegocio::OPCION_MENU) {
                return true;
            }
            if ($pdiVisible === null) {
                $usuarioId = $usuarioMenuId();
                $pdiVisible = $usuarioId !== null && PdiNegocio::create()->puedeMostrarMenu($usuarioId);
                $_SESSION['pdi_menu'] = ['usuario' => $_SESSION['ldap_user'], 'visible' => $pdiVisible, 'hasta' => time() + PdiNegocio::MENU_VIGENCIA_SEGUNDOS];
            }
            return $pdiVisible;
        };
        foreach ($menuPadre as $opcionPadre) {
           $id_li_padre = "mp" . $opcionPadre['id'];
           $menuHijo = Usuario::create()->getMenuHijo($_SESSION['ldap_user'], $opcionPadre['id']);
           $menuVisible = array_values(array_filter((array) $menuHijo, $mostrarOpcion));
           if (empty($menuVisible) && !empty($menuHijo)) {
               continue; // Sus únicas opciones estaban ocultas
           }
           $menuHijo = $menuVisible;
        ?>
        <li class="has-submenu">
            <a href="#">
                <i class="<?php echo $opcionPadre['icono']; ?>"></i>
                <span class="nav-label"><?php echo $opcionPadre['descripcion']; ?></span>
            </a>
            <ul class="list-unstyled">  
                <?php
                foreach ($menuHijo as $opcion) {
                    $id_li_hijo = "m" . $opcion['id'];
                    ?>
                    <li id="<?php echo $id_li_hijo; ?>">
                        <a onclick='cargarContenido(<?php echo $opcion['id'];?>, "<?php echo $opcion['url']; ?>");'><i class="<?php echo $opcion['icono']; ?>"></i><?php echo $opcion['descripcion']; ?></a></li>
                    <?php
                }
                
                ?>
            </ul>
        </li>
        <?php
        }
        ?>
    </ul>
</nav>