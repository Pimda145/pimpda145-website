@extends('layouts.app')

@section('title', 'Admin — Tambah Cabang — PIMPDA 145')

@section('content')
    <h1>Admin — Tambah Cabang</h1>
    <div class="card form-narrow">
        <form method="POST" action="{{ route('admin.branches.store') }}">
            @csrf
            <div class="field">
                <label for="branch_code">Kode cabang</label>
                <input type="text" id="branch_code" name="branch_code" value="{{ old('branch_code') }}" required>
            </div>
            <div class="field">
                <label for="name">Nama cabang</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required>
            </div>
            <div class="field">
                <label for="address">Alamat</label>
                <textarea id="address" name="address">{{ old('address') }}</textarea>
            </div>
            <div class="field">
                <label for="contact">Kontak</label>
                <input type="text" id="contact" name="contact" value="{{ old('contact') }}">
            </div>
            <div class="field">
                <label for="schedule_text">Jadwal latihan</label>
                <textarea id="schedule_text" name="schedule_text">{{ old('schedule_text') }}</textarea>
            </div>
            <div class="field">
                <label for="public_visibility">Tampilkan di website publik</label>
                <input type="checkbox" id="public_visibility" name="public_visibility" value="1" @checked(old('public_visibility'))>
            </div>
            <button class="btn btn-primary" type="submit">Simpan Cabang</button>
            <a class="btn" href="{{ route('admin.branches.index') }}">Batal</a>
        </form>
    </div>
@endsection
