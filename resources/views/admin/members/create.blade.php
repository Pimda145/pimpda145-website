@extends('layouts.app')

@section('title', 'Tambah Anggota — Admin — PIMPDA 145')

@section('content')
    <h1>Admin — Tambah Anggota</h1>
    <p class="muted">NBDTS dialokasikan otomatis oleh sistem (berurutan, unik, permanen). Status awal: menunggu aktivasi; anggota wajib mengganti password sementara saat login pertama.</p>

    @if(session()->has('duplicate_candidates'))
        <div class="alert alert-error" role="alert">
            <strong>Calon duplikat ditemukan.</strong> Periksa daftar di bawah. Bila yakin ini anggota baru yang berbeda, centang konfirmasi dan kirim ulang.
            <ul>
                @foreach(session('duplicate_candidates') as $candidate)
                    <li>{{ $candidate->full_name }} — NBDTS {{ $candidate->account?->nbdts ?? '—' }} ({{ $candidate->level?->name ?? '—' }})</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card form-narrow">
        <form method="POST" action="{{ route('admin.members.store') }}">
            @csrf
            <div class="field">
                <label for="full_name">Nama lengkap *</label>
                <input type="text" id="full_name" name="full_name" value="{{ old('full_name') }}" required>
            </div>
            <div class="field">
                <label for="level_code">Klasifikasi awal *</label>
                <select id="level_code" name="level_code" required>
                    <option value="">— Pilih klasifikasi —</option>
                    @foreach($levels as $level)
                        <option value="{{ $level->code }}" @selected(old('level_code') === $level->code)>{{ $level->name }} — {{ $level->melatiLabel() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="birth_place">Tempat lahir</label>
                <input type="text" id="birth_place" name="birth_place" value="{{ old('birth_place') }}">
            </div>
            <div class="field">
                <label for="birth_date">Tanggal lahir</label>
                <input type="date" id="birth_date" name="birth_date" value="{{ old('birth_date') }}">
            </div>
            <div class="field">
                <label for="education_name">Sekolah / pendidikan</label>
                <input type="text" id="education_name" name="education_name" value="{{ old('education_name') }}">
            </div>
            <div class="field">
                <label for="address">Alamat</label>
                <textarea id="address" name="address" rows="3">{{ old('address') }}</textarea>
            </div>
            <div class="field">
                <label for="phone">Nomor telepon</label>
                <input type="text" id="phone" name="phone" value="{{ old('phone') }}">
            </div>
            <div class="field">
                <label for="email">Email (opsional)</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}">
            </div>
            <div class="field">
                <label for="joined_at">Tanggal bergabung</label>
                <input type="date" id="joined_at" name="joined_at" value="{{ old('joined_at') }}">
            </div>
            <div class="field">
                <label for="emergency_contact_name">Nama kontak darurat</label>
                <input type="text" id="emergency_contact_name" name="emergency_contact_name" value="{{ old('emergency_contact_name') }}">
            </div>
            <div class="field">
                <label for="emergency_contact_phone">Telepon kontak darurat</label>
                <input type="text" id="emergency_contact_phone" name="emergency_contact_phone" value="{{ old('emergency_contact_phone') }}">
            </div>
            <div class="field">
                <label for="guardian_name">Nama wali (bila ada)</label>
                <input type="text" id="guardian_name" name="guardian_name" value="{{ old('guardian_name') }}">
            </div>
            <div class="field">
                <label for="guardian_contact">Kontak wali (bila ada)</label>
                <input type="text" id="guardian_contact" name="guardian_contact" value="{{ old('guardian_contact') }}">
            </div>
            @if(session()->has('duplicate_candidates'))
                <div class="field">
                    <label>
                        <input type="checkbox" name="confirm_duplicate" value="1">
                        Saya sudah memeriksa — ini bukan duplikat, lanjutkan pembuatan anggota.
                    </label>
                </div>
            @endif
            <button class="btn btn-primary" type="submit">Buat Anggota</button>
            <a class="btn" href="{{ route('admin.members.index') }}">Batal</a>
        </form>
    </div>
@endsection
