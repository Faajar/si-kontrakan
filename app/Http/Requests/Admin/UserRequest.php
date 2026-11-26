<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $merged = [];

        if ($this->has('username')) {
            $u = trim((string) $this->input('username'));
            $merged['username'] = $u !== '' ? Str::lower($u) : null;
        }

        if ($this->has('email')) {
            $merged['email'] = Str::lower(trim((string) $this->input('email')));
        }

        if ($this->has('no_whatsapp')) {
            $rawWa = trim((string) $this->input('no_whatsapp'));
            $merged['no_whatsapp'] = $rawWa !== '' ? (Phone::normalize($rawWa) ?? $rawWa) : null;
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    public function rules(): array
    {
        $targetUser = $this->route('user');
        $userId = $targetUser?->id;
        $isCreate = $targetUser === null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'nullable',
                'string',
                'min:3',
                'max:50',
                'regex:/^[a-z0-9_.-]+$/',
                Rule::unique('users', 'username')->ignore($userId),
            ],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'no_whatsapp' => [
                'nullable',
                'string',
                'max:25',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ($value !== null && $value !== '' && ! preg_match('/^628\d{7,12}$/', (string) $value)) {
                        $fail('Format nomor WhatsApp tidak valid (contoh: 081234567890).');
                    }
                },
                Rule::unique('users', 'no_whatsapp')->ignore($userId),
            ],
            'role' => ['required', Rule::enum(Role::class)],
            'is_active' => ['required', 'boolean'],
            'password' => $isCreate
                ? ['required', 'confirmed', Password::defaults()]
                : ['nullable', 'confirmed', Password::defaults()],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama lengkap',
            'username' => 'username',
            'email' => 'email',
            'no_whatsapp' => 'nomor WhatsApp',
            'role' => 'peran pengguna',
            'is_active' => 'status akun',
            'password' => 'kata sandi',
        ];
    }
}
