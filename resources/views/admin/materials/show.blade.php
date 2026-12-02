@extends('layouts.app')

@section('title', 'Admin — '.$material->title.' — PIMPDA 145')

@section('content')
    <h1>Admin — {{ $material->title }}</h1>
    <p>
        <a class="btn" href="{{ route('admin.materials.edit', $material) }}">Ubah</a>
        <a class="btn" href="{{ route('admin.materials.index') }}">Kembali ke daftar</a>
    </p>
    <div class="card">
        <dl class="kv">
            <dt>Kategori</dt><dd>{{ $material->category?->name ?? '—' }}</dd>
            <dt>Status</dt><dd>{{ $material->status }}</dd>
            <dt>Terbit</dt><dd>{{ $material->published_at?->format('d M Y H:i') ?? '—' }}</dd>
            <dt>Berakhir</dt><dd>{{ $material->expires_at?->format('d M Y H:i') ?? '—' }}</dd>
            <dt>Audience</dt><dd>{{ empty($material->target_levels) ? 'Semua anggota aktif' : implode(', ', $material->target_levels) }}</dd>
            <dt>Wajib</dt><dd>{{ $material->is_required ? 'Ya' : 'Tidak' }}</dd>
        </dl>
        <p>{{ $material->body }}</p>
        @if($material->status !== 'published')
            <form method="POST" action="{{ route('admin.materials.publish', $material) }}">
                @csrf
                <button class="btn btn-primary" type="submit">Terbitkan Sekarang</button>
            </form>
        @endif
        @if($material->status !== 'archived')
            <form method="POST" action="{{ route('admin.materials.archive', $material) }}">
                @csrf
                <div class="field">
                    <label for="reason">Alasan pengarsipan</label>
                    <input type="text" id="reason" name="reason" required maxlength="500">
                </div>
                <button class="btn" type="submit">Arsipkan</button>
            </form>
        @endif
    </div>
    <div class="card">
        <h2>Lampiran (storage privat)</h2>
        @if($material->attachments->isEmpty())
            <p class="muted">Belum ada lampiran.</p>
        @else
            <ul>
                @foreach($material->attachments as $attachment)
                    <li>
                        <a href="{{ route('api.files.download', $attachment->fileAsset) }}">{{ $attachment->label ?? $attachment->fileAsset?->original_name }}</a>
                        <span class="muted">({{ number_format($attachment->fileAsset?->size_bytes ?? 0) }} byte)</span>
                    </li>
                @endforeach
            </ul>
        @endif
        <form method="POST" action="{{ route('admin.materials.attachments.store', $material) }}" enctype="multipart/form-data">
            @csrf
            <div class="field">
                <label for="file">File (PDF/DOC/XLS/PPT/gambar, maks. 10 MB)</label>
                <input type="file" id="file" name="file" required>
            </div>
            <div class="field">
                <label for="label">Label lampiran</label>
                <input type="text" id="label" name="label" maxlength="255">
            </div>
            <button class="btn btn-primary" type="submit">Unggah Lampiran</button>
        </form>
    </div>
@endsection
