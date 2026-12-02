# Security & Privacy Baseline — PIMPDA 145

Dokumen ini merupakan baseline teknis. Kebijakan organisasi seperti tujuan pemrosesan, masa retensi, akses orang tua/wali, dan publikasi data harus disetujui pemilik proyek dan disesuaikan dengan hukum yang berlaku sebelum peluncuran.

## 1. Data classification

| Kategori | Contoh | Default akses |
|---|---|---|
| Publik | Profil organisasi, kegiatan yang dipublikasikan, galeri yang disetujui | Semua pengunjung |
| Internal | Materi internal, laporan umum cabang, agenda internal | Anggota/level yang diizinkan |
| Pribadi | Alamat, tanggal lahir, nomor HP, data sekolah, kontak darurat | Anggota terkait dan petugas berwenang |
| Sangat terbatas | Dokumen identitas, bukti pembayaran, catatan evaluasi khusus, jawaban/hasil ujian sebelum publikasi | Hanya pihak yang membutuhkan dan diberi izin khusus |
| Rahasia sistem | Password hash, reset token, API key, secret, kredensial database | Tidak ditampilkan; akses operasional sangat terbatas |

## 2. Authentication

- Password harus di-hash dengan algoritma adaptive password hashing modern yang tersedia pada stack.
- Jangan buat algoritma hash sendiri.
- Jangan log password, reset token, session token, API key, atau bukti pembayaran.
- Rate-limit login dan recovery berdasarkan akun/IP dengan pesan yang tidak membocorkan keberadaan akun.
- Rotasi session ID setelah login dan invalidasi sesi saat logout/reset penting.
- Cookie sesi harus memakai Secure, HttpOnly, dan SameSite sesuai kebutuhan arsitektur.
- Reset password memakai token acak, satu kali pakai, waktu kedaluwarsa, dan penyimpanan token dalam bentuk aman.
- Admin tidak boleh mengambil password yang sedang digunakan; hanya boleh memicu reset.

## 3. Authorization

- Deny by default.
- Periksa permission di backend/service/controller dan query record.
- Lindungi route, API, file download, export, background job, serta tindakan admin.
- Jangan hanya mengandalkan menu frontend.
- Hindari IDOR: perubahan ID pada URL tidak boleh memberi akses ke record lain.
- Periksa izin sebelum dan selama transaksi yang mengubah state penting.
- Log grant/revoke permission dan perubahan role/tingkatan.

## 4. NBDTS

- Unique constraint pada database.
- Alokasi dengan transaksi dan mekanisme serialisasi/atomic counter yang sesuai DB.
- Format yang disimpan/display mengikuti `n.145`.
- Tidak boleh re-use nomor yang telah dipakai.
- Pencarian NBDTS tidak boleh membocorkan data anggota kepada pengguna yang tidak berwenang.

## 5. Input, output, dan file

- Validasi semua input di server; validasi frontend hanya untuk UX.
- Escape output sesuai konteks untuk mencegah XSS.
- Gunakan parameterized query/ORM yang aman.
- Terapkan CSRF protection untuk form berbasis cookie sesuai framework.
- Batasi MIME, extension, ukuran, dimensi, dan scanning/inspection file bila tersedia.
- Gunakan random storage key; jangan gunakan nama file upload sebagai path tepercaya.
- Simpan file privat di luar public web root atau melalui private object storage.
- Download lewat endpoint terotorisasi atau URL sementara yang tidak dapat ditebak.
- Optimasi foto publik dan sanitasi metadata bila sesuai.

## 6. Pembayaran dan UKT

- Jangan menyimpan password perbankan atau detail kartu pembayaran.
- Bukti pembayaran tetap berstatus menunggu sampai transaksi diperiksa.
- Simpan nominal sebagai decimal/integer minor unit sesuai currency design, bukan floating point.
- Catat reviewer, waktu, referensi transaksi, status, dan alasan penolakan.
- Pisahkan nilai teori, praktik, hasil akhir, review, dan approval.
- Perubahan hasil/tingkat memerlukan permission, alasan, dan audit trail.
- Jangan mengklaim ujian bebas kecurangan; dokumentasikan kontrol yang benar-benar ada.

## 7. Logging dan audit

- Redaksi data pribadi, password, token, dan data transaksi sensitif.
- Audit perubahan NBDTS/account status, level, permissions, payment, exam score, UKT approval, certificate, branch affiliation, dan export data sensitif.
- Simpan before/after yang aman dan minimal; jangan menyalin seluruh dokumen rahasia ke audit log.
- Batasi akses audit log dan catat akses administratif bila diperlukan.

## 8. Backup, restore, dan lingkungan

- Pisahkan development, test, staging, dan production.
- Jangan gunakan salinan data produksi tanpa prosedur anonimisasi dan izin.
- Secret disediakan melalui environment/secret manager.
- Backup database dan file penting terenkripsi sesuai kemampuan layanan.
- Tetapkan RPO/RTO bersama pemilik proyek; jangan mengarang targetnya.
- Uji restore berkala di lingkungan terisolasi.
- Catat backup time, version, retention, verification, dan restore result.
- Migration produksi harus disertai backup, review, dan rencana rollback/forward-fix.

## 9. Go-live minimum

Tidak boleh go-live sebelum:
- seluruh route/API privat memiliki otorisasi server-side;
- password/reset/session diuji;
- file privat diuji tidak dapat diakses publik;
- log bebas secret;
- backup dan restore telah dibuktikan;
- konfigurasi HTTPS dan secret produksi aman;
- UAT disetujui;
- kebijakan privasi, retensi, dan kontak bantuan ditetapkan pemilik proyek.
