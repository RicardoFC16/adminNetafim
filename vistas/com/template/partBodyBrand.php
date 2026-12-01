<?php include_once __DIR__ . '/icono9box.php'; ?>
            <div class="logo">
                <a href="index.php" class="logo-expanded">
<?php if (ICONO_9BOX_EN_LOGO) { ?>
                    <img width="35" height="35" src="<?php echo ICONO_9BOX; ?>icono-oscuro.svg" alt="<?php echo Configuraciones::NOMBRE_PLATAFORMA; ?>">
<?php } ?>
                    <span id="nombreEmpresa" class="nav-label"><?php echo Configuraciones::NOMBRE_PLATAFORMA; ?></span>
                </a>
            </div>