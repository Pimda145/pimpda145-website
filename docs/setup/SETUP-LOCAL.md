# Panduan Setup Lokal — PIMPDA 145 (Tahap 04)

Dokumen ini menjelaskan cara menyiapkan lingkungan pengembangan lokal untuk
aplikasi PIMPDA 145 (Laravel 13, PHP 8.3, MySQL 8.0). Berlaku untuk mesin
pengembangan dan VM ini. **Jangan** gunakan langkah di sini untuk server
produksi tanpa penyesuaian (lihat §7).

> Catatan lingkungan VM ini: instalasi sistem via `apt` (PHP, Composer,
> MySQL) berada di luar `~/workspace` sehingga **hilang bila VM di-restart/
> diganti**. File proyek di `~/workspace/pimpda145/website/` (termasuk
> `vendor/` dan `.env` lokal) bertahan. Bila `php`/`mysql` tiba-tiba tidak
> ditemukan, ulangi §1 lalu §2–§3.

## 1. Prasyarat

| Kebutuhan | Versi yang dipakai | Keterangan |
|---|---|---|
| PHP | **8.3.6** (Ubuntu 24.04) | D-020 menetapkan PHP 8.2; repo resmi Ubuntu 24.04 hanya menyediakan PHP 8.3. Laravel 13 membutuhkan `^8.2`, jadi 8.3 memenuhi syarat (adaptasi terdokumentasi, lihat laporan Tahap 04). |
| Composer | 2.7.1 | |
| MySQL | 8.0.46 | Database dev & test |
| Node.js / npm | 24.22.1 / 10.9.4 | Sudah tersedia di VM; dipakai Vite (bukan scope Tahap 04) |
| Git | 2.43.0 | |
| Ekstensi PHP | mbstring, xml, curl, zip, sqlite3, mysql, bcmath, intl, gd | Wajib untuk Laravel + test SQLite |

Instalasi di Ubuntu 24.04 (butuh akses root/sudo):

```bash
export DEBIAN_FRONTEND=noninteractive
sudo apt-get update
sudo apt-get install -y php8.3 php8.3-cli php8.3-mbstring php8.3-xml \
  php8.3-curl php8.3-zip php8.3-sqlite3 php8.3-mysql php8.3-bcmath \
  php8.3-intl php8.3-gd composer mysql-server unzip sqlite3 git
php -v            # PHP 8.3.x
composer --version
mysql --version   # 8.0.x
```

## 2. Database lokal

MySQL di VM ini tidak otomatis jalan setelah instalasi (`policy-rc.d`
menolak start service). Jalankan manual:

```bash
mysqld --user=mysql --daemonize
mysql -u root -e "SELECT VERSION();"
```

Buat database dan user aplikasi. **Hasilkan password acak baru** (jangan
pakai contoh di bawah) dan simpan hanya di `.env` lokal — jangan commit,
jangan tulis di laporan:

```bash
DB_PASS="$(openssl rand -base64 24)"
mysql -u root <<SQL
CREATE DATABASE IF NOT EXISTS pimpda145_dev CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS pimpda145_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'pimpda145'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON pimpda145_dev.* TO 'pimpda145'@'localhost';
GRANT ALL PRIVILEGES ON pimpda145_test.* TO 'pimpda145'@'localhost';
FLUSH PRIVILEGES;
SQL
```

> `pimpda145_dev` = database pengembangan, `pimpda145_test` = database uji
> MySQL (khusus uji konkurensi NBDTS, §5). Keduanya **bukan** produksi.

## 3. Aplikasi

```bash
cd ~/workspace/pimpda145/website
composer install
cp .env.example .env
php artisan key:generate
```

Isi `.env` (contoh; sesuaikan password dari §2):

```
APP_NAME="PIMPDA 145"
APP_ENV=local
APP_URL=http://localhost:8000
APP_LOCALE=id
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pimpda145_dev
DB_USERNAME=pimpda145
DB_PASSWORD=<password dari §2>

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
MAIL_MAILER=log
```

`.env` **tidak di-commit** (ada di `.gitignore`). `.env.example` berisi
template tanpa kredensial nyata.

## 4. Migrasi & seeder

```bash
# Migrasi + seeder data referensi (15 klasifikasi, 47 permission,
# 192 level_permissions, 8 system_settings, counter NBDTS).
php artisan migrate:fresh --seed

# Periksa status:
php artisan migrate:status
php artisan tinker --execute="echo \App\Models\MemberLevel::count();"
```

Seeder **tidak** membuat akun anggota/Admin. Admin awal hanya dibuat lewat
perintah Artisan (§6).

### Rollback migrasi

```bash
php artisan migrate:rollback            # mundur 1 batch
php artisan migrate:rollback --step=2   # mundur 2 batch
php artisan migrate:fresh --seed        # HANYA dev/test: hapus & bangun ulang
```

`migrate:fresh` **dilarang** di database produksi (menghapus semua data).
Untuk produksi, rollback memakai `migrate:rollback` per batch dan backup
database terlebih dahulu (lihat §7).

## 5. Menjalankan tes

Test default memakai **SQLite `:memory:`** (lihat `phpunit.xml`) sehingga
bisa jalan tanpa MySQL:

```bash
php artisan test                        # semua test kecuali grup mysql
php artisan test --filter=AuthTest      # satu file
```

Uji konkurensi NBDTS memakai **MySQL sungguhan** (`pimpda145_test`) karena
`SELECT ... FOR UPDATE` tidak dapat diuji maknanya di SQLite:

```bash
PIMPDA145_MYSQL_TEST=1 \
PIMPDA145_TEST_DB_PASSWORD='<password dari §2>' \
php artisan test --group=mysql
```

Tanpa variabel di atas, test grup `mysql` di-skip (tercatat sebagai
*skipped*, bukan lulus).

## 6. Membuat Admin awal

Tidak ada kredensial Admin hard-coded. Admin pertama dibuat interaktif
(password diminta tersembunyi, tidak dicetak/dilog):

```bash
php artisan pimpda145:create-admin
# Nama lengkap Admin awal: ...
# Password Admin awal (minimal 8 karakter, tidak tampil di layar): ...
# Ulangi password: ...
# → NBDTS 1.145 dialokasikan; status pending_activation;
#   Admin wajib ganti password saat login pertama.
```

## 7. Menjalankan aplikasi

```bash
php artisan serve --port=8000 --host=127.0.0.1
# Buka http://127.0.0.1:8000
```

Rute utama Tahap 04: `/` (beranda), `/login`, `/lupa-password`,
`/reset-password/{token}`, `/ganti-password`, `/dashboard`, dan API
`/api/v1/*` (lihat `docs/architecture/API-CONTRACTS.md`).

### Verifikasi file privat tidak dapat diakses publik

File di `storage/app/private` tidak boleh tersaji lewat HTTP. Verifikasi
(manual, setelah server jalan):

```bash
printf 'RAHASIA' > storage/app/private/uji-privat.txt
curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:8000/storage/uji-privat.txt
# Harus 403 (terverifikasi di Tahap 04: 403 untuk file privat yang ada)
rm storage/app/private/uji-privat.txt
```

### Verifikasi API memakai sesi + CSRF (live-server)

Laravel menonaktifkan pemeriksaan CSRF saat PHPUnit berjalan, jadi
penolakan 419 hanya bisa dibuktikan lewat server HTTP sungguhan:

```bash
JAR=/tmp/cookies.txt
TOKEN=$(curl -s -c $JAR http://127.0.0.1:8000/login \
  | grep -oP 'name="_token" value="\K[^"]+' | head -1)
curl -s -b $JAR -c $JAR -o /dev/null \
  -d "_token=$TOKEN&nbdts=1.145&password=<password>" \
  http://127.0.0.1:8000/login
curl -s -b $JAR -o /dev/null -w "api me: %{http_code}\n" \
  http://127.0.0.1:8000/api/v1/auth/me            # harus 200
curl -s -b $JAR -o /dev/null -w "logout tanpa token: %{http_code}\n" \
  -X POST http://127.0.0.1:8000/api/v1/auth/logout   # harus 419
TOKEN2=$(curl -s -b $JAR -c $JAR http://127.0.0.1:8000/dashboard \
  | grep -oP 'name="_token" value="\K[^"]+' | head -1)
curl -s -b $JAR -o /dev/null -w "logout dengan token: %{http_code}\n" \
  -X POST -H "X-CSRF-TOKEN: $TOKEN2" \
  http://127.0.0.1:8000/api/v1/auth/logout         # harus 200
```

> Perangkap saat menulis skrip curl: halaman yang sudah login memuat
> **dua** input `_token` (form halaman + form logout di header) dengan
> nilai yang sama. Selalu pakai `head -1` saat mengekstrak token; tanpa
> itu nilainya tergabung dua baris dan POST akan 419.
>
> Nama cookie sesi adalah `pimpda-145-session` (diturunkan dari
> `APP_NAME`), bukan `laravel_session`; di file cookie-jar curl, cookie
> HttpOnly tampil dengan awalan `#HttpOnly_`.

## 8. Rencana rollback & pemulihan

| Situasi | Langkah |
|---|---|
| Migrasi gagal di tengah jalan | `php artisan migrate:rollback` (per batch); periksa `php artisan migrate:status`; ulangi migrasi. |
| Data dev rusak | `php artisan migrate:fresh --seed` (dev/test saja), lalu buat ulang Admin via §6. |
| `.env` hilang/rusak | Salin ulang dari `.env.example`, isi ulang kredensial dari §2, `php artisan key:generate`. |
| PHP/MySQL hilang setelah restart VM | Ulangi §1–§3 (file proyek di `~/workspace` tetap ada). |
| Backup (sebelum perubahan besar) | `mysqldump -u pimpda145 -p pimpda145_dev > backup-YYYYMMDD.sql` dan salin `storage/app/private`. Restore: `mysql -u pimpda145 -p pimpda145_dev < backup-YYYYMMDD.sql`. |

> **Produksi belum ada** (proyek masih tahap pengembangan, belum ada
> server/hosting — U-015 masih menunggu keputusan). Prosedur backup/restore
> di atas wajib diuji di lingkungan staging sebelum deployment pertama.

## 9. Batasan yang diketahui (Tahap 04)

- PHP 8.3 dipakai sebagai pengganti PHP 8.2 (repo Ubuntu 24.04).
- Tidak ada CHECK constraint di kolom status (agar migrasi identik di
  MySQL dan SQLite); status divalidasi di `Account::STATUSES` dan
  `AccountService`.
- Kunci otomatis akun (N-006) belum aktif — hanya rate limit login
  (5/menit) + kunci manual oleh Admin. Nilai ambang kunci ada di
  `config/pimpda145.php` (`null` = belum diputuskan).
- Pengiriman token reset via email/saluran eksternal belum diputuskan
  (N-007). Jalur kerja saat ini: Admin menerbitkan password sementara
  yang diserahkan langsung.
- Repo Git belum memiliki commit (ditunda sejak Tahap 00 menunggu
  persetujuan pemilik/identitas Git).

## 10. Varian XAMPP Windows (laptop pemilik — terverifikasi jalan)

Bagian ini ditambahkan Tahap 10 berdasarkan konfigurasi laptop
pemilik yang sudah terbukti jalan. **Jangan** ubah perilaku yang
sudah jalan di laptop; bagian ini hanya mendokumentasikannya.

- XAMPP dengan PHP 8.3 dan MySQL; Apache tidak dipakai — aplikasi
  dijalankan lewat `php artisan serve` (jadi masalah `httpd.exe`
  Apache yang hilang tidak menghalangi).
- Database: MySQL user `root` **tanpa password**, database
  `pimpda145_dev` (dibuat manual di phpMyAdmin/shell XAMPP).
- `.env` laptop (perbedaan dari §3 di atas):

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pimpda145_dev
DB_USERNAME=root
DB_PASSWORD=
```

- Akun Admin awal `1.145` sudah dibuat di laptop via
  `php artisan pimpda145:create-admin`.
- Perangkap yang sudah dialami dan diperbaiki di laptop:
  `composer install` lambat/gagal mengunduh paket dari dist bila
  ekstensi `zip` PHP belum aktif — aktifkan `extension=zip` di
  `C:\xampp\php\php.ini` lalu jalankan ulang `composer install`.
- Perintah yang sama dengan §4–§7 berlaku: `php artisan
  migrate:fresh --seed` (dev saja), `php artisan test`,
  `php artisan serve --port=8000`.
- Peringatan: konfigurasi `root` tanpa password hanya untuk laptop
  pengembangan lokal. **Jangan** dipakai untuk server yang dapat
  diakses jaringan/produksi (lihat §7 dan Tahap 11).
