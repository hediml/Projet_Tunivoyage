param(
    [Parameter(Mandatory = $true)]
    [string]$InputPath,

    [Parameter(Mandatory = $true)]
    [string]$OutputPath
)

$ErrorActionPreference = "Stop"

$scriptPath = Join-Path $PSScriptRoot "convert_mysql_dump_to_h2.py"
if (-not (Test-Path $scriptPath)) {
    throw "Converter script not found at $scriptPath"
}

python $scriptPath $InputPath $OutputPath
if ($LASTEXITCODE -ne 0) {
    throw "MySQL to H2 conversion failed."
}
