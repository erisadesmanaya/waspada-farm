@extends('layout')
@section('title', ($driverLogin ? 'Masuk Driver' : 'Masuk').' · Waspada Farm')
@push('styles')
    <link rel="stylesheet" href="{{ asset('wf-akun.css') }}">
@endpush
@section('content')
<article class="wf-account card">
    <h1>{{ $driverLogin ? 'Masuk Driver' : 'Masuk' }}</h1>
    <form method="post" action="{{ url('/masuk') }}">
        @csrf
        @if($driverLogin)<input type="hidden" name="driver_login" value="1">@endif
        <label for="login-email">Email</label>
        <input id="login-email" name="email" type="email" autocomplete="username" required value="{{ old('email') }}">
        <label for="login-password">Kata sandi</label>
        <input id="login-password" name="password" type="password" autocomplete="current-password" required>
        <label class="wf-remember"><input name="remember" type="checkbox" value="1" @checked(old('remember'))> Ingat saya</label>
        <button type="submit">Masuk</button>
    </form>
    @unless($driverLogin)
        <p class="wf-switch">Belum punya akun? <a href="{{ route('register') }}">Daftar akun pembeli</a></p>
    @endunless
</article>
@endsection
