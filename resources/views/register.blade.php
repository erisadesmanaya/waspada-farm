@extends('layout')
@section('title', 'Daftar · Waspada Farm')
@push('styles')
    <link rel="stylesheet" href="{{ asset('wf-akun.css') }}">
@endpush
@section('content')
<article class="wf-account card">
    <h1>Daftar akun pembeli</h1>
    <form method="post" action="{{ url('/daftar') }}">
        @csrf
        <label for="register-name">Nama lengkap</label>
        <input id="register-name" name="name" autocomplete="name" maxlength="100" required value="{{ old('name') }}">
        <label for="register-email">Email</label>
        <input id="register-email" name="email" type="email" autocomplete="email" maxlength="255" required value="{{ old('email') }}">
        <label for="register-phone">No. telepon / WhatsApp</label>
        <input id="register-phone" name="phone" type="tel" autocomplete="tel" maxlength="30" required value="{{ old('phone') }}">
        <label for="register-password">Kata sandi</label>
        <input id="register-password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" aria-describedby="register-password-help" required>
        <small id="register-password-help">Minimal 8 karakter.</small>
        <button type="submit">Daftar</button>
    </form>
    <p class="wf-switch">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
</article>
@endsection
