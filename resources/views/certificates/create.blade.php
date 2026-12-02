@extends('layouts.app')

@section('title', 'Unggah Sertifikat — PIMPDA 145')

@section('content')
    <h1>Unggah Sertifikat</h1>
    <div class="card form-narrow">
        <form method="POST" action="{{ route('certificates.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="field">
                <label for="certificate_type">Jenis sertifikat</label>
                <select id="certificate_type" name="certificate_type" required>
                    <option value="ukt" @selected(old('certificate_type') === 'ukt')>UKT</option>
                    <option value="kegiatan" @selected(old('certificate_type') === 'kegiatan')>Kegiatan</option>
                    <option value="pelatihan" @selected(old('certificate_type') === 'pelatihan')>Pelatihan</option>
                    <option value="lainnya" @selected(old('certificate_type') === 'lainnya')>Lainnya</option>
                </select>
            </div>
            <div class="field">
                <label for="title">Judul sertifikat</label>
                <input type="text" id="title" name="title" value="{{ old('title') }}" required maxlength="255">
            </div>
            <div class="field">
                <label for="issuer">Penerbit</label>
                <input type="text" id="issuer" name="issuer" value="{{ old('issuer') }}" maxlength="255">
            </div>
            <div class="field">
                <label for="issue_date">Tanggal terbit</label>
                <input type="date" id="issue_date" name="issue_date" value="{{ old('issue_date') }}">
            </div>
            <div class="field">
                <label for="certificate_number">Nomor sertifikat (bila ada dari penerbit)</label>
                <input type="text" id="certificate_number" name="certificate_number" value="{{ old('certificate_number') }}" maxlength="100">
            </div>
            <div class="field">
                <label for="file">File sertifikat (PDF/dokumen/gambar, maks. 10 MB)</label>
                <input type="file" id="file" name="file">
            </div>
            <p class="muted">Sertifikat yang diunggah langsung menunggu verifikasi Admin. Nomor sertifikat tidak dibuat oleh sistem — hanya diisi bila ada dari penerbit (format resmi menunggu U-017).</p>
            <button class="btn btn-primary" type="submit">Unggah Sertifikat</button>
            <a class="btn" href="{{ route('certificates.index') }}">Batal</a>
        </form>
    </div>
@endsection
