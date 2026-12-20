# Audit Kontradiksi Dokumen & Gap Integrasi — JiwaSapa

* **Tanggal audit:** 2026-12-20
* **Cakupan:** analisis statis seluruh kode di repositori (`public/`, `api/`, `config/`, `assets/`, `docs/erd/`, `database.sql`, `migrasi_artikel.sql`, `README.md`) dibandingkan dengan *Dokumentasi Progres Teknis & Audit Kode v2.0*.
* **Metode:** membaca file, mencocokkan kunci JSON yang dibaca frontend (`res.data.*`) dengan yang dikembalikan backend, memverifikasi klaim dokumen dengan `grep` dan `diff`, serta memeriksa riwayat Git (`HEAD` = `c69941b`, branch `dev`).
* **Batasan:** belum dijalankan di Apache/MySQL/browser. Temuan runtime (misalnya perilaku SDK ZegoCloud dan Midtrans) belum diuji.

---

## 0. Status perbaikan (pembaruan 2026-12-20)

| ID | Status | Keterangan |
| :-: | :-: | :--- |
| K1 | Selesai | `assets/js/modules/jadwal.js` (kosong) dihapus. |
| K2 | Selesai | Seed artikel dihapus dari `database.sql`; `01_skema.sql` dan `database.sql` kini memuat struktur yang sama. |
| K3 | Tidak relevan | Tabel `artikel_cache` dan `migrasi_artikel.sql` dihapus bersama fitur artikel. |
| K4, K5, G8 | Selesai | Fitur artikel dihapus seluruhnya (API, beranda, footer, menu, SQL, ERD). |
| K6 | Dokumen | Admin memiliki 4 tab; sesuaikan dokumen induk. |
| K7 | Sebagian | Status kemajuan perlu dikalibrasi per modul. |
| K8 | Dokumen | Pembersihan draf bersifat *lazy*; sesuaikan kalimat di dokumen induk. |
| G1 | Menunggu | PHPMailer tetap perlu dipasang (lihat README). `status.php` kini mengecek kedua path. |
| G2 | Selesai | `api/payment/webhook.php` dengan verifikasi SHA-512 `signature_key`. Perlu didaftarkan di dashboard Midtrans. |
| G3 | Selesai | Token CSRF per sesi; `api.js` mengirim `X-CSRF-Token`; divalidasi di `config/response.php`. |
| G4 | Selesai | Kunci Midtrans di profil disamarkan; form kredensial ditambahkan di `public/profil.php`. |
| G5 | Selesai | `APP_AUTO_SEED=false` menonaktifkan akun demo. |
| G6 | Selesai | `api.js` tidak melempar exception; respons non-JSON dikembalikan sebagai `success:false`. |
| G7 | Selesai | Aksi *Tutup tiket* untuk admin. |
| G9, G10, G11, G12 | Selesai | Duplikasi `require`, kode mati, pengecekan PHPMailer, dan path README sudah diperbaiki. |
| G13 | Selesai | `jadwal.js` dan `api/reminder/` dihapus. |
| G14 | Catatan | Dokumen spesifikasi lama tetap di riwayat Git. |

Tambahan: URL Snap dan API Midtrans mengikuti `MIDTRANS_IS_PRODUCTION`.

---

## 1. Jawaban singkat atas klaim "masih full front-end"

**Klaim itu sebagian tidak tepat.** Frontend sudah terhubung ke backend:

* 9 dari 10 halaman di `public/` memanggil API lewat `JiwaApi` (`assets/js/core/api.js`). Satu-satunya halaman tanpa panggilan API adalah `public/refleksi.php`, dan itu memang disengaja (kuis dihitung 100% di browser, sesuai dokumen §6).
* Semua pasangan kunci respons yang saya periksa cocok, misalnya `res.data.psikolog` di katalog, `res.data.slots` / `res.data.ulasan` di jadwal, `res.data.booking` di e-ticket, `res.data.items` + `unread_count` di notifikasi, `res.data.artikel` di beranda, `res.data.profil` di profil, dan `res.data.checks` di panel admin.
* Tidak ditemukan sisa data mockup: tidak ada data dummy, `TODO`, `FIXME`, atau nilai harga hardcode di `public/`, `assets/`, `api/`, dan `config/`. File `assets/js/app.js` (2.418 baris, prototipe UI) sudah dihapus pada commit `c69941b`.

Namun ada **gap nyata** yang membuat aplikasi belum siap demo penuh. Gap itu lebih terkait fitur yang belum lengkap dan kualitas integrasi, bukan halaman statis. Rinciannya di bagian 3 dan 4.

---

## 2. Kontradiksi antara dokumen dan kode

| No | Bagian dokumen | Klaim dokumen | Kenyataan di kode | Dampak |
| :-: | :--- | :--- | :--- | :--- |
| K1 | §1 & tabel §1 | `assets/js/modules/jadwal.js` berstatus *Selesai* | Berkas **0 byte** dan tidak dimuat di mana pun (`head.php` hanya memuat `api.js`, `auth.js`, `ui.js`; `kuis_refleksi.js` dimuat khusus di `refleksi.php`). | Modul yang diklaim selesai ternyata kosong. Perlu diisi atau dihapus dari dokumen. |
| K2 | §3 *Sumber skema* | `docs/erd/01_skema.sql` **identik** dengan `database.sql` | Keduanya berbeda: `database.sql` baris 133–138 menambahkan `DELETE FROM artikel_cache` dan 3 `INSERT` artikel. Struktur `CREATE TABLE` (10 tabel) sama. | Impor dari dua berkas bisa menghasilkan data awal yang berbeda. |
| K3 | §3 & catatan migrasi | Kolom `kategori` dan `isi` ditambahkan oleh `migrasi_artikel.sql` | `docs/erd/01_skema.sql` baris 131–132 **sudah** memuat `kategori` dan `isi`. Migrasi hanya relevan untuk database lama. | Dokumen menggambarkan urutan yang tidak sesuai kondisi file. |
| K4 | §4.1 & §4.6 | `ensureDefaultArticles()` menyediakan **6 artikel** Kemenkes | Seed artikel berasal dari 3 sumber berbeda: `database.sql` (3 artikel), `migrasi_artikel.sql` (3 artikel yang sama, dengan `DELETE` di awal), dan `api/auth/bootstrap.php` (6 artikel lain, **hanya** jika tabel kosong). Jika impor memakai `database.sql`, tabel tidak kosong sehingga 6 artikel PHP tidak pernah tampil. | Hasil beranda bergantung pada cara impor. |
| K5 | §4.1 & §4.6 (atribusi) | Artikel ditandai sumber Kemenkes | Keenam artikel PHP memakai `sumber_url` generik `https://ayosehat.kemkes.go.id/` dan isi `ringkasan` yang ditulis sendiri, bukan hasil kutipan. | Atribusi ke Kemenkes belum terbukti. Untuk platform psikologi, ini perlu diperbaiki sebelum rilis. |
| K6 | §5.2 *Portal Admin* | Dashboard memiliki **3 tab** (`#sistem`, `#transaksi`, `#tiket`) | Ada **4 tab**: `sistem` ([admin.php:97](../public/admin.php)), `psikolog` ([admin.php:107](../public/admin.php)), `transaksi` ([admin.php:144](../public/admin.php)), `tiket` ([admin.php:168](../public/admin.php)). Menu navbar juga memakai `#psikolog`. | Dokumen kurang satu tab. Tab *Psikolog* (form buat akun psikolog baru) tidak tercatat. |
| K7 | §1 *Status Proyek* | ~90% siap demo/UAT; *End-to-End Fitur Inti Selesai* | Email (PHPMailer kosong), webhook Midtrans, dan form kredensial Midtrans di profil belum ada (lihat G1, G3, G4). Ruang sesi bergantung pada kredensial ZegoCloud yang belum tentu terisi. | Persentase kemajuan terlalu optimistis. Sebaiknya dinyatakan per modul. |
| K8 | §7.1 | Draf `pending` "otomatis kedaluwarsa setelah 15 menit" | Pembersihan berjalan *lazy*: hanya saat endpoint tertentu dipanggil (`create`, `jadwal`, `agenda`, `snap_token`, dan lainnya, lihat [helpers.php:35](../config/helpers.php)). Tidak ada proses terjadwal. | Kata "otomatis" menyesatkan. Slot bisa tetap terkunci sampai ada request berikutnya. Dokumen §2 sudah menyebut lazy-cron, jadi cukup disamakan. |
| K9 | §1 *Lingkup Audit* | 104 file non-`.git` | Ada 104 file di disk (termasuk `.env` dan `.agents/`, yang diabaikan Git), tetapi hanya 101 file yang ter-*track* Git. | Angka benar hanya jika menghitung file yang diabaikan. Perlu dijelaskan. |

**Catatan:** klaim dokumen yang sudah **akurat** (sudah diverifikasi): jumlah 37 file API di 11 domain, 7 file config, 10 tabel InnoDB, 392 slot (28 hari × 14 jam), konstanta quiz GAD-7/PHQ-9/PSS-10 termasuk pembalikan skor `[3,4,6,7]` dan krisis `answers[8]`, endpoint sandbox Midtrans, pesan 503 pada lupa password dan evaluasi, `Reply-To` dan timeout 5 detik di mailer, `FOR UPDATE` pada pemesanan, dan anonimisasi.

---

## 3. Gap fungsional dan integrasi (kekurangan nyata)

Prioritas: **Tinggi** = memblokir fitur inti atau berisiko keamanan/uang; **Sedang** = fitur berjalan tetapi tidak lengkap atau rawan; **Rendah** = kebersihan kode dan dokumentasi.

| ID | Prioritas | Area | Temuan (bukti) | Rekomendasi |
| :-: | :-: | :--- | :--- | :--- |
| G1 | **Tinggi** | Email | `libs/PHPMailer/` hanya berisi `README.MD`. Akibatnya [lupa_password.php:36-37](../api/auth/lupa_password.php) mengembalikan 503 dan [send_evaluasi.php:40-41](../api/session/send_evaluasi.php) juga 503. Dua alur utama bergantung pada email. | Pasang PHPMailer (Composer atau salin `src/`), lalu uji keempat skenario email di dokumen §9. |
| G2 | **Tinggi** | Pembayaran | Tidak ada `api/payment/webhook.php` (tidak ada hasil pencarian `webhook`/`signature_key`). Status lunas hanya berubah lewat klik manual ke `cek_status.php`. Cleanup [helpers.php:35](../config/helpers.php) menghapus draf `pending` setelah 15 menit. | Jika pasien membayar setelah draf terhapus, tidak ada jalur otomatis untuk merekonsiliasi. Ini risiko uang nyata. Verifikasi dulu alurnya, lalu buat webhook dengan verifikasi `SHA-512 signature_key`. |
| G3 | **Tinggi** | Keamanan | Tidak ada token CSRF (tidak ada hasil pencarian `csrf`). Endpoint menerima `$_POST` sebagai *fallback* ([response.php](../config/response.php)). Cookie `SameSite=Lax` mengurangi risiko, tetapi tidak menghilangkannya. | Tambahkan token CSRF di sesi, kirim lewat header `X-CSRF-Token` dari `api.js`, dan validasi di `response.php`. |
| G4 | **Sedang** | Midtrans per psikolog | `public/profil.php` tidak punya input `midtrans_server_key` / `midtrans_client_key`, padahal backend menerimanya ([psikolog/profil.php](../api/psikolog/profil.php)). Selain itu, `GET` profil mengembalikan `midtrans_server_key` apa adanya ke browser ([auth/profile.php:17](../api/auth/profile.php)), dan kunci itu tersimpan sebagai teks biasa di tabel `profil_psikolog`. | Tambahkan bagian kredensial dengan masking. Pertimbangkan enkripsi kunci memakai `APP_ENCRYPTION_KEY`, dan jangan kembalikan kunci penuh ke klien. |
| G5 | **Sedang** | Akun demo | `ensureDefaultPsikolog()` membuat 5 psikolog dengan sandi tetap `psikolog123` ([bootstrap.php:189](../api/auth/bootstrap.php)). Fungsi ini dipanggil oleh endpoint publik katalog ([katalog.php:22](../api/psikolog/katalog.php)) setiap kali tabel psikolog lengkap masih kosong. `.env.example` tidak memiliki `APP_AUTO_SEED`. | Tambahkan `APP_AUTO_SEED=false` untuk produksi, dan ganti sandi default. |
| G6 | **Sedang** | Penanganan error UI | Dari 9 halaman yang memanggil API, 6 tidak punya `try/catch` di sekitar pemanggilannya (`admin.php`, `eticket.php`, `informasi.php`, `jadwal.php` dengan 15 `await`, `profil.php`, `ruang_sesi.php`). [api.js:11](../assets/js/core/api.js) memanggil `res.json()` tanpa memeriksa status HTTP, sehingga respons HTML dari error PHP akan memicu exception yang tidak tertangani. | Tambahkan pemeriksaan status dan `try/catch` terpusat, lalu tampilkan pesan `Swal` saat gagal. |
| G7 | **Sedang** | Tiket bantuan | Enum `closed` ada di database, tetapi tidak ada aksi tutup tiket di [tiket/index.php](../api/tiket/index.php) maupun tombol di admin. | Tambahkan aksi `close_ticket` dan tombol *Tutup Tiket*. |
| G8 | **Sedang** | Konten artikel | Lihat K4 dan K5. | Satukan sumber seed menjadi satu, dan ganti atribusi generik dengan sumber yang benar-benar dikutip. |
| G9 | **Rendah** | Kode duplikat | [status.php:4 dan :8](../api/admin/status.php) memuat `database.php` dua kali. | Hapus baris 8. |
| G10 | **Rendah** | Kode mati | [send_evaluasi.php](../api/session/send_evaluasi.php) memiliki ternary untuk kondisi `!$mailRes['sent']` yang sudah dikembalikan lebih awal sebagai 503. | Sederhanakan menjadi string statis. |
| G11 | **Rendah** | Health-check email | [status.php:15](../api/admin/status.php) hanya mengecek `libs/PHPMailer/PHPMailer.php`, sedangkan [mailer.php:10](../config/mailer.php) juga menerima `libs/PHPMailer/src/`. | Samakan logika pengecekan. |
| G12 | **Rendah** | Dokumentasi | [README.md:8](../README.md) menyebut `docs/erd/database.sql`, padahal berkas itu tidak ada. Jalur yang benar adalah `database.sql` atau `docs/erd/01_skema.sql`. | Perbaiki path. |
| G13 | **Rendah** | Berkas & folder kosong | `assets/js/modules/jadwal.js` (0 byte, lihat K1). Folder `api/reminder/`, `assets/uploads/`, `assets/img/avatars/`, dan `assets/img/illustrations/` hanya berisi `.gitkeep`. | Isi atau hapus. Hapus `api/reminder/` jika lazy-cron dipakai. |
| G14 | **Rendah** | Riwayat dokumen | Commit `c69941b` menghapus `docs/spesifikasi_produk_fitur_arsitektur_sistem_jiwasapa.md` (700 baris). | Pastikan dokumen v2.0 ini menggantikannya secara sadar, dan simpan referensi di tempat yang jelas. |

---

## 4. Rencana perbaikan yang diusulkan (belum dieksekusi)

**Tahap 1 — Koreksi cepat (tanpa risiko perilaku):**
1. Perbaiki K1 (isi atau hapus `jadwal.js`), K2 (samakan `database.sql` dan `01_skema.sql`), K3, K6, dan K8 pada dokumen.
2. Kerjakan G9, G10, G11, G12, dan G13.

**Tahap 2 — Fungsi yang hilang:**
3. Pasang PHPMailer (G1) dan uji empat skenario email.
4. Tambahkan form Midtrans di profil psikolog dengan masking dan rencana enkripsi (G4).
5. Tambahkan aksi tutup tiket (G7).
6. Tambahkan `APP_AUTO_SEED` dan ganti sandi demo (G5).

**Tahap 3 — Keamanan dan pembayaran:**
7. Tambahkan webhook Midtrans dengan verifikasi `signature_key`, dan rekonsiliasi pembayaran yang datang setelah draf kedaluwarsa (G2).
8. Tambahkan token CSRF (G3).
9. Standarkan penanganan error di `api.js` dan halaman (G6).

**Tahap 4 — Konten dan uji:**
10. Satukan seed artikel dan perbaiki atribusi (K4, K5, G8).
11. Jalankan uji konkurensi pada `create.php` dan `reschedule.php` (dokumen §9.3).

---

## 5. Keterbatasan audit

* Analisis ini statis. Belum dijalankan di Apache, MySQL, atau browser, sehingga belum ada bukti runtime.
* Berkas `.env` tidak dibaca isinya, hanya keberadaannya dan daftar kunci di `.env.example`.
* Perilaku ZegoCloud dan Midtrans Sandbox belum diuji dengan kredensial nyata.
