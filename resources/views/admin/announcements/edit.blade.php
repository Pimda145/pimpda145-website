@extends('layouts.app')

@section('title', 'Admin — Ubah Pengumuman — PIMPDA 145')

@section('content')
    <h1>Admin — Ubah Pengumuman: {{ $announcement->title }}</h1>
    <div class="card form-narrow">
        <form method="POST" action="{{ route('admin.announcements.update', $announcement) }}">
            @csrf
            @method('PATCH')
            <div class="field">
                <label for="title">Judul</label>
                <input type="text" id="title" name="title" value="{{ old('title', $announcement->title) }}" required maxlength="255">
            </div>
            <div class="field">
                <label for="body">Isi pengumuman</label>
                <textarea id="body" name="body" required>{{ old('body', $announcement->body) }}</textarea>
            </div>
            <div class="field">
                <label for="expires_at">Berlaku sampai (opsional)</label>
                <input type="datetime-local" id="expires_at" name="expires_at" value="{{ old('expires_at', $announcement->expires_at?->format('Y-m-d\TH:i')) }}">
            </div>
            <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
            <a class="btn" href="{{ route('admin.announcements.index') }}">Batal</a>
        </form>
    </div>
@endsection
