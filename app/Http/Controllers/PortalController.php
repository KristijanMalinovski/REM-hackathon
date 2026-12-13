<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\InvestmentPlan;
use App\Models\PlanBudget;
use App\Models\Project;
use App\Models\ProjectUpdate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class PortalController extends Controller
{
    private function plan(): ?InvestmentPlan
    {
        return Auth::user()->plan()->with('allocations.category', 'allocations.projects')->first();
    }

    public function login(Request $r)
    {
        $data = $r->validate(['email' => 'required|email', 'password' => 'required']);
        if (! Auth::attempt($data)) {
            throw ValidationException::withMessages(['email' => __('Wrong email or password.')]);
        }
        $r->session()->regenerate();

        return redirect()->intended('/portal');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/portal/login');
    }

    public function dashboard()
    {
        $plan = $this->plan();
        $shares = $plan?->allocations->flatMap->projects->pluck('percent', 'project_id') ?? collect();
        $active = Project::where('status', 'active')->orderByDesc('progress')->get()
            ->sortByDesc(fn (Project $project) => $shares->get($project->id, 0));
        $categories = Category::orderByDesc('historical_return')->get();
        $now = now()->toImmutable();
        $start = $now->startOfDay()->subDays(27);
        $counts = ProjectUpdate::whereBetween('published_at', [$start, $now])
            ->get(['published_at'])->countBy(fn (ProjectUpdate $post) => intdiv((int) $start->diffInDays($post->published_at), 7));
        $weeks = collect(range(0, 3))->map(function (int $index) use ($start, $counts) {
            $from = $start->addWeeks($index);

            return [
                'label' => $from->format('d.m').' – '.$from->addDays(6)->format('d.m'),
                'count' => $counts->get($index, 0),
            ];
        });

        return view('dashboard', [
            'plan' => $plan,
            'months' => $plan ? PlanBudget::timeline($plan, byProject: false) : collect(),
            'budgetLabels' => $categories->mapWithKeys(fn (Category $category) => [$category->id => $category->t('name')]),
            'total' => $plan?->allocations->sum('percent') ?? 0,
            'shares' => $shares,
            'weeks' => $weeks,
            'active' => $active,
            'categories' => $categories,
            'scale' => max(1, $categories->max(fn (Category $category) => abs($category->historical_return))),
            'completed' => Project::where('status', 'completed')->count(),
            'recent' => ProjectUpdate::where('published_at', '<=', $now)->with('project')->latest('published_at')->take(5)->get(),
        ]);
    }

    public function projects(Request $r)
    {
        $status = $r->query('status') === 'completed' ? 'completed' : 'active';
        $projects = Project::with('category')->where('status', $status)
            ->when($r->query('q'), fn ($query, $q) => $query->where('name', 'like', "%{$q}%"))
            ->when($r->query('category'), fn ($query, $id) => $query->where('category_id', $id))
            ->get();

        return view('projects', ['status' => $status, 'projects' => $projects, 'categories' => Category::all()]);
    }

    public function project(Project $project)
    {
        return view('project', ['p' => $project->load('category', 'updates')]);
    }

    public function analytics(Request $request)
    {
        $plan = $this->plan();
        $allocations = $plan?->allocations->keyBy('category_id') ?? collect();
        $selected = $allocations->flatMap->projects->pluck('project_id');
        $mine = $selected->isNotEmpty() && $request->query('scope') !== 'all';
        $projects = Project::where('status', 'active')
            ->when($mine, fn ($query) => $query->whereIn('id', $selected))
            ->orderByDesc('invested')->get();
        $categories = Category::orderByDesc('historical_return')->get();
        $months = $plan ? PlanBudget::timeline($plan, byProject: true) : collect();
        $ids = $months->flatMap(fn (array $month) => array_keys($month['split']))->unique();

        return view('analytics', [
            'plan' => $plan,
            'months' => $months,
            'budgetLabels' => Project::whereKey($ids->all())->pluck('name', 'id'),
            'allocations' => $allocations,
            'total' => $allocations->sum('percent'),
            'mine' => $mine,
            'canFilter' => $selected->isNotEmpty(),
            'projects' => $projects,
            'ceiling' => max(1, $projects->max('target_value'), $projects->max('invested')),
            'categories' => $categories,
            'low' => min(0, $categories->min('historical_return') ?? 0),
            'high' => max(0, $categories->max('historical_return') ?? 0),
        ]);
    }

    public function privacy(Request $r)
    {
        $r->user()->update($r->validate(['is_visible' => 'required|boolean']));

        return back()->with('ok', __('Saved.'));
    }
}
