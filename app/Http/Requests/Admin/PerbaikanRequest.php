<?php

namespace App\Http\Requests\Admin;

use App\Enums\JenisPerbaikan;
use App\Enums\StatusPerbaikan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PerbaikanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'unit_id' => ['required', 'integer', 'exists:unit,id'],
            'jenis' => ['required', Rule::enum(JenisPerbaikan::class)],
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:3000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'hapus_foto' => ['nullable', 'boolean'],
            'tanggal_lapor' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_lapor'],
            'status' => ['required', Rule::enum(StatusPerbaikan::class)],
            'tandai_unit_perbaikan' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'unit_id' => 'unit',
            'tanggal_lapor' => 'tanggal lapor',
            'tanggal_selesai' => 'tanggal selesai',
        ];
    }
}
