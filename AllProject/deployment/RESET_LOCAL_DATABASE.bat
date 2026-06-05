@echo off
setlocal

set "APP_HOME=%~dp0"
set "DB_FILE=%APP_HOME%data\tunivoyagee.mv.db"
set "TRACE_FILE=%APP_HOME%data\tunivoyagee.trace.db"

if exist "%DB_FILE%" del /f /q "%DB_FILE%"
if exist "%TRACE_FILE%" del /f /q "%TRACE_FILE%"

echo La base locale a ete supprimee.
echo Elle sera recreee automatiquement au prochain lancement de TuniVoyage.exe.
pause
