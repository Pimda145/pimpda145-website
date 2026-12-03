@extends('layouts.app')

@section('title', 'Admin — Tinjau Prestasi — PIMPDA 145')

@section('content')
    <h1>Admin — Tinjau Prestasi</h1>
    <div class="card">
        <dl class="kv">
            <dt>Pengaju</dt>
            <dd>{{ $achievement->member?->full_name }} ({{ $achievement->member?->account?->nbdts }})</dd>
            <dt>Event</dt>
            <dd>{{ $achievement->event_name }}</dd>
            <dt>Penyelenggara</dt>
            <dd>{{ $achievement->organizer ?? '—' }}</dd>
            <dt>Tanggal event</dt>
            <dd>{{ $achievement->event_date?->format('d-m-Y') ?? '—' }}</dd>
            <dt>Tingkat / wilayah</dt>
            <dd>{{ $achievement->event_level ?? '—' }}</dd>
            <dt>Jenis partisipasi</dt>
            <dd>{{ $achievement->participation_type === 'prestasi' ? 'Prestasi' : 'Pemasalan' }}</dd>
            <dt>Kategori / kelas / umur</dt>
            <dd>{{ $achievement->category ?? '—' }} / {{ $achievement->class_name ?? '—' }} / {{ $achievement->age_group ?? '—' }}</dd>
            <dt>Hasil</dt>
            <dd>{{ $achievement->result ?? '—' }}</dd>
            <dt>Deskripsi</dt>
            <dd>{{ $achievement->description ?? '—' }}</dd>
            <dt>Status</dt>
            <dd><span class="badge">{{ $achievement->review_status }}</span></dd>
            <dt>Bukti</dt>
            <dd>
                <p class="muted">Foto bukti ditampilkan sebagai versi scan berwarna. File asli disimpan sebagai arsip privat dan tidak ditampilkan di sini. Dokumen non-foto (mis. PDF) ditampilkan apa adanya.</p>
                @if($achievement->files->isEmpty())
                    —
                @else
                    @foreach($achievement->files as $file)
                        @php $display = $file->displayFileAsset(); @endphp
                        @if($file->hasScan() && $display !== null && str_starts_with((string) $display->mime_type, 'image/'))
                            <img src="{{ route('api.files.download', ['asset' => $display->id]) }}" alt="Versi scan bukti {{ $file->fileAsset?->original_name }}" style="max-width:100%;">
                            <br><span class="muted">Versi scan (berwarna) — {{ $file->fileAsset?->original_name }}</span>
                            @if($achievement->review_status === 'pending_review')
                                <form method="POST" action="{{ route('achievements.files.rotate', [$achievement, $file]) }}" style="display:inline;">
                                    @csrf
                                    <input type="hidden" name="degrees" value="90">
                                    <button class="btn" type="submit">Putar scan 90°</button>
                                </form>
                            @endif
                            <br>
                        @elseif($display !== null)
                            <a href="{{ route('api.files.download', ['asset' => $display->id]) }}">{{ $file->fileAsset?->original_name ?? 'File' }}</a><br>
                        @endif
                    @endforeach
                @endif
            </dd>
        </dl>
    </div>
    <div class="card">
        <h2>Keputusan Tinjauan</h2>
        <form method="POST" action="{{ route('admin.achievements.review', $achievement) }}">
            @csrf
            <div class="field">
                <label for="decision">Keputusan</label>
                <select id="decision" name="decision" required>
                    <option value="approved">Disetujui</option>
                    <option value="needs_revision">Perlu Perbaikan</option>
                    <option value="rejected">Ditolak</option>
                </select>
            </div>
            <div class="field">
                <label for="note">Alasan / catatan (wajib bila perlu perbaikan atau ditolak)</label>
                <textarea id="note" name="note">{{ old('note') }}</textarea>
            </div>
            <button class="btn btn-primary" type="submit">Simpan Keputusan</button>
            <a class="btn" href="{{ route('admin.achievements.index') }}">Kembali ke Antrean</a>
        </form>
    </div>
@endsection
