<?php

namespace App\Http\Requests\Penyewa;

use App\Enums\PeriodeSewa;
use App\Enums\StatusUnit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PengajuanKontrakRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user() && ! $this->user()->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('nik')) {
            $this->merge(['nik' => preg_replace('/\D+/', '', (string) $this->input('nik'))]);
        }
    }

    public function rules(): array
    {
        $penyewa = $this->user()?->penyewa;
        $butuhKtp = ! $penyewa?->foto_ktp;
        $maxDurasi = $this->input('periode') === PeriodeSewa::Tahunan->value ? 5 : 24;

        return [
            'unit_id' => [
                'required',
                'integer',
                Rule::exists('unit', 'id')->where('status', StatusUnit::Kosong->value),
            ],
            'periode' => ['required', Rule::enum(PeriodeSewa::class)],
            'tanggal_mulai' => ['required', 'date', 'after_or_equal:today'],
            'durasi' => ['required', 'integer', 'min:1', "max:{$maxDurasi}"],
            'nik' => ['required', 'digits:16', Rule::unique('penyewa', 'nik')->ignore($penyewa?->id)],
            'alamat_asal' => ['required', 'string', 'max:1000'],
            'foto_ktp' => [$butuhKtp ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'unit_id' => 'unit',
            'tanggal_mulai' => 'tanggal mulai',
            'nik' => 'NIK',
            'alamat_asal' => 'alamat asal',
            'foto_ktp' => 'foto KTP',
        ];
    }
}
