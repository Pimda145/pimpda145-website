@extends('layouts.app')

@section('title', 'Detail Sertifikat — PIMPDA 145')

@section('content')
    <h1>{{ $certificate->title }}</h1>
    <div class="card">
        <dl class="kv">
            <dt>Jenis sertifikat</dt>
            <dd>{{ $certificate->certificate_type }}</dd>
            <dt>Penerbit</dt>
            <dd>{{ $certificate->issuer ?? '—' }}</dd>
            <dt>Tanggal terbit</dt>
            <dd>{{ $certificate->issue_date?->format('d-m-Y') ?? '—' }}</dd>
            <dt>Nomor sertifikat</dt>
            <dd>{{ $certificate->certificate_number ?? '—' }}</dd>
            <dt>Status verifikasi</dt>
            <dd><span class="badge">{{ $certificate->verification_status }}</span></dd>
            <dt>Diverifikasi oleh</dt>
            <dd>{{ $certificate->verifier?->nbdts ?? '—' }} {{ $certificate->verified_at?->format('d-m-Y H:i') ?? '' }}</dd>
            <dt>File</dt>
            <dd>
                @if($certificate->fileAsset)
                    <a href="{{ route('api.files.download', ['asset' => $certificate->file_asset_id]) }}">{{ $certificate->fileAsset->original_name }}</a>
                @else
                    —
                @endif
            </dd>
        </dl>
        @if($certificate->isEditableByOwner())
            <p><a class="btn" href="{{ route('certificates.edit', $certificate) }}">Ubah</a></p>
        @endif
    </div>
    <p><a href="{{ route('certificates.index') }}">&larr; Kembali ke daftar sertifikat</a></p>
@endsection
