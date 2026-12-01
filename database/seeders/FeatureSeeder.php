<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Feature;
use Illuminate\Database\Seeder;

class FeatureSeeder extends Seeder
{
    /**
     * @return list<array{code: string, name: string, category: string, description: string}>
     */
    public static function definitions(): array
    {
        return [
            ['code' => 'pos.transaction', 'name' => 'POS Transaksi', 'category' => 'pos', 'description' => 'Transaksi kasir inti dan pembayaran dasar'],
            ['code' => 'pos.split_bill', 'name' => 'Split Bill', 'category' => 'pos', 'description' => 'Pemecahan tagihan per item dan multi-metode'],
            ['code' => 'pos.void_refund', 'name' => 'Void & Refund', 'category' => 'pos', 'description' => 'Pembatalan transaksi dan pengembalian dana'],
            ['code' => 'pos.table_management', 'name' => 'Manajemen Meja', 'category' => 'pos', 'description' => 'Denah meja dan sesi makan di tempat'],
            ['code' => 'pos.credit_sale', 'name' => 'Kasbon / Piutang', 'category' => 'pos', 'description' => 'Penjualan kredit dengan validasi limit pelanggan'],
            ['code' => 'invoice.digital', 'name' => 'Invoice Digital', 'category' => 'billing', 'description' => 'Pembuatan dan pengiriman invoice digital'],
            ['code' => 'report.basic', 'name' => 'Laporan Dasar', 'category' => 'report', 'description' => 'Ringkasan penjualan harian dan produk terlaris'],
            ['code' => 'report.advanced', 'name' => 'Laporan Lanjutan', 'category' => 'report', 'description' => 'Analisis profit margin dan performa lintas periode'],
            ['code' => 'outlet.multi', 'name' => 'Multi-Outlet', 'category' => 'outlet', 'description' => 'Pengelolaan lebih dari satu cabang outlet'],
            ['code' => 'export.csv', 'name' => 'Export CSV', 'category' => 'report', 'description' => 'Ekspor data transaksi dan laporan ke format CSV'],
            ['code' => 'payment.custom_method', 'name' => 'Custom Payment Method', 'category' => 'payment', 'description' => 'Pengaturan metode pembayaran tambahan per outlet'],
            ['code' => 'tax.three_methods', 'name' => 'Pengaturan Pajak 3 Metode', 'category' => 'settings', 'description' => 'Konfigurasi pajak eksklusif, inklusif, dan per tipe order'],
            ['code' => 'service_charge.rounding', 'name' => 'Service Charge & Pembulatan', 'category' => 'settings', 'description' => 'Biaya layanan persentase dan aturan pembulatan nominal'],
            ['code' => 'receipt.customization', 'name' => 'Kustomisasi Struk', 'category' => 'settings', 'description' => 'Pengaturan header, footer, logo, dan batas cetak ulang struk'],
            ['code' => 'inventory.tracking', 'name' => 'Inventory Tracking', 'category' => 'inventory', 'description' => 'Ledger pergerakan stok, supplier, dan purchase order'],
            ['code' => 'product.modifiers', 'name' => 'Product Modifiers', 'category' => 'product', 'description' => 'Grup modifier, pilihan wajib, dan tambahan harga produk'],
            ['code' => 'crm.loyalty', 'name' => 'CRM & Loyalty', 'category' => 'crm', 'description' => 'Database pelanggan dan perolehan/penukaran poin loyalitas'],
            ['code' => 'shift.report', 'name' => 'Shift Report', 'category' => 'pos', 'description' => 'Rekap tutup kasir, selisih kas, dan riwayat shift immutable'],
            ['code' => 'promo.voucher', 'name' => 'Promosi Voucher', 'category' => 'promo', 'description' => 'Kode voucher diskon dengan batas pemakaian per pelanggan'],
            ['code' => 'promo.scheduled', 'name' => 'Promosi Diskon Terjadwal', 'category' => 'promo', 'description' => 'Diskon otomatis berdasarkan jadwal jam, hari, dan produk'],
            ['code' => 'cashier.advanced_settings', 'name' => 'Pengaturan Kasir Lanjutan', 'category' => 'settings', 'description' => 'Modal awal default, batas diskon kasir, dan kontrol kas keluar/masuk'],
        ];
    }

    public function run(): void
    {
        foreach (self::definitions() as $featureData) {
            Feature::query()->updateOrCreate(
                ['code' => $featureData['code']],
                $featureData,
            );
        }
    }
}
