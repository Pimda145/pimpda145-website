@extends('layouts.app')

@section('title', 'Sertifikat Saya — PIMPDA 145')

@section('content')
    <h1>Sertifikat Saya</h1>
    <div class="card">
        <form method="GET" action="{{ route('certificates.index') }}">
            <div class="field">
                <label for="q">Pencarian</label>
                <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}">
            </div>
            <div class="field">
                <label for="certificate_type">Jenis sertifikat</label>
                <select id="certificate_type" name="certificate_type">
                    <option value="">— Semua —</option>
                    @foreach(['ukt' => 'UKT', 'kegiatan' => 'Kegiatan', 'pelatihan' => 'Pelatihan', 'lainnya' => 'Lainnya'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['certificate_type'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="verification_status">Status verifikasi</label>
                <select id="verification_status" name="verification_status">
                    <option value="">— Semua —</option>
                    @foreach(['draft' => 'Draft', 'pending_verification' => 'Menunggu Verifikasi', 'verified' => 'Terverifikasi', 'needs_revision' => 'Perlu Perbaikan', 'rejected' => 'Ditolak', 'revoked' => 'Dicabut'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['verification_status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Cari</button>
            @if($canSubmit)
                <a class="btn" href="{{ route('certificates.create') }}">Unggah Sertifikat</a>
            @endif
        </form>
    </div>
    <div class="card">
        @if($certificates->isEmpty())
            <p class="muted">Belum ada sertifikat.</p>
        @else
            @foreach($certificates as $certificate)
                <div>
                    <strong><a href="{{ route('certificates.show', $certificate) }}">{{ $certificate->title }}</a></strong>
                    <span class="muted">{{ $certificate->certificate_type }} &middot; {{ $certificate->issuer ?? '—' }} &middot; {{ $certificate->issue_date?->format('d-m-Y') ?? '—' }}</span>
                    <span class="badge">{{ $certificate->verification_status }}</span>
                </div>
            @endforeach
            <div class="pagination">{{ $certificates->links() }}</div>
        @endif
    </div>
@endsection
