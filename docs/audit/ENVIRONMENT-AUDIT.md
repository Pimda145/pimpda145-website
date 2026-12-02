# Audit Lingkungan — PIMPDA 145 Kabupaten Serang

Tanggal audit: 2026-12-02 (Asia/Jakarta)
Tahap: 00 — Audit Awal dan Pemeriksaan Lingkungan
Repo: `~/workspace/pimpda145/website/`

## 1. Fakta — hasil pemeriksaan read-only

Perintah yang dijalankan (semua read-only, tanpa instalasi): `php -v`, `node -v`, `npm -v`, `npx -v`, `mysql --version`, `mariadb --version`, `git --version`, `python3 --version`, `composer --version`, `apache2 -v`, `nginx -v`, `sqlite3 --version`, `docker --version`, `openssl version`, `curl --version`, `uname -a`, `cat /etc/os-release`, `command -v <tool>`, `ls /opt/lampp`.

### 1.1 Sistem operasi

| Item | Hasil |
|---|---|
| OS | Ubuntu 24.04.5 LTS (`PRETTY_NAME="Ubuntu 24.04.5 LTS"`, `VERSION_ID="24.04"`) |
| Kernel | Linux htch-runtime 7.0.0-44-generic x86_64 |
| OpenSSL | OpenSSL 3.0.13 30 Jan 2024 |
| curl | curl 8.5.0 (x86_64-pc-linux-gnu) libcurl/8.5.0 |

### 1.2 Tool yang TERSEDIA

| Tool | Versi (output perintah) | Lokasi |
|---|---|---|
| Node.js | v24.22.1 (`node -v`) | `/usr/bin/node` |
| npm | 10.9.4 (`npm -v`) | `/opt/hatch-image/bin/npm` |
| npx | 10.9.4 (`npx -v`) | `/opt/hatch-image/bin/npx` |
| Git | git version 2.43.0 (`git --version`) | `/usr/bin/git` |
| Python | Python 3.12.3 (`python3 --version`) | `/usr/bin/python3` |
| pip3 | tersedia (`command -v pip3` → `/usr/bin/pip3`) | `/usr/bin/pip3` |
| SQLite3 | 3.45.1 2024-01-30 (`sqlite3 --version`) | `/usr/bin/sqlite3` |
| curl | 8.5.0 (`curl --version`) | tersedia |
| OpenSSL | 3.0.13 (`openssl version`) | tersedia |

### 1.3 Tool yang TIDAK TERSEDIA

| Tool | Bukti |
|---|---|
| PHP | `php -v` → `php: command not found`; `command -v php` → tidak ada |
| MySQL (client/server) | `mysql --version` → `command not found`; `command -v mysql`/`mysqld` → tidak ada |
| MariaDB | `mariadb --version` → `command not found`; `command -v mariadb` → tidak ada |
| Composer | `composer --version` → `command not found`; `command -v composer` → tidak ada |
| Apache | `apache2 -v` → `command not found`; `command -v apache2` → tidak ada |
| Nginx | `nginx -v` → `command not found`; `command -v nginx` → tidak ada |
| Docker | `docker --version` → `command not found`; `command -v docker` → tidak ada |
| XAMPP | `ls /opt/lampp` → `No such file or directory`; isi `/opt/` hanya `hatch`, `hatch-image`, `hatch-private`, `meta-chromium`, `muse` |

### 1.4 Konfigurasi aplikasi

| Item | Status |
|---|---|
| `.env` / `.env.example` | **Tidak Tersedia** — belum ada aplikasi, belum ada file konfigurasi |
| Secret/kredensial di repo | **Tidak ditemukan** — repo baru hanya berisi governance + audit; tidak ada secret yang dicetak |
| Database server | **Tidak Tersedia** — tidak ada MySQL/MariaDB/PostgreSQL server di VM ini |
| Web server | **Tidak Tersedia** — tidak ada Apache/Nginx di VM ini |
| CI/CD | **Tidak Tersedia** |
| Hosting/domain produksi | **Tidak Tersedia** — U-015 masih Menunggu Keputusan |

### 1.5 Implikasi langsung terhadap petunjuk awal di `AGENTS.md` §9

Petunjuk "PHP 8.2, Node/npm, MySQL/XAMPP" **tidak terbukti tersedia** di VM ini kecuali Node/npm:

- Node/npm: terbukti tersedia (Node v24.22.1, npm 10.9.4).
- PHP 8.2: tidak tersedia — perlu instalasi bila stack PHP dipilih.
- MySQL: tidak tersedia — perlu instalasi/layanan database bila stack MySQL dipilih.
- XAMPP: tidak tersedia — perlu instalasi bila alur XAMPP dipilih.

Ini bukan penilaian benar/salah terhadap petunjuk tersebut; petunjuk itu adalah laporan lingkungan lama, dan VM audit ini adalah lingkungan yang berbeda.

## 2. Asumsi

- A1. VM ini dipakai untuk audit dan pengembangan, bukan server produksi.
- A2. Lingkungan produksi (hosting/domain) akan diputuskan terpisah (U-015) dan dapat berbeda total dari VM ini.
- A3. Kemampuan pemilik proyek merawat stack belum diketahui — belum ada jawaban pemilik tentang siapa yang akan memelihara website setelah jadi.

## 3. Rekomendasi

- R1. Jangan menginstal PHP/MySQL/XAMPP/Composer di VM ini selama Tahap 00 — instalasi adalah keputusan Tahap 02/04 setelah stack disetujui.
- R2. Bila stack PHP dipilih, siapkan mesin pengembangan dengan PHP 8.2+, Composer, dan MySQL/MariaDB (atau XAMPP) sebelum Tahap 04, dan catat versinya di audit lingkungan berikutnya.

## 4. Rekomendasi stack — USULAN SAJA, bukan keputusan final (U-003 tetap Menunggu Keputusan)

Kriteria yang dipakai: kemampuan pemilik merawat, keamanan, hosting yang umum di Indonesia, dokumentasi/komunitas, dan kesesuaian dengan kebutuhan (auth NBDTS, permission 15 klasifikasi, UKT + ujian online, pembayaran manual, laporan).

### Opsi A — PHP 8.2 + Laravel + MySQL/MariaDB (usulan utama)

- Kelebihan: sesuai petunjuk awal `AGENTS.md` §9; Laravel menyediakan auth, CSRF, validasi, migration, dan ORM bawaan sehingga kontrol keamanan (R-002, R-003, R-006) lebih mudah ditegakkan; hosting shared hosting PHP+MySQL murah dan umum di Indonesia; dokumentasi besar; XAMPP memudahkan pengembangan lokal.
- Kekurangan: PHP, Composer, dan MySQL **belum tersedia** di VM ini — perlu instalasi; kurva belajar Laravel bagi pemelihara pemula; perlu disiplin agar tidak memakai fitur Laravel yang tidak dipahami.
- Cocok bila: pemilik/pemelihara nyaman dengan PHP dan hosting yang dipilih adalah shared hosting/cPanel.

### Opsi B — Node.js 24 + Express/Fastify + MySQL/PostgreSQL

- Kelebihan: runtime **sudah tersedia** di VM ini (Node v24.22.1, npm 10.9.4); satu bahasa (JavaScript) untuk backend; ekosistem dan dokumentasi besar.
- Kekurangan: tidak ada database server di VM ini — tetap perlu instalasi; hosting Node umumnya VPS/cloud (biaya dan pengoperasian lebih rumit daripada shared hosting PHP); auth/session/CSRF/ORM harus dirangkai dari library (lebih banyak keputusan teknis, lebih besar risiko salah konfigurasi); kemampuan pemilik merawat Node belum diketahui.
- Cocok bila: pemelihara lebih nyaman dengan JavaScript dan hosting VPS/cloud sudah disiapkan.

### Opsi C — PHP + CodeIgniter 4 + MySQL/MariaDB

- Kelebihan: paling ringan dan paling mudah dipelajari pemelihara pemula; XAMPP-friendly; kebutuhan server sama murahnya dengan Opsi A.
- Kekurangan: PHP/Composer/MySQL tetap perlu instalasi; struktur dan guard bawaan lebih sedikit daripada Laravel sehingga keamanan (validasi, CSRF, permission) lebih bergantung pada disiplin pengembang; perlu pengujian lebih ketat pada Tahap 10.
- Cocok bila: pemelihara adalah pemula dan menginginkan codebase yang kecil dan mudah dibaca.

### Usulan

**Opsi A (PHP 8.2 + Laravel + MySQL/MariaDB) sebagai kandidat utama**, dengan Opsi B sebagai alternatif bila pemelihara lebih nyaman dengan JavaScript dan hosting VPS disetujui. Alasan: petunjuk awal paket mengarah ke PHP/MySQL, kebutuhan keamanan (hash password adaptif, CSRF, permission backend, transaksi NBDTS) paling banyak dibantu oleh framework, dan hosting PHP adalah yang paling murah/umum untuk organisasi daerah.

**Yang masih harus diputuskan pemilik proyek sebelum stack ditetapkan:** (1) siapa yang memelihara website dan apa yang ia kuasai (PHP atau JavaScript); (2) hosting yang dipilih dan anggarannya (U-015); (3) apakah pengembangan dilakukan di VM ini atau di komputer lain (mis. XAMPP di Windows). Tanpa tiga jawaban ini, stack final tidak boleh ditetapkan.

## 5. Larangan yang dipatuhi selama audit

- Tidak menginstal dependency, runtime, atau package apa pun (semua perintah bersifat pengecekan versi/keberadaan).
- Tidak menjalankan migration, seeder, atau perintah destruktif.
- Tidak mencetak secret apa pun.
- Tidak menetapkan stack final.
