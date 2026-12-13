<?php

namespace Tests\Feature;

use App\Models\PlanBudget;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BudgetChartTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_charts_keep_the_last_split_each_month_and_distinguish_categories_from_projects(): void
    {
        $investor = User::where('email', 'elena.petrova@example.com')->sole();
        $this->actingAs($investor)->withSession(['locale' => 'en']);
        $project = Project::where('slug', 'grand-river-apartments')->sole();
        $this->post('/portal/investments', ['action' => 'draft', 'percent' => [$project->category_id => 40]])
            ->assertSessionHasNoErrors();
        $this->post('/portal/investments', [
            'action' => 'draft',
            'percent' => [$project->category_id => 60],
            'project' => [$project->id => 45],
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, $investor->plan->budgets()->count());
        $this->travelTo(today()->startOfMonth()->addMonths(2));
        $investor->plan->update(['capital' => 60000]);
        $this->assertSame(2, $investor->plan->budgets()->count());

        $this->get('/portal')->assertOk()->assertSee('Budget by category')->assertSee('Budget timeline')
            ->assertSee('budget-fill')->assertDontSee('budget-stack')
            ->assertSee('40% · 24.000 €')
            ->assertViewHas('months', fn ($months) => $months->pluck('allocated')->all() === [30000, 30000, 36000]);
        $this->get('/portal/analytics')->assertOk()->assertSee('Budget by project')->assertSee('Budget timeline')
            ->assertSee('budget-stack')->assertSee('ring-total')->assertDontSee('budget-fill')
            ->assertSee('45% · 27.000 €')->assertSee('55% · 33.000 €')
            ->assertViewHas('months', fn ($months) => $months->pluck('allocated')->all() === [22500, 22500, 27000]);
    }

    public function test_a_fresh_plan_does_not_show_earlier_months_or_another_investors_history(): void
    {
        $other = User::where('email', 'investor@demo.test')->sole()->plan()->create(['capital' => 81234]);
        PlanBudget::factory()->create(['investment_plan_id' => $other->id, 'capital' => 77123]);
        $this->actingAs(User::where('email', 'elena.petrova@example.com')->sole())->withSession(['locale' => 'en']);
        foreach (['/portal', '/portal/analytics'] as $url) {
            $this->get($url)->assertOk()->assertSee('Unassigned')->assertSee('100% · 50.000 €')
                ->assertDontSee('77.123 €')->assertDontSee('81.234 €')
                ->assertViewHas('months', fn ($months) => $months->count() === 1 && $months->first()['allocated'] === 0);
        }
    }

    public function test_the_chart_limits_history_to_six_months_and_keeps_over_budget_drafts_visible(): void
    {
        $investor = User::where('email', 'elena.petrova@example.com')->sole();
        $this->actingAs($investor)->withSession(['locale' => 'en']);
        $this->post('/portal/investments', ['action' => 'draft', 'percent' => [1 => 80, 2 => 35]])
            ->assertSessionHasNoErrors();
        $this->travelTo(today()->startOfMonth()->addMonths(8));
        $this->get('/portal')->assertOk()->assertSee('Overallocated 15% · 7.500 €')
            ->assertViewHas('months', fn ($months) => $months->pluck('allocated')->all() === array_fill(0, 6, 57500));
    }
}
