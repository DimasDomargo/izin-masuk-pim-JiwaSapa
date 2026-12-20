# JiwaSapa

Platform pemesanan jadwal dan ruang konseling psikologi non-fasyankes berbasis **PHP Native Modular**, **MySQL (InnoDB)**, **Tailwind CSS**, dan **Alpine.js**.

## Instalasi Lokal (XAMPP)
1. Clone repositori ke `C:\xampp\htdocs\jiwasapa`.
2. Salin `.env.example` menjadi `.env` dan sesuaikan pengaturan lokal Anda.
3. Jalankan **Apache** dan **MySQL** di XAMPP, buka `http://localhost/phpmyadmin`, lalu impor `database.sql` (di root repositori). Untuk data contoh, impor `docs/erd/02_data.sql` setelah `database.sql`.
4. Buka `http://localhost/jiwasapa` di browser.

## Catatan Integrasi
* **Email (PHPMailer):** pasang pustaka di `libs/PHPMailer/src/` (atau jalankan `composer require phpmailer/phpmailer` lalu salin `src/`). Tanpa pustaka ini, lupa password dan evaluasi psikolog mengembalikan HTTP 503.
* **Webhook Midtrans:** daftarkan URL notifikasi di dashboard Midtrans ke `https://<domain-publik>/jiwasapa/api/payment/webhook.php`. Midtrans tidak dapat menjangkau `localhost`, gunakan tunnel (mis. ngrok) saat uji lokal.
* **Keamanan:** setiap permintaan tulis (POST/PUT/DELETE) ke `api/` wajib membawa header `X-CSRF-Token`. Token ini diambil otomatis oleh `assets/js/core/api.js`.