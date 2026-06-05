param(
    [string]$JdkHome = "C:\Users\HP\.jdks\openjdk-25.0.2",
    [string]$MavenVersion = "3.9.9"
)

$ErrorActionPreference = "Stop"

$repoRoot = Resolve-Path (Join-Path $PSScriptRoot "..\..")
$projectDir = Join-Path $repoRoot "AllProject"
$toolsDir = Join-Path $repoRoot ".tools"
$mavenDir = Join-Path $toolsDir "apache-maven-$MavenVersion"
$mavenZip = Join-Path $toolsDir "apache-maven-$MavenVersion-bin.zip"
$distDir = Join-Path $projectDir "dist"
$packageDir = Join-Path $distDir "TuniVoyage"
$inputDir = Join-Path $distDir "input"
$tempDir = Join-Path $distDir "build"
$appJar = Join-Path $projectDir "target\TuniVoyage-1.0-SNAPSHOT-app.jar"
$mysqlDump = Join-Path $projectDir "deployment\database\tunivoyagee.mysql.sql"
$h2Script = Join-Path $tempDir "tunivoyagee-h2.sql"
$zipPath = Join-Path $distDir "TuniVoyage-delivery.zip"

if (-not (Test-Path $JdkHome)) {
    throw "JDK not found at $JdkHome"
}

if (-not (Test-Path $mysqlDump)) {
    throw "MySQL dump not found at $mysqlDump"
}

$runningApp = Get-Process -Name TuniVoyage -ErrorAction SilentlyContinue |
    Where-Object { $_.Path -like "$packageDir*" }
if ($runningApp) {
    throw "Close TuniVoyage.exe before rebuilding the delivery package."
}

New-Item -ItemType Directory -Force -Path $toolsDir | Out-Null

if (-not (Test-Path $mavenZip)) {
    Invoke-WebRequest -Uri "https://archive.apache.org/dist/maven/maven-3/$MavenVersion/binaries/apache-maven-$MavenVersion-bin.zip" -OutFile $mavenZip
}

if (-not (Test-Path $mavenDir)) {
    Expand-Archive -Path $mavenZip -DestinationPath $toolsDir -Force
}

$env:JAVA_HOME = $JdkHome
$env:Path = "$JdkHome\bin;$env:Path"

& "$mavenDir\bin\mvn.cmd" -f "$projectDir\pom.xml" -DskipTests package

if (-not (Test-Path $appJar)) {
    throw "Shaded application jar not found at $appJar"
}

Remove-Item -Recurse -Force $distDir -ErrorAction SilentlyContinue
New-Item -ItemType Directory -Force -Path $inputDir | Out-Null
New-Item -ItemType Directory -Force -Path $tempDir | Out-Null

& (Join-Path $projectDir "scripts\Convert-MySqlDumpToH2.ps1") -InputPath $mysqlDump -OutputPath $h2Script

$moduleDeps = (& "$JdkHome\bin\jdeps.exe" --multi-release 17 --ignore-missing-deps --print-module-deps $appJar).Trim()
$fallbackModules = @(
    "java.base",
    "java.desktop",
    "java.logging",
    "java.management",
    "java.naming",
    "java.net.http",
    "java.scripting",
    "java.security.sasl",
    "java.sql",
    "jdk.crypto.ec",
    "jdk.httpserver",
    "jdk.jfr",
    "jdk.jsobject",
    "jdk.unsupported",
    "jdk.xml.dom"
)

$moduleSet = [ordered]@{}
if ($moduleDeps) {
    foreach ($module in ($moduleDeps -split ",")) {
        $trimmed = $module.Trim()
        if ($trimmed) {
            $moduleSet[$trimmed] = $true
        }
    }
}
foreach ($module in $fallbackModules) {
    $moduleSet[$module] = $true
}
$moduleList = ($moduleSet.Keys -join ",")

Copy-Item $appJar (Join-Path $inputDir "TuniVoyage.jar") -Force

& "$JdkHome\bin\jpackage.exe" `
    --type app-image `
    --name TuniVoyage `
    --app-version 1.0.0 `
    --vendor "TuniVoyage" `
    --dest $distDir `
    --input $inputDir `
    --main-jar TuniVoyage.jar `
    --main-class launcher.TuniVoyageLauncher `
    --add-modules $moduleList `
    --java-options "-Dfile.encoding=UTF-8"

New-Item -ItemType Directory -Force -Path (Join-Path $packageDir "config") | Out-Null
New-Item -ItemType Directory -Force -Path (Join-Path $packageDir "database") | Out-Null
New-Item -ItemType Directory -Force -Path (Join-Path $packageDir "data") | Out-Null
New-Item -ItemType Directory -Force -Path (Join-Path $packageDir "data\mailbox") | Out-Null
New-Item -ItemType Directory -Force -Path (Join-Path $packageDir "uploads") | Out-Null

Copy-Item (Join-Path $projectDir "config\application.properties") (Join-Path $packageDir "config\application.properties") -Force
Copy-Item $h2Script (Join-Path $packageDir "database\tunivoyagee-h2.sql") -Force
Copy-Item (Join-Path $projectDir "deployment\README_OWNER.txt") (Join-Path $packageDir "README_OWNER.txt") -Force
Copy-Item (Join-Path $projectDir "deployment\LAUNCH_TUNIVOYAGE.bat") (Join-Path $packageDir "LAUNCH_TUNIVOYAGE.bat") -Force
Copy-Item (Join-Path $projectDir "deployment\DEBUG_TUNIVOYAGE.bat") (Join-Path $packageDir "DEBUG_TUNIVOYAGE.bat") -Force
Copy-Item (Join-Path $projectDir "deployment\RESET_LOCAL_DATABASE.bat") (Join-Path $packageDir "RESET_LOCAL_DATABASE.bat") -Force

$h2DbBase = (Join-Path $packageDir "data\tunivoyagee").Replace("\", "/")
Remove-Item (Join-Path $packageDir "data\tunivoyagee.mv.db") -ErrorAction SilentlyContinue
Remove-Item (Join-Path $packageDir "data\tunivoyagee.trace.db") -ErrorAction SilentlyContinue

& "$JdkHome\bin\java.exe" `
    -cp $appJar `
    org.h2.tools.RunScript `
    -url "jdbc:h2:file:$h2DbBase;MODE=MySQL;DATABASE_TO_LOWER=TRUE;DEFAULT_NULL_ORDERING=HIGH" `
    -user sa `
    -script $h2Script

if (Test-Path "C:\xampp\htdocs\tunivoyage_uploads") {
    Copy-Item "C:\xampp\htdocs\tunivoyage_uploads\*" (Join-Path $packageDir "uploads") -Recurse -Force
}

if (Test-Path (Join-Path $projectDir "uploads")) {
    Copy-Item (Join-Path $projectDir "uploads\*") (Join-Path $packageDir "uploads") -Recurse -Force
}

if (Test-Path (Join-Path $repoRoot "uploads")) {
    Copy-Item (Join-Path $repoRoot "uploads\*") (Join-Path $packageDir "uploads") -Recurse -Force
}

Remove-Item $zipPath -Force -ErrorAction SilentlyContinue
Compress-Archive -Path $packageDir -DestinationPath $zipPath -Force

Write-Host "Standalone package built:"
Write-Host "  $packageDir"
Write-Host "ZIP:"
Write-Host "  $zipPath"
