<?php

/*
|--------------------------------------------------------------------------
| Tujuan Pembayaran
|--------------------------------------------------------------------------
| Data ini ditampilkan di halaman pembayaran (orders/pay) setelah pembeli
| memilih metode. Isi nilai aslinya lewat .env (lihat .env.example).
|
| type: bank  -> nomor rekening + atas nama
|       qris  -> gambar QRIS (file di folder public/)
|       ewallet -> daftar nomor e-wallet
*/

return [

    'methods' => [
        'transfer_bca' => [
            'label' => 'Transfer Bank BCA',
            'icon' => 'bi-bank',
            'type' => 'bank',
            'bank' => 'BCA',
            'account_number' => env('PAYMENT_BCA_NUMBER', '1234567890'),
            'account_name' => env('PAYMENT_BCA_NAME', 'Gawean Indonesia'),
        ],
        'transfer_bri' => [
            'label' => 'Transfer Bank BRI',
            'icon' => 'bi-bank',
            'type' => 'bank',
            'bank' => 'BRI',
            'account_number' => env('PAYMENT_BRI_NUMBER', '012345678901234'),
            'account_name' => env('PAYMENT_BRI_NAME', 'Gawean Indonesia'),
        ],
        'qris' => [
            'label' => 'QRIS',
            'icon' => 'bi-qr-code',
            'type' => 'qris',
            // Path relatif ke folder public/. Ganti file ini dengan QRIS asli milikmu.
            'image' => env('PAYMENT_QRIS_IMAGE', 'images/qris.png'),
            'merchant_name' => env('PAYMENT_QRIS_NAME', 'Gawean Indonesia'),
        ],
        'ewallet' => [
            'label' => 'E-Wallet (OVO/GoPay/DANA)',
            'icon' => 'bi-wallet2',
            'type' => 'ewallet',
            'accounts' => [
                ['name' => 'OVO', 'number' => env('PAYMENT_OVO_NUMBER', '081234567890'), 'holder' => env('PAYMENT_EWALLET_NAME', 'Gawean Indonesia')],
                ['name' => 'GoPay', 'number' => env('PAYMENT_GOPAY_NUMBER', '081234567890'), 'holder' => env('PAYMENT_EWALLET_NAME', 'Gawean Indonesia')],
                ['name' => 'DANA', 'number' => env('PAYMENT_DANA_NUMBER', '081234567890'), 'holder' => env('PAYMENT_EWALLET_NAME', 'Gawean Indonesia')],
            ],
        ],
    ],

    /*
    | Tujuan pencairan dana freelancer: nama => jenis (bank | ewallet).
    | Dipakai di form daftar freelancer & edit profil; admin transfer ke sini setelah pesanan selesai.
    */
    'payout_providers' => [
        'BCA' => 'bank', 'BRI' => 'bank', 'BNI' => 'bank', 'Mandiri' => 'bank', 'BSI' => 'bank',
        'CIMB Niaga' => 'bank', 'Permata' => 'bank', 'Bank Jago' => 'bank', 'SeaBank' => 'bank',
        'DANA' => 'ewallet', 'OVO' => 'ewallet', 'GoPay' => 'ewallet', 'ShopeePay' => 'ewallet', 'LinkAja' => 'ewallet',
    ],

];
