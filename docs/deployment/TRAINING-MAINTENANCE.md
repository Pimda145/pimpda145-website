# Pelatihan & Pemeliharaan — PIMPDA 145

Dokumen ini berisi materi pelatihan bagi Admin/pengelola dan jadwal
pemeliharaan aplikasi setelah go-live. Berlaku untuk rilis Tahap 00–10
(196 tes lulus / 1225 assertions). Jadwal frekuensi di §4 adalah
**usulan** — pemilik proyek menetapkan frekuensi final bersama
keputusan hosting (U-015).

## 1. Materi pelatihan Admin

Sumber utama: `docs/admin/ADMIN-GUIDE.md` (panduan operasional panel
Admin). Sesi pelatihan disarankan 1 hari, dibagi sebagai berikut:

| Sesi | Materi | Durasi usulan |
|---|---|---|
| 1 | Login NBDTS, ganti password pertama, dashboard Admin, navigasi hamburger/sidebar | 1 jam |
| 2 | Kelola anggota: tambah (NBDTS otomatis berurutan), cari, arsip, suspend/aktifkan; penguncian field (NBDTS/tingkatan/status tidak bisa diubah anggota sendiri) | 1,5 jam |
| 3 | Kelola cabang & roster, jadwal latihan, absensi, evaluasi pembinaan | 1 jam |
| 4 | Tinjau prestasi/sertifikat/jurnal dengan alasan; antrean verifikasi (`/admin/antrean`) | 1 jam |
| 5 | UKT end-to-end: buat event, pendaftaran, verifikasi pembayaran manual (bukti ≠ lunas), ujian teori, nilai praktik, alur penguji → penanggung jawab → pejabat pengesah | 2 jam |
| 6 | Laporan & ekspor CSV (filter = isi ekspor; kolom sensitif butuh permission), notifikasi in-app, pengaturan (secret tidak pernah ditampilkan) | 1 jam |
| 7 | Audit log, backup & restore CLI | 1 jam |

**Aturan yang wajib ditekankan ke Admin:**

- Bukti pembayaran yang diunggah anggota **bukan** berarti lunas —
  verifikasi transaksi aktual dulu, baru setujui/tolak dengan alasan.
- Tingkatan anggota **hanya** berubah setelah pengesahan final UKT.
- Jangan membagikan password, jangan melihat password anggota
  (sistem memang tidak menampilkannya), jangan mengimpor data nyata
  tanpa izin dan prosedur privasi (U-020).
- Ekspor yang memuat kolom sensitif tercatat di audit log.

## 2. Materi pelatihan anggota (Siswa/Kader/Pendekar)

| Topik | Isi singkat |
|---|---|
| Login | Username = NBDTS (mis. `1.145`); ganti password saat login pertama; bila lupa, minta Admin menerbitkan password sementara |
| Profil | Data yang boleh diubah sendiri (nama/telepon/alamat/email/sekolah/kontak darurat); NBDTS, tingkatan, status tidak bisa diubah sendiri |
| Prestasi | Ajukan prestasi + bukti; status menunggu tinjauan; tidak bisa menyetujui sendiri |
| UKT | Daftar saat window dibuka; unggah bukti bayar; ikuti ujian teori sesuai jadwal; hasil hanya terlihat setelah diterbitkan |
| Notifikasi | Cek `/notifikasi` untuk pengumuman, jadwal ujian, hasil, dan verifikasi |

## 3. Jalur pelaporan masalah

| Jenis | Jalur |
|---|---|
| Bug / error saat memakai aplikasi | Laporkan ke Admin/pengelola dengan: NBDTS (bila relevan), halaman/aksi yang dilakukan, pesan error, waktu kejadian, tangkapan layar bila ada. **Jangan** kirim password. |
| Data salah (nama/tingkatan/cabang) | Minta Admin memeriksa; perubahan tingkatan hanya lewat pengesahan UKT |
| Akun terkunci / tidak bisa login | Admin memeriksa status akun dan menerbitkan password sementara bila perlu |
| Dugaan kebocoran data / akses tanpa izin | Segera laporkan ke pemilik proyek; Admin memeriksa audit log (`/admin/audit-log`) |
| Permintaan fitur | Dicatat sebagai backlog; bukan perubahan langsung di server produksi |

Tiket help/support **belum dibangun** (rekomendasi Tahap 09) — sampai
dibangun, pelaporan memakai jalur di atas (chat/grup pengelola yang
disepakati pemilik proyek).

## 4. Jadwal pemeliharaan (usulan)

| Kegiatan | Frekuensi usulan | Pelaksana | Catatan |
|---|---|---|---|
| Backup database + file privat | Harian (produksi) — final menunggu U-015 | Admin/teknis | Lokasi di luar server aplikasi; verifikasi file backup ada & terbaca |
| Restore drill di lingkungan uji | Bulanan | Tim teknis | Prosedur di `docs/admin/ADMIN-GUIDE.md` §7; terakhir terverifikasi di dev Tahap 11 (59 tabel cocok) |
| Update dependency (`composer update` + `composer audit`) | Bulanan, atau segera bila ada advisory keamanan | Tim teknis | Uji penuh (`php artisan test`) setelah update; jangan update langsung di produksi |
| Periksa log error | Mingguan (24 jam pertama pasca-go-live: harian) | Admin/teknis | Tanpa membuka data sensitif |
| Review audit log | Bulanan | Admin | Periksa ekspor sensitif, perubahan izin, pengesahan UKT |
| Periksa masa berlaku sertifikat HTTPS | Bulanan | Tim teknis | Bila memakai sertifikat berjangka pendek, pasang auto-renew |
| Tinjau keputusan tertunda (U-004 s.d. U-020) | Tiap rapat pengelola | Pemilik proyek | Isi placeholder hanya setelah diputuskan |
| UAT ulang setelah perubahan besar | Setiap rilis besar | Penguji yang ditunjuk | Skenario di `docs/qa/UAT-SCENARIOS.md` |

## 5. Retensi data (menunggu U-020)

Kebijakan retensi dan penghapusan data **belum diputuskan** (U-020 —
blocker go-live). Sampai diputuskan:

- Data historis penting memakai soft delete/arsip, bukan hapus permanen.
- Jangan menghapus data anggota tanpa prosedur tertulis yang disetujui.
- Permintaan penghapusan data dari anggota dicatat dan diteruskan ke
  pemilik proyek; jangan dijawab dengan penghapusan sepihak.

## 6. Yang tidak dilakukan pemeliharaan rutin

- Mengubah kode langsung di server produksi tanpa jejak repository.
- `migrate:fresh`, `git reset --hard`, atau drop database di
  staging/produksi.
- Mengimpor data anggota nyata tanpa izin dan prosedur privasi.
- Membagikan kredensial server/database lewat chat atau dokumen
  yang tidak aman.
