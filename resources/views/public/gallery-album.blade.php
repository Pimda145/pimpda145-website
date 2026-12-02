@extends('layouts.app')

@section('title', $album->title.' — Galeri — PIMPDA 145')

@section('content')
    <div class="card">
        <h1>{{ $album->title }}</h1>
        @if($album->activity)
            <p class="muted">Kegiatan: {{ $album->activity->title }}</p>
        @endif
        <p>{{ $album->description }}</p>
        @if($album->items->isEmpty())
            <p class="muted">Album ini belum memiliki item media.</p>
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
                    </figure>
                @endforeach
            </div>
        @endif
        <p><a class="btn" href="{{ route('public.gallery') }}">Kembali ke galeri</a></p>
    </div>
@endsection
