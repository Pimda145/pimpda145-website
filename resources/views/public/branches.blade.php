@extends('layouts.app')

@section('title', 'Cabang Latihan — PIMPDA 145')

@section('content')
    <h1>Cabang Latihan</h1>
    <div class="card">
        @if($branches->isEmpty())
            <p class="muted">Belum ada cabang latihan yang dipublikasikan.</p>
        @else
            <table class="table">
                <thead>
                    <tr><th>Nama Cabang</th><th>Alamat</th><th>Kontak</th><th>Jadwal</th></tr>
                </thead>
                <tbody>
                    @foreach($branches as $branch)
                        <tr>
                            <td>{{ $branch->name }}</td>
                            <td>{{ $branch->address ?? '—' }}</td>
                            <td>{{ $branch->contact ?? '—' }}</td>
                            <td>{{ $branch->schedule_text ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="pagination">{{ $branches->links() }}</div>
        @endif
    </div>
@endsection
