@extends('layouts.app')

@section('title', 'Admin — '.$album->title.' — PIMPDA 145')

@section('content')
    <h1>Admin — {{ $album->title }}</h1>
    <p>
        <a class="btn" href="{{ route('admin.gallery.index') }}">Kembali ke daftar</a>
    </p>
    <div class="card">
        <dl class="kv">
            <dt>Kegiatan</dt><dd>{{ $album->activity?->title ?? '—' }}</dd>
            <dt>Status</dt><dd>{{ $album->status }}</dd>
            <dt>Terbit</dt><dd>{{ $album->published_at?->format('d M Y H:i') ?? '—' }}</dd>
        </dl>
        <p>{{ $album->description }}</p>
        @if($album->status !== 'published')
            <form method="POST" action="{{ route('admin.gallery.publish', $album) }}">
                @csrf
                <button class="btn btn-primary" type="submit">Terbitkan Album</button>
            </form>
        @endif
    </div>
    <div class="card">
        <h2>Item Media ({{ $album->items->count() }})</h2>
        @if($album->items->isEmpty())
            <p class="muted">Album belum memiliki item media. Tambahkan foto/video di bawah.</p>
        @else
            <div class="stats-grid">
                @foreach($album->items as $item)
                    <figure class="stat-card">
                        @if(str_starts_with($item->fileAsset?->mime_type ?? '', 'video/'))
                            <video controls preload="none" style="max-width:100%;" src="{{ route('api.files.download', $item->fileAsset) }}"></video>
                        @else
                            <img src="{{ route('api.files.download', $item->fileAsset) }}" alt="{{ $item->alt_text }}" style="max-width:100%;">
                        @endif
                        <figcaption>{{ $item->title ?? $item->alt_text }}</figcaption>
                        <form method="POST" action="{{ route('admin.gallery.items.destroy', $item) }}">
                            @csrf
                            @method('DELETE')
                            <input type="text" name="reason" placeholder="Alasan penghapusan" required maxlength="500" aria-label="Alasan penghapusan item galeri">
                            <button class="btn" type="submit">Hapus Item</button>
                        </form>
                    </figure>
                @endforeach
            </div>
        @endif
        <h3>Tambah item media</h3>
        <form method="POST" action="{{ route('admin.gallery.items.store', $album) }}" enctype="multipart/form-data">
            @csrf
            <div class="field">
                <label for="file">File gambar/video (gambar maks. 10 MB, video maks. 50 MB)</label>
                <input type="file" id="file" name="file" required>
            </div>
            <div class="field">
                <label for="title">Judul (opsional)</label>
                <input type="text" id="title" name="title" maxlength="255">
            </div>
            <div class="field">
                <label for="alt_text">Teks alternatif (wajib — aksesibilitas)</label>
                <input type="text" id="alt_text" name="alt_text" required maxlength="255">
            </div>
            <button class="btn btn-primary" type="submit">Unggah Item</button>
        </form>
    </div>
@endsection
