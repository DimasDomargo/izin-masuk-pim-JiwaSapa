# Tes infrastruktur Docker JiwaSapa: container, healthcheck, proteksi HTTP, PHP, database, volume, image, dan git.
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

function Cek-HttpTerblokir($path) {
    $code = curl.exe -s -o NUL -w "%{http_code}" "http://localhost:8080$path"
    $aman = ($code -eq '403' -or $code -eq '404')
    Cek "Akses HTTP ke $path diblokir" $aman "(HTTP $code)"
}

Write-Host "== 1. Container, Healthcheck, dan Restart Policy =="
$status = @{}
foreach ($baris in (docker compose ps --format "{{.Service}}|{{.State}}|{{.Health}}" 2>$null)) {
    $p = $baris -split '\|'
    if ($p.Count -ge 2) { $status[$p[0]] = $p }
}
foreach ($svc in 'web', 'db', 'phpmyadmin') {
    $berjalan = $status.ContainsKey($svc) -and $status[$svc][1] -eq 'running'
    Cek "Container $svc berjalan" $berjalan
    $sehat = $status.ContainsKey($svc) -and $status[$svc][2] -eq 'healthy'
    Cek "Container $svc sehat (healthcheck)" $sehat
    $cid = (docker compose ps -q $svc 2>$null)
    $restart = if ($cid) { (docker inspect $cid --format "{{.HostConfig.RestartPolicy.Name}}" 2>$null) } else { '' }
    Cek "Restart policy $svc aktif" ($restart -in @('unless-stopped', 'always')) "($restart)"
}

Write-Host "`n== 2. Web server dan phpMyAdmin =="
Cek-Http 'Web server menjawab di port 8080' 'http://localhost:8080/public/index.php'
Cek-Http 'phpMyAdmin menjawab di port 8081' 'http://localhost:8081/'

Write-Host "`n== 3. Proteksi berkas sensitif via HTTP =="
$jalurSensitif = @(
    '/.env',
    '/.env.example',
    '/.git/HEAD',
    '/.git/config',
    '/.htaccess',
    '/database.sql',
    '/docs/erd/02_data.sql',
    '/docker-compose.yml',
    '/Dockerfile',
    '/config/env.php',
    '/config/database.php',
    '/tests/smoke_test.php',
    '/scripts/backup_db.ps1',
    '/.agents/skills/jiwasapa/SKILL.md'
)
foreach ($p in $jalurSensitif) {
    Cek-HttpTerblokir $p
}

Write-Host "`n== 4. Hardening PHP dan Header HTTP =="
$headers = (curl.exe -sI http://localhost:8080/public/index.php) -join "`n"
Cek 'Header X-Powered-By disembunyikan' ($headers -notmatch '(?im)^X-Powered-By:')
Cek 'Header X-Content-Type-Options: nosniff aktif' ($headers -match '(?im)^X-Content-Type-Options:\s*nosniff')
Cek 'Header X-Frame-Options: SAMEORIGIN aktif' ($headers -match '(?im)^X-Frame-Options:\s*SAMEORIGIN')
Cek 'Versi detail Apache disembunyikan (ServerTokens Prod)' ($headers -notmatch '(?im)^Server:\s*Apache/\d')

$phpInfo = docker compose exec -T web php -r "echo ini_get('display_errors'),'|',ini_get('expose_php'),'|',ini_get('date.timezone');" 2>$null
$phpParts = ("$phpInfo").Trim() -split '\|'
if ($phpParts.Count -ge 3) {
    Cek 'PHP display_errors dimatikan' ($phpParts[0] -in @('', '0', 'Off', 'off')) "($($phpParts[0]))"
    Cek 'PHP expose_php dimatikan' ($phpParts[1] -in @('', '0', 'Off', 'off')) "($($phpParts[1]))"
    Cek 'Zona waktu container PHP Asia/Jakarta' ($phpParts[2] -eq 'Asia/Jakarta') "($($phpParts[2]))"
} else {
    Cek 'Pembacaan konfigurasi PHP container' $false
}

Write-Host "`n== 5. Koneksi & Keamanan Database (Least-Privilege) =="
docker compose exec -T web php tests/smoke_test.php *> $null
Cek 'Web bisa konek ke database (smoke test lulus)' ($LASTEXITCODE -eq 0)

docker compose exec -T db mysql -uroot -e "SELECT 1" *> $null
Cek 'Root MySQL tidak bisa masuk tanpa password' ($LASTEXITCODE -ne 0)

$dbUser = (docker compose exec -T web php -r "require 'config/env.php'; echo env('DB_USER');" 2>$null).Trim()
Cek 'Aplikasi web memakai user MySQL non-root' ($dbUser -ne '' -and $dbUser -ne 'root') "($dbUser)"

docker compose exec -T web php -r "require 'config/database.php'; try { getDB()->query('SELECT COUNT(*) FROM mysql.user'); exit(0); } catch (Throwable `$e) { exit(1); }" *> $null
Cek 'User aplikasi tidak punya akses ke tabel sistem mysql.user' ($LASTEXITCODE -ne 0)

Write-Host "`n== 6. Volume dan Backup =="
$volAda = docker volume ls --format "{{.Name}}" | Select-String -SimpleMatch 'jiwasapa_db_data'
Cek 'Volume jiwasapa_db_data ada' ([bool]$volAda)
$cidDb = (docker compose ps -q db 2>$null)
$mountDb = if ($cidDb) { docker inspect $cidDb --format '{{range .Mounts}}{{.Name}}|{{.Destination}};{{end}}' 2>$null } else { '' }
Cek 'Data MySQL disimpan di volume (/var/lib/mysql)' ($mountDb -match 'jiwasapa_db_data\|/var/lib/mysql')
$cidWeb = (docker compose ps -q web 2>$null)
$mountWeb = if ($cidWeb) { docker inspect $cidWeb --format '{{range .Mounts}}{{.Destination}};{{end}}' 2>$null } else { '' }
Cek 'Kode aplikasi di-mount ke web (/var/www/html)' ($mountWeb -match '/var/www/html')
Cek 'Skrip backup database tersedia (scripts/backup_db.ps1)' (Test-Path (Join-Path $root 'scripts\backup_db.ps1'))

Write-Host "`n== 7. Keamanan Image dan Port =="
docker run --rm --entrypoint test jiwasapa-web -f /var/www/html/.env *> $null
Cek '.env tidak ikut ke dalam image' ($LASTEXITCODE -ne 0)

$envInspect = if ($cidWeb) { (docker inspect $cidWeb --format '{{range .Config.Env}}{{println .}}{{end}}' 2>$null) -join "`n" } else { '' }
Cek 'Kredensial SMTP/OAuth/Enkripsi tidak terekspos di docker inspect' ($envInspect -notmatch '(?m)^(SMTP_PASSWORD|GOOGLE_CLIENT_SECRET|APP_ENCRYPTION_KEY|ZEGOCLOUD_SERVER_SECRET)=')

$portLines = docker compose ps --format "{{.Service}}|{{.Ports}}" 2>$null
foreach ($baris in $portLines) {
    $p = $baris -split '\|', 2
    if ($p.Count -eq 2) {
        $svc = $p[0]
        $prt = $p[1]
        if ($svc -in @('db', 'phpmyadmin')) {
            if ($prt -match '0\.0\.0\.0') {
                Peringatan "Port $svc terbuka ke jaringan luar" '(batasi ke 127.0.0.1 di docker-compose.yml / .env)'
            } else {
                Cek "Port $svc dibatasi ke localhost (127.0.0.1)" ($prt -match '127\.0\.0\.1')
            }
        } elseif ($prt -match '0\.0\.0\.0') {
            Peringatan "Port $svc terbuka ke LAN (0.0.0.0:8080)" '(siap untuk uji rekan satu jaringan; set WEB_BIND_IP=127.0.0.1 di .env jika di WiFi umum)'
        }
    }
}

Write-Host "`n== 8. Git =="
git rev-parse --is-inside-work-tree *> $null
Cek 'Folder project adalah repository git' ($LASTEXITCODE -eq 0)
$branch = git branch --show-current
Cek 'Branch dev aktif' ($branch -eq 'dev') "(sekarang: $branch)"
Cek '.env diabaikan git' ([bool](git check-ignore .env))
Cek 'Folder backups/ diabaikan git' ([bool](git check-ignore backups/test.sql))
Cek '.env tidak ter-track git' (-not (git ls-files .env))
$temuanRahasia = @(git grep -n -E 'GOCSPX-[A-Za-z0-9_-]{8,}|(SB-)?Mid-server-[A-Za-z0-9_-]{6,}' -- ':!tests/docker_check.ps1' 2>$null |
    Where-Object { $_ -notmatch 'SB-Mid-server-x+\b' })
Cek 'Tidak ada kunci rahasia di file yang di-track' ($temuanRahasia.Count -eq 0)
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
