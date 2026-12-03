{{--
    Foto profil anggota — dipakai di profil sendiri, dashboard, dan
    detail anggota Admin. Bila ada foto, tampilkan lewat route
    terotorisasi (bukan URL publik); bila belum ada, tampilkan
    placeholder inisial — tidak pernah gambar rusak.
    Variabel: $member (wajib), $size (opsional, piksel, default 96).
--}}
@php($photoSize = (int) ($size ?? 96))
@if($member->photoUrl())
    <img class="profile-photo" src="{{ $member->photoUrl() }}" alt="Foto profil {{ $member->full_name }}" width="{{ $photoSize }}" height="{{ $photoSize }}" style="width:{{ $photoSize }}px; height:{{ $photoSize }}px;">
@else
    <span class="avatar-initials" style="width:{{ $photoSize }}px; height:{{ $photoSize }}px; font-size:{{ (int) ($photoSize * 0.36) }}px;" aria-label="Belum ada foto profil">{{ $member->initials() }}</span>
@endif
