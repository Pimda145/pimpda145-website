# Checklist Produksi — PIMPDA 145

Checklist ini diisi **per server** sebelum deployment pertama ke
server tersebut. Nilai hosting/domain di bawah ini adalah placeholder
yang wajib diisi setelah U-015 diputuskan — jangan isi dengan nama
atau angka karangan.

Status: **BELUM TERISI** (tidak ada server produksi/staging saat
dokumen ini ditulis).

## 1. Server & domain (diisi setelah U-015)

| Item | Nilai (diisi saat server ada) |
|---|---|
| Provider hosting | ____________________ |
| Domain produksi | ____________________ |
| Domain staging | ____________________ |
| Alamat IP / panel server | ____________________ |
| Pemilik akun hosting | ____________________ |
| Biaya & masa aktif layanan | ____________________ |

## 2. Lingkungan runtime (wajib cocok)

| Item | Syarat | Cara periksa |
|---|---|---|
| PHP | 8.2 atau 8.3 (saat ini teruji 8.3.6) | `php -v` |
| Ekstensi PHP | mbstring, xml, curl, zip, sqlite3, mysql, bcmath, intl, gd | `php -m` |
| Composer | 2.x | `composer --version` |
| MySQL/MariaDB | 8.0 (saat ini teruji 8.0.46) | `mysql --version` |
| Node/npm | Hanya bila build aset Vite dijalankan di server (saat ini aset CSS sudah ter-commit di `public/css/app.css`) | `node -v` |
| HTTPS | Aktif, sertifikat valid, redirect HTTP → HTTPS | Buka `http://<domain>` → harus redirect ke HTTPS |
| `expose_php` | `Off` (saat ini di VM dev masih `On` — `X-Powered-By` terekspos) | `php -i \| grep expose_php` |

## 3. Konfigurasi `.env` produksi (wajib)

Salin dari `.env.example`, lalu isi dari secret management — **jangan**
salin `.env` dev/laptop.

| Kunci | Nilai produksi |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` (di `.env` dev VM saat ini `true` — hanya untuk dev lokal; bila `true` di produksi, halaman error membocorkan stack trace) |
| `APP_URL` | `https://<domain-produksi>` |
| `APP_KEY` | Dibangkitkan di server (`php artisan key:generate`) |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` / `DB_PORT` | Sesuai database service (U-015) |
| `DB_DATABASE` | Nama database produksi |
| `DB_USERNAME` | User database khusus aplikasi (least privilege — §4) |
| `DB_PASSWORD` | Dari secret management (panjang, acak, tidak di-commit) |
| `SESSION_DRIVER` | `database` |
| `SESSION_SECURE_COOKIE` | `true` (wajib — cookie hanya lewat HTTPS) |
| `SESSION_LIFETIME` | `120` |
| `CACHE_STORE` | `database` |
| `QUEUE_CONNECTION` | `database` |
| `MAIL_MAILER` | `log` (pengiriman email eksternal belum diputuskan — U-013) |
| `LOG_LEVEL` | `error` di produksi (bukan `debug`) |

Verifikasi setelah deploy: `php artisan config:show` tidak menampilkan
kredensial; `grep -r "DB_PASSWORD" storage/logs/` kosong.

## 4. Database least privilege

1. Buat user database khusus aplikasi — **jangan** pakai `root`.
2. Beri hak hanya pada database aplikasi:
   `GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES
   ON <db>.* TO '<user>'@'<host>';`
   (tanpa `DROP`, `GRANT OPTION`, atau akses ke database lain.)
3. Migrasi dijalankan dengan user ini (`php artisan migrate --force`).
   Bila migrasi butuh hak lebih, jalankan migrasi dengan user khusus
   lalu kembalikan ke user aplikasi.
4. Backup memakai user baca (atau user aplikasi) — jangan pakai `root`
   bila ada user backup khusus.

## 5. Admin pertama

1. Jalankan di **terminal interaktif** server (SSH):
   `php artisan pimpda145:create-admin`
2. Perintah ini **tidak bisa** dijalankan non-interaktif (piped/script):
   Laravel Prompts menolak input non-TTY
   (`NonInteractiveValidationException`) — ini perilaku yang disengaja,
   bukan bug: password tidak boleh lewat argumen CLI (bocor ke riwayat
   shell / daftar proses).
3. Isi nama lengkap dan password (minimal 8 karakter) saat diminta.
4. NBDTS pertama yang dialokasikan adalah `1.145`; akun berstatus
   menunggu aktivasi dan **wajib ganti password saat login pertama**.
5. Jangan membuat akun Admin lewat seeder, file, atau hard-code.

Alur ini sudah terbukti jalan: pemilik proyek membuat Admin `1.145`
di laptopnya (XAMPP) dengan perintah yang sama, dan login pertama
berhasil 2026-12-03.

## 6. File & storage

| Item | Syarat |
|---|---|
| File privat | `storage/app/private/` — tidak tersaji lewat HTTP (terverifikasi: URL publik mengembalikan 403) |
| Izin direktori | `storage/` dan `bootstrap/cache/` dapat ditulis web server; kode aplikasi read-only bila memungkinkan |
| Backup file privat | Termasuk dalam backup penuh (ZIP) — lihat `docs/admin/ADMIN-GUIDE.md` §7 |
| Upload | Validasi jenis/ukuran/isi di backend (sudah ada — `FileService`) |

## 7. Keamanan (verifikasi sebelum go-live)

| Item | Syarat | Status |
|---|---|---|
| Header keamanan | `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy` — via middleware `SecurityHeaders` (terverifikasi di smoke test Tahap 11) | OK |
| CSP | **Belum** diterapkan — layout masih memakai inline `onclick`; terapkan setelah handler inline dipindah ke file JS | Tertunda |
| CSRF | Aktif di semua form/API sesi (terverifikasi: logout tanpa token 419) | OK |
| Rate limit login | 5 percobaan/menit per NBDTS+IP | OK |
| Penguncian akun otomatis | **Belum aktif** — N-006 belum diputuskan; hanya rate limit + kunci manual Admin | Tertunda |
| Kanal token reset | **Belum diputuskan** — N-007; saat ini Admin menerbitkan password sementara | Tertunda |
| `APP_DEBUG` | `false` | Wajib periksa |
| `expose_php` | `Off` | Wajib periksa |
| Secret di repo | Tidak ada (`.env` tidak ter-commit; `composer audit` tanpa advisory) | OK |
| Ekspor sensitif | Hanya dengan permission `report.export.sensitive`, diaudit | OK |

## 8. Scheduler / queue

Saat ini **tidak ada** job terjadwal atau job antrean di kode
(`routes/console.php` hanya berisi perintah `inspire`; tidak ada
`dispatch()`/`ShouldQueue` di `app/`). Maka:

- Tidak ada cron `schedule:run` atau worker `queue:work` yang wajib
  berjalan untuk rilis ini.
- Bila job/scheduler ditambahkan di perubahan berikutnya, tambahkan
  cron `* * * * * php artisan schedule:run` dan worker
  `php artisan queue:work --daemon` (supervisor/systemd), lalu
  perbarui checklist ini.

## 9. Backup & monitoring (produksi)

| Item | Syarat |
|---|---|
| Backup database | Terjadwal (frekuensi diputuskan bersama U-015 — lihat `docs/deployment/TRAINING-MAINTENANCE.md`); lokasi di luar server aplikasi |
| Backup file privat | Termasuk dalam backup penuh |
| Restore drill | Berkala di lingkungan uji (prosedur di `docs/admin/ADMIN-GUIDE.md` §7); terakhir terverifikasi di dev Tahap 11: 59 tabel cocok |
| Monitoring error/log | Pantau `storage/logs/laravel.log` + log web server; tanpa membuka data sensitif anggota |
| RPO / RTO | **Belum diputuskan** — menunggu U-015 |

## 10. Tanda tangan checklist

| Peran | Nama | Tanggal | Catatan |
|---|---|---|---|
| Pelaksana deployment | | | |
| Pemilik proyek (persetujuan go-live) | | | Keputusan go-live eksplisit, terpisah dari persetujuan Tahap 11 |
