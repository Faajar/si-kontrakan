<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Rekening Tujuan Transfer Pembayaran Sewa
    |--------------------------------------------------------------------------
    | Ditampilkan kepada penyewa saat melakukan pembayaran tagihan transfer.
    | Nilai default di bawah hanyalah data contoh untuk pengembangan lokal.
    */
    'rekening_transfer' => [
        [
            'bank' => env('REKENING_BANK_1', 'Bank BCA'),
            'nomor' => env('REKENING_NOMOR_1', '1090-8877-66'),
            'atas_nama' => env('REKENING_NAMA_1', 'Pengelola SI Kontrakan'),
        ],
        [
            'bank' => env('REKENING_BANK_2', 'Bank Mandiri'),
            'nomor' => env('REKENING_NOMOR_2', '173-00-0123456-7'),
            'atas_nama' => env('REKENING_NAMA_2', 'Pengelola SI Kontrakan'),
        ],
    ],
];
