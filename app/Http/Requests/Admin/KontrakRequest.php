<?php

namespace App\Http\Requests\Admin;

use App\Enums\PeriodeSewa;
use App\Enums\StatusKontrak;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KontrakRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isStaff();
    }

    public function rules(): array
    {
        $isCreate = $this->route('kontrak') === null;

        return [
            'unit_id' => [$isCreate ? 'required' : 'sometimes', 'integer', 'exists:unit,id'],
            'penyewa_id' => [$isCreate ? 'required' : 'sometimes', 'integer', 'exists:penyewa,id'],
            'periode' => ['required', Rule::enum(PeriodeSewa::class)],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after:tanggal_mulai'],
            'tarif' => ['required', 'integer', 'min:0', 'max:10000000000'],
            'status' => $isCreate
                ? ['required', Rule::in([StatusKontrak::Aktif->value, StatusKontrak::Diajukan->value])]
                : ['sometimes'],
            'file_perjanjian' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'hapus_perjanjian' => ['nullable', 'boolean'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'unit_id' => 'unit',
            'penyewa_id' => 'penyewa',
            'tanggal_mulai' => 'tanggal mulai',
            'tanggal_selesai' => 'tanggal selesai',
            'file_perjanjian' => 'file perjanjian',
        ];
    }
}
