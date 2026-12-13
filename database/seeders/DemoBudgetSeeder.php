<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Optional illustrative history for the local portal preview only. */
class DemoBudgetSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $plan = User::where('email', 'elena.petrova@example.com')->sole()->plan;
        $rental = Project::where('slug', 'grand-river-apartments')->sole();
        $renovation = Project::where('slug', 'diamond-residence-18')->sole();
        $month = today()->startOfMonth()->toImmutable();

        foreach ([
            5 => [25, 10, 20, 5],
            4 => [35, 20, 30, 12],
            3 => [30, 35, 30, 27],
            2 => [46, 26, 42, 23],
            1 => [52, 36, 48, 33],
        ] as $ago => [$first, $second, $river, $diamond]) {
            $plan->budgets()->firstOrCreate(['month' => $month->subMonths($ago)->toDateString()], [
                'capital' => 50000,
                'categories' => [$rental->category_id => $first, $renovation->category_id => $second],
                'projects' => [$rental->id => $river, $renovation->id => $diamond],
            ]);
        }
    }
}
