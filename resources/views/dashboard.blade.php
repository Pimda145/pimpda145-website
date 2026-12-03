@extends('layouts.app')

@section('title', 'Dashboard — PIMPDA 145')

@section('content')
    <h1>Dashboard</h1>

    <div class="card">
        <h2>Identitas Saya</h2>
        <div class="profile-photo-row">
            @include('partials.profile-photo', ['member' => $member, 'size' => 72])
            <div>
                <strong>{{ $member->full_name }}</strong><br>
                <span class="muted">Selamat datang, {{ $member->full_name }} ({{ $account->nbdts }})</span>
            </div>
        </div>
        <dl class="kv">
            <dt>NBDTS</dt>
            <dd><strong>{{ $account->nbdts }}</strong></dd>
            <dt>Nama</dt>
            <dd>{{ $member->full_name }}</dd>
            <dt>Klasifikasi</dt>
            <dd>{{ $member->level?->name ?? '—' }}</dd>
            <dt>Melati</dt>
            <dd>
                {{ $member->level?->melatiLabel() ?? '—' }}
                @if($member->level?->group_name === 'pendekar')
                    <span class="muted">[PLACEHOLDER] Lambang/warna Melati Pendekar menunggu referensi resmi (U-002).</span>
                @endif
            </dd>
            <dt>Status akun</dt>
            <dd><span class="badge">{{ $account->account_status }}</span></dd>
            <dt>Status keanggotaan</dt>
            <dd><span class="badge">{{ $member->membership_status }}</span></dd>
            <dt>Bergabung</dt>
            <dd>{{ $member->joined_at?->format('d-m-Y') ?? '—' }}</dd>
            <dt>Riwayat tingkatan</dt>
            <dd>{{ $rankHistoryCount }} perubahan tercatat &middot; <a href="{{ route('profile.show') }}">Lihat profil</a></dd>
        </dl>
    </div>

    <div class="card">
        <h2>Status Saya</h2>
        <dl class="kv">
            <dt>UKT terakhir</dt>
            <dd>@if($uktSummary['latest_result']) Hasil diterbitkan {{ $uktSummary['latest_result']->published_at?->format('d-m-Y') ?? '—' }} &middot; <a href="{{ route('ukt.index') }}">Lihat UKT</a> @else Belum ada hasil UKT yang diterbitkan &middot; <a href="{{ route('ukt.index') }}">Lihat UKT</a> @endif</dd>
            <dt>Pembayaran terakhir</dt>
            <dd>@if($uktSummary['pending_payments'] > 0) {{ $uktSummary['pending_payments'] }} pembayaran menunggu verifikasi &middot; <a href="{{ route('ukt.index') }}">Lihat UKT</a> @else Tidak ada pembayaran menunggu verifikasi @endif</dd>
            <dt>Prestasi</dt>
            <dd>{{ $achievementSummary['achievements_approved'] }} disetujui dari {{ $achievementSummary['achievements_total'] }} diajukan
                @if($achievementSummary['achievements_pending'] > 0)
                    &middot; {{ $achievementSummary['achievements_pending'] }} menunggu tinjauan
                @endif
                &middot; <a href="{{ route('achievements.index') }}">Lihat prestasi</a></dd>
            <dt>Sertifikat</dt>
            <dd>{{ $achievementSummary['certificates_verified'] }} terverifikasi dari {{ $achievementSummary['certificates_total'] }}
                &middot; <a href="{{ route('certificates.index') }}">Lihat sertifikat</a></dd>
            <dt>Jurnal</dt>
            <dd>{{ $achievementSummary['journals_approved'] }} disetujui dari {{ $achievementSummary['journals_total'] }} ditulis
                &middot; <a href="{{ route('journals.index') }}">Lihat jurnal</a></dd>
        </dl>
    </div>

    <div class="card">
        <h2>Kegiatan Mendatang</h2>
        <p class="muted">Belum ada data — modul kegiatan (Tahap 06) belum tersedia.</p>
    </div>

    <div class="card">
        <h2>Materi Terbaru</h2>
        <p class="muted">Belum ada data — modul materi (Tahap 06) belum tersedia.</p>
    </div>

    <div class="card">
        <h2>Aksi Cepat</h2>
        <p>
            <a class="btn" href="{{ route('profile.show') }}">Profil Saya</a>
            <a class="btn" href="{{ route('password.change') }}">Ganti Password</a>
        </p>
    </div>
@endsection
