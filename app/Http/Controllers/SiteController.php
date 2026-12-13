<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Models\Category;
use App\Models\Inquiry;
use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use App\Models\Property;
use App\Models\Service;
use App\Models\Setting;
use App\Models\TeamMember;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

// Public website (rem.mk).
class SiteController extends Controller
{
    // Inquiry topics that are not a service, and the audience each one belongs to.
    // Service topics (furnishing, cleaning, rent-a-car...) count as "owner"; "other" stays "other".
    private const TOPICS = ['buy' => 'buyer', 'invest' => 'investor', 'rent' => 'renter', 'stay' => 'guest'];

    private function pageFor(string $slug): Page
    {
        return Page::where('slug', $slug)->firstOrFail();
    }

    public function home()
    {
        $services = Service::listed()->whereIn('slug', ['selling', 'long-term-rent-management'])->with('plans')->get();

        return view('site.home', [
            'highlights' => $services->sortBy(fn ($service) => $service->slug === 'selling' ? 0 : 1)->keyBy('slug')
                ->map(fn ($service) => $service->plans->first())->filter(fn ($plan) => $plan?->percent || $plan?->price_eur),
            'page' => $this->pageFor('home'),
            // The 3D building: units whose own listing places them in Limak Diamond. Stated floors first, highest first.
            'diamond' => Property::published()->where('building', 'diamond')->with(['images' => fn ($q) => $q->whereNotNull('room')])
                ->orderByRaw('floor is null')->orderByDesc('floor')->orderBy('sort_order')->get(),
        ]);
    }

    public function invest()
    {
        return view('site.invest', [
            'page' => $this->pageFor('invest'),
            'categories' => Category::all(),
            'projects' => Project::public()->with('category')->latest('completed_at')->get(),
        ]);
    }

    public function projects()
    {
        return view('site.projects', ['page' => $this->pageFor('projects'), 'projects' => Project::public()->with('category')->latest('completed_at')->get()]);
    }

    public function project(Project $project)
    {
        abort_unless(Project::public()->whereKey($project->id)->exists(), 404);

        return view('site.project', ['p' => $project->load('category', 'updates', 'property')]);
    }

    public function services()
    {
        return view('site.services', ['page' => $this->pageFor('services')]);
    }

    public function service(Service $service)
    {
        abort_if($service->status === 'hidden', 404);

        return view('site.service', ['s' => $service->load('plans')]);
    }

    public function pricing()
    {
        return view('site.pricing', ['page' => $this->pageFor('pricing'), 'services' => Service::listed()->whereHas('plans')->with('plans')->get()]);
    }

    public function blog()
    {
        return view('site.blog', ['page' => $this->pageFor('blog'), 'posts' => Post::published()->latest('published_at')->paginate(12)]);
    }

    public function post(Post $post)
    {
        abort_unless($post->published_at?->isPast(), 404);

        return view('site.post', ['post' => $post]);
    }

    public function team()
    {
        return view('site.team', ['page' => $this->pageFor('team'), 'team' => TeamMember::where('is_visible', true)->orderBy('sort_order')->get()]);
    }

    public function page(string $slug)
    {
        if ($slug === 'buying-guide') {
            $percent = Service::where('slug', 'selling')->first()?->plans()->first()?->percent;

            return view('site.buying-guide', ['page' => $this->pageFor($slug), 'fee' => $percent ? (float) $percent : null]);
        }

        return view('site.page', ['page' => $this->pageFor($slug)]);
    }

    private function interests(): array
    {
        return collect(array_keys(self::TOPICS))->merge(Service::listed()->pluck('interest'))->push('other')->unique()->values()->all();
    }

    public function contact(Request $r)
    {
        return view('site.contact', [
            'page' => $this->pageFor('contact'),
            'interests' => $this->interests(),
            'property' => Property::published()->where('slug', $r->query('property'))->first(),
        ]);
    }

    public function inquire(Request $r)
    {
        $data = $r->validate([
            'name' => 'required|string|max:120',
            'email' => 'nullable|required_without:phone|email|max:190',
            'phone' => 'nullable|required_without:email|string|max:40',
            'interest' => ['required', Rule::in($this->interests())],
            'property' => 'nullable|string|exists:properties,slug',
            'message' => 'nullable|string|max:5000',
            'preferred_at' => 'nullable|date|after:now',
            // Qualifiers. Buyers and renters:
            'budget_eur' => 'nullable|integer|min:0|max:100000000',
            'financing' => 'nullable|in:cash,mortgage,undecided',
            'timeframe' => 'nullable|in:now,3_months,6_months,later',
            // Investors:
            'capital_range' => 'nullable|in:under_100k,100k_250k,250k_500k,500k_1m,over_1m',
            'horizon' => 'nullable|in:under_1y,1_3y,3_5y,over_5y',
            'country' => 'nullable|string|size:2',
            'consent' => 'accepted',
            'website' => 'prohibited', // honeypot: hidden field that only bots fill in
        ]);
        $interest = $data['interest'];
        $inquiry = Inquiry::create([
            'name' => $data['name'], 'email' => $data['email'] ?? null, 'phone' => $data['phone'] ?? null,
            'interest' => $interest,
            'audience' => self::TOPICS[$interest] ?? ($interest === 'other' ? 'other' : 'owner'),
            'details' => array_filter($r->only(['budget_eur', 'financing', 'timeframe', 'capital_range', 'horizon', 'country'])) ?: null,
            'message' => $data['message'] ?? null,
            'preferred_at' => $data['preferred_at'] ?? null,
            'property_id' => isset($data['property']) ? Property::where('slug', $data['property'])->value('id') : null,
            'locale' => app()->getLocale(), 'consent_at' => now(),
            ...$r->session()->get('attribution', []),
        ]);

        // The lead is already saved: a mail problem must never lose it, so failures are only logged.
        rescue(fn () => Mail::raw(
            "New {$inquiry->audience} inquiry #{$inquiry->id} ({$interest}) from {$inquiry->name}.",
            fn ($m) => $m->to(Setting::map()['email'] ?? config('mail.from.address'))->subject("REM inquiry #{$inquiry->id}: {$interest}")
        ));

        return back()->with('ok', __('Thank you. We will contact you shortly.'));
    }

    public function sitemap()
    {
        $paths = ['home' => '/', 'buying-guide' => '/buy/guide'];
        $urls = Page::pluck('slug')->map(fn ($s) => $paths[$s] ?? '/'.$s)
            ->merge(Property::published()->pluck('slug')->map(fn ($s) => '/properties/'.$s))
            ->merge(Project::public()->pluck('slug')->map(fn ($s) => '/projects/'.$s))
            ->merge(Service::listed()->pluck('slug')->map(fn ($s) => '/services/'.$s))
            ->merge(Post::published()->pluck('slug')->map(fn ($s) => '/blog/'.$s));

        return response()->view('site.sitemap', ['urls' => $urls, 'locales' => SetLocale::LOCALES])->header('Content-Type', 'application/xml');
    }
}
