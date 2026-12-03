# Skenario UAT — DISETUJUI, BELUM DIEKSEKUSI

Tanggal: 2026-12-03
Status: **DISETUJUI pemilik proyek 2026-12-03** (keputusan (b)).
**BELUM DIEKSEKUSI:** penguji dan tanggal eksekusi **tidak**
disebutkan pemilik. Jangan nyatakan UAT lulus sebelum skenario ini
dieksekusi (atau penguji ditunjuk) lalu hasilnya ditandatangani.
Hasil eksekusi dicatat di bagian Persetujuan di bawah.

## Cara pakai

- Penguji memakai data fiktif di lingkungan dev/staging, bukan data
  anggota nyata.
- Setiap skenario: catat Lulus/Gagal + bukti (tangkapan layar/tanggal).
- Skenario gagal → masuk Bug Register, perbaiki, uji ulang.

## Skenario

| ID | Peran | Skenario | Hasil yang diharapkan |
|---|---|---|---|
| UAT-01 | Admin | Buat anggota baru lewat panel Admin | NBDTS berurutan terbit; anggota muncul di daftar; password sementara hanya tampil sekali |
| UAT-02 | Admin | Cari anggota berdasarkan NBDTS, nama, tingkatan, status | Hasil cocok dengan filter; anggota cabang lain tidak bocor bila scope dibatasi |
| UAT-03 | Admin | Suspend lalu aktifkan lagi anggota | Saat suspend, anggota tidak bisa login; setelah aktif, bisa login lagi |
| UAT-04 | Siswa | Login, lihat dashboard, ubah profil sendiri | NBDTS/tingkatan/status tidak bisa diubah; dashboard menampilkan Melati dan ringkasan yang benar |
| UAT-05 | Kader | Buka modul cabang, lihat roster dan jadwal | Modul terbuka; hanya cabang tanggung jawab yang datanya terlihat |
| UAT-06 | Anggota | Ajukan prestasi dengan bukti, lalu lihat statusnya | Pengajuan tersimpan sebagai menunggu tinjauan; pengirim tidak bisa menyetujui sendiri |
| UAT-07 | Admin | Tinjau prestasi: minta perbaikan dengan alasan | Anggota menerima notifikasi; alasan tercatat dan terlihat |
| UAT-08 | Admin | Buat event UKT, buka pendaftaran | Event draft tidak muncul untuk anggota; event terbit muncul saat window dibuka |
| UAT-09 | Siswa | Daftar UKT, unggah bukti bayar | Pendaftaran tercatat; status tetap menunggu sampai Admin memverifikasi |
| UAT-10 | Admin | Verifikasi pembayaran, lalu tolak satu pembayaran lain dengan alasan | Yang terverifikasi menjadi terkonfirmasi; yang ditolak bisa unggah bukti baru |
| UAT-11 | Siswa | Ikuti ujian teori (jawab, simpan, refresh halaman, serahkan) | Jawaban tersimpan saat refresh; submit kedua ditolak; nilai tidak terlihat sebelum diterbitkan |
| UAT-12 | Penguji → penanggung jawab → pejabat | Input nilai praktik, review, sahkan hasil | Tingkatan anggota berubah hanya setelah pengesahan final; riwayat level tercatat |
| UAT-13 | Admin | Buka dashboard Admin dan antrean verifikasi | Angka agregat cocok dengan data; antrean menampilkan prestasi, sertifikat, pembayaran, UKT |
| UAT-14 | Admin | Unduh laporan anggota sebagai CSV | Isi CSV sama dengan filter di layar; kolom sensitif tidak ada bila tanpa izin |
| UAT-15 | Anggota | Buka notifikasi | Notifikasi yang diterima sesuai peristiwa yang menyangkut dirinya |
| UAT-16 | Semua peran | Buka situs di HP (layar kecil) | Sidebar menjadi drawer hamburger; tabel bisa digeser; tidak ada konten terpotong |
| UAT-17 | Admin | Buat backup lalu pulihkan di lingkungan uji | Backup selesai; restore mengembalikan data yang sama (uji oleh tim teknis) |

## Persetujuan

- [x] Pemilik proyek menyetujui skenario di atas — 2026-12-03.
- [ ] Penguji ditunjuk: ____________________
- [ ] Tanggal eksekusi: ____________________
- [ ] Hasil: ____________________ (belum dieksekusi)
