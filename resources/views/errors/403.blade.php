@extends('layouts.app')

@section('title', 'Akses Ditolak — PIMPDA 145')

@section('content')
    <div class="card">
        <h1>Akses Ditolak (403)</h1>
        <p>Anda tidak memiliki izin untuk mengakses halaman ini. Bila Anda merasa seharusnya bisa mengaksesnya, hubungi Admin.</p>
        <p><a class="btn" href="{{ route('dashboard') }}">Kembali ke Dashboard</a></p>
    </div>
@endsection
