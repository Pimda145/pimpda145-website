# Keputusan Terbuka (Open Decisions) — PIMPDA 145 Kabupaten Serang

Tanggal: 2026-12-02 (Asia/Jakarta)
Tahap: 01 — Finalisasi Kebutuhan Produk dan Sitemap
Status dokumen: Menunggu Review pemilik proyek
Stack: PHP 8.2 + Laravel + MySQL (D-020)

Sumber: `PROJECT_DECISIONS.md` §B (U-001 s.d. U-020); `templates/DECISION-REQUEST.md`; temuan Tahap 01 (N-001 s.d. N-011).
Aturan: selama belum diputuskan, gunakan konfigurasi/placeholder dan jangan hard-code angka/kebijakan. Keputusan yang sudah disetujui (D-001 s.d. D-020) tidak dicantumkan ulang di sini, kecuali sebagai rujukan.

**Status U-003:** sudah diputuskan menjadi D-020 (PHP 8.2 + Laravel + MySQL, disetujui 2026-12-02) — lihat `PROJECT_DECISIONS.md` §D.1. Tidak lagi tercantum sebagai keputusan terbuka.

## 1. Ringkasan keputusan terbuka

| ID | Topik | Status | Tahap yang membutuhkan | Prioritas |
|---|---|---|---|---|
| U-001 | Logo resmi dan aset identitas visual | Menunggu referensi | 03 | Tinggi |
| U-002 | Warna, bentuk, dan file Melati Pendekar | Menunggu referensi | 03, 05 | Tinggi |
| U-004 | Cakupan data cabang tiap Kader/Pendekar | Perlu perincian | 01, 02, 06 | Tinggi |
| U-005 | Siapa boleh membuat/mempublikasikan UKT Cabang | Belum dirinci | 02, 08 | Sedang |
| U-006 | Bobot teori/praktik, ambang lulus, remedial, aturan mengulang | Belum ditentukan | 02, 08 | Tinggi |
| U-007 | Jenis, jumlah, durasi, urutan, batas percobaan soal | Belum ditentukan | 02, 08 | Tinggi |
| U-008 | Rubrik dan skala nilai praktik | Belum ditentukan | 02, 08 | Tinggi |
| U-009 | Biaya, rekening bank, e-wallet, tenggat, refund | Belum ditentukan | 02, 08 | Tinggi |
| U-010 | Kuota, daftar tunggu, dokumen syarat UKT | Belum ditentukan | 02, 08 | Sedang |
| U-011 | Nama pejabat, jabatan, struktur pengesah | Belum diberikan | 02, 08 | Tinggi |
| U-012 | Anggota aktif di beberapa cabang bersamaan | Belum ditentukan | 02, 06 | Sedang |
| U-013 | Kanal eksternal notifikasi (email/WhatsApp/SMS) | Belum diputuskan | 02, 09 | Sedang |
| U-014 | Payment gateway | Belum diputuskan | 02, 08 | Rendah |
| U-015 | Domain, hosting, backup produksi, jadwal pemulihan | Belum diputuskan | 02, 11 | Tinggi |
| U-016 | Umur anggota, data wali, persetujuan orang tua | Belum diputuskan | 02, 05 | Tinggi |
| U-017 | Nomor/format sertifikat dan tanda tangan digital | Belum diputuskan | 02, 07 | Sedang |
| U-018 | Pendaftaran online untuk semua kegiatan non-UKT | Belum diputuskan | 02, 06 | Rendah |
| U-019 | Detail data wajib profil dan dokumen anggota | Perlu validasi | 02, 05 | Sedang |
| U-020 | Kebijakan privasi, retensi, penghapusan data | Perlu kebijakan | 02, 10 | Tinggi |
| N-001 | Direktori anggota internal untuk Siswa | Baru (Tahap 01) | 02 | Sedang |
| N-002 | Edit cabang di luar tanggung jawab | Baru (Tahap 01) | 02, 06 | Sedang |
| N-003 | Rangkap peran UKT oleh satu orang | Baru (Tahap 01) | 02, 08 | Tinggi |
| N-004 | Pencatatan hasil UKT tidak lulus | Baru (Tahap 01) | 02, 08 | Sedang |
| N-005 | Batasan peserta UKT Cabang | Baru (Tahap 01) | 02, 08 | Sedang |
| N-006 | Ambang penguncian akun dan kebijakan password | Baru (Tahap 01) | 02, 04 | Sedang |
| N-007 | Kanal penyampaian kredensial aktivasi | Baru (Tahap 01) | 02, 04 | Sedang |
| N-008 | Kebijakan kekuatan password | Baru (Tahap 01) | 02, 04 | Rendah |
| N-009 | Pengajuan pindah cabang oleh anggota | Baru (Tahap 01) | 02, 06 | Rendah |
| N-010 | Status awal prestasi (draft vs langsung menunggu verifikasi) | Baru (Tahap 01) | 02, 07 | Rendah |
| N-011 | Pedoman penilaian esai ujian teori | Baru (Tahap 01) | 02, 08 | Sedang |

## 2. Decision request — keputusan yang dibawa dari `PROJECT_DECISIONS.md`

### U-001 — Logo resmi dan aset identitas visual

- **Keputusan saat ini:** Menunggu referensi. Gunakan placeholder; jangan membuat logo resmi sendiri.
- **Hal yang perlu diputuskan:** File logo resmi Tapak Suci/PIMPDA 145 dan aset identitas visual (lambang, tipografi, warna) yang boleh dipakai di website.
- **Opsi:**
  | Opsi | Kelebihan | Kekurangan/risiko | Dampak teknis |
  |---|---|---|---|
  | A. Pemilik memberikan file resmi | Identitas benar; tanpa risiko hukum/organisasi | Menunggu pemilik | Tahap 03 memakai aset resmi |
  | B. Placeholder netral sampai ada file | Tahap 03 tetap jalan | Tampilan sementara bukan identitas final | Token desain netral, mudah diganti |
  | Rekomendasi | B — placeholder netral sekarang; ganti dengan A saat file tersedia | | |
- **Dampak bila belum diputuskan:** Tahap 03 memakai placeholder netral; tidak ada logo palsu.

### U-002 — Warna, bentuk, dan file Melati Pendekar

- **Keputusan saat ini:** Menunggu referensi. Gunakan placeholder netral.
- **Hal yang perlu diputuskan:** Warna/bentuk/file resmi Melati Pendekar 1–5 (D-008 menetapkan jumlah 1–5, bukan desainnya).
- **Opsi:** A. File referensi resmi diberikan → tampil sesuai referensi. B. Placeholder netral (mis. penanda teks "Melati 1–5") sampai ada referensi.
- **Rekomendasi:** B sampai A tersedia.
- **Dampak bila belum diputuskan:** Melati Siswa (cokelat 1–4) dan Kader (merah 1–4) sudah diputuskan (D-006, D-007) dan dapat dipakai; Melati Pendekar memakai placeholder.

### U-004 — Cakupan data cabang yang dapat dilihat/diubah tiap Kader/Pendekar

- **Keputusan saat ini:** Perlu perincian. Semua Kader/Pendekar tetap mendapat akses modul pengelolaan cabang (D-009); jangan diam-diam mempersempit. Rancang kontrol akses yang dapat disesuaikan dan ajukan kebijakan cakupan data sebelum produksi.
- **Hal yang perlu diputuskan:** Cabang mana (cabang sendiri? semua cabang? cabang dalam wilayah tertentu?) yang dapat dilihat/diubah oleh tiap Kader/Pendekar, termasuk roster, evaluasi, dan data pribadi anggota cabang tersebut.
- **Opsi:**
  | Opsi | Kelebihan | Kekurangan/risiko | Dampak teknis |
  |---|---|---|---|
  | A. Hanya cabang yang menjadi tanggung jawabnya | Privasi paling terjaga; cakupan jelas | Kader tanpa cabang tanggung jawab tidak dapat berkontribusi di cabang lain | Record scope per akun/cabang; perlu penunjukan penanggung jawab cabang |
  | B. Semua cabang, tetapi data pribadi dibatasi | Fleksibel operasional; sesuai semangat D-009 | Risiko paparan data pribadi lebih besar; perlu audit ketat | Record scope longgar + pembatasan kolom sensitif |
  | C. Semua cabang penuh | Paling sederhana | Risiko privasi tertinggi (R-003, R-004) | Tanpa record scope |
  | Rekomendasi | A sebagai default; B hanya bila organisasi memutuskan dan mendokumentasikan alasannya | | |
- **Dampak bila belum diputuskan:** Tahap 01–02 memakai default sementara A (cabang tanggung jawab) dengan kontrol yang dapat disesuaikan; keputusan final wajib sebelum produksi (Tahap 06).

### U-005 — Siapa yang boleh membuat/mempublikasikan UKT Cabang

- **Keputusan saat ini:** Belum dirinci. Admin dapat mengelola; delegasi ke Kader/Pendekar jangan diaktifkan tanpa keputusan.
- **Hal yang perlu diputuskan:** Apakah Kader/Pendekar tertentu boleh membuat/mempublikasikan UKT Cabang, dan siapa yang menyetujuinya.
- **Opsi:** A. Hanya Admin. B. Kader/Pendekar tertentu (via permission) dengan persetujuan Admin. C. Kader/Pendekar bebas membuat, Admin memublikasikan.
- **Rekomendasi:** A untuk rilis awal; B dipertimbangkan setelah operasional berjalan.
- **Dampak bila belum diputuskan:** Rancangan memakai A; permission `ukt.create` disiapkan agar delegasi dapat diaktifkan tanpa perubahan skema.

### U-006 — Bobot teori/praktik, ambang lulus, remedial, dan aturan mengulang

- **Keputusan saat ini:** Belum ditentukan. Buat konfigurasi per kegiatan; jangan hard-code angka atau kebijakan.
- **Hal yang perlu diputuskan:** Bobot nilai teori vs praktik; ambang lulus; apakah ada remedial; berapa kali boleh mengulang UKT dan syaratnya.
- **Opsi:** A. Satu konfigurasi global untuk semua UKT. B. Konfigurasi per event UKT (fleksibel per tingkatan/jenis). C. Konfigurasi per tingkatan.
- **Rekomendasi:** B — konfigurasi per event dengan nilai default global; tidak ada angka yang di-hard-code.
- **Dampak bila belum diputuskan:** Tahap 02 merancang field konfigurasi kosong/placeholder; Tahap 08 tidak dapat menetapkan logika kelulusan final sampai ada angka. **Tidak ada angka contoh yang dipakai sebagai nilai nyata.**

### U-007 — Jenis, jumlah, durasi, urutan, dan batas percobaan soal

- **Keputusan saat ini:** Belum ditentukan. Sediakan pengaturan bank soal/per sesi.
- **Hal yang perlu diputuskan:** Tipe soal yang dipakai (pilihan tunggal, esai, lainnya); jumlah soal per sesi; durasi; urutan acak atau tetap; batas attempt.
- **Opsi:** A. Tetap per kategori (mis. jumlah soal sama untuk semua UKT). B. Konfigurasi per sesi ujian.
- **Rekomendasi:** B — pengaturan per sesi; tipe awal pilihan tunggal dan esai (feature-spec §13).
- **Dampak bila belum diputuskan:** Tahap 02 merancang struktur bank soal dan pengaturan sesi tanpa nilai final.

### U-008 — Rubrik dan skala nilai praktik

- **Keputusan saat ini:** Belum ditentukan. Sediakan struktur konfigurasi rubrik; isi resmi menunggu.
- **Hal yang perlu diputuskan:** Kategori penilaian praktik, skala nilai, dan rubrik per kategori.
- **Dampak bila belum diputuskan:** Tahap 02 merancang struktur rubrik yang dapat dikonfigurasi; isi rubrik diisi setelah keputusan organisasi.

### U-009 — Biaya, rekening bank, e-wallet, tenggat, refund

- **Keputusan saat ini:** Belum ditentukan. Kelola melalui Admin; jangan memasukkan nominal/rekening palsu. Tahap awal dapat memakai verifikasi manual.
- **Hal yang perlu diputuskan:** Besaran biaya per jenis UKT/kegiatan; rekening bank/e-wallet resmi; tenggat pembayaran; kebijakan refund/pembatalan.
- **Opsi:** A. Biaya per event (ditetapkan Admin saat membuat event). B. Tarif standar per tingkatan/jenis UKT.
- **Rekomendasi:** A dengan tarif standar opsional sebagai template; nilai hanya dari pemilik proyek.
- **Dampak bila belum diputuskan:** Tidak ada nominal apa pun di sistem; field biaya ada sebagai konfigurasi kosong; pembayaran manual dengan verifikasi Admin tetap dapat dirancang.

### U-010 — Kuota, daftar tunggu, dokumen syarat UKT

- **Keputusan saat ini:** Belum ditentukan. Jadikan parameter per kegiatan; kebijakan final menunggu.
- **Hal yang perlu diputuskan:** Apakah kuota dipakai; apakah ada daftar tunggu; dokumen syarat apa yang wajib diunggah saat pendaftaran UKT.
- **Dampak bila belum diputuskan:** Kuota/daftar tunggu/dokumen syarat dirancang sebagai parameter opsional per event.

### U-011 — Nama pejabat, jabatan, dan struktur pengesah

- **Keputusan saat ini:** Belum diberikan. Gunakan istilah generik pejabat berwenang; jangan mengarang nama.
- **Hal yang perlu diputuskan:** Siapa (nama/jabatan organisasi) yang menjadi penguji, penanggung jawab UKT, dan pejabat pengesah; bagaimana struktur pengesahan per jenis UKT.
- **Dampak bila belum diputuskan:** Sistem memakai istilah generik + permission teknis (`ukt.score.practical`, `ukt.review`, `ukt.approve`); penunjukan per event dilakukan Admin setelah keputusan. Tahap 08 membutuhkan jawaban ini sebelum simulasi UKT nyata.

### U-012 — Apakah anggota boleh aktif di beberapa cabang bersamaan

- **Keputusan saat ini:** Belum ditentukan. Simpan histori afiliasi; jangan tetapkan aturan multi-cabang secara sepihak.
- **Hal yang perlu diputuskan:** Apakah satu anggota boleh memiliki lebih dari satu afiliasi cabang aktif sekaligus.
- **Opsi:** A. Satu afiliasi aktif. B. Beberapa afiliasi aktif diizinkan (dengan satu cabang utama). C. Beberapa afiliasi aktif tanpa cabang utama.
- **Rekomendasi:** A sebagai default sementara sampai organisasi memutuskan.
- **Dampak bila belum diputuskan:** Data model mendukung histori afiliasi; aturan validasi mengikuti opsi yang dipilih di Tahap 02.

### U-013 — Kanal eksternal notifikasi (email/WhatsApp/SMS)

- **Keputusan saat ini:** Belum diputuskan. In-app notification sebagai rancangan dasar; integrasi eksternal menunggu persetujuan/provider.
- **Hal yang perlu diputuskan:** Apakah notifikasi dikirim via email/WhatsApp/SMS, provider apa, dan biayanya.
- **Dampak bila belum diputuskan:** Rilis awal memakai notifikasi in-app; integrasi eksternal masuk backlog.

### U-014 — Payment gateway

- **Keputusan saat ini:** Belum diputuskan. Jangan integrasikan layanan berbayar; rancangan awal transfer bank/e-wallet manual dengan verifikasi Admin.
- **Hal yang perlu diputuskan:** Apakah memakai payment gateway, provider apa, dan siapa menanggung biaya layanan.
- **Dampak bila belum diputuskan:** Rilis awal memakai pembayaran manual; gateway masuk backlog (bukan rilis awal).

### U-015 — Domain, hosting, backup produksi, dan jadwal pemulihan

- **Keputusan saat ini:** Belum diputuskan. Jangan membeli layanan atau melakukan deployment tanpa instruksi. Ajukan rencana teknis.
- **Hal yang perlu diputuskan:** Domain, layanan hosting, lokasi backup produksi, RPO/RTO.
- **Dampak bila belum diputuskan:** Tahap 02 mengajukan rencana teknis; Tahap 11 tidak dapat berjalan tanpa keputusan ini. Jangan mengarang target RPO/RTO.

### U-016 — Umur anggota, data wali, persetujuan orang tua

- **Keputusan saat ini:** Belum diputuskan. Terapkan minimisasi data dan akses terbatas; kebijakan akhir mengikuti organisasi dan hukum yang berlaku.
- **Hal yang perlu diputuskan:** Batas umur anggota; data wali yang dikumpulkan; bentuk persetujuan orang tua; siapa mengakses data anak di bawah umur.
- **Dampak bila belum diputuskan:** Rancangan memakai minimisasi data + akses terbatas; field wali disiapkan sebagai opsional sampai ada kebijakan. Risiko R-013 tetap terbuka.

### U-017 — Nomor/format sertifikat dan tanda tangan digital

- **Keputusan saat ini:** Belum diputuskan. Sediakan metadata fleksibel; jangan menganggap tanda tangan digital/QR sebagai keharusan final.
- **Hal yang perlu diputuskan:** Format penomoran sertifikat; apakah memakai tanda tangan digital; apakah QR/URL verifikasi publik diaktifkan.
- **Dampak bila belum diputuskan:** Sertifikat memakai metadata fleksibel (nomor opsional); QR verifikasi adalah rekomendasi yang menunggu persetujuan.

### U-018 — Apakah pendaftaran online diperlukan untuk semua kegiatan non-UKT

- **Keputusan saat ini:** Belum diputuskan. Jadikan opsi per kegiatan, bukan wajib.
- **Dampak bila belum diputuskan:** Pendaftaran kegiatan dirancang sebagai opsi per kegiatan; tidak ada kewajiban otomatis.

### U-019 — Detail data wajib profil dan dokumen anggota

- **Keputusan saat ini:** Perlu validasi. Mulai dari kebutuhan yang disebutkan; tandai tambahan sebagai opsional sampai disepakati.
- **Hal yang perlu diputuskan:** Field profil mana yang wajib vs opsional; dokumen apa yang wajib diunggah anggota.
- **Dampak bila belum diputuskan:** Tahap 02 memakai daftar field dari feature-spec §3 sebagai dasar; tambahan ditandai opsional.

### U-020 — Kebijakan privasi, retensi, dan permintaan penghapusan data

- **Keputusan saat ini:** Perlu kebijakan. Rancang kemampuan teknis dan ajukan dokumen kebijakan sebelum peluncuran.
- **Hal yang perlu diputuskan:** Tujuan pemrosesan data; masa retensi; prosedur permintaan penghapusan/anonimisasi; kontak penanggung jawab data.
- **Dampak bila belum diputuskan:** Sistem merancang kemampuan teknis (soft delete/arsip, audit, pembatasan akses); dokumen kebijakan wajib ada sebelum go-live (SECURITY-PRIVACY §9).

## 3. Decision request baru dari analisis Tahap 01

Temuan ambiguitas selama penyusunan sitemap, user flow, dan matriks akses. Tidak ada yang menghentikan analisis Tahap 01; masing-masing memakai default sementara yang aman (tercantum) sampai pemilik proyek memutuskan.

### N-001 — Direktori anggota internal untuk Siswa

- **Keputusan saat ini:** Belum ada. Default sementara: Siswa hanya melihat profil sendiri; tidak melihat daftar anggota lain.
- **Hal yang perlu diputuskan:** Apakah Siswa boleh melihat daftar anggota (mis. anggota satu cabang) sebagai direktori internal?
- **Opsi:** A. Tidak (default sementara). B. Ya, hanya anggota cabang yang sama, tanpa data pribadi sensitif. C. Ya, semua anggota, tanpa data pribadi sensitif.
- **Dampak:** Memengaruhi `PERMISSION-MATRIX.md` §3.2 dan privasi (R-003). Rekomendasi: B bila organisasi menginginkan direktori internal; A bila tidak diperlukan.

### N-002 — Edit cabang di luar tanggung jawab

- **Keputusan saat ini:** Belum ada. Default sementara: Kader/Pendekar mengelola cabang yang menjadi tanggung jawabnya (terkait U-004).
- **Hal yang perlu diputuskan:** Apakah Kader/Pendekar boleh mengedit profil/roster cabang yang bukan tanggung jawabnya?
- **Opsi:** A. Tidak (default sementara). B. Ya, semua cabang (sejalan dengan opsi B pada U-004).
- **Dampak:** Bergantung pada jawaban U-004; diputuskan bersama U-004 sebelum produksi.

### N-003 — Rangkap peran UKT oleh satu orang

- **Keputusan saat ini:** Belum ada. Default sementara: satu orang tidak merangkap penguji + penanggung jawab + pejabat pengesah pada hasil UKT yang sama (pemisahan tugas).
- **Hal yang perlu diputuskan:** Apakah satu orang boleh merangkap dua/ketiga peran tersebut pada satu hasil UKT?
- **Opsi:** A. Tidak boleh rangkap (default sementara; kontrol terkuat). B. Boleh merangkap penguji + penanggung jawab, tetapi pengesah harus orang lain. C. Boleh merangkap semua (tidak disarankan — melemahkan kontrol R-006).
- **Rekomendasi:** A atau B; C tidak direkomendasikan.
- **Dampak:** Memengaruhi validasi backend pada alur pengesahan (F-14) dan pengujian Tahap 10.

### N-004 — Pencatatan hasil UKT tidak lulus

- **Keputusan saat ini:** Belum ada.
- **Hal yang perlu diputuskan:** Apakah hasil UKT yang tidak lulus dicatat pada riwayat tingkatan anggota, atau hanya pada hasil UKT (tanpa perubahan tingkatan)?
- **Opsi:** A. Hanya pada hasil UKT; riwayat tingkatan hanya mencatat perubahan tingkat yang sah. B. Dicatat juga pada riwayat tingkatan sebagai entri "tidak naik tingkat" (tanpa perubahan level aktif).
- **Rekomendasi:** A — riwayat tingkatan hanya untuk perubahan yang sah; hasil tidak lulus tetap terlacak di hasil UKT.
- **Dampak:** Memengaruhi isi `rank_histories` dan laporan UKT (Tahap 02/08).

### N-005 — Batasan peserta UKT Cabang

- **Keputusan saat ini:** Belum ada.
- **Hal yang perlu diputuskan:** Apakah UKT Cabang hanya boleh diikuti anggota cabang penyelenggara, atau terbuka untuk anggota cabang lain?
- **Opsi:** A. Hanya anggota cabang penyelenggara. B. Terbuka untuk semua anggota yang memenuhi syarat tingkatan. C. Terbuka dengan persetujuan cabang penyelenggara.
- **Dampak:** Memengaruhi eligibility pendaftaran UKT Cabang (F-11) dan konfigurasi event.

### N-006 — Ambang penguncian akun dan pemulihan

- **Keputusan saat ini:** Belum ada.
- **Hal yang perlu diputuskan:** Berapa kali gagal login memicu penguncian akun, berapa lama penguncian berlangsung, dan apakah unlock otomatis atau hanya oleh Admin.
- **Opsi:** A. Kunci sementara otomatis (durasi konfigurasi) lalu terbuka sendiri. B. Kunci sampai Admin membuka. C. Kombinasi: kunci sementara untuk percobaan gagal ringan, kunci permanen sampai Admin membuka setelah ambang lebih tinggi.
- **Rekomendasi:** A atau C; nilai ambang dan durasi adalah konfigurasi (bukan angka yang di-hard-code).
- **Dampak:** Memengaruhi implementasi autentikasi Tahap 04 dan pengujian keamanan Tahap 10.

### N-007 — Kanal penyampaian kredensial aktivasi

- **Keputusan saat ini:** Belum ada.
- **Hal yang perlu diputuskan:** Bagaimana password sementara/kredensial aktivasi disampaikan kepada anggota baru secara aman (tatap muka, pesan pribadi, atau kanal lain)?
- **Dampak:** Memengaruhi alur F-02/F-03; tidak boleh mengirim password melalui kanal yang tidak aman atau mencatatnya di log. Terkait U-013 bila memakai kanal eksternal.

### N-008 — Kebijakan kekuatan password

- **Keputusan saat ini:** Belum ada.
- **Hal yang perlu diputuskan:** Panjang minimum dan kompleksitas password anggota.
- **Opsi:** A. Panjang minimum saja (konfigurasi). B. Panjang minimum + kompleksitas (huruf besar/kecil, angka).
- **Rekomendasi:** A dengan panjang minimum yang wajar; B bila organisasi menginginkan. Nilai adalah konfigurasi.
- **Dampak:** Validasi pada ganti password dan reset (Tahap 04).

### N-009 — Pengajuan pindah cabang oleh anggota

- **Keputusan saat ini:** Belum ada.
- **Hal yang perlu diputuskan:** Apakah anggota dapat mengajukan pindah cabang sendiri (lalu disetujui pengelola), atau perpindahan hanya dilakukan oleh Kader/Pendekar/Admin?
- **Opsi:** A. Hanya pengelola yang memindahkan (alur F-06 saat ini). B. Anggota mengajukan, pengelola menyetujui/menolak.
- **Rekomendasi:** A untuk rilis awal; B sebagai backlog bila diinginkan.
- **Dampak:** Menambah alur pengajuan/persetujuan bila opsi B dipilih.

### N-010 — Status awal prestasi (draft vs langsung menunggu verifikasi)

- **Keputusan saat ini:** Belum ada. Default rancangan: anggota menyimpan draft lalu mengirim untuk verifikasi.
- **Hal yang perlu diputuskan:** Apakah prestasi baru langsung berstatus menunggu verifikasi, atau ada status draft terlebih dahulu?
- **Opsi:** A. Draft dulu, lalu dikirim (default rancangan). B. Langsung menunggu verifikasi saat disimpan.
- **Rekomendasi:** A — memberi anggota kesempatan melengkapi sebelum review.
- **Dampak:** Kecil; memengaruhi status awal pada F-07 dan state machine Tahap 02.

### N-011 — Pedoman penilaian esai ujian teori

- **Keputusan saat ini:** Belum ada.
- **Hal yang perlu diputuskan:** Siapa menilai esai, memakai pedoman/rubrik apa, dan apakah ada nilai per soal atau per ujian.
- **Dampak:** Memengaruhi alur F-12 dan konfigurasi bank soal; pedoman esai mengikuti keputusan organisasi (terkait U-007/U-008).

## 4. Cara memutuskan

1. Pemilik proyek menjawab per ID (langsung atau melalui formulir `templates/DECISION-REQUEST.md`).
2. Jawaban yang disetujui dicatat ke `PROJECT_DECISIONS.md` sebagai D-xxx baru (atau pembaruan U-xxx) mengikuti prosedur §D di file itu, dengan tanggal dan persetujuan eksplisit.
3. Dokumen Tahap 01 yang terdampak (`PRODUCT-REQUIREMENTS.md`, `SITEMAP.md`, `USER-FLOWS.md`, `PERMISSION-MATRIX.md`, `PRIORITIZED-BACKLOG.md`) diperbarui agar konsisten.
4. Keputusan yang belum dijawab tidak menghentikan tahap yang tidak bergantung padanya; default sementara yang aman tetap berlaku dan dicatat di sini.

