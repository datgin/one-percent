<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Distributor;
use App\Models\DistributorMonthly;
use App\Services\BonusService;

class UpdateDistributorMonthlies extends Command
{
    /**
     * Tên command
     */
    protected $signature = 'distributors:update-monthlies';

    /**
     * Mô tả
     */
    protected $description = 'Tạo bản ghi distributor_monthlies cho tháng trước và set is_eligible theo điều kiện thưởng';

    public function handle(BonusService $bonusService)
    {
        $targetDate = now()->subMonth();
        $month = $targetDate->month;
        $year  = $targetDate->year;

        $this->info("🔄 Đang cập nhật distributor_monthlies cho Tháng {$month}/{$year}...");

        $distributors = Distributor::all();
        $now = now();
        $updated = 0;

        foreach ($distributors as $distributor) {
            // Tạo mới nếu chưa có
            $monthly = DistributorMonthly::firstOrCreate(
                [
                    'distributor_id' => $distributor->id,
                    'month'          => $month,
                    'year'           => $year,
                ],
                [
                    'is_eligible' => false,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]
            );

            // Kiểm tra điều kiện
            $eligible = $bonusService->isEligible($distributor, $month, $year);

            // Update kết quả
            $monthly->update([
                'is_eligible' => $eligible,
                'updated_at'  => $now,
            ]);

            $updated++;
        }

        $this->info("✅ Đã cập nhật {$updated} bản ghi cho Tháng {$month}/{$year}");

        // Cập nhật tình trạng mất danh hiệu nếu 5 tháng liên tiếp không đạt
        $bonusService->updateIneligibleDistributors($month, $year);

        return Command::SUCCESS;
    }
}
