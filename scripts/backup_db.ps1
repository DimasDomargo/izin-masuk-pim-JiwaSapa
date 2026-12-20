# Skrip backup database MySQL Docker JiwaSapa (UTF-8 murni via mysqldump di dalam container).
# Cara pakai backup:
#   powershell -ExecutionPolicy Bypass -File scripts\backup_db.ps1
# Cara restore dari hasil backup:
#   Get-Content -Raw backups\<nama_file>.sql | docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot jiwasapa'

param(
    [string]$OutDir = ""
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

if ([string]::IsNullOrWhiteSpace($OutDir)) {
    $OutDir = Join-Path $root 'backups'
}
if (-not (Test-Path $OutDir)) {
    New-Item -ItemType Directory -Path $OutDir | Out-Null
}

$stamp   = Get-Date -Format 'yyyyMMdd_HHmmss'
$outFile = Join-Path $OutDir "jiwasapa_$stamp.sql"
$tmpPath = "/tmp/jiwasapa_$stamp.sql"

Write-Host "Membuat backup database jiwasapa..."
docker compose exec -T db sh -c "MYSQL_PWD=`"`$MYSQL_ROOT_PASSWORD`" mysqldump -uroot --single-transaction --routines --triggers --default-character-set=utf8mb4 --result-file=$tmpPath jiwasapa"
if ($LASTEXITCODE -ne 0) {
    Write-Error "Gagal menjalankan mysqldump di container db."
    exit 1
}

try {
    docker compose cp "db:$tmpPath" $outFile | Out-Null
    if ($LASTEXITCODE -ne 0 -or -not (Test-Path $outFile)) {
        Write-Error "Gagal menyalin berkas hasil backup dari container."
        exit 1
    }
} finally {
    docker compose exec -T db rm -f $tmpPath *> $null
}

$info = Get-Item $outFile
$tail = Get-Content $outFile -Tail 5 | Out-String
if ($info.Length -lt 100 -or $tail -notmatch 'Dump completed') {
    Write-Error "Berkas backup tampak tidak lengkap: $outFile"
    exit 1
}

$kb = [math]::Round($info.Length / 1KB, 1)
Write-Host "[OK] Backup berhasil disimpan: $outFile ($kb KB)"
