<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Support\Phone;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Bisa diisi email, username, atau nomor WhatsApp.
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $credentials = $this->credentials();

        if ($credentials === null || ! Auth::attempt($credentials, $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        if (! Auth::user()->is_active) {
            Auth::guard('web')->logout();
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => 'Akun Anda telah dinonaktifkan. Silakan hubungi pemilik kontrakan.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Kredensial login: email, nomor WhatsApp, atau username terdaftar.
     *
     * Null kalau isian bukan email, bukan nomor WA valid, dan bukan username yang ada
     * (mencegah where kolom IS NULL mencocokkan akun tanpa nomor WA/username).
     *
     * @return array<string, string>|null
     */
    protected function credentials(): ?array
    {
        $login = $this->string('email')->trim()->value();
        $password = $this->string('password')->value();

        if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
            return ['email' => Str::lower($login), 'password' => $password];
        }

        $wa = Phone::normalize($login);
        if ($wa !== null) {
            return ['no_whatsapp' => $wa, 'password' => $password];
        }

        $username = Str::lower($login);
        if (preg_match('/^[a-z0-9_.-]{3,50}$/', $username) && User::whereNotNull('username')->where('username', $username)->exists()) {
            return ['username' => $username, 'password' => $password];
        }

        return null;
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        $login = $this->string('email')->trim()->value();

        $id = filter_var($login, FILTER_VALIDATE_EMAIL)
            ? Str::lower($login)
            : (Phone::normalize($login) ?? Str::lower($login));

        return Str::transliterate($id.'|'.$this->ip());
    }
}
