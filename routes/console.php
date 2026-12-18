<?php

use App\Farm;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('farm:expire', function () {
    $this->info(Farm::expire().' pesanan kedaluwarsa.');
});
Schedule::command('farm:expire')->everyMinute()->withoutOverlapping();

Artisan::command('farm:user {role} {email} {name}', function () {
    $role = $this->argument('role');
    if (!in_array($role, ['owner', 'driver'], true)) {
        $this->error('Peran harus owner atau driver.');
        return 1;
    }

    $data = \Illuminate\Support\Facades\Validator::make([
        'email' => $this->argument('email'),
        'name' => $this->argument('name'),
        'password' => $this->secret('Kata sandi'),
    ], [
        'email' => 'required|email|max:255|unique:users',
        'name' => 'required|string|max:100',
        'password' => 'required|string|min:12|max:72',
    ])->validate();

    \App\Models\User::create($data + ['role' => $role]);
    $this->info('Akun dibuat.');

    return 0;
});
