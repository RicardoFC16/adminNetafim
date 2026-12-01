<head>

    <link href="vistas/libs/imagina/assets/dropzone/dropzone.css" rel="stylesheet" type="text/css" />
    <!--Animation css-->
    <style>
        .body-excel {
            font-family: Arial, sans-serif;
            background-color: #f3f4f6;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }

        .upload-container {
            /* text-align: center; */
            background: white;
            padding: 0.5rem 1rem 0.5rem 1rem;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            width: 100%;
        }

        .upload-container h1 {
            margin-bottom: 1rem;
            color: #333;
        }

        .upload-area {
            text-align: center;
            border: 2px dashed #007bff;
            border-radius: 10px;
            padding: 2rem;
            cursor: pointer;
            transition: background-color 0.3s ease;
            position: relative;
            background-color: #f0f8ff40;
        }

        .upload-area:hover {
            background-color: #f0f8ff;
        }

        .upload-area .icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #007bff;
        }

        .upload-area p {
            font-size: 1rem;
            color: #555;
        }

        .upload-area input {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        #file-preview {
            margin-top: 1rem;
            text-align: left;
        }

        #file-name {
            color: #666;
            font-size: 1.2rem;
            margin: 0;
        }

        #preview-table {
            border-collapse: collapse;
            margin-top: 1rem;
        }

        #preview-table th,
        #preview-table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: center;
        }

        #preview-table th {
            background-color: #007bff;
            color: white;
        }

        /* Contenedor con scroll */
        .table-container {
            max-height: 400px;
            /* Ajusta la altura máxima del contenedor */
            overflow-x: auto;
            /* Habilitar scroll horizontal */
            overflow-y: auto;
            /* Habilitar scroll vertical */
            border: 1px solid #ddd;
            margin-top: 1rem;
            border-radius: 5px;
            scrollbar-width: thin;
            scrollbar-color: rgb(136 136 136 / 44%) rgb(255, 255, 255);
            border: 8px solid transparent;

        }

        .file-st {
            text-align: center;
        }
    </style>
</head>

<body class="body-excel">
    <div class="page-title">
        <h3 class="title">Carga archivo excel</h3>
    </div>








    <div class="upload-container">
        <h2 class="text-center">Subir Archivo Excel</h2>
        <div class="upload-area" id="upload-area">
            <div class="icon">📃</div>
            <p>Arrastra tu archivo aquí o haz clic para seleccionarlo</p>
            <input id="file-input" type="file" class="form-control file-input-hidden" accept=".xlsx, .xls">

            <div id="file-stats" class="file-st">
                <strong>Nombre:</strong> <span id="file-name-display">Ninguno</span> <br>
                <strong>Tamaño:</strong> <span id="file-size">0 KB</span><br>
                <strong>Filas:</strong> <span id="row-count">0</span><br>
                <strong>Columnas:</strong> <span id="col-count">0</span>
            </div>
        </div>
        <input type="hidden" id="secretFile" value="" />

        <br>
        <div style="display: flex;justify-content: flex-end;">
            <button class="btn btn-warning m-b-5" onclick="descargarFormato();" id="button-formato"> <i class="fa fa-file-excel-o"></i> <span>Descargar formato</span> </button>
            <button type="button" class="btn btn-info m-b-5" style="margin-left: 10px;" onclick="sincronizarPersonas();"> <i class="ion-ios7-upload-outline"></i> Sincronizar Usuarios</button>

        </div>

        <div id="file-stats" class="file-st">
            <h2>Vista previa:</h2>
            <p id="file-name">No se ha cargado ningún archivo</p>
            <input type="hidden" id="file-base64"></input>
            <div class="table-container">
                <table id="preview-table">
                    <!-- Aquí se mostrará la tabla con los datos del Excel -->
                </table>
            </div>

        </div>


    </div>




    <div id="modalObjetivo" class="modal fade" tabindex="-2" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true" style="display: none;">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body">
                    <h4><strong>Resultado de la Subida de Archivos</strong></h4>
                    <p>El archivo se ha procesado con los siguientes resultados:</p>
                    <div class="alert alert-success" id="success-alert" style="display:none;">
                        <strong>¡Éxito!</strong> Se actualizaron <span id="insertados-count"></span> registros correctamente.
                    </div>
                    <div class="alert alert-danger" id="error-alert" style="display:none;">
                        <strong>¡Error!</strong> No se insertaron <span id="no-insertados-count"></span> registros.
                        <p><strong>¿Quieres descargar los detalles?</strong></p>
                        <button id="download-errors" class="btn btn-warning">Descargar Detalles</button>
                    </div>
                    <div class="alert alert-info" id="info-alert" style="display:none;">
                        <strong>Nota:</strong> El archivo ha sido procesado y se han validado los registros.
                    </div>
                </div>
                <div class="modal-footer">

                    <button type="button" id="CancelBtn" class="btn btn-default" data-dismiss="modal" style="border-radius: 0px;">
                        <i class="fa fa-close"></i>&ensp;Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>





    <script src="vistas/com/usuario/actualizar_usuarios_excel.js"></script>
    <script src="vistas/libs/imagina/assets/xlsx-latest/xlsx.full.min.js"></script>

    <!-- Modal-Effect -->



    <!-- EASY PIE CHART JS -->
    <script src="vistas/libs/imagina/assets/easypie-chart/easypiechart.min.js"></script>
    <script src="vistas/libs/imagina/assets/easypie-chart/jquery.easypiechart.min.js"></script>
    <script src="vistas/libs/imagina/assets/easypie-chart/example.js"></script>

    <!-- KNOB JS -->

    <script src="vistas/libs/imagina/assets/jquery-knob/jquery.knob.js"></script>

    <!-- OTHER SCRIPTS INCLUDED ON THIS PAGE - START -->
    <script src="vistas/libs/imagina/assets/sparkline-chart/jquery.sparkline.min.js" type="text/javascript"></script>
    <script src="vistas/libs/imagina/assets/sparkline-chart/chart-sparkline.js" type="text/javascript"></script>

</body>