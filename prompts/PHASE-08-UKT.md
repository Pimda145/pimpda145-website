# PROMPT TAHAP 08 — UKT END-TO-END

Gunakan skill `$pimpda145-development`. Ini modul kritis yang melibatkan pembayaran, ujian, nilai, dan perubahan tingkatan. Baca `feature-spec.md` bagian UKT, `data-model.md`, `workflows-and-acceptance.md`, dan `SECURITY-PRIVACY.md`.

## Tujuan
Implementasikan UKT Pimda dan UKT Cabang dari pembuatan event sampai hasil disahkan.

## Wajib dikerjakan
1. Admin membuat event: jenis, deskripsi, tanggal, jam, lokasi, penyelenggara, window pendaftaran, eligibility, biaya, kuota/requirements (bila diaktifkan), status.
2. Hanya event yang dipublikasikan dan masih menerima pendaftaran yang muncul untuk anggota.
3. Anggota mendaftar; cegah pendaftaran ganda dan validasi eligibility di backend.
4. Pembayaran awal manual: transfer bank/e-wallet sesuai data Admin; anggota mengunggah bukti; status menunggu.
5. Petugas memeriksa transaksi aktual dan menyetujui/menolak dengan alasan. Bukti upload tidak otomatis berarti lunas.
6. Peserta terdaftar yang memenuhi syarat dapat mengikuti teori online saat jadwal dibuka.
7. Bank soal mendukung kategori Keislaman dan Ketapaksucian; single-choice dan esai jika dikonfigurasi.
8. Simpan versi/snapshot soal, urutan, waktu mulai/selesai, attempt, autosave, jawaban, dan submit dengan idempotency.
9. Objektif auto-grade; esai dinilai manual oleh pihak berwenang.
10. Praktik langsung dicatat terpisah dengan examiner dan rubric/score.
11. Bobot, ambang lulus, remedial, dan skala praktik configurable; jangan isi angka tanpa keputusan.
12. Penguji input nilai → penanggung jawab review → pejabat organisasi berwenang approve.
13. Hanya hasil final yang disahkan dapat memutakhirkan current level dan rank history.
14. Terbitkan sertifikat setelah syarat/pengesahan terpenuhi dan sesuai ketentuan.
15. Semua langkah kritis dicatat di audit log dan laporan.

## Pengujian wajib
- Registration eligibility/time/duplicate/quota race.
- Payment proof vs actual verification.
- Unauthorized exam access.
- Exam timing, autosave, refresh, network retry, duplicate submit.
- Theory/practical score separation.
- Approval ordering and bypass denial.
- Atomic rank update only after final approval.

## Larangan
Jangan mengarang rekening, biaya, bobot, ambang kelulusan, pejabat pengesah, atau kewenangan pembuat UKT Cabang. Jika belum diputuskan, jadikan konfigurasi/placeholder dan ajukan decision request.

## Exit criteria
Skenario UKT end-to-end di lingkungan test lulus; tidak ada pembayaran/hasil/level update tanpa otorisasi; audit trail lengkap; pemilik proyek menyetujui simulasi sebelum digunakan untuk kegiatan nyata.
