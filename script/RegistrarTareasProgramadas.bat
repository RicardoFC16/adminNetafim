@echo off
rem Registra las tareas programadas del Box en el Programador de tareas de Windows (carpeta "9Box").
rem Se ejecuta UNA vez en el servidor, como administrador (clic derecho > Ejecutar como administrador).
rem Cada tarea ejecuta el .bat de esta carpeta como SYSTEM, aunque no haya una sesion iniciada. Si ya existe, se
rem reemplaza (/F). Para quitar una: schtasks /Delete /TN "9Box\<nombre>" /F
rem   RegistrarTareasProgramadas.bat /prueba    solo muestra los comandos, sin registrar nada.
setlocal
set "CARPETA=%~dp0"
set "PRUEBA="
if /i "%~1"=="/prueba" set "PRUEBA=echo"
if not defined PRUEBA (
    net session >nul 2>&1
    if errorlevel 1 (
        echo Ejecute este archivo como administrador.
        exit /b 1
    )
)

rem        Nombre de la tarea                     Archivo                                     Frecuencia
call :tarea "Envio de correos"                    ScripEmailEnvio.bat                         /SC MINUTE /MO 5
call :tarea "Avisos antes del vencimiento"        ScriptAvisosVencimiento.bat                 /SC DAILY /ST 07:00
call :tarea "Sincronizacion SAP"                  ScripSincronizarPersonasIn.bat              /SC DAILY /ST 05:00
call :tarea "Evaluaciones pendientes (anterior)"  ScriptPendientesEvDesempenioPotencial.bat   /SC DAILY /ST 08:00
call :tarea "Objetivos por vencer"                ScripEmailEnvioObjetivos.bat                /SC DAILY /ST 08:10

if not defined PRUEBA schtasks /Query /FO TABLE | find /i "\9Box\"
exit /b 0

:tarea
%PRUEBA% schtasks /Create /F /RU SYSTEM /TN "9Box\%~1" /TR "\"%CARPETA%%~2\"" %3 %4 %5 %6
exit /b
