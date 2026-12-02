@extends('layouts.app')

@section('title', 'Admin — Ubah Kegiatan — PIMPDA 145')

@section('content')
    <h1>Admin — Ubah Kegiatan: {{ $activity->title }}</h1>
    <div class="card form-narrow">
        <form method="POST" action="{{ route('admin.activities.update', $activity) }}">
            @csrf
            @method('PATCH')
            <div class="field">
                <label for="category_id">Kategori</label>
                <select id="category_id" name="category_id">
                    <option value="">— Tanpa kategori —</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected($activity->category_id === $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="title">Judul kegiatan</label>
                <input type="text" id="title" name="title" value="{{ old('title', $activity->title) }}" required maxlength="255">
            </div>
            <div class="field">
                <label for="description">Deskripsi</label>
                <textarea id="description" name="description">{{ old('description', $activity->description) }}</textarea>
            </div>
            <div class="field">
                <label for="organizer">Penyelenggara</label>
                <input type="text" id="organizer" name="organizer" value="{{ old('organizer', $activity->organizer) }}" maxlength="255">
            </div>
            <div class="field">
                <label for="starts_at">Mulai</label>
                <input type="datetime-local" id="starts_at" name="starts_at" value="{{ old('starts_at', $activity->starts_at?->format('Y-m-d\TH:i')) }}" required>
            </div>
            <div class="field">
                <label for="ends_at">Selesai</label>
                <input type="datetime-local" id="ends_at" name="ends_at" value="{{ old('ends_at', $activity->ends_at?->format('Y-m-d\TH:i')) }}">
            </div>
            <div class="field">
                <label for="location">Lokasi</label>
                <input type="text" id="location" name="location" value="{{ old('location', $activity->location) }}" maxlength="500">
            </div>
            <div class="field">
                <label for="target_audience">Target peserta</label>
                <textarea id="target_audience" name="target_audience">{{ old('target_audience', $activity->target_audience) }}</textarea>
            </div>
            <div class="field">
                <label for="requirements">Persyaratan</label>
                <textarea id="requirements" name="requirements">{{ old('requirements', $activity->requirements) }}</textarea>
            </div>
            <div class="field">
                <label for="contact_info">Kontak</label>
                <input type="text" id="contact_info" name="contact_info" value="{{ old('contact_info', $activity->contact_info) }}" maxlength="500">
            </div>
            <div class="field">
                <label for="registration_enabled">Buka pendaftaran online</label>
                <input type="checkbox" id="registration_enabled" name="registration_enabled" value="1" @checked(old('registration_enabled', $activity->registration_enabled))>
            </div>
            <div class="field">
                <label for="quota">Kuota (kosongkan = tanpa batas)</label>
                <input type="number" id="quota" name="quota" value="{{ old('quota', $activity->quota) }}" min="1">
            </div>
            <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
            <a class="btn" href="{{ route('admin.activities.show', $activity) }}">Batal</a>
        </form>
    </div>
@endsection
