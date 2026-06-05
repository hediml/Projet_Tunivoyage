@echo off
setlocal

set "APP_HOME=%~dp0"
set "JAVA_EXE=%APP_HOME%runtime\bin\java.exe"
set "APP_JAR=%APP_HOME%app\TuniVoyage.jar"

if not exist "%JAVA_EXE%" (
    echo Bundled Java runtime not found:
    echo   %JAVA_EXE%
    pause
    exit /b 1
)

if not exist "%APP_JAR%" (
    echo Application jar not found:
    echo   %APP_JAR%
    pause
    exit /b 1
)

"%JAVA_EXE%" -Dfile.encoding=UTF-8 -cp "%APP_JAR%" launcher.TuniVoyageLauncher
echo.
echo Exit code: %errorlevel%
pause
