param(
    [int]$Port = 8000,
    [Alias("Host")]
    [string]$BindHost = "127.0.0.1",
    [switch]$NoBrowser
)

$ErrorActionPreference = "Stop"

$projectRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
$url = "http://$BindHost`:$Port/login/"

if (-not (Get-Command symfony -ErrorAction SilentlyContinue)) {
    Write-Error "Symfony CLI is not available in PATH. Install it or add it to PATH, then retry."
    exit 1
}

$listeners = Get-NetTCPConnection -State Listen -LocalPort $Port -ErrorAction SilentlyContinue
if ($listeners) {
    Write-Host "Port $Port is already in use." -ForegroundColor Red
    $pids = $listeners | Select-Object -ExpandProperty OwningProcess -Unique
    foreach ($pid in $pids) {
        $proc = Get-Process -Id $pid -ErrorAction SilentlyContinue
        if ($proc) {
            Write-Host (" - {0} (PID {1})" -f $proc.ProcessName, $proc.Id)
        }
    }
    Write-Host "Try another port, for example: .\start.ps1 -Port 8001"
    exit 1
}

Set-Location $projectRoot

Write-Host ("Starting Symfony local server at http://{0}:{1}" -f $BindHost, $Port) -ForegroundColor Green
Write-Host ("Project root: {0}" -f $projectRoot)
Write-Host "Press Ctrl+C to stop."

if (-not $NoBrowser) {
    Start-Process $url
}

symfony server:start --allow-http --no-tls --port=$Port --listen-ip=$BindHost
