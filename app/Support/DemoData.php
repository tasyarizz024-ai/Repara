<?php

declare(strict_types=1);

namespace App\Support;

// HAPUS SAAT DATA NYATA ADA
final class DemoData
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function partnerCatalog(): array
    {
        return [
            [
                'name' => 'Sari Service',
                'specialty' => 'Laptop & Motherboard',
                'rating' => '4.8',
                'price_range' => 'Rp150.000 - Rp1.400.000',
                'distance' => '1,8 km',
                'categories' => ['mati-total', 'lambat', 'baterai'],
            ],
            [
                'name' => 'Lampung Gadget Care',
                'specialty' => 'HP & Ganti Layar',
                'rating' => '4.7',
                'price_range' => 'Rp120.000 - Rp950.000',
                'distance' => '2,4 km',
                'categories' => ['layar-pecah', 'baterai', 'tidak-konek'],
            ],
            [
                'name' => 'Mitra Printer 24',
                'specialty' => 'Printer & Pembersihan PC',
                'rating' => '4.6',
                'price_range' => 'Rp85.000 - Rp550.000',
                'distance' => '3,1 km',
                'categories' => ['printer-macet', 'pembersihan', 'data-hilang'],
            ],
        ];
    }

    /**
     * @return array<int, array<string, string>>
     */
    public static function problemChips(): array
    {
        return [
            ['slug' => 'semua', 'label' => 'Semua kerusakan'],
            ['slug' => 'layar-pecah', 'label' => 'Layar pecah'],
            ['slug' => 'baterai', 'label' => 'Baterai cepat habis'],
            ['slug' => 'mati-total', 'label' => 'Mati total'],
            ['slug' => 'lambat', 'label' => 'Lambat'],
            ['slug' => 'printer-macet', 'label' => 'Printer macet'],
            ['slug' => 'tidak-konek', 'label' => 'Tidak bisa konek'],
            ['slug' => 'data-hilang', 'label' => 'Data hilang'],
            ['slug' => 'pembersihan', 'label' => 'Pembersihan'],
        ];
    }

    /**
     * @return array<int, array<string, string>>
     */
    public static function customerOrders(): array
    {
        return [
            [
                'doc_no' => 'RPR-202612-0001',
                'device' => 'ASUS Vivobook 14',
                'partner' => 'Sari Service',
                'status' => 'menunggu_persetujuan_pelanggan',
                'estimate' => 'Rp1.350.000',
                'updated_at' => '18 Des 2026, 08:30',
            ],
            [
                'doc_no' => 'RPR-202612-0002',
                'device' => 'Redmi Note 12',
                'partner' => 'Lampung Gadget Care',
                'status' => 'dikerjakan',
                'estimate' => 'Rp420.000',
                'updated_at' => '17 Des 2026, 16:15',
            ],
            [
                'doc_no' => 'RPR-202612-0003',
                'device' => 'Epson L3210',
                'partner' => 'Mitra Printer 24',
                'status' => 'lunas_diserahkan',
                'estimate' => 'Rp180.000',
                'updated_at' => '12 Des 2026, 11:05',
            ],
        ];
    }

    /**
     * @return array<int, array<string, string>>
     */
    public static function notifications(): array
    {
        return [
            [
                'title' => 'Estimasi baru menunggu persetujuan',
                'detail' => 'RPR-202612-0001 sebesar Rp1.350.000 dari Sari Service.',
                'time' => '10 menit lalu',
            ],
            [
                'title' => 'Status pengerjaan diperbarui',
                'detail' => 'RPR-202612-0002 sedang dikerjakan oleh teknisi.',
                'time' => '2 jam lalu',
            ],
        ];
    }
}
