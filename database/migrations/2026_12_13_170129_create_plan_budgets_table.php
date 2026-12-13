<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('plan_budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('investment_plan_id')->constrained()->cascadeOnDelete();
            $table->date('month');
            $table->unsignedBigInteger('capital');
            $table->json('categories');
            $table->json('projects');
            $table->unique(['investment_plan_id', 'month']);
        });

        // Existing plans have only a current split. Start tracking them this month.
        $month = today()->startOfMonth()->toDateString();
        DB::table('investment_plans')->select('id', 'capital')->chunkById(100, function ($plans) use ($month) {
            $categories = DB::table('allocations')->whereIn('investment_plan_id', $plans->pluck('id'))
                ->get()->groupBy('investment_plan_id');
            $projects = DB::table('allocation_projects')->join('allocations', 'allocation_id', '=', 'allocations.id')
                ->whereIn('investment_plan_id', $plans->pluck('id'))
                ->get(['investment_plan_id', 'project_id', 'allocation_projects.percent'])->groupBy('investment_plan_id');

            DB::table('plan_budgets')->insert($plans->map(fn ($plan) => [
                'investment_plan_id' => $plan->id,
                'month' => $month,
                'capital' => $plan->capital,
                'categories' => $categories->get($plan->id, collect())->pluck('percent', 'category_id')->toJson(),
                'projects' => $projects->get($plan->id, collect())->pluck('percent', 'project_id')->toJson(),
            ])->all());
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plan_budgets');
    }
};
