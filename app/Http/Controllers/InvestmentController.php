<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\InvestmentPlan;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Every query starts from the signed-in investor, so there is no plan id to tamper with.
class InvestmentController extends Controller
{
    public function show(Request $r)
    {
        return view('portal.investments', [
            'plan' => $r->user()->plan()->with('allocations.category', 'allocations.projects.project')->first(),
            'categories' => Category::with('openProjects')->orderBy('id')->get(),
        ]);
    }

    public function save(Request $r)
    {
        $data = $r->validate([
            'action' => 'required|in:draft,submit',
            'percent' => 'array',
            'percent.*' => 'required|integer|between:0,100|multiple_of:5',
            'project' => 'array',
            'project.*' => 'required|integer|between:0,100|multiple_of:5',
        ]);
        $rows = array_filter(array_map('intval', $data['percent'] ?? []));
        $split = array_filter(array_map('intval', $data['project'] ?? []));
        $submit = $data['action'] === 'submit';

        DB::transaction(function () use ($r, $rows, $split, $submit) {
            $plan = $this->editablePlan($r);

            $categories = Category::with('openProjects')->whereKey(array_keys($rows))->get()->keyBy('id');
            $projects = Project::where('status', 'active')->whereKey(array_keys($split))->get()->keyBy('id');
            if ($categories->count() !== count($rows) || $projects->count() !== count($split)
                || $projects->contains(fn ($p) => ! isset($rows[$p->category_id]))) {
                $this->fail('invest.errors.unknown');
            }
            if ($submit) {
                if (array_sum($rows) !== 100) {
                    $this->fail('invest.errors.total');
                }
                foreach ($categories as $category) {
                    $assigned = $projects->where('category_id', $category->id)->sum(fn ($p) => $split[$p->id]);
                    if ($category->openProjects->isNotEmpty() && $assigned !== $rows[$category->id]) {
                        $this->fail('invest.errors.projects', ['category' => $category->t('name')]);
                    }
                }
            }

            $plan->allocations()->delete();
            foreach ($rows as $categoryId => $percent) {
                $allocation = $plan->allocations()->create(['category_id' => $categoryId, 'percent' => $percent]);
                foreach ($projects->where('category_id', $categoryId) as $project) {
                    $allocation->projects()->create(['project_id' => $project->id, 'percent' => $split[$project->id]]);
                }
            }
            if ($submit) {
                $plan->fill(['status' => InvestmentPlan::SUBMITTED, 'submitted_at' => now(), 'review_note' => null, 'review_note_at' => null]);
            }
            $plan->updated_at = now();
            $plan->save();
        });

        return redirect('/portal/investments')->with('ok', __($submit ? 'invest.saved.submitted' : 'invest.saved.draft'));
    }

    /** "Edit plan" on a submitted plan that REM has not confirmed yet. */
    public function reopen(Request $r)
    {
        DB::transaction(function () use ($r) {
            $plan = $r->user()->plan()->lockForUpdate()->firstOrFail();
            if ($plan->status !== InvestmentPlan::SUBMITTED) {
                $this->fail('invest.errors.locked');
            }
            $plan->update(['status' => InvestmentPlan::DRAFT]);
        });

        return redirect('/portal/investments');
    }

    private function editablePlan(Request $r): InvestmentPlan
    {
        $plan = $r->user()->plan()->lockForUpdate()->first();
        if (! $plan?->isEditable()) {
            $this->fail($plan ? 'invest.errors.locked' : 'invest.errors.no_plan');
        }

        return $plan;
    }

    private function fail(string $key, array $replace = []): never
    {
        throw ValidationException::withMessages(['plan' => __($key, $replace)]);
    }
}
