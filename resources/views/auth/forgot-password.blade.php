@extends('layouts.app')

@section('title', 'Lupa Password — PIMPDA 145')

@section('content')
    <div class="card form-narrow">
        <h1>Lupa Password</h1>
        <p class="muted">Masukkan NBDTS Anda. Bila akun Anda memiliki kontak pemulihan terverifikasi, token reset akan diterbitkan. Bila tidak, minta Admin menerbitkan password sementara.</p>
        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <div class="field">
                <label for="nbdts">NBDTS</label>
                <input id="nbdts" name="nbdts" type="text" value="{{ old('nbdts') }}" required autofocus placeholder="1.145">
                @error('nbdts')<div class="error">{{ $message }}</div>@enderror
            </div>
            <button class="btn btn-primary" type="submit">Minta Token Reset</button>
        </form>
    </div>
@endsection
