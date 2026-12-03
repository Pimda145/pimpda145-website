@extends('layouts.app')

@section('title', 'Ajukan Prestasi — PIMPDA 145')

@section('content')
    <h1>Ajukan Prestasi</h1>
    <div class="card form-narrow">
        <form method="POST" action="{{ route('achievements.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="field">
                <label for="event_name">Nama kejuaraan / event</label>
                <input type="text" id="event_name" name="event_name" value="{{ old('event_name') }}" required maxlength="255">
            </div>
            <div class="field">
                <label for="organizer">Penyelenggara</label>
                <input type="text" id="organizer" name="organizer" value="{{ old('organizer') }}" maxlength="255">
            </div>
            <div class="field">
                <label for="event_date">Tanggal event</label>
                <input type="date" id="event_date" name="event_date" value="{{ old('event_date') }}">
            </div>
            <div class="field">
                <label for="event_level">Tingkat / wilayah</label>
                <input type="text" id="event_level" name="event_level" value="{{ old('event_level') }}" maxlength="100" placeholder="mis. Kota Serang">
            </div>
            <div class="field">
                <label for="participation_type">Jenis partisipasi</label>
                <select id="participation_type" name="participation_type" required>
                    <option value="prestasi" @selected(old('participation_type') === 'prestasi')>Prestasi</option>
                    <option value="pemasalan" @selected(old('participation_type') === 'pemasalan')>Pemasalan</option>
                </select>
            </div>
            <div class="field">
                <label for="sport">Olahraga / cabang</label>
                <input type="text" id="sport" name="sport" value="{{ old('sport') }}" maxlength="100" placeholder="mis. Tapak Suci">
            </div>
            <div class="field">
                <label for="category">Kategori</label>
                <input type="text" id="category" name="category" value="{{ old('category') }}" maxlength="100">
            </div>
            <div class="field">
                <label for="class_name">Kelas</label>
                <input type="text" id="class_name" name="class_name" value="{{ old('class_name') }}" maxlength="100" placeholder="mis. Kelas B Pra Remaja">
            </div>
            <div class="field">
                <label for="age_group">Kelompok umur</label>
                <input type="text" id="age_group" name="age_group" value="{{ old('age_group') }}" maxlength="100">
            </div>
            <div class="field">
                <label for="result">Hasil / juara</label>
                <input type="text" id="result" name="result" value="{{ old('result') }}" maxlength="255" placeholder="mis. Juara 1">
            </div>
            <div class="field">
                <label for="description">Deskripsi</label>
                <textarea id="description" name="description">{{ old('description') }}</textarea>
            </div>
            <div class="field">
                <label for="file">Bukti prestasi (foto ijazah/sertifikat atau dokumen, maks. 10 MB)</label>
                <input type="file" id="file" name="file">
                <p class="muted">Foto bukti ditampilkan sebagai versi scan berwarna. Bukti boleh ditambahkan di sini atau nanti dari halaman detail; prestasi tidak dapat dikirim untuk ditinjau sebelum ada minimal satu bukti.</p>
            </div>
            <p class="muted">Prestasi disimpan sebagai draft. Bukti wajib ada sebelum prestasi dikirim untuk ditinjau Admin.</p>
            <button class="btn btn-primary" type="submit">Simpan sebagai Draft</button>
            <a class="btn" href="{{ route('achievements.index') }}">Batal</a>
        </form>
    </div>
@endsection
