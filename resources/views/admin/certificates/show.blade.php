@extends('layouts.app')

@section('title', 'Admin — Verifikasi Sertifikat — PIMPDA 145')

@section('content')
    <h1>Admin — Verifikasi Sertifikat</h1>
    <div class="card">
        <dl class="kv">
            <dt>Pemilik</dt>
            <dd>{{ $certificate->member?->full_name }} ({{ $certificate->member?->account?->nbdts }})</dd>
            <dt>Jenis sertifikat</dt>
            <dd>{{ $certificate->certificate_type }}</dd>
            <dt>Judul</dt>
            <dd>{{ $certificate->title }}</dd>
            <dt>Penerbit</dt>
            <dd>{{ $certificate->issuer ?? '—' }}</dd>
            <dt>Tanggal terbit</dt>
            <dd>{{ $certificate->issue_date?->format('d-m-Y') ?? '—' }}</dd>
            <dt>Nomor sertifikat</dt>
            <dd>{{ $certificate->certificate_number ?? '—' }}</dd>
            <dt>Status</dt>
            <dd><span class="badge">{{ $certificate->verification_status }}</span></dd>
            <dt>File</dt>
            <dd>
                @if($certificate->fileAsset)
                    <a href="{{ route('api.files.download', ['asset' => $certificate->file_asset_id]) }}">{{ $certificate->fileAsset->original_name }}</a>
                @else
                    —
                @endif
            </dd>
        </dl>
    </div>
    <div class="card">
        <h2>Keputusan Verifikasi</h2>
        <form method="POST" action="{{ route('admin.certificates.verify', $certificate) }}">
            @csrf
            <div class="field">
                <label for="decision">Keputusan</label>
                <select id="decision" name="decision" required>
                    <option value="verified">Terverifikasi</option>
                    <option value="needs_revision">Perlu Perbaikan</option>
                    <option value="rejected">Ditolak</option>
                </select>
            </div>
            <div class="field">
                <label for="note">Alasan / catatan (wajib bila perlu perbaikan atau ditolak)</label>
                <textarea id="note" name="note">{{ old('note') }}</textarea>
            </div>
            <button class="btn btn-primary" type="submit">Simpan Keputusan</button>
            <a class="btn" href="{{ route('admin.achievements.index') }}">Kembali ke Antrean</a>
        </form>
    </div>
    @if($certificate->verification_status === 'verified')
        <div class="card">
            <h2>Cabut Sertifikat</h2>
            <form method="POST" action="{{ route('admin.certificates.revoke', $certificate) }}">
                @csrf
                <div class="field">
                    <label for="reason">Alasan pencabutan</label>
                    <textarea id="reason" name="reason" required>{{ old('reason') }}</textarea>
                </div>
                <button class="btn" type="submit">Cabut Sertifikat</button>
            </form>
        </div>
    @endif
@endsection
