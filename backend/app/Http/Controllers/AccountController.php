<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountController extends PasarinController
{
    public function index(Request $request): JsonResponse
    {
        return $this->state($request);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['login' => 'required|string|max:254', 'password' => 'required|string|max:256']);
        $key = str_contains($data['login'], '@') ? 'email' : 'username';
        if (! Auth::attempt([$key => Str::lower($data['login']), 'password' => $data['password']])) {
            throw ValidationException::withMessages(['login' => 'Nama pengguna/email atau kata sandi tidak sesuai.']);
        }
        $request->session()->regenerate();

        return $this->state($request);
    }

    public function register(Request $request): JsonResponse
    {
        $request->merge([
            'email' => Str::lower($request->string('email')->toString()),
            'username' => Str::lower($request->string('username')->toString()),
        ]);
        $data = $request->validate([
            'name' => 'required|string|min:2|max:120',
            'username' => ['required', 'string', 'regex:/\A[a-z0-9_.]{3,30}\z/', 'unique:users,username'],
            'email' => 'required|email|max:254|unique:users,email',
            'password' => $this->passwordRules(),
        ]);
        Auth::login(User::create($data));
        $request->session()->regenerate();

        return $this->state($request);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->state($request);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $this->member($request);
        $request->merge(['email' => Str::lower($request->string('email')->toString())]);
        $data = $request->validate([
            'name' => 'required|string|min:2|max:120',
            'email' => ['required', 'email', 'max:254', Rule::unique('users')->ignore($user->id)],
            'password' => ['nullable', ...$this->passwordRules(false)],
            'currentPassword' => 'nullable|string|max:256',
        ]);
        $updates = ['name' => $data['name'], 'email' => $data['email']];
        if ($data['email'] !== Str::lower($user->email) || ! empty($data['password'])) {
            if (! Hash::check($data['currentPassword'] ?? '', $user->password)) {
                throw ValidationException::withMessages(['currentPassword' => 'Kata sandi saat ini tidak sesuai.']);
            }
        }
        if (! empty($data['password'])) {
            $updates['password'] = $data['password'];
        }
        $user->update($updates);

        return $this->state($request);
    }

    public function recovery(Request $request): JsonResponse
    {
        $email = $request->validate(['email' => 'required|email|max:254'])['email'];
        Password::sendResetLink(['email' => Str::lower($email)]);

        return $this->state($request);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => 'required|email|max:254',
            'token' => 'required|string|max:128',
            'password' => $this->passwordRules(),
        ]);
        $status = Password::reset($data, function (User $user, string $password): void {
            DB::transaction(function () use ($user, $password): void {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                if (config('session.driver') === 'database') {
                    DB::connection(config('session.connection'))->table(config('session.table'))
                        ->where('user_id', $user->id)->delete();
                }
            });
            event(new PasswordReset($user));
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['token' => 'Tautan pemulihan tidak valid atau kedaluwarsa.']);
        }

        return $this->state($request);
    }

    private function passwordRules(bool $required = true): array
    {
        return [
            ...($required ? ['required'] : []), 'string', 'min:8',
            function (string $attribute, string $value, \Closure $fail): void {
                if (strlen($value) > 72) {
                    $fail('Kata sandi maksimal 72 byte.');
                }
            },
        ];
    }
}
