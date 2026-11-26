<?php

namespace App\Http\Requests\Admin;

use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PenyewaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isStaff();
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('nik')) {
            $this->merge(['nik' => preg_replace('/\D+/', '', (string) $this->input('nik'))]);
        }
    }

    public function rules(): array
    {
        $penyewaId = $this->route('penyewa')?->id;

        return [
            'nama' => ['required', 'string', 'max:255'],
            'nik' => ['nullable', 'digits:16', Rule::unique('penyewa', 'nik')->ignore($penyewaId)],
            'no_whatsapp' => ['required', 'string', 'max:25', function (string $attribute, mixed $value, \Closure $fail) {
                if (! preg_match('/^628\d{7,12}$/', (string) Phone::normalize((string) $value))) {
                    $fail('Format nomor WhatsApp tidak valid (contoh: 081234567890).');
                }
            }],
            'alamat_asal' => ['nullable', 'string', 'max:1000'],
            'foto_ktp' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_ktp' => ['nullable', 'boolean'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nik' => 'NIK',
            'no_whatsapp' => 'nomor WhatsApp',
            'alamat_asal' => 'alamat asal',
            'foto_ktp' => 'foto KTP',
        ];
    }
}
