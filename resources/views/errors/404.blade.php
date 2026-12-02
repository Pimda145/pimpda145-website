@extends('layouts.app')

@section('title', 'Tidak Ditemukan — PIMPDA 145')

@section('content')
    <div class="card">
        <h1>Tidak Ditemukan (404)</h1>
        <p>Halaman yang Anda cari tidak ada atau sudah dipindahkan.</p>
        <p><a class="btn" href="{{ route('dashboard') }}">Kembali ke Dashboard</a></p>
    </div>
@endsection
