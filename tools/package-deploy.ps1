$ErrorActionPreference = 'Stop'
$project = Split-Path -Parent $PSScriptRoot
Push-Location $project
try {
    New-Item -ItemType Directory -Force -Path 'output/deploy' | Out-Null
    # Hanya berkas yang tidak diabaikan git: tanpa vendor, .env, unggahan, dan log.
    $files = git ls-files --cached --others --exclude-standard -- backend assets
    if ($LASTEXITCODE -ne 0 -or !$files) { throw 'Daftar berkas tidak dapat dibaca.' }
    $list = Join-Path $project 'output/deploy/files.txt'
    [IO.File]::WriteAllText($list, ($files -join "`n") + "`n")
    & "$env:SystemRoot\System32\tar.exe" -czf 'output/deploy/pasarin-deploy.tar.gz' -T $list
    if ($LASTEXITCODE -ne 0) { throw 'Paket gagal dibuat.' }
    Remove-Item -LiteralPath $list
    Write-Host 'Paket siap: output/deploy/pasarin-deploy.tar.gz'
} finally {
    Pop-Location
}
