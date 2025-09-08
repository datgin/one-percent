<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\BonusService;

class CalculateMonthlyBonus extends Command
{
    /**
     * Tên command
     */
    protected $signature = 'bonus:calculate
                            {month? : Tháng cần tính thưởng (mặc định: tháng hiện tại)}
                            {year? : Năm cần tính thưởng (mặc định: năm hiện tại)}';

    /**
     * Mô tả command
     */
    protected $description = 'Tính quỹ thưởng đồng chia và phân bổ cho NPP đủ điều kiện';

    /**
     * Thực thi command
     */
    public function handle(BonusService $bonusService)
    {
        logger($this->argument('month'));
        $month = $this->argument('month') ?? now()->month;
        $year  = $this->argument('year') ?? now()->year;

        $this->info("🔄 Đang tính thưởng cho Tháng {$month}/{$year} ...");

        $bonuses = $bonusService->calculateBonuses($month, $year);

        if (empty($bonuses)) {
            $this->warn("❌ Không có NPP nào đủ điều kiện trong Tháng {$month}/{$year}");
            return Command::SUCCESS;
        }

        $this->table(
            ['Distributor ID', 'Tên NPP', 'Thưởng (VND)'],
            $bonuses
        );

        $this->info("✅ Đã tính xong thưởng cho Tháng {$month}/{$year}");

        return Command::SUCCESS;
    }
}
