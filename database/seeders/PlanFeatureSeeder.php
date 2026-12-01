<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Feature;
use App\Models\Plan;
use App\Models\PlanFeature;
use Illuminate\Database\Seeder;

class PlanFeatureSeeder extends Seeder
{
    /**
     * Enabled feature codes per plan strictly synced with PRD §7.3 (21 x 6 = 126 rows).
     *
     * @return array<string, list<string>>
     */
    public static function enabledMatrix(): array
    {
        $allFeatures = array_column(FeatureSeeder::definitions(), 'code');

        $starterBasic = [
            'pos.transaction',
            'report.basic',
            'export.csv',
            'payment.custom_method',
            'tax.three_methods',
            'service_charge.rounding',
            'receipt.customization',
            'shift.report',
            'cashier.advanced_settings',
        ];

        $starter = [
            ...$starterBasic,
            'pos.split_bill',
            'pos.void_refund',
            'inventory.tracking',
            'product.modifiers',
            'pos.credit_sale',
        ];

        $advance = [
            ...$starter,
            'pos.table_management',
            'invoice.digital',
            'crm.loyalty',
            'promo.voucher',
        ];

        $prime = [
            ...$advance,
            'report.advanced',
            'promo.scheduled',
        ];

        return [
            'trial' => $allFeatures,
            'starter_basic' => $starterBasic,
            'starter' => $starter,
            'advance' => $advance,
            'prime' => $prime,
            'prime_plus' => $allFeatures,
        ];
    }

    public function run(): void
    {
        $plans = Plan::query()->get()->keyBy('code');
        $features = Feature::query()->get();
        $matrix = self::enabledMatrix();

        foreach ($plans as $planCode => $plan) {
            $enabledSet = array_flip($matrix[$planCode] ?? []);

            foreach ($features as $feature) {
                PlanFeature::query()->updateOrCreate(
                    [
                        'plan_id' => $plan->id,
                        'feature_id' => $feature->id,
                    ],
                    [
                        'is_enabled' => isset($enabledSet[$feature->code]),
                    ],
                );
            }
        }
    }
}
