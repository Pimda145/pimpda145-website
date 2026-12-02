@extends('layouts.app')

@section('title', 'Beranda — PIMPDA 145 Kabupaten Serang')

@section('content')
    <div class="card">
        <h1>PIMPDA 145 Kabupaten Serang</h1>
        <p>Sistem Informasi dan Manajemen Organisasi Pimpinan Daerah 145 Kabupaten Serang (Tapak Suci).</p>
        <div class="placeholder-box">
            [PLACEHOLDER] Logo resmi dan foto organisasi menunggu file resmi (U-001).
        </div>
        <p class="muted">Tahap 04 — fondasi aplikasi. Halaman publik lengkap (profil, kegiatan, galeri) menyusul Tahap 06.</p>
        <p><a class="btn btn-primary" href="{{ route('login') }}">Login Anggota</a></p>
    </div>
@endsection
