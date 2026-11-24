<?php

namespace App\Http\Requests\Admin;

use App\Enums\MetodeBayar;
use App\Enums\StatusPembayaran;
use App\Models\Pembayaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        $lunas = $this->input('status') === StatusPembayaran::Lunas->value;

        return [
            'kontrak_sewa_id' => ['required', 'integer', 'exists:kontrak_sewa,id'],
            'jatuh_tempo' => [
                'required',
                'date',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ($this->filled('kontrak_sewa_id') && Pembayaran::where('kontrak_sewa_id', $this->integer('kontrak_sewa_id'))->whereDate('jatuh_tempo', (string) $value)->exists()) {
                        $fail('Tagihan untuk kontrak dan tanggal jatuh tempo tersebut sudah ada.');
                    }
                },
            ],
            'nominal' => ['required', 'integer', 'min:0', 'max:10000000000'],
            'status' => ['required', Rule::enum(StatusPembayaran::class)],
            'tanggal_bayar' => [$lunas ? 'required' : 'nullable', 'date'],
            'metode' => [$lunas ? 'required' : 'nullable', Rule::enum(MetodeBayar::class)],
            'bukti_bayar' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:3072'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'jatuh_tempo.unique' => 'Tagihan untuk kontrak dan tanggal jatuh tempo tersebut sudah ada.',
        ];
    }

    public function attributes(): array
    {
        return [
            'kontrak_sewa_id' => 'kontrak sewa',
            'jatuh_tempo' => 'jatuh tempo',
            'tanggal_bayar' => 'tanggal bayar',
            'bukti_bayar' => 'bukti bayar',
        ];
    }
}
