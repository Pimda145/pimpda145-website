@extends('layouts.app')

@section('title', 'Ubah Anggota — Admin — PIMPDA 145')

@section('content')
    <h1>Admin — Ubah Data Anggota</h1>
    <p class="muted">{{ $member->full_name }} — NBDTS {{ $member->account?->nbdts ?? '—' }} ({{ $member->level?->name ?? '—' }}). NBDTS dan tingkatan resmi tidak dapat diubah di sini.</p>

    <div class="card form-narrow">
        <form method="POST" action="{{ route('admin.members.update', $member) }}">
            @csrf
            @method('PATCH')
            <div class="field">
                <label for="full_name">Nama lengkap *</label>
                <input type="text" id="full_name" name="full_name" value="{{ old('full_name', $member->full_name) }}" required>
            </div>
            <div class="field">
                <label for="birth_place">Tempat lahir</label>
                <input type="text" id="birth_place" name="birth_place" value="{{ old('birth_place', $member->birth_place) }}">
            </div>
            <div class="field">
                <label for="birth_date">Tanggal lahir</label>
                <input type="date" id="birth_date" name="birth_date" value="{{ old('birth_date', $member->birth_date?->format('Y-m-d')) }}">
            </div>
            <div class="field">
                <label for="education_name">Sekolah / pendidikan</label>
                <input type="text" id="education_name" name="education_name" value="{{ old('education_name', $member->education_name) }}">
            </div>
            <div class="field">
                <label for="address">Alamat</label>
                <textarea id="address" name="address" rows="3">{{ old('address', $member->address) }}</textarea>
            </div>
            <div class="field">
                <label for="phone">Nomor telepon</label>
                <input type="text" id="phone" name="phone" value="{{ old('phone', $member->phone) }}">
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email', $member->email) }}">
            </div>
            <div class="field">
                <label for="joined_at">Tanggal bergabung</label>
                <input type="date" id="joined_at" name="joined_at" value="{{ old('joined_at', $member->joined_at?->format('Y-m-d')) }}">
            </div>
            <div class="field">
                <label for="emergency_contact_name">Nama kontak darurat</label>
                <input type="text" id="emergency_contact_name" name="emergency_contact_name" value="{{ old('emergency_contact_name', $member->emergency_contact_name) }}">
            </div>
            <div class="field">
                <label for="emergency_contact_phone">Telepon kontak darurat</label>
                <input type="text" id="emergency_contact_phone" name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $member->emergency_contact_phone) }}">
            </div>
            <div class="field">
                <label for="guardian_name">Nama wali</label>
                <input type="text" id="guardian_name" name="guardian_name" value="{{ old('guardian_name', $member->guardian_name) }}">
            </div>
            <div class="field">
                <label for="guardian_contact">Kontak wali</label>
                <input type="text" id="guardian_contact" name="guardian_contact" value="{{ old('guardian_contact', $member->guardian_contact) }}">
            </div>
            <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
            <a class="btn" href="{{ route('admin.members.show', $member) }}">Batal</a>
        </form>
    </div>
@endsection
