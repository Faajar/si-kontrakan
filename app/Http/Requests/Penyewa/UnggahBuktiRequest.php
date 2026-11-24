<?php

namespace App\Http\Requests\Penyewa;

use App\Enums\MetodeBayar;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UnggahBuktiRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pembayaran = $this->route('pembayaran');

        return (bool) $this->user()
            && ! $this->user()->isAdmin()
            && $pembayaran
            && $pembayaran->kontrak->penyewa_id === $this->user()->penyewa?->id;
    }

    public function rules(): array
    {
        return [
            'tanggal_bayar' => ['required', 'date', 'before_or_equal:today'],
            'metode' => ['required', Rule::enum(MetodeBayar::class)],
            'bukti_bayar' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:3072'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'tanggal_bayar' => 'tanggal bayar',
            'bukti_bayar' => 'bukti bayar',
        ];
    }
}
