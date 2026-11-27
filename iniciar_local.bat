@echo off
title Psicofarma Tech - IA Ticket (Entorno Local)
echo ========================================================
echo   Iniciando Entorno Local: Psicofarma Tech - IA Ticket
echo ========================================================
echo.
echo [1/2] Verificando MariaDB en puerto 3307...
netstat -ano | findstr /R /C:":3307 .*LISTENING" >nul
if errorlevel 1 (
    start /B "" "C:\xampp\mysql\bin\mysqld.exe" --defaults-file="C:\xampp\mysql\bin\my.ini" --port=3307
    timeout /t 3 >nul
)
echo [2/2] Levantando servidor web PHP en http://127.0.0.1:8088 ...
start "" "http://127.0.0.1:8088"
"C:\xampp\php\php.exe" -S 127.0.0.1:8088 -t "C:\Users\nsalinas\Documents\ia-ticket"
