<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class PlanBudget extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['categories' => 'array', 'projects' => 'array', 'capital' => 'integer'];
    }

    /** Use the last saved split until it changes. Never extend it before the first record. */
    public static function timeline(InvestmentPlan $plan, bool $byProject): Collection
    {
        $current = today()->toImmutable()->startOfMonth();
        $saved = $plan->budgets()->where('month', '<', $current->toDateString())
            ->latest('month')->limit(5)->get()->reverse()->keyBy('month');
        $saved->put($current->toDateString(), new self($plan->budgetAmounts()));
        $months = collect();
        $budget = $saved->first();
        for ($ago = 5; $ago >= 0; $ago--) {
            $date = $current->subMonths($ago);
            if ($date->toDateString() < $saved->keys()->first()) {
                continue;
            }
            $budget = $saved->get($date->toDateString(), $budget);
            $split = $byProject ? $budget->projects : $budget->categories;
            ksort($split);
            $months->push([
                'date' => $date,
                'capital' => $budget->capital,
                'split' => $split,
                'allocated' => (int) round($budget->capital * array_sum($split) / 100),
            ]);
        }

        return $months;
    }
}
