# Progres Proyek JiwaSapa

Dokumen ini merangkum kondisi proyek per 21 Desember 2026: apa yang sudah dikerjakan, cara menjalankan, dan hal yang masih terbuka. Catatan audit yang lebih rinci ada di [AUDIT_KONTRADIKSI_DAN_GAP.md](AUDIT_KONTRADIKSI_DAN_GAP.md).

## 1. Ringkasan

JiwaSapa adalah platform booking sesi psikologi berbasis PHP native dengan MySQL. Frontend memakai Alpine.js dan Tailwind, sedangkan backend berupa endpoint PHP di folder `api/`.

| Area | Status |
| --- | --- |
| Fitur inti (booking, pembayaran Midtrans, jadwal psikolog, tiket bantuan, evaluasi) | Ada dan terhubung ke API |
| Login email dan daftar pasien | Berfungsi |
| Login dengan Google (OAuth) | Kode selesai, uji dari Docker belum dikonfirmasi |
| Email SMTP (tiket, E-Ticket, pengingat, lupa password) | Berfungsi dengan Gmail App Password |
| Containerisasi (web, MySQL, phpMyAdmin, volume) | Berjalan di Docker Desktop |
| Keamanan dasar (CSRF, masking kunci, webhook Midtrans) | Diterapkan, belum diuji di server publik |

## 2. Perubahan dalam sesi ini

Commit berikut berada di branch `dev`:

| Commit | Isi |
| --- | --- |
| `dca322f` | Hapus fitur artikel, perbaiki kontradiksi dan gap dari audit, tambah CSRF, webhook Midtrans, dan masking kunci rahasia |
| `36935ba` | Login Google dan klien SMTP native |
| `eaeff50` | Helper HTTP dengan cURL dan fallback stream |
| `af19271` | `env()` membaca variabel environment sistem |
| `fefda9a`, `6198b49` | Dockerfile dan docker-compose untuk web dan MySQL |
| `5f0cb37` | Port MySQL Docker menjadi 3308 karena bentrok dengan XAMPP |
| `09d48a6` | Tambah phpMyAdmin dan mount folder project ke container web |
| `65e2d71` | Variabel environment Docker menang atas `.env`, tambah smoke test |
| `103ffd9` | Tambah pengecekan infrastruktur Docker |

## 3. Cara menjalankan dengan Docker

1. Isi `DB_PASS` di `.env`. Nilai ini dipakai sebagai password root MySQL saat volume database pertama kali dibuat.
2. Jalankan:
   ```powershell
   docker compose up -d --build
   ```
3. Akses:
   - Aplikasi: `http://localhost:8080`
   - phpMyAdmin: `http://localhost:8081` (login `root`, password dari `DB_PASS`)
   - MySQL dari aplikasi lain: `localhost:3308`
4. Cek konfigurasi dan koneksi:
   ```powershell
   docker compose exec web php tests/smoke_test.php
   powershell -ExecutionPolicy Bypass -File tests\docker_check.ps1
   ```

Catatan: `DB_PASS` hanya berlaku saat volume dibuat. Jika password diganti, reset volume dengan `docker compose down -v`. Perintah ini menghapus data database Docker.

## 4. Konfigurasi penting

- `APP_URL` dan `GOOGLE_REDIRECT_URI` harus memakai host yang sama dengan cara membuka aplikasi. Untuk Docker, gunakan `http://localhost:8080`.
- Redirect URI di Google Cloud Console harus berisi `http://localhost:8080/api/auth/google.php`.
- Variabel environment dari Docker menimpa nilai di `.env`. Urutan prioritas ada di `config/env.php`.
- Email SMTP memakai Gmail App Password, bukan password akun. Akun yang dipakai harus sudah memakai verifikasi 2 langkah.
- XAMPP (`localhost/jiwasapa`) belum bisa dipakai bersamaan dengan Docker. Password MySQL XAMPP berbeda dengan `DB_PASS`, dan port 80 dijawab server lain.

## 5. Hal yang masih terbuka

**Keamanan dan data**
- Kunci sandbox Midtrans (`SB-Mid-server-…`) masih tertulis di `docs/erd/02_data.sql`, dan file itu sudah ter-track git. Perlu diputuskan apakah kunci dikosongkan atau dipertahankan untuk simulasi.
- Port web, phpMyAdmin, dan MySQL terbuka ke semua alamat jaringan (`0.0.0.0`). Perlu dipilih apakah dibatasi ke `127.0.0.1` atau dibiarkan untuk demo.

**Fungsi**
- Login Google dari `http://localhost:8080` belum dikonfirmasi berhasil setelah perbaikan terakhir.
- Simulasi pembayaran sampai email invoice terkirim ke pasien dan psikolog perlu diuji ulang. Akun psikolog contoh sudah diganti ke alamat uji.
- Webhook Midtrans belum bisa diterima di localhost. Butuh URL publik dan didaftarkan di dashboard Midtrans.

**Dokumen**
- `docs/erd/erd_jiwasapa.png` masih menampilkan tabel `artikel_cache`. Perlu diekspor ulang dari `erd_jiwasapa.drawio`.
- Kebutuhan dosen "jangan localhost" belum dipastikan. Pilihannya: akses dari perangkat lain di jaringan, server dengan domain, atau tunnel.

## 6. Pengujian

- `tests/smoke_test.php`: memeriksa prioritas environment, konfigurasi, koneksi database, kelengkapan SMTP dan Google, serta HTTP keluar. Di Docker, semua tes lulus.
- `tests/docker_check.ps1`: memeriksa container, HTTP, koneksi antar container, keamanan database, volume, image, port, dan git. Hasil terakhir: satu pengecekan gagal (kunci Midtrans di seed) dan empat peringatan (port terbuka ke jaringan dan ada commit belum di-push).
- `php -l` dan `node --check` dijalankan pada file yang diubah sebelum commit.

## 7. Langkah berikutnya

1. Putuskan nasib kunci Midtrans di seed, lalu bersihkan.
2. Putuskan apakah port dibatasi ke `127.0.0.1` atau dibuka untuk demo.
3. Konfirmasi dosen soal "jangan localhost".
4. Tes login Google dan alur booking sampai invoice dari Docker.
5. Ekspor ulang ERD.
6. Push commit ke `origin dev`.
