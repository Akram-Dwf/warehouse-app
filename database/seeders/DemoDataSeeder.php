<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Restock;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    /**
     * Seed realistic demo data for portfolio showcase (idempotent).
     */
    public function run(): void
    {
        if (Category::count() > 0 || Product::count() > 0) {
            return;
        }

        $manager = User::where('email', 'manager@gudang.com')->first();
        $staff = User::where('email', 'staff@gudang.com')->first();
        $supplier = User::where('email', 'supplier@pt.com')->first();

        if (!$manager || !$staff || !$supplier) {
            return;
        }

        // 1. Kategori
        $catElektronik = Category::create([
            'name' => 'Elektronik Gudang',
            'description' => 'Perangkat pemindai barcode, printer thermal, dan perangkat keras operasional.',
        ]);
        $catKemasan = Category::create([
            'name' => 'Kemasan & Logistik',
            'description' => 'Kardus packing, stretch film, lakban, dan label pengiriman.',
        ]);
        $catSafety = Category::create([
            'name' => 'Keselamatan Kerja (K3)',
            'description' => 'Alat pelindung diri (APD) untuk operasional gudang.',
        ]);
        $catKantor = Category::create([
            'name' => 'Perlengkapan Kantor',
            'description' => 'Alat tulis dan kebutuhan administrasi gudang.',
        ]);

        // 2. Produk (termasuk 2 Low Stock dan 1 Out of Stock untuk memicu alert dashboard)
        $scanner = Product::create([
            'sku' => 'ELK-001',
            'name' => 'Barcode Scanner Wireless 2D',
            'category_id' => $catElektronik->id,
            'description' => 'Scanner barcode 2D bluetooth jangkauan hingga 50 meter untuk stock opname.',
            'unit' => 'unit',
            'location' => 'Rak A-01',
            'purchase_price' => 450000,
            'selling_price' => 625000,
            'stock' => 24,
            'min_stock' => 5,
        ]);

        $printer = Product::create([
            'sku' => 'ELK-002',
            'name' => 'Printer Thermal Resi 80mm',
            'category_id' => $catElektronik->id,
            'description' => 'Printer thermal USB + Bluetooth kecepatan cetak tinggi untuk label pengiriman.',
            'unit' => 'unit',
            'location' => 'Rak A-02',
            'purchase_price' => 780000,
            'selling_price' => 1050000,
            'stock' => 14,
            'min_stock' => 4,
        ]);

        $kardus = Product::create([
            'sku' => 'KMS-001',
            'name' => 'Kardus Packing Double Wall 40x30x25',
            'category_id' => $catKemasan->id,
            'description' => 'Kardus corrugated tebal 2 lapis untuk pengiriman barang pecah belah.',
            'unit' => 'pcs',
            'location' => 'Rak B-01',
            'purchase_price' => 8500,
            'selling_price' => 12500,
            'stock' => 180,
            'min_stock' => 50,
        ]);

        $lakban = Product::create([
            'sku' => 'KMS-002',
            'name' => 'Lakban Bening Heavy Duty 48mm',
            'category_id' => $catKemasan->id,
            'description' => 'Lakban perekat kuat panjang 90 yard untuk penyegelan karton.',
            'unit' => 'roll',
            'location' => 'Rak B-02',
            'purchase_price' => 11000,
            'selling_price' => 16000,
            'stock' => 95,
            'min_stock' => 25,
        ]);

        // Low Stock #1
        $label = Product::create([
            'sku' => 'KMS-003',
            'name' => 'Kertas Label Thermal 100x150mm',
            'category_id' => $catKemasan->id,
            'description' => 'Roll isi 500 lembar stiker resi thermal anti air.',
            'unit' => 'roll',
            'location' => 'Rak B-03',
            'purchase_price' => 38000,
            'selling_price' => 55000,
            'stock' => 4,
            'min_stock' => 15,
        ]);

        // Low Stock #2
        $stretchFilm = Product::create([
            'sku' => 'KMS-004',
            'name' => 'Stretch Film Wrapping 50cm x 300m',
            'category_id' => $catKemasan->id,
            'description' => 'Plastik wrapping industri untuk pengamanan palet barang.',
            'unit' => 'roll',
            'location' => 'Rak B-04',
            'purchase_price' => 65000,
            'selling_price' => 92000,
            'stock' => 3,
            'min_stock' => 10,
        ]);

        // Out of Stock
        $sarungTangan = Product::create([
            'sku' => 'K3-001',
            'name' => 'Sarung Tangan Kerja Anti-Slip',
            'category_id' => $catSafety->id,
            'description' => 'Sarung tangan nylon berlapis karet nitril untuk angkat beban.',
            'unit' => 'pasang',
            'location' => 'Rak C-01',
            'purchase_price' => 18000,
            'selling_price' => 28000,
            'stock' => 0,
            'min_stock' => 20,
        ]);

        $helm = Product::create([
            'sku' => 'K3-002',
            'name' => 'Helm Safety Proyek SNI',
            'category_id' => $catSafety->id,
            'description' => 'Helm pelindung kepala standar SNI dengan suspensi putar.',
            'unit' => 'pcs',
            'location' => 'Rak C-02',
            'purchase_price' => 55000,
            'selling_price' => 85000,
            'stock' => 30,
            'min_stock' => 10,
        ]);

        $clipboard = Product::create([
            'sku' => 'KTR-001',
            'name' => 'Clipboard Aluminium A4',
            'category_id' => $catKantor->id,
            'description' => 'Papan jalan aluminium tahan banting untuk pencatatan di area gudang.',
            'unit' => 'pcs',
            'location' => 'Rak D-01',
            'purchase_price' => 32000,
            'selling_price' => 48000,
            'stock' => 22,
            'min_stock' => 5,
        ]);

        // 3. Transaksi Contoh (Approved + Pending untuk demo Approval Workflow)
        $today = date('Ymd');

        $trxIn = Transaction::create([
            'reference_number' => "TRX-{$today}-0001",
            'type' => 'incoming',
            'date' => now()->subDays(3)->toDateString(),
            'user_id' => $staff->id,
            'supplier_id' => $supplier->id,
            'status' => 'approved',
            'notes' => 'Penerimaan stok rutin mingguan dari PT Supplier Jaya.',
        ]);
        $trxIn->products()->attach([
            $kardus->id => ['quantity' => 100],
            $lakban->id => ['quantity' => 50],
        ]);

        $trxOutApproved = Transaction::create([
            'reference_number' => "TRX-{$today}-0002",
            'type' => 'outgoing',
            'date' => now()->subDay()->toDateString(),
            'user_id' => $staff->id,
            'customer_name' => 'PT Nusantara Retail Tbk',
            'status' => 'approved',
            'notes' => 'Pengiriman perlengkapan cabang Surabaya.',
        ]);
        $trxOutApproved->products()->attach([
            $scanner->id => ['quantity' => 5],
            $printer->id => ['quantity' => 3],
        ]);

        $trxPending = Transaction::create([
            'reference_number' => "TRX-{$today}-0003",
            'type' => 'outgoing',
            'date' => now()->toDateString(),
            'user_id' => $staff->id,
            'customer_name' => 'CV Sinar Logistik Mandiri',
            'status' => 'pending',
            'notes' => 'Permintaan barang keluar menunggu persetujuan Manager.',
        ]);
        $trxPending->products()->attach([
            $kardus->id => ['quantity' => 20],
            $helm->id => ['quantity' => 5],
            $clipboard->id => ['quantity' => 4],
        ]);

        // 4. Restock Orders (Pending untuk Supplier, In Transit untuk Manager, Received untuk Staff)
        $poPending = Restock::create([
            'po_number' => "PO-{$today}-0001",
            'date' => now()->toDateString(),
            'expected_delivery_date' => now()->addDays(4)->toDateString(),
            'user_id' => $manager->id,
            'supplier_id' => $supplier->id,
            'status' => 'pending',
            'notes' => 'Urgent: restock sarung tangan habis dan label thermal menipis.',
        ]);
        $poPending->products()->attach([
            $sarungTangan->id => ['quantity' => 50],
            $label->id => ['quantity' => 30],
        ]);

        $poInTransit = Restock::create([
            'po_number' => "PO-{$today}-0002",
            'date' => now()->subDays(2)->toDateString(),
            'expected_delivery_date' => now()->addDay()->toDateString(),
            'user_id' => $manager->id,
            'supplier_id' => $supplier->id,
            'status' => 'in_transit',
            'notes' => 'Pengiriman via ekspedisi kargo darat.',
        ]);
        $poInTransit->products()->attach([
            $stretchFilm->id => ['quantity' => 25],
        ]);

        $poReceived = Restock::create([
            'po_number' => "PO-{$today}-0003",
            'date' => now()->subDays(5)->toDateString(),
            'expected_delivery_date' => now()->subDay()->toDateString(),
            'user_id' => $manager->id,
            'supplier_id' => $supplier->id,
            'status' => 'received',
            'notes' => 'Barang sudah tiba di dock gudang, siap diproses Staff menjadi transaksi masuk.',
        ]);
        $poReceived->products()->attach([
            $lakban->id => ['quantity' => 40],
            $label->id => ['quantity' => 20],
        ]);
    }
}
