@extends('layouts.app')

@section('title', $announcement->title.' — Pengumuman — PIMPDA 145')

@section('content')
    <div class="card">
        <h1>{{ $announcement->title }}</h1>
        <p class="muted">Diterbitkan {{ $announcement->published_at?->format('d M Y H:i') }}</p>
        <p>{{ $announcement->body }}</p>
        <p><a class="btn" href="{{ route('announcements.index') }}">Kembali ke daftar pengumuman</a></p>
    </div>
@endsection
