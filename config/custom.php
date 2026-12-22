<?php

return [
    'model' => ['Kebaya Bali Klasik', 'Kebaya Kartini', 'Kebaya Janggan', 'Kebaya Modifikasi'],

    'kerah' => [
        'v_neck' => 'V-Neck', 'sabrina' => 'Sabrina', 'shanghai' => 'Shanghai',
        'square_neck' => 'Persegi', 'sweetheart' => 'Sweetheart', 'round_neck' => 'Round Neck',
    ],

    // Lingkar dada (cm) untuk ukuran standar. Ganti dengan tabel ukuran toko.
    'ukuran_standar' => ['S' => 86, 'M' => 92, 'L' => 98, 'XL' => 106],

    // Kelompok harga: kecil = S-M, sedang = L-XL, besar = di atas XL
    'kelompok_standar' => ['S' => 'kecil', 'M' => 'kecil', 'L' => 'sedang', 'XL' => 'sedang'],

    // Ukuran pribadi dikelompokkan dari lingkar dada (cm)
    'batas_dada' => ['kecil' => 92, 'sedang' => 106],

    'kebutuhan_kain' => ['kecil' => 1.5, 'sedang' => 2.0, 'besar' => 2.5],

    'biaya' => [
        'jahit'        => 65000,
        'operasional'  => 5000,
        'untung_dasar' => ['kecil' => 15000, 'sedang' => 15000, 'besar' => 20000],
        'kompleks'     => [25000, 30000],             // [min, maks], hanya tanpa payet
        'payet'        => [
            'tabur' => ['kecil' => 170000, 'sedang' => 170000, 'besar' => 200000],
            'full'  => ['kecil' => 200000, 'sedang' => 200000, 'besar' => 230000],
        ],
        'untung_payet' => [5000, 15000],              // [min, maks]
        'pembulatan'   => 5000,                       // dibulatkan ke atas
    ],

    // Angka yang disimpan sebagai estimasi: min | tengah | maks
    'titik_estimasi' => env('CUSTOM_TITIK_ESTIMASI', 'maks'),

    // [label, minimum, maksimum, wajib]
    'ukuran_custom' => [
        'lingkar_dada'        => ['Lingkar dada', 50, 200, true],
        'lingkar_pinggang'    => ['Lingkar pinggang', 40, 200, true],
        'lingkar_pinggul'     => ['Lingkar pinggul', 50, 220, true],
        'lebar_bahu'          => ['Lebar bahu', 20, 70, true],
        'panjang_kebaya'      => ['Panjang kebaya', 30, 120, true],
        'panjang_lengan'      => ['Panjang lengan', 5, 90, true],
        'lingkar_lengan_atas' => ['Lingkar lengan atas', 10, 70, false],
        'lingkar_pergelangan' => ['Lingkar pergelangan', 8, 40, false],
    ],
];