<?php

namespace App\Http\Controllers;

use App\Services\BonusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StatisticalController extends Controller
{
    public function __construct(public BonusService $bonusService) {}

    public function index(Request $request)
    {
        $title = 'Thống kê';
        $targetDate = now()->subMonth();
        $month = $request->input('month', $targetDate->month);
        $year  = $request->input('year', $targetDate->year);

        $result = $this->bonusService->calculateBonuses($month, $year);
        $totalRevenue = $this->bonusService->totalRevenue($month, $year);

        // Tổng quỹ thưởng = 1% tổng doanh số
        $totalBonus = $totalRevenue * 0.01;

        // Tiền thưởng mỗi NPP (nếu có NPP đủ điều kiện)
        $bonusPerDistributor = count($result) > 0 ? $totalBonus / count($result) : 0;

        return view('statisticals.index', compact(
            'title',
            'result',
            'totalRevenue',
            'totalBonus',
            'bonusPerDistributor'
        ));
    }
}
