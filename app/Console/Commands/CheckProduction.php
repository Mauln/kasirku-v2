<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Guard\ProductionGuardService;
use Illuminate\Console\Command;

class CheckProduction extends Command
{
    protected $signature = 'app:check-production';

    protected $description = 'Verify the 8 production guard rules before startup or deployment';

    public function handle(ProductionGuardService $guardService): int
    {
        $violations = $guardService->evaluate();

        if ($violations !== []) {
            $guardService->recordFailure($violations);

            foreach ($violations as $violation) {
                $this->error("[GUARD FAIL #{$violation['rule']}] {$violation['message']} ({$violation['env_key']}=***)");
            }

            return self::FAILURE;
        }

        $this->info('[GUARD PASS] All 8 production guard checks passed.');

        return self::SUCCESS;
    }
}
