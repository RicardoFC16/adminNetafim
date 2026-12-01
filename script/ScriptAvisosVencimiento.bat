@echo off
rem Tarea programada (diaria): avisos antes del vencimiento: evaluaciones pendientes y acciones del PDI.
rem Solo encola los correos; los envia ScripEmailEnvio. Argumento opcional: fecha de referencia AAAA-MM-DD (pruebas).
call "%~dp0EjecutarPhp.bat" ScriptAvisosVencimiento.php %1
