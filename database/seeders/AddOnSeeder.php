<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AddOn;
use Illuminate\Database\Seeder;

class AddOnSeeder extends Seeder
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function definitions(): array
    {
        return [
            [
                'code' => 'extra_pos',
                'name' => 'Ekstra Login POS',
                'unit_price' => '100000.00',
                'unit' => 'device/bulan',
                'is_active' => true,
            ],
            [
                'code' => 'extra_employee',
                'name' => 'Ekstra Karyawan',
                'unit_price' => '100000.00',
                'unit' => 'user/bulan',
                'is_active' => true,
            ],
            [
                'code' => 'extra_admin',
                'name' => 'Ekstra Hak Akses Admin',
                'unit_price' => '200000.00',
                'unit' => 'admin/bulan',
                'is_active' => true,
            ],
        ];
    }

    public function run(): void
    {
        foreach (self::definitions() as $addOnData) {
            AddOn::query()->updateOrCreate(
                ['code' => $addOnData['code']],
                $addOnData,
            );
        }
    }
}
