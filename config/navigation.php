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
                        ['label' => 'Dashboard', 'icon' => 'bi-grid', 'route' => 'customer.dashboard', 'soon' => false],
                        ['label' => 'Perangkat Saya', 'icon' => 'bi-laptop', 'route' => 'customer.devices.index', 'soon' => false],
                        ['label' => 'Konsultasi AI', 'icon' => 'bi-chat-dots', 'route' => 'customer.ai.index', 'soon' => false],
                        ['label' => 'Ajukan Servis', 'icon' => 'bi-plus-square', 'route' => 'customer.orders.create', 'soon' => false],
                    ],
                ],
                [
                    'title' => 'Pesanan & Akun',
                    'items' => [
                        ['label' => 'Pesanan Saya', 'icon' => 'bi-receipt', 'route' => 'customer.orders.index', 'soon' => false],
                        ['label' => 'Keamanan Akun', 'icon' => 'bi-shield-lock', 'route' => 'account.login-histories', 'soon' => false],
                        ['label' => 'Kunci API', 'icon' => 'bi-key', 'route' => 'account.api-keys.index', 'soon' => false],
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
                        ['label' => 'Dashboard Mitra', 'icon' => 'bi-grid', 'route' => 'partner.dashboard', 'soon' => false],
                        ['label' => 'Pesanan & Diagnosis', 'icon' => 'bi-wrench-adjustable', 'route' => 'partner.orders.index', 'soon' => false],
                        ['label' => 'Stok Suku Cadang', 'icon' => 'bi-box-seam', 'route' => 'partner.inventory.index', 'soon' => false],
                        ['label' => 'Keamanan Akun', 'icon' => 'bi-shield-lock', 'route' => 'account.login-histories', 'soon' => false],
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
                        ['label' => 'Dashboard Mitra', 'icon' => 'bi-speedometer2', 'route' => 'partner.dashboard', 'soon' => false],
                        ['label' => 'Pesanan & Diagnosis', 'icon' => 'bi-clipboard2-pulse', 'route' => 'partner.orders.index', 'soon' => false],
                        ['label' => 'Layanan & Harga', 'icon' => 'bi-tags', 'route' => 'partner.services.index', 'soon' => false],
                        ['label' => 'Inventaris Suku Cadang', 'icon' => 'bi-box-seam', 'route' => 'partner.inventory.index', 'soon' => false],
                        ['label' => 'Keamanan Akun', 'icon' => 'bi-shield-lock', 'route' => 'account.login-histories', 'soon' => false],
                        ['label' => 'Kunci API', 'icon' => 'bi-key', 'route' => 'account.api-keys.index', 'soon' => false],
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
                        ['label' => 'Dashboard Admin', 'icon' => 'bi-shield-lock', 'route' => 'admin.dashboard', 'soon' => false],
                        ['label' => 'Data Merek', 'icon' => 'bi-tags', 'route' => 'admin.brands.index', 'soon' => false],
                        ['label' => 'Audit & Keamanan', 'icon' => 'bi-journal-check', 'route' => 'admin.audit.page', 'soon' => false],
                        ['label' => 'Pemantauan AI', 'icon' => 'bi-cpu', 'route' => 'admin.ai.page', 'soon' => false],
                        ['label' => 'Keamanan Akun', 'icon' => 'bi-person-lock', 'route' => 'account.login-histories', 'soon' => false],
                    ],
                ],
            ],
        ],
    ],
];
