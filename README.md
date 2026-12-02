# PIMPDA 145 — AI Development Governance Pack v2.0

Paket instruksi, skill, roadmap, spesifikasi, dan prompt untuk mengembangkan website **Pimpinan Daerah 145 Kabupaten Serang** secara bertahap dan terjaga konsistensinya.

> Paket ini adalah pedoman pengembangan, bukan aplikasi website yang sudah jadi. AI dapat tetap membuat kesalahan; gunakan Git, code review, test, backup, dan persetujuan pemilik proyek.

## 1. Apa yang ada di dalam paket?

```text
pimpda145-ai-governance-v2/
├── AGENTS.md                         # Instruksi permanen repository
├── PROJECT_DECISIONS.md              # Keputusan disetujui dan pending
├── DEVELOPMENT-ROADMAP.md             # 12 tahap dan gerbang persetujuan
├── PROJECT-STATUS.md                  # Pelacak status proyek
├── MASTER-PROMPT.md                   # Prompt induk untuk sesi baru
├── TRACEABILITY-MATRIX.md             # Kebutuhan → tahap → bukti tes
├── RISK-REGISTER.md                   # Register risiko
├── RELEASE-CHECKLIST.md                # Checklist sebelum Go-Live
├── README.md
├── .agents/skills/pimpda145-development/
│   ├── SKILL.md                       # Skill utama
│   ├── scripts/validate_package.py    # Validator struktur pack (read-only)
│   └── references/
│       ├── feature-spec.md
│       ├── data-model.md
│       ├── workflows-and-acceptance.md
│       ├── ROADMAP-QUICK-REFERENCE.md
│       ├── SECURITY-PRIVACY.md
│       └── TEST-STRATEGY.md
├── prompts/
│   ├── START-HERE.md
│   ├── PHASE-00-AUDIT.md
│   ├── PHASE-01-REQUIREMENTS.md
│   ├── PHASE-02-ARCHITECTURE-DATABASE.md
│   ├── PHASE-03-UIUX.md
│   ├── PHASE-04-FOUNDATION-AUTH.md
│   ├── PHASE-05-MEMBERSHIP-PORTALS.md
│   ├── PHASE-06-ORGANIZATION-CONTENT.md
│   ├── PHASE-07-ACHIEVEMENTS-CERTIFICATES.md
│   ├── PHASE-08-UKT.md
│   ├── PHASE-09-ADMIN-REPORTING.md
│   ├── PHASE-10-QA-SECURITY.md
│   ├── PHASE-11-DEPLOYMENT.md
│   ├── IMPLEMENT-FEATURE.md
│   ├── BUGFIX.md
│   ├── CHANGE-APPROVAL.md
│   ├── CODE-REVIEW.md
│   └── RELEASE-GATE.md
└── templates/
    ├── PHASE-REPORT.md
    ├── DECISION-REQUEST.md
    └── TEST-REPORT.md
```

## 2. Cara memasang di proyek website

1. Buat backup atau commit perubahan proyek yang ada.
2. Ekstrak ZIP ini.
3. Salin isi paket ke root repositori website, bukan ke folder `public` atau `htdocs`.
4. Jangan menimpa file `AGENTS.md`/dokumen yang sudah ada. Bandingkan dan gabungkan aturan yang relevan.
5. Salin folder `.agents/skills/pimpda145-development/` secara utuh agar referensi dan script tidak hilang.
6. Pastikan file keputusan dan roadmap berada di root repository.
7. Buka ulang sesi coding agent bila diperlukan agar instruksi/skill dikenali.

Jika proyek menggunakan XAMPP, letakkan file governance di root proyek yang dikelola Git (misalnya folder aplikasi di bawah `htdocs`), bukan di dalam `public` web root. Sesuaikan dengan struktur aktual.

## 3. Urutan pemakaian yang benar

### Pertama kali
- Baca `prompts/START-HERE.md`.
- Berikan `MASTER-PROMPT.md` kepada coding agent.
- Jalankan hanya `prompts/PHASE-00-AUDIT.md`.
- Periksa hasil audit dan berikan persetujuan sebelum Tahap 01.

### Setiap tahap
- Gunakan prompt tahap sesuai nomor 00–11.
- Pastikan exit criteria pada `DEVELOPMENT-ROADMAP.md` terpenuhi.
- Periksa laporan menggunakan `templates/PHASE-REPORT.md`.
- Minta revisi jika belum sesuai.
- Beri persetujuan eksplisit sebelum masuk tahap yang memerlukan approval.

### Pekerjaan harian
- Fitur baru: `prompts/IMPLEMENT-FEATURE.md`.
- Bug: `prompts/BUGFIX.md`.
- Perubahan keputusan: `prompts/CHANGE-APPROVAL.md`.
- Review: `prompts/CODE-REVIEW.md`.
- Persetujuan gerbang: `prompts/RELEASE-GATE.md`.

## 4. Menggunakan skill

Skill terletak di:

```text
.agents/skills/pimpda145-development/SKILL.md
```

Pada Codex, panggil dengan `$pimpda145-development` jika skill terdeteksi. Jika tidak terdeteksi, minta agent membuka file `SKILL.md` secara langsung. Folder skill harus tetap berada di dalam `.agents/skills/` pada repository. Format skill membutuhkan `SKILL.md` dengan metadata YAML `name` dan `description`; `references/` dan `scripts/` adalah sumber pendukung.

## 5. Validasi paket

Jalankan dari root folder governance pack:

```bash
python .agents/skills/pimpda145-development/scripts/validate_package.py
```

Validator hanya memeriksa struktur dan konsistensi dokumen tertentu. Validator tidak menguji aplikasi, tidak memaksa AI patuh, dan tidak menggantikan code review.

## 6. Perlindungan agar pekerjaan tidak melenceng

Wajib gunakan Git:
- satu branch per fitur atau tahap;
- commit sebelum perubahan besar;
- periksa `git diff` sebelum menerima hasil;
- jangan menggabungkan pekerjaan yang test-nya gagal;
- lindungi branch utama jika memakai GitHub;
- jangan menjalankan perintah destruktif tanpa backup dan persetujuan.

Gunakan `PROJECT-STATUS.md` sebagai satu-satunya pelacak tahap aktif. Jangan menandai tahap selesai tanpa deliverable, hasil tes, dan bukti persetujuan yang relevan.

## 7. Keputusan yang tetap menunggu

Logo/identitas visual resmi, Melati Pendekar, stack final untuk repo baru, detail scope data cabang, delegasi pembuatan UKT Cabang, bobot dan ambang kelulusan, rekening/biaya, kuota, pejabat pengesah, kebijakan anggota di bawah umur, kanal eksternal notifikasi, payment gateway, hosting, dan kebijakan retensi masih memerlukan keputusan atau bukti dari pemilik proyek. Lihat `PROJECT_DECISIONS.md` untuk daftar lengkap.
