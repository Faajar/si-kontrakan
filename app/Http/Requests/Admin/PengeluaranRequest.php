<?php

namespace App\Http\Requests\Admin;

use App\Enums\KategoriPengeluaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PengeluaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'unit_id' => ['nullable', 'integer', 'exists:unit,id'],
            'kategori' => ['required', Rule::enum(KategoriPengeluaran::class)],
            'tanggal' => ['required', 'date'],
            'keterangan' => ['required', 'string', 'max:255'],
            'nominal' => ['required', 'integer', 'min:1', 'max:10000000000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'unit_id' => 'unit',
            'kategori' => 'kategori pengeluaran',
            'tanggal' => 'tanggal pengeluaran',
            'keterangan' => 'keterangan pengeluaran',
            'nominal' => 'nominal pengeluaran',
        ];
    }
}

