<?php
namespace App\Http\Controllers;
use App\Models\{Category, Project, ProjectUpdate};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB};
use Illuminate\Validation\ValidationException;

class PortalController extends Controller
{
    private function plan() { return Auth::user()->plan()->with('allocations.category')->first(); }

    public function login(Request $r)
    {
        $data = $r->validate(['email' => 'required|email', 'password' => 'required']);
        if (! Auth::attempt($data)) throw ValidationException::withMessages(['email' => __('Wrong email or password.')]);
        $r->session()->regenerate();
        return redirect()->intended('/portal');
    }

    public function logout(Request $r)
    {
        Auth::logout(); $r->session()->invalidate(); $r->session()->regenerateToken();
        return redirect('/portal/login');
    }

    public function dashboard()
    {
        return view('dashboard', [
            'plan' => $this->plan(),
            'active' => Project::where('status', 'active')->count(),
            'completed' => Project::where('status', 'completed')->count(),
            'recent' => ProjectUpdate::whereNotNull('published_at')->with('project')->latest('published_at')->take(5)->get(),
        ]);
    }

    public function investments()
    {
        return view('investments', ['plan' => $this->plan(), 'categories' => Category::all()]);
    }

    public function save(Request $r)
    {
        $data = $r->validate([
            'capital' => 'required|integer|min:1|max:1000000000',
            'percent' => 'required|array',
            'percent.*' => 'required|integer|min:0|max:100',
        ]);
        $rows = array_filter($data['percent']);
        if (array_sum($rows) !== 100 || Category::whereIn('id', array_keys($rows))->count() !== count($rows)) {
            throw ValidationException::withMessages(['percent' => __('The total must be exactly 100%.')]);
        }
        DB::transaction(function () use ($data, $rows) {
            $plan = Auth::user()->plan()->updateOrCreate([], ['capital' => $data['capital'], 'status' => 'submitted']);
            $plan->touch();
            $plan->allocations()->delete();
            foreach ($rows as $id => $pct) $plan->allocations()->create(['category_id' => $id, 'percent' => $pct]);
        });
        return back()->with('ok', __('Your preferences are confirmed.'));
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

    public function project(Project $project) { return view('project', ['p' => $project->load('category', 'updates')]); }

    public function analytics() { return view('analytics', ['plan' => $this->plan(), 'categories' => Category::all()]); }

    public function privacy(Request $r)
    {
        $r->user()->update($r->validate(['is_visible' => 'required|boolean']));
        return back()->with('ok', __('Saved.'));
    }
}
