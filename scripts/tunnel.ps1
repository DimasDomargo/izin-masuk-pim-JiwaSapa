# Helper menyalakan, melihat URL, atau mematikan Cloudflare Quick Tunnel untuk Docker JiwaSapa.
# Cara pakai:
#   powershell -ExecutionPolicy Bypass -File scripts\tunnel.ps1 start
#   powershell -ExecutionPolicy Bypass -File scripts\tunnel.ps1 url
#   powershell -ExecutionPolicy Bypass -File scripts\tunnel.ps1 stop

param(
    [ValidateSet('start', 'url', 'stop')]
    [string]$Aksi = 'start'
)

$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

if ($Aksi -eq 'stop') {
    docker compose --profile tunnel stop tunnel
    Write-Host "[OK] Tunnel dimatikan."
    exit 0
}

if ($Aksi -eq 'start') {
    docker compose --profile tunnel up -d tunnel
    Start-Sleep -Seconds 5
}

$log = docker compose logs tunnel 2>&1 | Out-String
$m = [regex]::Matches($log, 'https://[a-z0-9-]+\.trycloudflare\.com')
if ($m.Count -gt 0) {
    $url = $m[$m.Count - 1].Value
    Write-Host ""
    Write-Host "URL Publik JiwaSapa (HTTPS):"
    Write-Host "  $url"
    Write-Host ""
    Write-Host "Matikan tunnel jika sudah selesai:"
    Write-Host "  powershell -ExecutionPolicy Bypass -File scripts\tunnel.ps1 stop"
} else {
    Write-Host "URL belum muncul di log. Jalankan ulang dengan parameter 'url' setelah beberapa detik."
}
