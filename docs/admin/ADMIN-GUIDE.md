# Panduan Admin — PIMPDA 145

Panduan operasional panel Admin untuk website PIMPDA 145 Kabupaten Serang (Tahap 09). Semua tindakan Admin diaudit; halaman Admin hanya dapat dibuka akun dengan permission yang sesuai (`admin.access`, `report.view`, `settings.manage`, `audit.view`, `backup.manage`).

## 1. Dashboard Admin (`/admin`)

Menampilkan ringkasan organisasi yang dihitung live dari data nyata: total anggota per klasifikasi dan status, cabang aktif/total, kegiatan terbit/total, event UKT terbit/total, pendaftaran UKT, prestasi disetujui, sertifikat terverifikasi, serta antrean kerja (prestasi menunggu tinjauan, pembayaran menunggu verifikasi, hasil UKT menunggu review/pengesahan, akun menunggu aktivasi).

## 2. Laporan (`/admin/laporan`)

Jenis laporan: anggota, cabang, prestasi, sertifikat, pembayaran, dan UKT per event. Setiap halaman laporan memiliki filter; tombol **Ekspor CSV** memakai filter yang sama dengan tampilan layar.

- **Laporan cabang dan scope (U-004, default sementara):** pemegang `branch.report.view` tanpa `report.view` hanya melihat cabang tempat ia berafiliasi aktif — baris maupun agregat.
- **Kolom sensitif:** telepon, alamat, data wali, dan referensi transaksi hanya muncul di ekspor bila akun memiliki permission `report.export.sensitive` (Admin memilikinya). Permission ini ditentukan sistem, bukan pilihan saat ekspor. Ekspor sensitif dicatat di audit log sebagai `export.sensitive`.
- **Format ekspor:** saat ini **CSV saja**. Permintaan xlsx/pdf ditolak dengan penjelasan — library ekspor belum disetujui pemilik proyek. Tautan unduh ekspor adalah signed URL yang kedaluwarsa 24 jam.

## 3. Antrean verifikasi (`/admin/antrean`)

Satu halaman untuk semua pekerjaan verifikasi yang menunggu: prestasi, sertifikat, jurnal, pembayaran UKT, hasil UKT, dan cabang nonaktif yang perlu ditinjau. Tindakan verifikasi tetap dilakukan di modul masing-masing (tinjauan prestasi, kelola UKT, kelola cabang); halaman ini hanya menghimpun antreannya.

## 4. Notifikasi (`/notifikasi`, Admin: kirim via API)

Notifikasi **in-app saja** (kanal eksternal WhatsApp/email/SMS belum dibangun — menunggu U-013).

- Anggota melihat notifikasinya sendiri di `/notifikasi` dan dapat menandai sudah dibaca (satu atau semua).
- Admin mengirim notifikasi ke daftar akun eksplisit atau filter `all` / `level:<kode>` (maksimal 500 penerima; hanya akun aktif yang menerima).
- Template notifikasi dikelola Admin (8 template default: materi, kegiatan, pengumuman, UKT, pembayaran, jadwal ujian, hasil, verifikasi). Template memakai placeholder `{nama}`, `{judul}`, `{detail}`.
- Notifikasi otomatis terkirim saat: prestasi/sertifikat/jurnal ditinjau, pembayaran UKT diverifikasi/ditolak, hasil UKT direview/disahkan, sesi ujian dibuat, materi/kegiatan/pengumuman diterbitkan.

## 5. Pengaturan (`/admin/pengaturan`)

Identitas organisasi (`org.*`) dan data pembayaran manual (`payment.*`) adalah **konfigurasi, bukan data karangan**. Nilai yang belum diputuskan pemilik proyek (mis. rekening — U-009) dibiarkan kosong sampai diputuskan.

- Nomor rekening dan nomor e-wallet adalah **rahasia**: nilainya tidak pernah ditampilkan di halaman maupun API — hanya status "tersimpan / belum diisi". Mengosongkan field secret di form berarti "jangan ubah".
- Kunci pengaturan yang tidak dikenal ditolak. Perubahan pengaturan diaudit tanpa nilai (hanya daftar kunci yang berubah).
- Kunci teknis yang sudah ada (paginasi, auth) tetap dikelola di tempat yang sama.

## 6. Audit log (`/admin/audit-log`)

Log bersifat append-only: tidak dapat diubah atau dihapus lewat aplikasi. Filter tersedia per tindakan (mis. `payment.verify`, `settings.update`, `export.sensitive`), jenis entitas, dan tanggal. Ringkasan log tidak pernah berisi password, token, atau nilai secret.

## 7. Backup (`/admin/backup`)

- **Membuat backup:** pilih scope (database / file privat / penuh) lalu "Buat backup". Backup database memakai `mysqldump` (hanya untuk driver MySQL); backup file memakai ZIP dari storage privat. File backup disimpan di storage privat dan hanya dapat diunduh Admin (signed URL 1 jam).
- **Status backup:** `running`, `completed`, `failed` (dengan alasan kegagalan), `verified`. Backup yang gagal **tidak** ditandai berhasil — periksa `failure_reason` dan ulangi setelah penyebabnya diperbaiki.
- **Verifikasi backup:** tombol "Verifikasi" memeriksa file backup masih ada dan dapat dibaca. Verifikasi ini bukan uji restore penuh — lakukan uji restore berkala di lingkungan uji (lihat bawah).
- **RPO/RTO produksi** menunggu keputusan hosting (U-015).

### Restore — prosedur CLI (tidak ada tombol restore di UI)

Restore bersifat destruktif dan hanya dilakukan oleh Admin yang berwenang, setelah backup terbaru dibuat:

1. Unduh file backup dari halaman Backup.
2. Restore database (backup database berupa `.sql`; backup penuh berupa ZIP — ekstrak dulu `database.sql`):
   ```bash
   mysql -u pimpda145 -p pimpda145_dev < backup-YYYYMMDD-HHMMSS.sql
   ```
3. Restore file privat (backup penuh): ekstrak isi folder `private/` dari ZIP ke `storage/app/private/`.
4. Bila skema tertinggal, jalankan `php artisan migrate --seed` hanya setelah memastikan data tidak tertimpa, lalu verifikasi dengan `php artisan test`.
5. Catat restore di audit log dan tandai backup sebagai terverifikasi setelah uji pemulihan berhasil.

Prosedur restore produksi (server/hosting) mengikuti keputusan U-015 dan didokumentasikan terpisah saat hosting diputuskan.

## 8. Yang belum dibangun (menunggu persetujuan pemilik)

- **Tiket help/support:** hanya rekomendasi — belum dibangun tanpa persetujuan pemilik.
- **Ekspor Excel/PDF:** menunggu persetujuan penambahan library ekspor.
- **Kanal notifikasi eksternal (WhatsApp/email/SMS):** menunggu U-013.
- **Restore lewat UI:** sengaja tidak disediakan; gunakan prosedur CLI di §7.
- **Verifikasi sertifikat QR:** backlog Tahap 01, belum dibangun.
- **Payment gateway:** backlog Tahap 01; pembayaran saat ini manual dengan verifikasi Admin.
