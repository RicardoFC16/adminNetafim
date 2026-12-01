
<html>
  <head>
    <title><?php echo htmlspecialchars($_GET['nombre_pdf'], ENT_QUOTES, 'UTF-8'); ?></title>
  </head>
  <body onload="history.replaceState(null, '', 'pdf')" style="overflow: hidden;">
    <iframe 
        src="<?php echo htmlspecialchars($_GET['url_pdf'], ENT_QUOTES, 'UTF-8'); ?>" 
        width="100%" 
        height="100%" 
        id="PDFtoPrint">
    </iframe>

    <script type="text/javascript" src="vistas/libs/imagina/js/jquery.js"></script>
    <script>
      $(document).ready(function () {
        // Puedes habilitar esta línea si quieres que el PDF se imprima automáticamente
        // document.getElementById('PDFtoPrint').focus();
        // document.getElementById('PDFtoPrint').contentWindow.print();

        
      });
    </script>
  </body>
</html>
