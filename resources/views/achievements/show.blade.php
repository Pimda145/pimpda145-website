@extends('layouts.app')

@section('title', 'Detail Prestasi — PIMPDA 145')

@section('content')
    <h1>{{ $achievement->event_name }}</h1>
    <div class="card">
        <dl class="kv">
            <dt>Penyelenggara</dt>
            <dd>{{ $achievement->organizer ?? '—' }}</dd>
            <dt>Tanggal event</dt>
            <dd>{{ $achievement->event_date?->format('d-m-Y') ?? '—' }}</dd>
            <dt>Tingkat / wilayah</dt>
            <dd>{{ $achievement->event_level ?? '—' }}</dd>
            <dt>Jenis partisipasi</dt>
            <dd>{{ $achievement->participation_type === 'prestasi' ? 'Prestasi' : 'Pemasalan' }}</dd>
            <dt>Olahraga / cabang</dt>
            <dd>{{ $achievement->sport ?? '—' }}</dd>
            <dt>Kategori</dt>
            <dd>{{ $achievement->category ?? '—' }}</dd>
            <dt>Kelas</dt>
            <dd>{{ $achievement->class_name ?? '—' }}</dd>
            <dt>Kelompok umur</dt>
            <dd>{{ $achievement->age_group ?? '—' }}</dd>
            <dt>Hasil / juara</dt>
            <dd>{{ $achievement->result ?? '—' }}</dd>
            <dt>Deskripsi</dt>
            <dd>{{ $achievement->description ?? '—' }}</dd>
            <dt>Status tinjauan</dt>
            <dd><span class="badge">{{ $achievement->review_status }}</span></dd>
            <dt>Dikirim</dt>
            <dd>{{ $achievement->submitted_at?->format('d-m-Y H:i') ?? '—' }}</dd>
            <dt>Catatan reviewer</dt>
            <dd>{{ $achievement->review_note ?? '—' }}</dd>
        </dl>
        @if($achievement->isEditableByOwner())
            <p>
                <a class="btn" href="{{ route('achievements.edit', $achievement) }}">Ubah</a>
            </p>
        @endif
        @if(in_array($achievement->review_status, ['draft', 'needs_revision'], true))
            @if($achievement->files->isEmpty())
                <p><strong>Bukti wajib:</strong> lampirkan minimal satu bukti (foto ijazah/sertifikat atau dokumen) sebelum mengirim — prestasi tanpa bukti tidak dapat dikirim untuk ditinjau.</p>
            @endif
            <form method="POST" action="{{ route('achievements.submit', $achievement) }}">
                @csrf
                <button class="btn btn-primary" type="submit">Kirim untuk Ditinjau</button>
            </form>
        @endif
    </div>
    <div class="card">
        <h2>Bukti</h2>
        <p class="muted">Foto bukti ditampilkan sebagai versi scan berwarna (lebih jelas, orientasi diperbaiki). File asli disimpan sebagai arsip privat dan tidak ditampilkan di sini. Dokumen non-foto (mis. PDF) ditampilkan apa adanya.</p>
        @if($achievement->files->isEmpty())
            <p class="muted">Belum ada bukti yang dilampirkan. Bukti wajib dilampirkan sebelum prestasi dikirim untuk ditinjau.</p>
        @else
            @foreach($achievement->files as $file)
                @php $display = $file->displayFileAsset(); @endphp
                <div>
                    @if($file->hasScan() && $display !== null && str_starts_with((string) $display->mime_type, 'image/'))
                        <img src="{{ route('api.files.download', ['asset' => $display->id]) }}" alt="Versi scan bukti {{ $file->fileAsset?->original_name }}" style="max-width:100%;">
                        <br><span class="muted">Versi scan (berwarna) — {{ $file->fileAsset?->original_name }}</span>
                        @if($achievement->isEditableByOwner())
                            <form method="POST" action="{{ route('achievements.files.rotate', [$achievement, $file]) }}" style="display:inline;">
                                @csrf
                                <input type="hidden" name="degrees" value="90">
                                <button class="btn" type="submit">Putar scan 90°</button>
                            </form>
                        @endif
                    @elseif($display !== null)
                        <a href="{{ route('api.files.download', ['asset' => $display->id]) }}">{{ $file->fileAsset?->original_name ?? 'File' }}</a>
                    @endif
                    <span class="muted">{{ $file->uploaded_at?->format('d-m-Y H:i') }}</span>
                </div>
            @endforeach
        @endif
        @if($achievement->isEditableByOwner())
            <form method="POST" action="{{ route('achievements.files.store', $achievement) }}" enctype="multipart/form-data">
                @csrf
                <div class="field">
                    <label for="file">Lampirkan bukti (PDF/dokumen/gambar, maks. 10 MB) — wajib sebelum dikirim</label>
                    <input type="file" id="file" name="file" required>
                </div>
                <button class="btn" type="submit">Unggah Bukti</button>
            </form>
        @endif
    </div>
    <p><a href="{{ route('achievements.index') }}">&larr; Kembali ke daftar prestasi</a></p>
@endsection
