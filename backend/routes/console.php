<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

Artisan::command('pasarin:admin {email} {name=Administrator}', function (): int {
    $email = strtolower(trim($this->argument('email')));
    $password = $this->secret('Kata sandi admin (minimal 12 karakter)');
    $validation = Validator::make(
        ['email' => $email, 'password' => $password],
        ['email' => 'required|email|max:254|unique:users,email', 'password' => 'required|string|min:12|max:72']
    );
    if ($validation->fails()) {
        $this->error($validation->errors()->first());
        return 1;
    }
    $user = new User;
    $user->forceFill([
        'email' => $email,
        'name' => $this->argument('name'),
        'username' => User::newPublicId('admin'),
        'role' => 'admin',
        'password' => Hash::make($password),
    ])->save();
    $this->info("Admin PASARIN dibuat. Masuk dengan email {$email}.");
    return 0;
})->purpose('Buat akun admin PASARIN dengan kata sandi yang dimasukkan secara privat');
