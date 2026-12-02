@extends('layouts.app')

@section('title', 'Admin — Buat Album — PIMPDA 145')

@section('content')
    <h1>Admin — Buat Album Galeri</h1>
    <div class="card form-narrow">
        <form method="POST" action="{{ route('admin.gallery.store') }}">
            @csrf
            <div class="field">
                <label for="activity_id">Kegiatan terkait (opsional)</label>
                <select id="activity_id" name="activity_id">
                    <option value="">— Tanpa kegiatan —</option>
                    @foreach($activities as $activity)
                        <option value="{{ $activity->id }}">{{ $activity->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="title">Judul album</label>
                <input type="text" id="title" name="title" value="{{ old('title') }}" required maxlength="255">
            </div>
            <div class="field">
                <label for="description">Deskripsi</label>
                <textarea id="description" name="description">{{ old('description') }}</textarea>
            </div>
            <button class="btn btn-primary" type="submit">Simpan sebagai Draft</button>
            <a class="btn" href="{{ route('admin.gallery.index') }}">Batal</a>
        </form>
    </div>
@endsection
