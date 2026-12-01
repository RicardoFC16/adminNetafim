@echo off
rem Ejecuta un script PHP de esta carpeta con el PHP del servidor. Lo llaman los .bat de las tareas programadas.
rem   EjecutarPhp.bat <script.php> [argumento]
rem PHP: el de la variable de entorno PHP_9BOX (ruta completa de php.exe, si el servidor la define); si no, el PHP 8.2
rem de WAMP (C:\wamp64\bin\php\php8.2.*), el PHP 8.1.0 que usaban las tareas antiguas o, al final, el php del PATH.
setlocal
set "PHP_EXE=%PHP_9BOX%"
if not defined PHP_EXE for /d %%D in ("C:\wamp64\bin\php\php8.2.*") do if exist "%%~D\php.exe" set "PHP_EXE=%%~D\php.exe"
if not defined PHP_EXE if exist "C:\wamp64\bin\php\php8.1.0\php.exe" set "PHP_EXE=C:\wamp64\bin\php\php8.1.0\php.exe"
if not defined PHP_EXE set "PHP_EXE=php"
"%PHP_EXE%" -f "%~dp0%~1" %2
exit /b %ERRORLEVEL%
