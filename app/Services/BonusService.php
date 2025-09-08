<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class BonusService
{
    protected Collection $distributors;
    protected array $sales;

    /**
     * Tính thưởng cho tháng T
     */
    public function calculateBonuses($month, $year)
    {
        // preload dữ liệu
        $months = $this->getLastThreeMonths($month, $year);
        $this->preloadDistributors();
        $this->preloadSales($months);

        // Tổng doanh thu toàn hệ thống
        $totalRevenue = $this->totalRevenue($month, $year);

        // Quỹ thưởng = 1%
        $bonusPool = $totalRevenue * 0.01;

        // Lấy NPP đủ điều kiện
        $eligibleDistributors = $this->getEligibleDistributors($month, $year);

        $eligibleCount = count($eligibleDistributors);
        if ($eligibleCount === 0) {
            return [];
        }

        // Thưởng mỗi NPP
        $bonusPerDistributor = $bonusPool / $eligibleCount;

        return array_map(function ($id) use ($bonusPerDistributor) {
            $distributor = $this->distributors->firstWhere('id', $id);
            return [
                'distributor_id' => $id,
                'name'           => $distributor->name,
                'bonus'          => $bonusPerDistributor,
            ];
        }, $eligibleDistributors);
    }

    /**
     * Tổng doanh thu hệ thống (tháng hiện tại)
     */
    public function totalRevenue($month, $year)
    {
        return DB::table('orders')
            ->whereMonth('created_at', $month)
            ->whereYear('created_at', $year)
            ->sum('total_amount');
    }

    /**
     * Lấy danh sách NPP đủ điều kiện
     */
    private function getEligibleDistributors($month, $year)
    {
        $eligible = [];

        foreach ($this->distributors as $distributor) {
            if ($this->isEligible($distributor, $month, $year)) {
                $eligible[] = $distributor->id;
            }
        }

        return $eligible;
    }

    /**
     * Kiểm tra NPP có đủ điều kiện nhận thưởng tháng T
     */
    public function isEligible($distributor, $month, $year)
    {
        // Nếu đã mất danh hiệu thì không xét nữa
        if ($distributor->is_ineligible) {
            return false;
        }

        $months = $this->getLastThreeMonths($month, $year);

        if (!$distributor->has_title) {
            // Lần đầu đạt chuẩn: cần 3 tháng liên tiếp
            if (!$this->checkPersonalSales($distributor->id, $months)) {
                return false;
            }
            if (!$this->checkBranchStructure($distributor->id, $months)) {
                return false;
            }

            // Lưu lại trạng thái đã đạt chuẩn
            DB::table('distributors')
                ->where('id', $distributor->id)
                ->update(['has_title' => true]);

            return true;
        } else {
            // Đã từng đạt chuẩn: chỉ cần kiểm tra tháng hiện tại DS cá nhân
            $personalSales = $this->getPersonalSalesForMonth($distributor->id, $month, $year);
            if ($personalSales < 5_000_000) {
                return false;
            }

            // Nhánh vẫn cần duy trì đủ 3 tháng
            if (!$this->checkBranchStructure($distributor->id, $months)) {
                return false;
            }

            return true;
        }
    }

    /**
     * Lấy 3 tháng liên tiếp [T-2, T-1, T]
     */
    private function getLastThreeMonths($month, $year)
    {
        $months = [];
        for ($i = 2; $i >= 0; $i--) {
            $m = $month - $i;
            $y = $year;
            if ($m <= 0) {
                $m += 12;
                $y -= 1;
            }
            $months[] = [$m, $y];
        }
        return $months;
    }

    /**
     * Kiểm tra DS cá nhân ≥ 5 triệu trong 3 tháng liên tiếp
     */
    private function checkPersonalSales($distributorId, $months)
    {
        foreach ($months as [$m, $y]) {
            $sales = $this->getPersonalSalesForMonth($distributorId, $m, $y);
            if ($sales < 5_000_000) {
                return false;
            }
        }
        return true;
    }

    private function getPersonalSalesForMonth($distributorId, $month, $year)
    {
        $key = sprintf('%04d-%02d', $year, $month);
        return $this->sales[$distributorId][$key] ?? 0;
    }

    /**
     * Kiểm tra cấu trúc: cần ≥ 2 nhánh đạt chuẩn trong 3 tháng liên tiếp
     */
    private function checkBranchStructure($distributorId, $months)
    {
        $children = $this->distributors->where('parent_id', $distributorId)->pluck('id');
        if ($children->isEmpty()) {
            return false;
        }

        $qualifiedBranches = 0;
        foreach ($children as $childId) {
            if ($this->isQualifiedBranch($childId, $months)) {
                $qualifiedBranches++;
            }
        }

        return $qualifiedBranches >= 2;
    }

    /**
     * Một nhánh đạt chuẩn nếu DS ≥ 250 triệu trong 3 tháng liên tiếp
     */
    private function isQualifiedBranch($childId, $months)
    {
        foreach ($months as [$m, $y]) {
            $sales = $this->getBranchSalesForMonth($childId, $m, $y);
            if ($sales < 250_000_000) {
                return false;
            }
        }
        return true;
    }

    private function getBranchSalesForMonth($rootId, $month, $year)
    {
        $ids = $this->getAllDescendants($rootId);
        $ids[] = $rootId;

        $sum = 0;
        foreach ($ids as $id) {
            $sum += $this->getPersonalSalesForMonth($id, $month, $year);
        }

        return $sum;
    }

    private function getAllDescendants($distributorId)
    {
        $children = $this->distributors->where('parent_id', $distributorId);
        $all = $children->pluck('id')->toArray();

        foreach ($children as $child) {
            $all = array_merge($all, $this->getAllDescendants($child->id));
        }

        return $all;
    }

    /**
     * Nếu 5 tháng liên tiếp DS cá nhân < 5 triệu thì mất danh hiệu
     */
    public function updateIneligibleDistributors($month, $year)
    {
        $this->preloadDistributors();

        foreach ($this->distributors as $distributor) {
            $salesHistory = $this->getLastNMonthsSales($distributor->id, $month, $year, 5);

            $fails = 0;
            foreach ($salesHistory as $sales) {
                if ($sales < 5_000_000) {
                    $fails++;
                } else {
                    $fails = 0;
                }
            }

            if ($fails >= 5) {
                DB::table('distributors')
                    ->where('id', $distributor->id)
                    ->update([
                        'is_ineligible' => true,
                        'has_title'     => false,
                    ]);
            }
        }
    }

    private function getLastNMonthsSales($distributorId, $month, $year, $n)
    {
        $months = [];
        for ($i = $n - 1; $i >= 0; $i--) {
            $m = $month - $i;
            $y = $year;
            if ($m <= 0) {
                $m += 12;
                $y -= 1;
            }
            $months[] = [$m, $y];
        }

        $sales = [];
        foreach ($months as [$m, $y]) {
            $sales[] = $this->getPersonalSalesForMonth($distributorId, $m, $y);
        }
        return $sales;
    }

    private function preloadDistributors()
    {
        if (!isset($this->distributors)) {
            $this->distributors = Cache::remember('distributors_all', now()->addMinutes(30), function () {
                return DB::table('distributors')
                    ->select('id', 'parent_id', 'name', 'is_ineligible', 'has_title')
                    ->get();
            });
        }
    }


    private function preloadSales($months)
    {
        if (isset($this->sales)) {
            return;
        }

        $cacheKey = 'sales_' . implode('_', array_map(fn($m) => sprintf('%04d-%02d', $m[1], $m[0]), $months));

        $rows = Cache::remember($cacheKey, now()->addMinutes(30), function () use ($months) {
            return DB::table('orders')
                ->select(
                    'distributor_id',
                    DB::raw("DATE_FORMAT(created_at, '%Y-%m') as ym"),
                    DB::raw("SUM(total_amount) as total")
                )
                ->where(function ($q) use ($months) {
                    foreach ($months as [$m, $y]) {
                        $q->orWhere(function ($q2) use ($m, $y) {
                            $q2->whereMonth('created_at', $m)
                                ->whereYear('created_at', $y);
                        });
                    }
                })
                ->groupBy('distributor_id', 'ym')
                ->get();
        });

        $this->sales = [];
        foreach ($rows as $row) {
            $this->sales[$row->distributor_id][$row->ym] = $row->total;
        }
    }
}
