@echo off
rem Tarea programada (cada 5 minutos): envia la cola de correos del sistema (tabla email_envio).
call "%~dp0EjecutarPhp.bat" ScripEmailEnvio.php
