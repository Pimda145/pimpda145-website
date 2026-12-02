@extends('layouts.app')

@section('title', $material->title.' — Materi — PIMPDA 145')

@section('content')
    <div class="card">
        <h1>{{ $material->title }}</h1>
        <p class="muted">{{ $material->category?->name ?? '—' }} &middot; Diterbitkan {{ $material->published_at?->format('d M Y') }}</p>
        <div>{{ $material->body }}</div>
        @if($material->attachments->isNotEmpty())
            <h2>Lampiran</h2>
            <ul>
                @foreach($material->attachments as $attachment)
                    <li>
                        <a href="{{ route('api.files.download', $attachment->fileAsset) }}">{{ $attachment->label ?? $attachment->fileAsset?->original_name }}</a>
                        <span class="muted">({{ number_format($attachment->fileAsset?->size_bytes ?? 0) }} byte)</span>
                    </li>
                @endforeach
            </ul>
        @endif
        <p><a class="btn" href="{{ route('materials.index') }}">Kembali ke daftar materi</a></p>
    </div>
@endsection
