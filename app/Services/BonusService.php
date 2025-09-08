<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class BonusService
{
    /**
     * Tính thưởng cho tháng T
     */
    public function calculateBonuses($month, $year)
    {
        // 1. Tổng doanh thu toàn hệ thống (tháng T)
        $totalRevenue = $this->totalRevenue($month, $year);

        // Quỹ thưởng = 1%
        $bonusPool = $this->calculateBonusPool($totalRevenue);

        // Lấy NPP đủ điều kiện
        $eligibleDistributors = $this->getEligibleDistributors($month, $year);

        $eligibleCount = count($eligibleDistributors);

        if ($eligibleCount === 0) {
            return [];
        }

        // Thưởng mỗi NPP
        $bonusPerDistributor = $bonusPool / $eligibleCount;

        return array_map(function ($id) use ($bonusPerDistributor) {
            $distributor = DB::table('distributors')->find($id);

            return [
                'distributor_id' => $id,
                'name'           => $distributor->name,
                'bonus'          => $bonusPerDistributor,
            ];
        }, $eligibleDistributors);
    }

    /**
     * Tổng doanh thu của hệ thống
     */
    public function totalRevenue($month, $year)
    {
        return DB::table('orders')
            ->whereMonth('created_at', $month)
            ->whereYear('created_at', $year)
            ->sum('total_amount');
    }

    /**
     * Quỹ thưởng = 1% tổng doanh thu
     */
    private function calculateBonusPool($totalRevenue)
    {
        return $totalRevenue * 0.01;
    }

    /**
     * Lấy danh sách NPP đủ điều kiện
     */
    private function getEligibleDistributors($month, $year)
    {
        $distributors = DB::table('distributors')->get();

        $eligible = [];
        foreach ($distributors as $distributor) {
            if ($this->isEligible($distributor->id, $month, $year)) {
                $eligible[] = $distributor->id;
            }
        }

        return $eligible;
    }

    /**
     * Kiểm tra NPP có đủ điều kiện nhận thưởng hay không
     */
    public function isEligible($distributorId, $month, $year)
    {
        $months = $this->getLastThreeMonths($month, $year);

        if (!$this->checkPersonalSales($distributorId, $months)) {
            return false;
        }

        if (!$this->checkBranchStructure($distributorId, $months)) {
            return false;
        }

        return true;
    }

    /**
     * Trả về danh sách 3 tháng liên tiếp: [T-2, T-1, T]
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
     * Kiểm tra doanh số cá nhân trong 3 tháng liên tiếp
     */
    private function checkPersonalSales($distributorId, $months)
    {
        foreach ($months as [$m, $y]) {
            $personalSales = DB::table('orders')
                ->where('distributor_id', $distributorId)
                ->whereMonth('created_at', $m)
                ->whereYear('created_at', $y)
                ->sum('total_amount');

            if ($personalSales < 5_000_000) {
                return false;
            }
        }
        return true;
    }

    /**
     * Kiểm tra cấu trúc và doanh số nhánh
     */
    private function checkBranchStructure($distributorId, $months)
    {
        $children = DB::table('distributors')
            ->where('parent_id', $distributorId)
            ->pluck('id');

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
     * Một nhánh đạt chuẩn nếu >= 250 triệu trong 3 tháng liên tiếp
     */
    private function isQualifiedBranch($childId, $months)
    {
        foreach ($months as [$m, $y]) {
            $branchSales = $this->getBranchSalesForMonth($childId, $m, $y);
            if ($branchSales < 250_000_000) {
                return false;
            }
        }
        return true;
    }

    /**
     * Lấy doanh số 1 nhánh trong 1 tháng
     */
    private function getBranchSalesForMonth($rootDistributorId, $month, $year)
    {
        $allIds = $this->getAllDescendants($rootDistributorId);
        $allIds[] = $rootDistributorId;

        return DB::table('orders')
            ->whereIn('distributor_id', $allIds)
            ->whereMonth('created_at', $month)
            ->whereYear('created_at', $year)
            ->sum('total_amount');
    }

    /**
     * Đệ quy lấy toàn bộ con cháu của 1 NPP
     */
    private function getAllDescendants($distributorId)
    {
        $children = DB::table('distributors')
            ->where('parent_id', $distributorId)
            ->pluck('id')
            ->toArray();

        $all = $children;

        foreach ($children as $child) {
            $all = array_merge($all, $this->getAllDescendants($child));
        }

        return $all;
    }

    /**
     * Đánh dấu NPP nào không đạt 5 tháng liên tiếp thì loại khỏi thưởng
     */
    public function updateIneligibleDistributors($month, $year)
    {
        $distributors = DB::table('distributors')->pluck('id');

        foreach ($distributors as $distributorId) {
            // Lấy lịch sử eligibility từ đầu năm đến tháng T
            $records = DB::table('distributor_monthlies')
                ->where('distributor_id', $distributorId)
                ->where(function ($q) use ($month, $year) {
                    $q->where('year', '<', $year)
                        ->orWhere(function ($q2) use ($month, $year) {
                            $q2->where('year', $year)
                                ->where('month', '<=', $month);
                        });
                })
                ->orderBy('year')
                ->orderBy('month')
                ->pluck('is_eligible')
                ->toArray();

            // Kiểm tra 5 tháng liên tiếp không đạt
            $consecutiveFails = 0;
            $isIneligible = false;

            foreach ($records as $flag) {
                if (!$flag) {
                    $consecutiveFails++;
                    if ($consecutiveFails >= 5) {
                        $isIneligible = true;
                        break;
                    }
                } else {
                    $consecutiveFails = 0; // reset nếu đạt
                }
            }

            // Cập nhật cột is_ineligible trong distributors
            DB::table('distributors')
                ->where('id', $distributorId)
                ->update(['is_ineligible' => $isIneligible]);
        }
    }
}
