@extends('layouts.app')

@section('title', 'Profil Saya — PIMPDA 145')

@section('content')
    <h1>Profil Saya</h1>

    <div class="card">
        <div class="profile-photo-row">
            @include('partials.profile-photo', ['member' => $member, 'size' => 96])
            <div>
                <strong>{{ $member->full_name }}</strong><br>
                <span class="muted">{{ $member->account?->nbdts ?? '—' }} &middot; {{ $member->level?->name ?? '—' }}</span>
            </div>
        </div>
        <dl class="kv">
            <dt>NBDTS</dt>
            <dd><strong>{{ $member->account?->nbdts ?? '—' }}</strong></dd>
            <dt>Nama lengkap</dt>
            <dd>{{ $member->full_name }}</dd>
            <dt>Klasifikasi</dt>
            <dd>{{ $member->level?->name ?? '—' }} &middot; {{ $member->level?->melatiLabel() ?? '—' }}</dd>
            <dt>Status akun</dt>
            <dd><span class="badge">{{ $member->account?->account_status ?? '—' }}</span></dd>
            <dt>Tempat / tanggal lahir</dt>
            <dd>{{ $member->birth_place ?? '—' }} / {{ $member->birth_date?->format('d-m-Y') ?? '—' }}</dd>
            <dt>Sekolah / pendidikan</dt>
            <dd>{{ $member->education_name ?? '—' }}</dd>
            <dt>Alamat</dt>
            <dd>{{ $member->address ?? '—' }}</dd>
            <dt>Telepon</dt>
            <dd>{{ $member->phone ?? '—' }}</dd>
            <dt>Email</dt>
            <dd>{{ $member->email ?? '—' }}</dd>
            <dt>Tanggal bergabung</dt>
            <dd>{{ $member->joined_at?->format('d-m-Y') ?? '—' }}</dd>
            <dt>Kontak darurat</dt>
            <dd>{{ $member->emergency_contact_name ?? '—' }} ({{ $member->emergency_contact_phone ?? '—' }})</dd>
        </dl>
        <p>
            <a class="btn btn-primary" href="{{ route('profile.edit') }}">Ubah Profil</a>
            <a class="btn" href="{{ route('password.change') }}">Ganti Password</a>
        </p>
        <p class="muted">Field yang dapat diubah sendiri: nama lengkap, nomor telepon, alamat, email, sekolah/pendidikan, dan kontak darurat. NBDTS, tingkatan resmi, tanggal/tempat lahir, data wali, dan status akun tidak dapat diubah sendiri — hubungi Admin bila ada koreksi.</p>
    </div>

    <div class="card">
        <h2>Riwayat Perubahan Tingkatan Saya</h2>
        @if($rankHistories->isEmpty())
            <p class="muted">Belum ada perubahan tingkatan tercatat.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>Tanggal efektif</th>
                        <th>Dari</th>
                        <th>Ke</th>
                        <th>Referensi pengesahan</th>
                        <th>Alasan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rankHistories as $history)
                        <tr>
                            <td>{{ $history->effective_at?->format('d-m-Y H:i') ?? '—' }}</td>
                            <td>{{ $history->fromLevel?->name ?? '—' }}</td>
                            <td>{{ $history->toLevel->name }}</td>
                            <td>{{ $history->approval_reference ?? '—' }}</td>
                            <td>{{ $history->reason ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
