@extends('layouts.app')

@section('title', 'Cabang Latihan — PIMPDA 145')

@section('content')
    <h1>Cabang Latihan</h1>
    <div class="card">
        <form method="GET" action="{{ route('branches.index') }}">
            <div class="field">
                <label for="q">Pencarian nama cabang</label>
                <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}">
            </div>
            <button class="btn btn-primary" type="submit">Cari</button>
        </form>
    </div>
    <div class="card">
        @if($branches->isEmpty())
            <p class="muted">Belum ada cabang latihan.</p>
        @else
            <table class="table">
                <thead>
                    <tr><th>Nama Cabang</th><th>Status</th><th>Anggota Aktif</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach($branches as $branch)
                        <tr>
                            <td>
                                {{ $branch->name }}
                                @if($myBranchIds === null || $myBranchIds->contains($branch->id))
                                    <span class="badge">Cabang saya</span>
                                @endif
                            </td>
                            <td>{{ $branch->status }}</td>
                            <td>{{ $branch->activeMemberships()->count() }}</td>
                            <td><a class="btn" href="{{ route('branches.show', $branch) }}">Lihat</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="pagination">{{ $branches->links() }}</div>
        @endif
    </div>
@endsection
