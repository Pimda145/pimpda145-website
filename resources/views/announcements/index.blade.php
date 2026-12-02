@extends('layouts.app')

@section('title', 'Pengumuman — PIMPDA 145')

@section('content')
    <h1>Pengumuman</h1>
    <div class="card">
        @if($announcements->isEmpty())
            <p class="muted">Belum ada pengumuman yang diterbitkan.</p>
        @else
            @foreach($announcements as $announcement)
                <div>
                    <strong><a href="{{ route('announcements.show', $announcement) }}">{{ $announcement->title }}</a></strong>
                    <span class="muted">{{ $announcement->published_at?->format('d M Y') }}</span>
                    <p>{{ \Illuminate\Support\Str::limit($announcement->body, 200) }}</p>
                </div>
            @endforeach
        @endif
    </div>
@endsection
