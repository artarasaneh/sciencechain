<?php

namespace Modules\MultiVendor\Console\Commands;

use Illuminate\Console\Command;
use Modules\MultiVendor\Services\CommissionService;

class ClearCommissionsCommand extends Command
{
    protected $signature   = 'vendor:clear-commissions';
    protected $description = 'آزادسازی کمیسیون‌های pending که از دوره نگهداری گذشته‌اند';

    public function handle(CommissionService $commissionService): int
    {
        $count = $commissionService->clearDueCommissions();

        $this->info("✓ {$count} کمیسیون آزادسازی شد.");

        return self::SUCCESS;
    }
}
