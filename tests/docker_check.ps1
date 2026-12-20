# Tes infrastruktur Docker JiwaSapa: container, database, phpMyAdmin, volume, keamanan, dan git.
# Jalankan dari folder project:
#   powershell -ExecutionPolicy Bypass -File tests\docker_check.ps1
# Hasil: [OK] lulus, [GAGAL] wajib diperbaiki, [PERINGATAN] perlu diperhatikan.

$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

$script:gagal = 0
$script:peringatan = 0

function Cek($nama, $lulus, $detail = '') {
    if ($lulus) { Write-Host "[OK]   $nama $detail" }
    else { $script:gagal++; Write-Host "[GAGAL] $nama $detail" }
}

function Peringatan($nama, $detail = '') {
    $script:peringatan++
    Write-Host "[PERINGATAN] $nama $detail"
}

function Cek-Http($nama, $url) {
    try {
        $r = Invoke-WebRequest -Uri $url -UseBasicParsing -TimeoutSec 10
        Cek $nama ($r.StatusCode -eq 200) "(HTTP $($r.StatusCode))"
    } catch {
        Cek $nama $false $_.Exception.Message
    }
}

Write-Host "== 1. Container =="
$status = @{}
foreach ($baris in (docker compose ps --format "{{.Service}}|{{.State}}|{{.Health}}" 2>$null)) {
    $p = $baris -split '\|'
    if ($p.Count -ge 2) { $status[$p[0]] = $p }
}
foreach ($svc in 'web', 'db', 'phpmyadmin') {
    $berjalan = $status.ContainsKey($svc) -and $status[$svc][1] -eq 'running'
    Cek "Container $svc berjalan" $berjalan
}
Cek 'Container db sehat (healthcheck)' ($status.ContainsKey('db') -and $status['db'][2] -eq 'healthy')

Write-Host "`n== 2. Web server dan phpMyAdmin =="
Cek-Http 'Web server menjawab di port 8080' 'http://localhost:8080/public/index.php'
Cek-Http 'phpMyAdmin menjawab di port 8081' 'http://localhost:8081/'

Write-Host "`n== 3. Koneksi web ke database (antar container) =="
docker compose exec -T web php tests/smoke_test.php *> $null
Cek 'Web bisa konek ke database (smoke test lulus)' ($LASTEXITCODE -eq 0)

Write-Host "`n== 4. Keamanan database =="
docker compose exec -T db mysql -uroot -e "SELECT 1" *> $null
Cek 'Root MySQL tidak bisa masuk tanpa password' ($LASTEXITCODE -ne 0)

Write-Host "`n== 5. Volume =="
$volAda = docker volume ls --format "{{.Name}}" | Select-String -SimpleMatch 'jiwasapa_db_data'
Cek 'Volume jiwasapa_db_data ada' ([bool]$volAda)
$mountDb = docker inspect jiwasapa-db-1 --format '{{range .Mounts}}{{.Name}}|{{.Destination}};{{end}}' 2>$null
Cek 'Data MySQL disimpan di volume (/var/lib/mysql)' ($mountDb -match 'jiwasapa_db_data\|/var/lib/mysql')
$mountWeb = docker inspect jiwasapa-web-1 --format '{{range .Mounts}}{{.Destination}};{{end}}' 2>$null
Cek 'Kode aplikasi di-mount ke web (/var/www/html)' ($mountWeb -match '/var/www/html')

Write-Host "`n== 6. Keamanan image dan port =="
docker run --rm --entrypoint test jiwasapa-web -f /var/www/html/.env *> $null
Cek '.env tidak ikut ke dalam image' ($LASTEXITCODE -ne 0)

$portLines = docker compose ps --format "{{.Service}}|{{.Ports}}" 2>$null
foreach ($baris in $portLines) {
    $p = $baris -split '\|', 2
    if ($p.Count -eq 2 -and $p[1] -match '0\.0\.0\.0') {
        Peringatan "Port $($p[0]) bisa diakses dari jaringan lain" '(ubah ke 127.0.0.1:port:port di docker-compose.yml jika tidak perlu)'
    }
}

Write-Host "`n== 7. Git =="
git rev-parse --is-inside-work-tree *> $null
Cek 'Folder project adalah repository git' ($LASTEXITCODE -eq 0)
$branch = git branch --show-current
Cek 'Branch dev aktif' ($branch -eq 'dev') "(sekarang: $branch)"
Cek '.env diabaikan git' ([bool](git check-ignore .env))
Cek '.env tidak ter-track git' (-not (git ls-files .env))
git grep -q -E 'GOCSPX-|SB-Mid-server-' *> $null
Cek 'Tidak ada kunci rahasia di file yang di-track' ($LASTEXITCODE -ne 0)
$belum = git status --porcelain
if ($belum) { Peringatan 'Ada perubahan belum di-commit' "($(@($belum).Count) berkas)" }
else { Cek 'Tidak ada perubahan belum di-commit' $true }
$ahead = [int](git rev-list --count origin/dev..dev 2>$null)
if ($ahead -gt 0) { Peringatan 'Ada commit belum di-push' "($ahead commit, jalankan git push origin dev)" }
else { Cek 'Semua commit sudah di-push ke origin/dev' $true }

Write-Host ""
if ($script:gagal -eq 0) { Write-Host "Semua pengecekan wajib lulus. Peringatan: $script:peringatan" }
else { Write-Host "$script:gagal pengecekan gagal. Peringatan: $script:peringatan" }
exit ([int]($script:gagal -gt 0))
