@extends('layouts.app')

@section('title', 'Tingkatan & Hak Akses — Admin — PIMPDA 145')

@section('content')
    <h1>Admin — Tingkatan &amp; Hak Akses</h1>
    <p class="muted">15 klasifikasi keanggotaan (D-005). Metadata Melati: Siswa cokelat, Kader merah (Kader Dasar tanpa Melati), Pendekar jumlah 1–5 dengan warna/desain menunggu referensi resmi (D-008, U-002) — tampil sebagai teks, bukan lambang.</p>

    <div class="card">
        <table class="table">
            <thead>
                <tr>
                    <th>Klasifikasi</th>
                    <th>Kelompok</th>
                    <th>Melati</th>
                    <th>Jumlah anggota</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($levels as $level)
                    <tr>
                        <td><strong>{{ $level->name }}</strong><br><span class="muted">{{ $level->code }}</span></td>
                        <td>{{ $level->group_name }}</td>
                        <td>{{ $level->melatiLabel() }}</td>
                        <td>{{ $level->members_count }}</td>
                        <td><a href="{{ route('admin.levels.show', $level) }}">Lihat izin dasar</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="muted">Menambah/mengubah klasifikasi bukan operasi rutin: 15 klasifikasi ditetapkan keputusan D-005. Perubahan permission dasar dilakukan lewat API internal (L6) oleh Admin berwenang dan selalu diaudit.</p>
    </div>
@endsection
