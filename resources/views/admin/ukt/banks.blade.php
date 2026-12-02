@extends('layouts.app')

@section('title', 'Bank Soal UKT — Admin — PIMPDA 145')

@section('content')
    <h1>Bank Soal UKT</h1>
    <p class="muted">Kategori bank soal: Keislaman dan Ketapaksucian. Jenis, jumlah, durasi, urutan, dan batas percobaan soal diatur per sesi (U-007).</p>
    <div class="card form-narrow">
        <form method="POST" action="{{ route('admin.ukt.banks.store') }}">
            @csrf
            <div class="field">
                <label for="name">Nama bank soal</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="255">
            </div>
            <div class="field">
                <label for="category">Kategori</label>
                <select id="category" name="category" required>
                    <option value="Keislaman" @selected(old('category') === 'Keislaman')>Keislaman</option>
                    <option value="Ketapaksucian" @selected(old('category') === 'Ketapaksucian')>Ketapaksucian</option>
                </select>
            </div>
            <div class="field">
                <label for="description">Deskripsi</label>
                <textarea id="description" name="description" rows="2">{{ old('description') }}</textarea>
            </div>
            <button class="btn btn-primary" type="submit">Buat Bank Soal</button>
        </form>
    </div>
    <div class="card">
        @if($banks->isEmpty())
            <p class="muted">Belum ada bank soal.</p>
        @else
            @foreach($banks as $bank)
                <div>
                    <strong><a href="{{ route('admin.ukt.banks.show', $bank) }}">{{ $bank->name }}</a></strong>
                    <span class="muted">{{ $bank->category }} &middot; {{ $bank->questions_count }} soal &middot; {{ $bank->is_active ? 'aktif' : 'nonaktif' }}</span>
                </div>
            @endforeach
            <div class="pagination">{{ $banks->links() }}</div>
        @endif
    </div>
@endsection
