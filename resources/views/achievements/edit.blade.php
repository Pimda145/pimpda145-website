@extends('layouts.app')

@section('title', 'Ubah Prestasi — PIMPDA 145')

@section('content')
    <h1>Ubah Prestasi</h1>
    <div class="card form-narrow">
        <form method="POST" action="{{ route('achievements.update', $achievement) }}">
            @csrf
            @method('PATCH')
            <div class="field">
                <label for="event_name">Nama kejuaraan / event</label>
                <input type="text" id="event_name" name="event_name" value="{{ old('event_name', $achievement->event_name) }}" required maxlength="255">
            </div>
            <div class="field">
                <label for="organizer">Penyelenggara</label>
                <input type="text" id="organizer" name="organizer" value="{{ old('organizer', $achievement->organizer) }}" maxlength="255">
            </div>
            <div class="field">
                <label for="event_date">Tanggal event</label>
                <input type="date" id="event_date" name="event_date" value="{{ old('event_date', $achievement->event_date?->format('Y-m-d')) }}">
            </div>
            <div class="field">
                <label for="event_level">Tingkat / wilayah</label>
                <input type="text" id="event_level" name="event_level" value="{{ old('event_level', $achievement->event_level) }}" maxlength="100">
            </div>
            <div class="field">
                <label for="participation_type">Jenis partisipasi</label>
                <select id="participation_type" name="participation_type" required>
                    <option value="prestasi" @selected(old('participation_type', $achievement->participation_type) === 'prestasi')>Prestasi</option>
                    <option value="pemasalan" @selected(old('participation_type', $achievement->participation_type) === 'pemasalan')>Pemasalan</option>
                </select>
            </div>
            <div class="field">
                <label for="sport">Olahraga / cabang</label>
                <input type="text" id="sport" name="sport" value="{{ old('sport', $achievement->sport) }}" maxlength="100">
            </div>
            <div class="field">
                <label for="category">Kategori</label>
                <input type="text" id="category" name="category" value="{{ old('category', $achievement->category) }}" maxlength="100">
            </div>
            <div class="field">
                <label for="class_name">Kelas</label>
                <input type="text" id="class_name" name="class_name" value="{{ old('class_name', $achievement->class_name) }}" maxlength="100">
            </div>
            <div class="field">
                <label for="age_group">Kelompok umur</label>
                <input type="text" id="age_group" name="age_group" value="{{ old('age_group', $achievement->age_group) }}" maxlength="100">
            </div>
            <div class="field">
                <label for="result">Hasil / juara</label>
                <input type="text" id="result" name="result" value="{{ old('result', $achievement->result) }}" maxlength="255">
            </div>
            <div class="field">
                <label for="description">Deskripsi</label>
                <textarea id="description" name="description">{{ old('description', $achievement->description) }}</textarea>
            </div>
            <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
            <a class="btn" href="{{ route('achievements.show', $achievement) }}">Batal</a>
        </form>
    </div>
@endsection
