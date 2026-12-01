        <!-- Main Content Ends -->
        <!--Angular js-->
        <?php
        $url_libs_imagina = Configuraciones::url_base()."vistas/libs/imagina/";
         ?>
        
        <!-- js placed at the end of the document so the pages load faster -->
        <script src="<?php echo $url_libs_imagina;?>js/jquery.js"></script>
        <script src="<?php echo $url_libs_imagina;?>js/bootstrap.min.js"></script>
        <script src="<?php echo $url_libs_imagina;?>js/pace.min.js"></script>
        <script src="<?php echo $url_libs_imagina;?>js/wow.min.js"></script>
        <script src="<?php echo $url_libs_imagina;?>js/jquery.nicescroll.js" type="text/javascript"></script>


        <script src="<?php echo $url_libs_imagina;?>js/jquery.app.js"></script>
    
        <script src="<?php echo $url_libs_imagina;?>assets/notifications/notify.min.js"></script>
        <script src="<?php echo $url_libs_imagina;?>assets/notifications/notify-metro.js"></script>
        <script src="<?php echo $url_libs_imagina;?>assets/notifications/notifications.js"></script>
        
        
        <script type="text/javascript">var URL_BASE = "<?php echo Configuraciones::url_base();?>";</script>
        
        <script src="<?php echo Configuraciones::url_base();?>vistas/VistaConfiguraciones.js"></script>
        <script src="<?php echo Configuraciones::url_base();?>vistas/com/util/Global.js"></script>
        <script src="<?php echo Configuraciones::url_base();?>vistas/com/util/Enums.js"></script>
        <script src="<?php echo Configuraciones::url_base();?>vistas/com/util/Include.js"></script>
        <script src="<?php echo Configuraciones::url_base();?>vistas/com/util/EventManager.js"></script>
        <script src="<?php echo Configuraciones::url_base();?>vistas/com/util/Utils.js"></script>
        <script src="<?php echo Configuraciones::url_base();?>vistas/com/util/String.js"></script>
        <script src="<?php echo Configuraciones::url_base();?>vistas/com/util/validatorResponse/ValidatorResponse.js"></script>
        <script src="<?php echo Configuraciones::url_base();?>vistas/com/util/Ajaxp.js"></script>
        <script src="<?php echo Configuraciones::url_base();?>vistas/com/util/Mensajes.js"></script>
        
        
        <!--librerias adicionales--> 
        <!--<script src="vistas/libs/imagina/assets/select2/select2.min.js"></script>-->
        <script src="<?php echo $url_libs_imagina;?>assets/datatables/jquery.dataTables.min.js"></script>
        <script src="<?php echo $url_libs_imagina;?>assets/datatables/dataTables.bootstrap.js"></script>  
        <script src="<?php echo $url_libs_imagina;?>assets/select2/select2.min.js"></script>
        <script src="<?php echo $url_libs_imagina;?>assets/modal-effect/js/classie.js"></script>
        <script src="<?php echo $url_libs_imagina;?>assets/modal-effect/js/modalEffects.js"></script>
        <!-- SweetAlert2 antes que sweetalert v1: "swal" sigue siendo la versión v1 que usa el resto del sistema -->
        <script src="vistas/libs/moderno/sweetalert2/sweetalert2.all.min.js"></script>
        <script src="<?php echo $url_libs_imagina;?>assets/sweetalert2/sweetalert.min.js" type="text/javascript"></script>
        <script src="<?php echo $url_libs_imagina;?>assets/timepicker/bootstrap-datepicker.js"></script>
        <script src="<?php echo $url_libs_imagina;?>assets/timepicker/locales/bootstrap-datepicker.es.js"></script>
        <script src="<?php echo $url_libs_imagina;?>assets/flot-chart/jquery.flot.js"></script>
        <script src="<?php echo $url_libs_imagina;?>assets/flot-chart/jquery.flot.pie.js"></script>
        <script src="<?php echo $url_libs_imagina;?>assets/jquery-multi-select/jquery.multi-select.js"></script>
        <script src="<?php echo $url_libs_imagina;?>assets/jquery-multi-select/jquery.quicksearch.js"></script>

        <!-- Kit moderno (vistas/com/util/moderno.js) y sus librerías -->
        <script src="vistas/libs/moderno/tom-select/tom-select.complete.min.js"></script>
        <script src="vistas/libs/moderno/flatpickr/flatpickr.min.js"></script>
        <script src="vistas/libs/moderno/flatpickr/es.js"></script>
        <script src="vistas/libs/moderno/tippy/popper.min.js"></script>
        <script src="vistas/libs/moderno/tippy/tippy-bundle.umd.min.js"></script>
        <script src="vistas/libs/moderno/sortablejs/Sortable.min.js"></script>
        <script src="vistas/com/util/moderno.js"></script>
        <!-- Las vistas se cargan con $(div).load() (vistas/index.js) y NO deben volver a incluir estas librerías:
             jQuery descarga cada <script src> de la vista sin caché y lo vuelve a ejecutar en cada clic del menú -->

        