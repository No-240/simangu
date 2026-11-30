<?php

return [
    // Template "Master Surat Jalan" (sheet "Surat Jalan")
    'surat_jalan' => [
        'file'           => 'surat_jalan.xlsx',     // di storage/app/templates/
        'header'         => [
            'nomor'    => 'D11',
            'tanggal'  => 'D12',
            'penerima' => 'J6',
        ],
        'baris_awal'     => 16,
        'baris_tersedia' => 9,                       // baris 16 sampai 24
        'kolom'          => ['no' => 'B', 'nama' => 'C', 'jumlah' => 'K', 'keterangan' => 'L'],
        'gabung'         => [['C', 'J']],            // sel yang digabung per baris barang
        'rentang_gaya'   => ['B', 'L'],
        'tinggi_baris'   => 15,
    ],

    // Template "MASTER invoice" (sheet "Invoice")
    'invoice' => [
        'file'           => 'invoice.xlsx',
        'header'         => [
            'tanggal'  => 'I11',
            'nomor'    => 'K11',
            'sj'       => 'M11',
            'customer' => 'B15',
        ],
        'baris_awal'     => 18,
        'baris_tersedia' => 10,                      // baris 18 sampai 27
        'kolom'          => ['no' => 'B', 'nama' => 'C', 'harga' => 'J', 'qty' => 'L', 'jumlah' => 'M'],
        'gabung'         => [['C', 'I'], ['J', 'K'], ['M', 'N']],
        'rentang_gaya'   => ['B', 'N'],
        'tinggi_baris'   => 15.75,
        'total'          => ['label' => 'J', 'nilai' => 'M', 'baris' => 28],
    ],

        // Template "MASTER po shaker 20unit" (sheet "SO")
    'po' => [
        'file'           => 'po.xlsx',
        'header'         => ['nomor' => 'D8', 'tanggal' => 'D9', 'kepada' => 'H3'],
        'baris_awal'     => 13,
        'baris_tersedia' => 7,                       // baris 13 sampai 19
        'kolom'          => ['no' => 'B', 'nama' => 'C', 'jumlah' => 'G', 'keterangan' => 'H'],
        'gabung'         => [['C', 'F'], ['H', 'I']],
        'rentang_gaya'   => ['B', 'I'],
        'tinggi_baris'   => 15,
        'total'          => ['kolom' => 'I', 'baris' => 20],
    ],
];
