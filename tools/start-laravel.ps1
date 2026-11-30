$ErrorActionPreference = 'Stop'
$project = Split-Path -Parent $PSScriptRoot
$runtime = Join-Path $project '.pasarin-runtime'
$ini = Join-Path $runtime 'mysql.ini'

if (Test-Path -LiteralPath $ini -PathType Leaf) {
    $mysql = Get-ChildItem -LiteralPath $runtime -Directory -Filter 'mysql-*-winx64' |
        Select-Object -First 1
    if (!$mysql) { throw 'MySQL lokal PASARIN belum tersedia.' }
    $server = Join-Path $mysql.FullName 'bin/mysqld.exe'
    $listeners = @(Get-NetTCPConnection -State Listen -LocalPort 3307 -ErrorAction SilentlyContinue)
    if ($listeners.Count) {
        $listenerPid = $listeners[0].OwningProcess
        if ((Get-Process -Id $listenerPid).Path -ne $server) {
            throw 'Port 3307 sedang digunakan proses lain.'
        }
    } else {
        $process = Start-Process -FilePath $server -ArgumentList "--defaults-file=`"$ini`"" -WindowStyle Hidden -PassThru
        for ($attempt = 0; $attempt -lt 30; $attempt++) {
            if ($process.HasExited) { throw 'MySQL keluar saat dinyalakan. Periksa .pasarin-runtime/mysql-error.log.' }
            if (Get-NetTCPConnection -State Listen -LocalPort 3307 -ErrorAction SilentlyContinue) {
                break
            }
            Start-Sleep -Milliseconds 400
        }
        if (!(Get-NetTCPConnection -State Listen -LocalPort 3307 -ErrorAction SilentlyContinue)) {
            throw 'MySQL belum siap di port 3307.'
        }
    }
}

$publicAssets = Join-Path $project 'backend/public/assets'
if (!(Test-Path -LiteralPath $publicAssets)) {
    New-Item -ItemType Junction -Path $publicAssets -Target (Join-Path $project 'assets') | Out-Null
}


Push-Location (Join-Path $project 'backend')
try {
    php artisan serve --host=127.0.0.1 --port=8000 --tries=1
    exit $LASTEXITCODE
} finally {
    Pop-Location
}
