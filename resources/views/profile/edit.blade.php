@extends('layouts.app')

@section('title', 'Ubah Profil Saya — PIMPDA 145')

@section('content')
    <h1>Ubah Profil Saya</h1>
    <p class="muted">Hanya field di bawah ini yang dapat diubah sendiri. NBDTS ({{ $member->account?->nbdts ?? '—' }}), tingkatan ({{ $member->level?->name ?? '—' }}), tanggal/tempat lahir, data wali, dan status akun terkunci — hubungi Admin bila ada koreksi.</p>

    <div class="card form-narrow">
        <h2>Foto Profil</h2>
        <div class="profile-photo-row">
            @include('partials.profile-photo', ['member' => $member, 'size' => 96])
            <p class="muted" style="margin:0;">Foto tampil di profil dan dashboard Anda. Format jpg/jpeg/png/webp, maksimal 5 MB. Foto dipotong jadi persegi dan disimpan sebagai versi olahan yang aman ditampilkan.</p>
        </div>
        <form method="POST" action="{{ route('profile.photo.update') }}" enctype="multipart/form-data">
            @csrf
            <div class="field">
                <label for="photo">Unggah / ganti foto profil</label>
                <input type="file" id="photo" name="photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
                @error('photo')
                    <p class="alert alert-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <button class="btn btn-primary" type="submit">Simpan Foto Profil</button>
        </form>
    </div>

    <div class="card form-narrow">
        <form method="POST" action="{{ route('profile.update') }}">
            @csrf
            @method('PATCH')
            <div class="field">
                <label for="full_name">Nama lengkap *</label>
                <input type="text" id="full_name" name="full_name" value="{{ old('full_name', $member->full_name) }}" required>
            </div>
            <div class="field">
                <label for="phone">Nomor telepon</label>
                <input type="text" id="phone" name="phone" value="{{ old('phone', $member->phone) }}">
            </div>
            <div class="field">
                <label for="address">Alamat</label>
                <textarea id="address" name="address" rows="3">{{ old('address', $member->address) }}</textarea>
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email', $member->email) }}">
            </div>
            <div class="field">
                <label for="education_name">Sekolah / pendidikan</label>
                <input type="text" id="education_name" name="education_name" value="{{ old('education_name', $member->education_name) }}">
            </div>
            <div class="field">
                <label for="emergency_contact_name">Nama kontak darurat</label>
                <input type="text" id="emergency_contact_name" name="emergency_contact_name" value="{{ old('emergency_contact_name', $member->emergency_contact_name) }}">
            </div>
            <div class="field">
                <label for="emergency_contact_phone">Telepon kontak darurat</label>
                <input type="text" id="emergency_contact_phone" name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $member->emergency_contact_phone) }}">
            </div>
            <button class="btn btn-primary" type="submit">Simpan Profil</button>
            <a class="btn" href="{{ route('profile.show') }}">Batal</a>
        </form>
    </div>
@endsection
