@extends('layouts.app')

@section('title', 'Ubah Sertifikat — PIMPDA 145')

@section('content')
    <h1>Ubah Sertifikat</h1>
    <div class="card form-narrow">
        <form method="POST" action="{{ route('certificates.update', $certificate) }}" enctype="multipart/form-data">
            @csrf
            @method('PATCH')
            <div class="field">
                <label for="certificate_type">Jenis sertifikat</label>
                <select id="certificate_type" name="certificate_type" required>
                    @foreach(['ukt' => 'UKT', 'kegiatan' => 'Kegiatan', 'pelatihan' => 'Pelatihan', 'lainnya' => 'Lainnya'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('certificate_type', $certificate->certificate_type) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="title">Judul sertifikat</label>
                <input type="text" id="title" name="title" value="{{ old('title', $certificate->title) }}" required maxlength="255">
            </div>
            <div class="field">
                <label for="issuer">Penerbit</label>
                <input type="text" id="issuer" name="issuer" value="{{ old('issuer', $certificate->issuer) }}" maxlength="255">
            </div>
            <div class="field">
                <label for="issue_date">Tanggal terbit</label>
                <input type="date" id="issue_date" name="issue_date" value="{{ old('issue_date', $certificate->issue_date?->format('Y-m-d')) }}">
            </div>
            <div class="field">
                <label for="certificate_number">Nomor sertifikat (bila ada dari penerbit)</label>
                <input type="text" id="certificate_number" name="certificate_number" value="{{ old('certificate_number', $certificate->certificate_number) }}" maxlength="100">
            </div>
            <div class="field">
                <label for="file">Ganti file sertifikat (kosongkan bila tidak diganti)</label>
                <input type="file" id="file" name="file">
            </div>
            <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
            <a class="btn" href="{{ route('certificates.show', $certificate) }}">Batal</a>
        </form>
    </div>
@endsection
