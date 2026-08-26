$ErrorActionPreference = 'Stop'
$repositoryRoot = Split-Path -Parent $PSScriptRoot
$sourcePath = Join-Path $repositoryRoot 'wordpress-theme\kosvix'
$distributionPath = Join-Path $repositoryRoot 'release'
$archivePath = Join-Path $distributionPath 'kosvix-theme.zip'

if (-not (Test-Path -LiteralPath $sourcePath -PathType Container)) {
    throw "Theme directory not found: $sourcePath"
}

New-Item -ItemType Directory -Force -Path $distributionPath | Out-Null
if (Test-Path -LiteralPath $archivePath) {
    Remove-Item -LiteralPath $archivePath -Force
}
Compress-Archive -LiteralPath $sourcePath -DestinationPath $archivePath -CompressionLevel Optimal
Write-Output $archivePath
