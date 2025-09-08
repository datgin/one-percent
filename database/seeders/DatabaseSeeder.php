<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;

use App\Models\Distributor;
use App\Models\DistributorMonthly;
use App\Models\Order;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {

        // $distributorIds = [];
        // $levels = [];
        // $now = now();

        // for ($i = 1; $i <= 50; $i++) {
        //     $parentId = fake()->boolean(40) && !empty($distributorIds)
        //         ? fake()->randomElement($distributorIds)
        //         : null;

        //     $level = $parentId ? $levels[$parentId] + 1 : 1;

        //     $distributorId = DB::table('distributors')->insertGetId([
        //         'name'       => fake()->name,
        //         'email'      => fake()->unique()->safeEmail,
        //         'phone'      => fake()->phoneNumber,
        //         'address'    => fake()->address,
        //         'parent_id'  => $parentId,
        //         'level'      => $level,
        //         'created_at' => $now,
        //         'updated_at' => $now,
        //     ]);

        //     $distributorIds[] = $distributorId;
        //     $levels[$distributorId] = $level;

        //     // Tạo distributor_monthlies
        //     for ($m = 1; $m <= 12; $m++) {
        //         DB::table('distributor_monthlies')->insert([
        //             'distributor_id' => $distributorId,
        //             'month'          => $m,
        //             'year'           => 2025,
        //             'is_eligible'    => false, // mặc định false, sẽ update sau
        //             'created_at'     => $now,
        //             'updated_at'     => $now,
        //         ]);
        //     }
        // }

        // // Giả lập doanh số để 1 số NPP chắc chắn đạt chuẩn
        // // Chọn ngẫu nhiên 5 NPP cha để ép doanh số
        // $selectedParents = array_slice($distributorIds, 0, 5);

        // foreach ($selectedParents as $parentId) {
        //     // 1. Doanh số cá nhân > 5tr trong 3 tháng liên tiếp
        //     for ($m = 1; $m <= 3; $m++) {
        //         DB::table('orders')->insert([
        //             'distributor_id' => $parentId,
        //             'total_amount'   => fake()->numberBetween(6000000, 15000000), // >5tr
        //             'created_at'     => now()->setMonth($m),
        //             'updated_at'     => $now,
        //         ]);
        //     }

        //     // 2. Hai nhánh con đạt chuẩn (250tr trong 3 tháng liên tiếp)
        //     $children = DB::table('distributors')
        //         ->where('parent_id', $parentId)
        //         ->pluck('id')
        //         ->toArray();

        //     $selectedChildren = array_slice($children, 0, 2);

        //     foreach ($selectedChildren as $childId) {
        //         for ($m = 1; $m <= 3; $m++) {
        //             DB::table('orders')->insert([
        //                 'distributor_id' => $childId,
        //                 'total_amount'   => fake()->numberBetween(90000000, 120000000), // > ~85tr * 3 = 250tr
        //                 'created_at'     => now()->setMonth($m),
        //                 'updated_at'     => $now,
        //             ]);
        //         }
        //     }

        //     // Cập nhật distributor_monthlies is_eligible = true
        //     DB::table('distributor_monthlies')
        //         ->where('distributor_id', $parentId)
        //         ->whereIn('month', [1, 2, 3])
        //         ->update(['is_eligible' => true]);
        // }

        $year = 2025;
        $months = range(1, 8); // từ tháng 1 -> 8

        foreach (Distributor::all() as $distributor) {
            foreach ($months as $month) {
                // ---- Fake Orders ----
                $numOrders = rand(3, 12); // mỗi tháng 3-12 đơn hàng
                for ($i = 0; $i < $numOrders; $i++) {
                    Order::create([
                        'distributor_id' => $distributor->id,
                        'total_amount'   => rand(500_000, 20_000_000), // mỗi đơn từ 0.5tr -> 20tr
                        'created_at'     => Carbon::create($year, $month, rand(1, 28)),
                        'updated_at'     => now(),
                    ]);
                }

                // ---- Fake Distributor Monthly ----
                DistributorMonthly::updateOrCreate(
                    [
                        'distributor_id' => $distributor->id,
                        'month'          => $month,
                        'year'           => $year,
                    ],
                    [
                        'is_eligible' => (bool) rand(0, 1), // tạm random trước, sau này sẽ update bằng command tính chuẩn
                    ]
                );
            }
        }
    }
}
