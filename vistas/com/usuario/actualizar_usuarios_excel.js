var fileData = [];
$(document).ready(function () {
    ax.setSuccess("successUsuarioExcel");
    cargarFiles();
    // Asocia el evento de cierre al botón

});


function successUsuarioExcel(response) {
    if (response.status == 'ok') {
        switch (response[PARAM_ACCION_NAME]) {
            case 'exportarExcel':
                
                loaderClose();
                abrirModal(response.data);
                // resetContenido();
                break;
        }
    } else {
        switch (response[PARAM_ACCION_NAME]) {
            case 'save':
                loaderClose();
                break;
        }
    }
}
function resetContenido(){
    const previewTable = document.getElementById('preview-table');
    const fileNameStats = document.getElementById('file-name-display');
    const fileName = document.getElementById('file-name');
    
    const fileSizeStats = document.getElementById('file-size');
    const rowCountStats = document.getElementById('row-count');
    const colCountStats = document.getElementById('col-count');

    fileNameStats.textContent = 'Ninguno';
    fileName.innerHTML = 'Ninguno';
    fileNameStats.textContent = 'Ninguno';
    fileSizeStats.textContent = '0 KB';
    rowCountStats.textContent = '0';
    colCountStats.textContent = '0';
    previewTable.innerHTML = '';
    fileData = [] ;
    
}

function cargarFiles() {
    const fileInput = document.getElementById('file-input');
    const fileNameDisplay = document.getElementById('file-name');
    const fileBase64Display = document.getElementById('file-base64');
    const secretFileInput = document.getElementById('secretFile');

    const previewTable = document.getElementById('preview-table');
    const fileNameStats = document.getElementById('file-name-display');
    const fileSizeStats = document.getElementById('file-size');
    const rowCountStats = document.getElementById('row-count');
    const colCountStats = document.getElementById('col-count');


    // Adjuntar el listener solo si no se ha agregado antes
    if (fileInput.dataset.listenerAdded !== 'true') {
        fileInput.addEventListener('change', function (event) {
            const files = event.target.files;


            fileData = []; // Limpiar fileData al seleccionar nuevos archivos

            if (files.length > 0) {
                const fileNames = [];
                fileNameDisplay.textContent = '';
                fileBase64Display.textContent = '';

                Array.from(files).forEach(file => {
                    fileNames.push(file.name);
                    const reader = new FileReader();

                    reader.onload = function (e) {
                        const base64 = e.target.result.split(',')[1];
                        fileData.push({
                            name: file.name,
                            base64: base64
                        });

                        // Mostrar nombres de archivos y datos base64
                        fileNameDisplay.textContent = fileNames.join(', ');
                        fileBase64Display.textContent = fileData.map(f => `${f.name}: ${f.base64}`).join('\n');

                        // Actualizar input hidden
                        secretFileInput.value = fileData.map(f => `${f.name}: ${f.base64}`).join('|');
                    };

                    reader.readAsDataURL(file);
                });


                file = files[0];
                // Validar extensión
                if (!file.name.endsWith('.xlsx') && !file.name.endsWith('.xls')) {
                    swal("Cancelado", "Por favor, sube un archivo Excel válido.", "error");
                    return;
                }

                // Mostrar estadísticas básicas
                fileNameStats.textContent = file.name;
                fileSizeStats.textContent = `${(file.size / 1024).toFixed(2)} KB`;

                // Leer archivo Excel y mostrar vista previa
                const reader = new FileReader();
                reader.onload = function (e) {
                    const data = new Uint8Array(e.target.result);
                    const workbook = XLSX.read(data, { type: 'array' });

                    // Tomar la primera hoja
                    const sheetName = workbook.SheetNames[0];
                    const sheet = workbook.Sheets[sheetName];
                    const rows = XLSX.utils.sheet_to_json(sheet, { header: 1 });

                    // Mostrar estadísticas de filas y columnas
                    rowCountStats.textContent = rows.length;
                    colCountStats.textContent = rows[0]?.length || 0;

                    // Generar vista previa
                    renderPreview(rows, previewTable);
                };
                reader.readAsArrayBuffer(file);






            } else {
                fileNameDisplay.textContent = 'No se ha seleccionado ningún archivo';
                fileBase64Display.textContent = '';
                secretFileInput.value = '';
                resetDisplay();
            }
            console.log(fileData);
        });

        // Marcar el listener como agregado
        fileInput.dataset.listenerAdded = 'true';
    }
    console.log(fileData);



}

function renderPreview(rows, table) {
    table.innerHTML = ''; // Limpiar tabla anterior
    rows.slice(0, rows.length).forEach((row, rowIndex) => {
        const tr = document.createElement('tr');
        row.forEach((cell) => {
            const td = document.createElement(rowIndex === 0 ? 'th' : 'td');
            td.textContent = cell || '';
            tr.appendChild(td);
        });
        table.appendChild(tr);
    });
}


function resetDisplay() {
    fileNameStats.textContent = 'Ninguno';
    fileSizeStats.textContent = '0 KB';
    rowCountStats.textContent = '0';
    colCountStats.textContent = '0';
    previewTable.innerHTML = '';
}

function sincronizarPersonas() {
    if (!fileData || fileData.length === 0) {
        swal("Error", "No hay datos para sincronizar. Verifique el archivo.", "error");
        return;
    }
    swal({
        title: "¿Está seguro?",
        text: "Se realizará la actualización de usuarios, jefes y gerentes ",
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#33b86c",
        confirmButtonText: "Sí",
        cancelButtonText: "No, cancelar",
        closeOnConfirm: true,
        closeOnCancel: false
    }, function (isConfirm) {
        if (isConfirm) {
            loaderShow();
            ax.setAccion('exportarExcel');
            ax.addParamTmp('fileData', fileData);
            ax.consumir();
        } else {
            swal("Cancelado", "La actualización fue cancelada", "error");
        }
    });
}


function abrirModal(data) {

   


    $('#error-alert').hide();
    $('#success-alert').hide();
    $('#insertados-count').text();
    $('#no-insertados-count').text();
    $('#info-alert').hide();

    if (data.noInsertados > 0) {
        $('#error-alert').show();
        $('#insertados-count').text(data.insertados);
        $('#no-insertados-count').text(data.noInsertados);
        $('#download-errors').on('click', function () {
            // Aquí generas o rediriges a la descarga del archivo Excel con errores
            window.location.href = URL_BASE + "util/formatos/" + data.archivo;
        });
        $('#success-alert').show();
        $('#insertados-count').text(data.insertados);

    } else {
        $('#success-alert').show();
        $('#insertados-count').text(data.insertados);
    }
    $('#info-alert').show();

    $("#modalObjetivo").modal("show");

}



function descargarFormato(){
    $("#button-formato").on('click', function () {
        // Aquí generas o rediriges a la descarga del archivo Excel con errores
        window.location.href = URL_BASE + "util/formatos/formato_Usuarios.xlsx";
    });
    
}