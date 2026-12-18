<?php

declare(strict_types=1);

return [
    'roles' => [
        'pelanggan' => [
            'label' => 'Pelanggan',
            'sections' => [
                [
                    'title' => 'Utama',
                    'items' => [
                        ['label' => 'Ringkasan', 'icon' => 'bi-grid', 'route' => 'demo.customer', 'soon' => false],
                        ['label' => 'Perangkat Saya', 'icon' => 'bi-laptop', 'route' => null, 'soon' => true],
                        ['label' => 'Konsultasi AI', 'icon' => 'bi-chat-dots', 'route' => null, 'soon' => true],
                        ['label' => 'Ajukan Servis', 'icon' => 'bi-plus-square', 'route' => null, 'soon' => true],
                    ],
                ],
                [
                    'title' => 'Pesanan & Garansi',
                    'items' => [
                        ['label' => 'Pesanan Aktif', 'icon' => 'bi-receipt', 'route' => null, 'soon' => true],
                        ['label' => 'Riwayat & Garansi', 'icon' => 'bi-shield-check', 'route' => null, 'soon' => true],
                        ['label' => 'Kunci API', 'icon' => 'bi-key', 'route' => null, 'soon' => true],
                    ],
                ],
            ],
        ],
        'mitra_teknisi' => [
            'label' => 'Mitra Teknisi',
            'sections' => [
                [
                    'title' => 'Pekerjaan',
                    'items' => [
                        ['label' => 'Ringkasan Kerja', 'icon' => 'bi-grid', 'route' => 'demo.partner', 'soon' => false],
                        ['label' => 'Pesanan Ditugaskan', 'icon' => 'bi-wrench-adjustable', 'route' => null, 'soon' => true],
                        ['label' => 'Stok Suku Cadang', 'icon' => 'bi-box-seam', 'route' => null, 'soon' => true],
                    ],
                ],
            ],
        ],
        'mitra_pemilik' => [
            'label' => 'Mitra Pemilik',
            'sections' => [
                [
                    'title' => 'Operasional Mitra',
                    'items' => [
                        ['label' => 'Dashboard Mitra', 'icon' => 'bi-speedometer2', 'route' => 'demo.partner', 'soon' => false],
                        ['label' => 'Pesanan & Diagnosis', 'icon' => 'bi-clipboard2-pulse', 'route' => null, 'soon' => true],
                        ['label' => 'Layanan & Harga', 'icon' => 'bi-tags', 'route' => null, 'soon' => true],
                        ['label' => 'Teknisi & Penugasan', 'icon' => 'bi-people', 'route' => null, 'soon' => true],
                        ['label' => 'Inventaris Suku Cadang', 'icon' => 'bi-box-seam', 'route' => null, 'soon' => true],
                        ['label' => 'Laporan Mitra', 'icon' => 'bi-graph-up', 'route' => null, 'soon' => true],
                    ],
                ],
            ],
        ],
        'admin' => [
            'label' => 'Admin Platform',
            'sections' => [
                [
                    'title' => 'Pengawasan',
                    'items' => [
                        ['label' => 'Dashboard Admin', 'icon' => 'bi-shield-lock', 'route' => 'demo.admin', 'soon' => false],
                        ['label' => 'Verifikasi Mitra', 'icon' => 'bi-building-check', 'route' => null, 'soon' => true],
                        ['label' => 'Audit & Keamanan', 'icon' => 'bi-journal-check', 'route' => null, 'soon' => true],
                        ['label' => 'Pengaturan AI', 'icon' => 'bi-cpu', 'route' => null, 'soon' => true],
                        ['label' => 'Galeri UI Kit', 'icon' => 'bi-palette2', 'route' => 'ui-kit', 'soon' => false],
                    ],
                ],
            ],
        ],
    ],
];
