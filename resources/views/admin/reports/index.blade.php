@extends('layouts.app')

@section('title', 'Laporan — Admin — PIMPDA 145')

@section('content')
    <h1>Admin — Laporan</h1>
    <p class="muted">Semua angka dihitung dari data nyata sistem. Filter ekspor sama dengan filter tampilan layar.</p>

    <div class="card">
        <h2>Ringkasan</h2>
        <ul>
            <li>Total anggota: <strong>{{ $overview['members_total'] }}</strong> (aktif: {{ $overview['members_active'] }})</li>
            <li>Cabang: <strong>{{ $overview['branches_active'] }} aktif</strong> dari {{ $overview['branches_total'] }}</li>
            <li>Kegiatan terbit: <strong>{{ $overview['activities_published'] }}</strong> dari {{ $overview['activities_total'] }}</li>
            <li>Event UKT terbit: <strong>{{ $overview['ukt_events_published'] }}</strong> dari {{ $overview['ukt_events_total'] }} ({{ $overview['ukt_registrations_total'] }} pendaftaran)</li>
            <li>Prestasi disetujui: <strong>{{ $overview['achievements_approved'] }}</strong> · Sertifikat terverifikasi: <strong>{{ $overview['certificates_verified'] }}</strong></li>
        </ul>
    </div>

    <div class="card">
        <h2>Jenis Laporan</h2>
        <ul>
            <li><a href="{{ route('admin.reports.members') }}">Laporan anggota</a> — per klasifikasi, cabang, dan status.</li>
            <li><a href="{{ route('admin.reports.branches') }}">Laporan cabang</a> — roster, sesi latihan, kehadiran, evaluasi.</li>
            <li><a href="{{ route('admin.reports.achievements') }}">Laporan prestasi</a> — Prestasi/Pemasalan, kategori, hasil.</li>
            <li><a href="{{ route('admin.reports.certificates') }}">Laporan sertifikat</a> — per jenis dan status verifikasi.</li>
            <li><a href="{{ route('admin.reports.payments') }}">Laporan pembayaran</a> — per event UKT dan status.</li>
            <li>Laporan UKT per event — dari <a href="{{ route('admin.ukt.index') }}">kelola UKT</a>.</li>
        </ul>
        <p class="muted">Ekspor CSV tersedia di tiap halaman laporan (tombol "Ekspor CSV"). Format Excel/PDF belum tersedia — library ekspor belum disetujui pemilik proyek.</p>
    </div>
@endsection
