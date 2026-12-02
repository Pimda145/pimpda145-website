@extends('layouts.app')

@section('title', 'Admin — Buat Pengumuman — PIMPDA 145')

@section('content')
    <h1>Admin — Buat Pengumuman</h1>
    <div class="card form-narrow">
        <form method="POST" action="{{ route('admin.announcements.store') }}">
            @csrf
            <div class="field">
                <label for="title">Judul</label>
                <input type="text" id="title" name="title" value="{{ old('title') }}" required maxlength="255">
            </div>
            <div class="field">
                <label for="body">Isi pengumuman</label>
                <textarea id="body" name="body" required>{{ old('body') }}</textarea>
            </div>
            <div class="field">
                <label for="expires_at">Berlaku sampai (opsional)</label>
                <input type="datetime-local" id="expires_at" name="expires_at">
            </div>
            <button class="btn btn-primary" type="submit">Simpan sebagai Draft</button>
            <a class="btn" href="{{ route('admin.announcements.index') }}">Batal</a>
        </form>
    </div>
@endsection
