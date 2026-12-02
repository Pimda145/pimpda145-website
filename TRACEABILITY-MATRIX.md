# REQUIREMENTS TRACEABILITY MATRIX — PIMPDA 145

Tujuan dokumen ini adalah menelusuri hubungan keputusan/kebutuhan → tahap implementasi → bukti pengujian. Perbarui ID dan lokasi bukti saat implementasi benar-benar ada.

| ID | Kebutuhan/keputusan | Status asal | Tahap | Referensi utama | Bukti tes minimum |
|---|---|---|---|---|---|
| REQ-001 | Login NBDTS `n.145` | Disetujui | 04, 05, 10 | PROJECT_DECISIONS D-002/D-003 | Login valid/invalid; uniqueness; concurrency |
| REQ-002 | Tingkatan dan jabatan digabung | Disetujui | 02, 04, 05 | D-004/D-005 | Level mapping dan larangan field jabatan terpisah |
| REQ-003 | Ikon Melati Siswa/Kader dan placeholder Pendekar | Disetujui/menunggu aset | 03, 05 | D-006–D-008 | Visual metadata; aset tidak diarang |
| REQ-004 | Kader dan Pendekar memiliki akses modul cabang | Disetujui | 04, 06, 10 | D-009 | Permission test untuk semua level Kader/Pendekar |
| REQ-005 | Website publik | Disetujui | 03, 06, 09 | feature-spec §2 | Published/unpublished content visibility |
| REQ-006 | Dashboard Siswa, Kader, Pendekar, Admin | Disetujui | 03, 05, 09 | feature-spec §5–9 | Menu dan direct-route permission per klasifikasi |
| REQ-007 | Materi dan Info Kegiatan | Disetujui | 06, 09 | feature-spec §6/§11 | CRUD, publish status, audience, file checks |
| REQ-008 | Prestasi Prestasi/Pemasalan | Disetujui | 07, 10 | D-018 | Create/edit/review; structured fields |
| REQ-009 | Sertifikat anggota dan UKT | Disetujui | 07, 08 | D-019 | File security; verification state |
| REQ-010 | UKT Pimda/UKT Cabang | Disetujui | 08, 10 | D-010 | Event type and registration tests |
| REQ-011 | Teori online dan praktik langsung | Disetujui | 08, 10 | D-011 | Theory attempt and practical assessment tests |
| REQ-012 | Penguji → penanggung jawab → pejabat pengesah | Disetujui | 08, 10 | D-012/D-013 | Transition/authorization/audit tests |
| REQ-013 | Pembayaran manual dan verifikasi | Rancangan awal; rincian kebijakan pending | 08, 10 | PROJECT_DECISIONS U-009/U-014 | Upload proof not auto-paid; reviewer audit |
| REQ-014 | Cabang, data siswa, jadwal, absensi, evaluasi | Rekomendasi fitur | 06, 10 | feature-spec §7/§10 | Single member record; transfer history; access scope |
| REQ-015 | Jurnal/Penelitian | Disetujui sebagai menu kebutuhan | 07, 10 | feature-spec §7–8 | Submission/review/file access |
| REQ-016 | Notifikasi, audit, laporan | Rekomendasi | 09, 10 | feature-spec §14–16 | Recipient/permission/export checks |
| REQ-017 | Password tak dapat dilihat Admin | Disetujui | 04, 10 | D-016 | No plaintext DB/UI/log; reset token flow |
| REQ-018 | Backup/restore dan deployment aman | Kebutuhan operasional | 10, 11 | SECURITY-PRIVACY / ROADMAP | Restore rehearsal and smoke test |

**Aturan:** kebutuhan rekomendasi tetap harus mendapat persetujuan jika berdampak pada kebijakan, biaya, atau privasi. Jangan memberi status “terpenuhi” tanpa bukti uji.
