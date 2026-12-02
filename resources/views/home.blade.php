@extends('layouts.app')

@section('title', 'Beranda — PIMPDA 145 Kabupaten Serang')

@section('content')
    <div class="card">
        <h1>PIMPDA 145 Kabupaten Serang</h1>
        <p>Sistem Informasi dan Manajemen Organisasi Pimpinan Daerah 145 Kabupaten Serang (Tapak Suci).</p>
        <div class="placeholder-box">
            [PLACEHOLDER] Logo resmi dan foto organisasi menunggu file resmi (U-001).
        </div>
        <p><a class="btn btn-primary" href="{{ route('login') }}">Login Anggota</a></p>
    </div>

    @if($announcements->isNotEmpty())
        <div class="card">
            <h2>Pengumuman</h2>
            @foreach($announcements as $announcement)
                <div>
                    <strong>{{ $announcement->title }}</strong>
                    <span class="muted">{{ $announcement->published_at?->format('d M Y') }}</span>
                    <p>{{ \Illuminate\Support\Str::limit($announcement->body, 200) }}</p>
                </div>
            @endforeach
            <p><a class="btn" href="{{ route('public.announcements') }}">Semua pengumuman</a></p>
        </div>
    @endif

    @if($activities->isNotEmpty())
        <div class="card">
            <h2>Kegiatan Mendatang</h2>
            @foreach($activities as $activity)
                <div>
                    <strong><a href="{{ route('public.activities.show', $activity->slug) }}">{{ $activity->title }}</a></strong>
                    <span class="muted">{{ $activity->starts_at?->format('d M Y H:i') }} &middot; {{ $activity->location ?? '—' }}</span>
                </div>
            @endforeach
            <p><a class="btn" href="{{ route('public.activities') }}">Semua kegiatan</a></p>
        </div>
    @endif

    @if($branches->isNotEmpty())
        <div class="card">
            <h2>Cabang Latihan</h2>
            @foreach($branches as $branch)
                <div>
                    <strong>{{ $branch->name }}</strong>
                    <span class="muted">{{ $branch->address ?? '—' }}</span>
                </div>
            @endforeach
            <p><a class="btn" href="{{ route('public.branches') }}">Semua cabang</a></p>
        </div>
    @endif

    @if($albums->isNotEmpty())
        <div class="card">
            <h2>Galeri</h2>
            @foreach($albums as $album)
                <div>
                    <strong><a href="{{ route('public.gallery.show', $album->slug) }}">{{ $album->title }}</a></strong>
                    <span class="muted">{{ $album->items()->count() }} item</span>
                </div>
            @endforeach
            <p><a class="btn" href="{{ route('public.gallery') }}">Semua galeri</a></p>
        </div>
    @endif

    @if($announcements->isEmpty() && $activities->isEmpty() && $branches->isEmpty() && $albums->isEmpty())
        <div class="card">
            <p class="muted">Belum ada pengumuman, kegiatan, cabang, atau galeri yang diterbitkan.</p>
        </div>
    @endif
@endsection
