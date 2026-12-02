@extends('layouts.app')

@section('title', 'Admin — Buat Kegiatan — PIMPDA 145')

@section('content')
    <h1>Admin — Buat Kegiatan</h1>
    <div class="card form-narrow">
        <form method="POST" action="{{ route('admin.activities.store') }}">
            @csrf
            <div class="field">
                <label for="category_id">Kategori</label>
                <select id="category_id" name="category_id">
                    <option value="">— Tanpa kategori —</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="title">Judul kegiatan</label>
                <input type="text" id="title" name="title" value="{{ old('title') }}" required maxlength="255">
            </div>
            <div class="field">
                <label for="description">Deskripsi</label>
                <textarea id="description" name="description">{{ old('description') }}</textarea>
            </div>
            <div class="field">
                <label for="organizer">Penyelenggara</label>
                <input type="text" id="organizer" name="organizer" value="{{ old('organizer') }}" maxlength="255">
            </div>
            <div class="field">
                <label for="starts_at">Mulai</label>
                <input type="datetime-local" id="starts_at" name="starts_at" required>
            </div>
            <div class="field">
                <label for="ends_at">Selesai</label>
                <input type="datetime-local" id="ends_at" name="ends_at">
            </div>
            <div class="field">
                <label for="location">Lokasi</label>
                <input type="text" id="location" name="location" value="{{ old('location') }}" maxlength="500">
            </div>
            <div class="field">
                <label for="target_audience">Target peserta</label>
                <textarea id="target_audience" name="target_audience">{{ old('target_audience') }}</textarea>
            </div>
            <div class="field">
                <label for="requirements">Persyaratan</label>
                <textarea id="requirements" name="requirements">{{ old('requirements') }}</textarea>
            </div>
            <div class="field">
                <label for="contact_info">Kontak</label>
                <input type="text" id="contact_info" name="contact_info" value="{{ old('contact_info') }}" maxlength="500">
            </div>
            <div class="field">
                <label for="registration_enabled">Buka pendaftaran online</label>
                <input type="checkbox" id="registration_enabled" name="registration_enabled" value="1" @checked(old('registration_enabled'))>
            </div>
            <div class="field">
                <label for="quota">Kuota (kosongkan = tanpa batas)</label>
                <input type="number" id="quota" name="quota" value="{{ old('quota') }}" min="1">
            </div>
            <button class="btn btn-primary" type="submit">Simpan sebagai Draft</button>
            <a class="btn" href="{{ route('admin.activities.index') }}">Batal</a>
        </form>
    </div>
@endsection
