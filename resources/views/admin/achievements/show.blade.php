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
                @if($achievement->files->isEmpty())
                    —
                @else
                    @foreach($achievement->files as $file)
                        <a href="{{ route('api.files.download', ['asset' => $file->file_asset_id]) }}">{{ $file->fileAsset?->original_name ?? 'File' }}</a><br>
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
