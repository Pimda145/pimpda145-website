@extends('layouts.app')

@section('title', 'Admin — Terbitkan Sertifikat — PIMPDA 145')

@section('content')
    <h1>Admin — Terbitkan Sertifikat</h1>
    <div class="card form-narrow">
        <form method="POST" action="{{ route('admin.certificates.issue.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="field">
                <label for="member_id">Anggota</label>
                <select id="member_id" name="member_id" required>
                    @foreach($members as $member)
                        <option value="{{ $member->id }}">{{ $member->full_name }} ({{ $member->account?->nbdts }})</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="certificate_type">Jenis sertifikat</label>
                <select id="certificate_type" name="certificate_type" required>
                    <option value="kegiatan">Kegiatan</option>
                    <option value="pelatihan">Pelatihan</option>
                    <option value="lainnya">Lainnya</option>
                </select>
                <p class="muted">Sertifikat UKT tidak diterbitkan di sini — sertifikat UKT hanya diterbitkan setelah hasil UKT disahkan (Tahap 08).</p>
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
                <label for="certificate_number">Nomor sertifikat (bila ada)</label>
                <input type="text" id="certificate_number" name="certificate_number" value="{{ old('certificate_number') }}" maxlength="100">
            </div>
            <div class="field">
                <label for="file">File sertifikat (PDF/dokumen/gambar, maks. 10 MB)</label>
                <input type="file" id="file" name="file">
            </div>
            <button class="btn btn-primary" type="submit">Terbitkan Sertifikat</button>
            <a class="btn" href="{{ route('admin.achievements.index') }}">Batal</a>
        </form>
    </div>
@endsection
