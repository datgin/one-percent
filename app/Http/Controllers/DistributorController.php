<?php

namespace App\Http\Controllers;

use App\Models\Distributor;
use App\Services\BonusService;
use Illuminate\Http\Request;

class DistributorController extends Controller
{

    public function __construct(public BonusService $bonusService) {}

    public function index(Request $request)
    {
        $targetDate = now()->subMonth();
        $month = $request->input('month');
        $year  = $request->input('year');
        $title = 'Danh sách NPP';
        $all = Distributor::query()
            ->withSum(['orders' => function ($q) use ($month, $year) {
                if ($month && $year) {
                    $q->whereMonth('created_at', $month)
                        ->whereYear('created_at', $year);
                }
                // nếu không có month/year thì không lọc, lấy tổng tất cả thời gian
            }], 'total_amount')
            ->get();
        $flat = $this->buildTreeFlat($all);

        $perPage = 20;
        $page = request('page', 1);
        $items = array_slice($flat, ($page - 1) * $perPage, $perPage);
        $distributors = new \Illuminate\Pagination\LengthAwarePaginator(
            $items,
            count($flat),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return view('distributors.index', compact('title', 'distributors'));
    }

    public function buildTreeFlat($distributors, $parentId = null, $level = 0)
    {
        $flat = [];
        foreach ($distributors as $distributor) {
            if ($distributor->parent_id === $parentId) {
                $distributor->level = $level;
                $flat[] = $distributor;
                $children = $this->buildTreeFlat($distributors, $distributor->id, $level + 1);
                $flat = array_merge($flat, $children);
            }
        }
        return $flat;
    }
}
