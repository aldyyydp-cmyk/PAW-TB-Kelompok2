<?php

namespace Database\Seeders;

use App\Models\Material;
use App\Models\Service;
use App\Models\StockLog;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::updateOrCreate(
            ['email' => 'owner@camank.id'],
            [
                'name' => 'Owner Camank',
                'phone' => '081234567890',
                'role' => 'owner',
                'is_active' => true,
                'password' => Hash::make('password'),
            ]
        );

        $staff1 = User::updateOrCreate(
            ['email' => 'staff@camank.id'],
            [
                'name' => 'Aldy Depok',
                'phone' => '081322334455',
                'role' => 'staff',
                'is_active' => true,
                'password' => Hash::make('password'),
            ]
        );

        $staff2 = User::updateOrCreate(
            ['email' => 'damar@camank.id'],
            [
                'name' => 'Damar Bekasi',
                'phone' => '085799887766',
                'role' => 'staff',
                'is_active' => true,
                'password' => Hash::make('password'),
            ]
        );

        $servicesData = [
            [
                'name' => 'Cuci Kering Lipat',
                'category' => 'kiloan',
                'unit' => 'kg',
                'price' => 6000,
                'estimated_duration' => '3 Hari',
                'description' => 'Cuci bersih, pengeringan mesin, dan lipat rapi siap simpan.',
                'is_active' => true,
            ],
            [
                'name' => 'Cuci Setrika Reguler',
                'category' => 'kiloan',
                'unit' => 'kg',
                'price' => 8000,
                'estimated_duration' => '3 Hari',
                'description' => 'Layanan lengkap cuci, pewangi pilihan, dan setrika uap rapi.',
                'is_active' => true,
            ],
            [
                'name' => 'Setrika Uap Saja',
                'category' => 'kiloan',
                'unit' => 'kg',
                'price' => 5000,
                'estimated_duration' => '1 Hari',
                'description' => 'Khusus setrika uap anti kusut dan pewangi pakaian.',
                'is_active' => true,
            ],
            [
                'name' => 'Express 6 Jam Cuci Setrika',
                'category' => 'ekspres',
                'unit' => 'kg',
                'price' => 14000,
                'estimated_duration' => '6 Jam',
                'description' => 'Prioritas pengerjaan kilat selesai dalam 6 jam, bersih dan wangi.',
                'is_active' => true,
            ],
            [
                'name' => 'Express 12 Jam Cuci Lipat',
                'category' => 'ekspres',
                'unit' => 'kg',
                'price' => 11000,
                'estimated_duration' => '12 Jam',
                'description' => 'Layanan cepat 12 jam untuk kebutuhan pakaian mendesak.',
                'is_active' => true,
            ],
            [
                'name' => 'Bed Cover Besar',
                'category' => 'satuan',
                'unit' => 'pcs',
                'price' => 35000,
                'estimated_duration' => '3 Hari',
                'description' => 'Pencucian khusus bed cover ukuran Queen/King dengan anti bakteri.',
                'is_active' => true,
            ],
            [
                'name' => 'Selimut Tebal',
                'category' => 'satuan',
                'unit' => 'pcs',
                'price' => 25000,
                'estimated_duration' => '3 Hari',
                'description' => 'Perawatan lembut untuk selimut tebal agar tetap halus dan wangi.',
                'is_active' => true,
            ],
            [
                'name' => 'Jas',
                'category' => 'satuan',
                'unit' => 'pcs',
                'price' => 30000,
                'estimated_duration' => '3 Hari',
                'description' => 'Perawatan khusus pakaian formal dengan gantungan & cover plastik.',
                'is_active' => true,
            ],
            [
                'name' => 'Jaket',
                'category' => 'satuan',
                'unit' => 'pcs',
                'price' => 25000,
                'estimated_duration' => '3 Hari',
                'description' => 'Perawatan khusus jaket dengan gantungan & cover plastik.',
                'is_active' => true,
            ],
            [
                'name' => 'Cuci Sepatu Deep Clean',
                'category' => 'satuan',
                'unit' => 'psg',
                'price' => 40000,
                'estimated_duration' => '3 Hari',
                'description' => 'Pembersihan menyeluruh upper, midsole, dan tali sepatu.',
                'is_active' => true,
            ],
        ];

        $services = collect();
        foreach ($servicesData as $item) {
            $services->push(Service::firstOrCreate(['name' => $item['name']], $item));
        }

        if (Material::count() === 0) {
            $materialsData = [
                ['name' => 'Deterjen Cair Matic', 'category' => 'Deterjen', 'unit' => 'Liter', 'stock' => 24.00, 'min_stock' => 6.00, 'notes' => 'Deterjen utama mesin front loading'],
                ['name' => 'Pewangi Lavender', 'category' => 'Pewangi', 'unit' => 'Liter', 'stock' => 3.50, 'min_stock' => 5.00, 'notes' => 'Varian favorit pelanggan, perlu restock segera'],
                ['name' => 'Pelembut Pakaian Sakura', 'category' => 'Pelembut', 'unit' => 'Liter', 'stock' => 14.00, 'min_stock' => 4.00, 'notes' => 'Untuk bilasan akhir pakaian'],
                ['name' => 'Penghilang Noda Oxi', 'category' => 'Pemutih & Noda', 'unit' => 'Botol', 'stock' => 8.00, 'min_stock' => 3.00, 'notes' => 'Spotting noda membandel'],
                ['name' => 'Plastik Packing Besar', 'category' => 'Kemasan', 'unit' => 'Pack', 'stock' => 4.00, 'min_stock' => 5.00, 'notes' => 'Kemasan pakaian kiloan & bed cover'],
                ['name' => 'Plastik Gantung Jas', 'category' => 'Kemasan', 'unit' => 'Pack', 'stock' => 10.00, 'min_stock' => 3.00, 'notes' => 'Untuk layanan satuan jas/blazer'],
            ];

            foreach ($materialsData as $matData) {
                $material = Material::create($matData);
                StockLog::create([
                    'material_id' => $material->id,
                    'material_name' => $material->name,
                    'unit' => $material->unit,
                    'user_id' => $owner->id,
                    'user_name' => $owner->name,
                    'action' => 'tambah_bahan',
                    'quantity_change' => $material->stock,
                    'stock_before' => 0,
                    'stock_after' => $material->stock,
                    'notes' => 'Stok awal inventaris Camank Laundry',
                    'created_at' => now()->subDays(5),
                    'updated_at' => now()->subDays(5),
                ]);
            }

            $pewangi = Material::where('name', 'Pewangi Lavender')->first();
            if ($pewangi) {
                StockLog::create([
                    'material_id' => $pewangi->id,
                    'material_name' => $pewangi->name,
                    'unit' => $pewangi->unit,
                    'user_id' => $staff1->id,
                    'user_name' => $staff1->name,
                    'action' => 'stok_keluar',
                    'quantity_change' => -2.50,
                    'stock_before' => 6.00,
                    'stock_after' => 3.50,
                    'notes' => 'Pemakaian operasional cuci & setrika harian',
                    'created_at' => now()->subHours(6),
                    'updated_at' => now()->subHours(6),
                ]);
            }
        }

        if (Transaction::count() === 0) {
            $cuciSetrika = $services->firstWhere('name', 'Cuci Setrika Reguler');
            $cuciLipat = $services->firstWhere('name', 'Cuci Kering Lipat');
            $express = $services->firstWhere('name', 'Express 6 Jam Cuci Setrika');
            $bedCover = $services->firstWhere('name', 'Bed Cover Besar');
            $sepatu = $services->firstWhere('name', 'Cuci Sepatu Deep Clean');

            $sampleOrders = [
                [
                    'invoice_code' => 'CMK-' . now()->subDays(4)->format('Ymd') . '-001',
                    'user_id' => $staff1->id,
                    'customer_name' => 'Aldy DP',
                    'customer_phone' => '081211112222',
                    'delivery_type' => 'diantar',
                    'customer_address' => 'Jl. Minangkabau No. 67, Depok',
                    'status' => 'selesai',
                    'payment_status' => 'lunas',
                    'payment_method' => 'qris',
                    'payment_description' => 'Pembayaran QRIS atas nama Rina Marlina',
                    'paid_at' => now()->subDays(3),
                    'estimated_finish_at' => now()->subDays(2),
                    'completed_at' => now()->subDays(2),
                    'created_at' => now()->subDays(4),
                    'items' => [
                        ['service' => $cuciSetrika, 'qty' => 5],
                        ['service' => $bedCover, 'qty' => 1],
                    ],
                ],
                [
                    'invoice_code' => 'CMK-' . now()->subDays(2)->format('Ymd') . '-001',
                    'user_id' => $staff2->id,
                    'customer_name' => 'Grego Damar',
                    'customer_phone' => '085633445566',
                    'delivery_type' => 'diantar',
                    'customer_address' => 'JL. Halimun No. 12, Bekasi',
                    'status' => 'selesai',
                    'payment_status' => 'lunas',
                    'payment_method' => 'tunai',
                    'payment_description' => 'Lunas tunai saat pengambilan',
                    'paid_at' => now()->subDay(),
                    'estimated_finish_at' => now()->subDay(),
                    'completed_at' => now()->subDay(),
                    'created_at' => now()->subDays(2),
                    'items' => [
                        ['service' => $express, 'qty' => 3.5],
                    ],
                ],
                [
                    'invoice_code' => 'CMK-' . now()->subDay()->format('Ymd') . '-001',
                    'user_id' => $staff1->id,
                    'customer_name' => 'Illona',
                    'customer_phone' => '082177889900',
                    'delivery_type' => 'diantar',
                    'customer_address' => 'Jl. Padang Bulan No. 9, Jakarta Selatan',
                    'status' => 'selesai',
                    'payment_status' => 'lunas',
                    'payment_method' => 'transfer',
                    'payment_description' => 'Transfer BCA ke rekening Camank Laundry',
                    'paid_at' => now()->subHours(10),
                    'estimated_finish_at' => now()->subHours(8),
                    'completed_at' => now()->subHours(7),
                    'created_at' => now()->subDay(),
                    'items' => [
                        ['service' => $cuciLipat, 'qty' => 7],
                    ],
                ],
                [
                    'invoice_code' => 'CMK-' . now()->format('Ymd') . '-001',
                    'user_id' => $staff1->id,
                    'customer_name' => 'Dina',
                    'customer_phone' => '081345678910',
                    'delivery_type' => 'diantar',
                    'customer_address' => 'Jl. Mengger Hilir No. 21',
                    'status' => 'diproses',
                    'payment_status' => 'belum_lunas',
                    'payment_method' => null,
                    'payment_description' => null,
                    'paid_at' => null,
                    'estimated_finish_at' => now()->addDays(2),
                    'completed_at' => null,
                    'created_at' => now()->subHours(4),
                    'items' => [
                        ['service' => $cuciSetrika, 'qty' => 4.5],
                        ['service' => $sepatu, 'qty' => 1],
                    ],
                ],
                [
                    'invoice_code' => 'CMK-' . now()->format('Ymd') . '-002',
                    'user_id' => $staff2->id,
                    'customer_name' => 'Raisya',
                    'customer_phone' => '087812345678',
                    'delivery_type' => 'diantar',
                    'customer_address' => 'Jl. Cempaka No. 45',
                    'status' => 'siap_ambil',
                    'payment_status' => 'belum_lunas',
                    'payment_method' => null,
                    'payment_description' => null,
                    'paid_at' => null,
                    'estimated_finish_at' => now()->addHours(2),
                    'completed_at' => null,
                    'created_at' => now()->subHours(5),
                    'items' => [
                        ['service' => $express, 'qty' => 3],
                    ],
                ],
                [
                    'invoice_code' => 'CMK-' . now()->format('Ymd') . '-003',
                    'user_id' => $staff1->id,
                    'customer_name' => 'Anto Kusjanto',
                    'customer_phone' => '089655443322',
                    'delivery_type' => 'diantar',
                    'customer_address' => 'Jl. PGA No. 5, Ciganitri',
                    'status' => 'diproses',
                    'payment_status' => 'lunas',
                    'payment_method' => 'tunai',
                    'payment_description' => 'Dibayar tunai di muka',
                    'paid_at' => now()->subHours(2),
                    'estimated_finish_at' => now()->addDay(),
                    'completed_at' => null,
                    'created_at' => now()->subHours(3),
                    'items' => [
                        ['service' => $cuciSetrika, 'qty' => 6],
                    ],
                ],
            ];

            foreach ($sampleOrders as $orderData) {
                $items = $orderData['items'];
                unset($orderData['items']);

                $total = 0;
                $preparedItems = [];
                foreach ($items as $row) {
                    $service = $row['service'];
                    $qty = (float) $row['qty'];
                    $subtotal = (int) round($qty * $service->price);
                    $total += $subtotal;
                    $preparedItems[] = [
                        'service_id' => $service->id,
                        'service_name' => $service->name,
                        'service_category' => $service->category,
                        'unit' => $service->unit,
                        'quantity' => $qty,
                        'price_per_unit' => $service->price,
                        'subtotal' => $subtotal,
                    ];
                }

                $orderData['total_amount'] = $total;
                $orderData['updated_at'] = $orderData['created_at'];

                $transaction = Transaction::create($orderData);
                foreach ($preparedItems as $itemData) {
                    $transaction->items()->create($itemData);
                }
            }
        }
    }
}
