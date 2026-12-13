<?php

namespace Tests\Feature;

use App\Filament\Resources\InvestmentPlans\Pages\EditInvestmentPlan;
use App\Filament\Resources\Invitations\Pages\CreateInvitation;
use App\Mail\InvestorInvitation;
use App\Models\Category;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class AllocationTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function investor(): User
    {
        return User::where('email', 'elena.petrova@example.com')->sole();
    }

    private function staff(): User
    {
        return User::where('is_admin', true)->sole();
    }

    private function project(int $category): int
    {
        return Project::where(['category_id' => $category, 'status' => 'active'])->value('id');
    }

    /** 60% rental (category 1) and 40% renovation (category 2), each on its open project. */
    private function valid(array $override = []): array
    {
        return array_replace(['action' => 'submit', 'percent' => [1 => 60, 2 => 40], 'project' => [$this->project(1) => 60, $this->project(2) => 40]], $override);
    }

    public function test_a_draft_may_have_any_total_and_the_capital_cannot_be_changed(): void
    {
        $this->actingAs($this->investor())->post('/portal/investments', ['action' => 'draft', 'capital' => 999999, 'percent' => [1 => 80, 2 => 30]])
            ->assertSessionHasNoErrors();
        $plan = $this->investor()->plan;
        $this->assertSame([50000, 'draft', 110], [$plan->capital, $plan->status, (int) $plan->allocations->sum('percent')]);
        $this->get('/portal/investments')->assertOk()->assertSee('50.000 €');
    }

    public function test_submitting_needs_100_percent_and_matching_open_projects(): void
    {
        $this->actingAs($this->investor());
        $closed = Project::where('status', 'completed')->value('id');
        foreach ([
            ['percent' => [1 => 60, 2 => 30], 'project' => [$this->project(1) => 60, $this->project(2) => 30]], // 90%
            ['project' => [$this->project(1) => 60]],                                  // renovation project missing
            ['project' => [$this->project(1) => 60, $this->project(3) => 40]],         // project of an unselected category
            ['project' => [$closed => 60, $this->project(2) => 40]],                   // completed project
            ['percent' => [1 => 58, 2 => 42]],                                         // not on the 5% grid
        ] as $bad) {
            $this->post('/portal/investments', array_replace($this->valid(), $bad))->assertSessionHasErrors();
        }
        $this->assertSame(0, $this->investor()->plan->allocations()->count());

        $this->post('/portal/investments', $this->valid())->assertSessionHasNoErrors();
        $plan = $this->investor()->plan;
        $this->assertSame('submitted', $plan->status);
        $this->assertNotNull($plan->submitted_at);
        $this->assertSame(22.5, $plan->weightedReturn());
        $this->assertSame([60, 40], $plan->allocations->flatMap->projects->pluck('percent')->all());
    }

    public function test_a_category_without_open_projects_keeps_the_money(): void
    {
        Project::where('category_id', 3)->update(['status' => 'completed']);
        $this->actingAs($this->investor())->get('/portal/investments')->assertSee(__('invest.propose', locale: 'mk'));
        $this->post('/portal/investments', ['action' => 'submit', 'percent' => [3 => 100]])->assertSessionHasNoErrors();
        $this->assertSame('submitted', $this->investor()->plan->status);
    }

    public function test_submitted_plans_are_read_only_until_reopened_and_confirmed_plans_stay_locked(): void
    {
        $this->actingAs($this->investor())->post('/portal/investments', $this->valid());
        $draft = ['action' => 'draft', 'percent' => [5 => 100]];
        $this->post('/portal/investments', $draft)->assertSessionHasErrors('plan');
        $this->post('/portal/investments/reopen')->assertSessionHasNoErrors();
        $this->assertSame('draft', $this->investor()->plan->status);

        $this->post('/portal/investments', $this->valid());
        $plan = $this->investor()->plan;
        $this->actingAs($this->staff());
        Livewire::test(EditInvestmentPlan::class, ['record' => $plan->id])->callAction('confirm');
        $this->assertSame('confirmed', $plan->refresh()->status);

        $this->actingAs($this->investor());
        $this->post('/portal/investments', $draft)->assertSessionHasErrors('plan');
        $this->post('/portal/investments/reopen')->assertSessionHasErrors('plan');
        $this->assertSame([1, 2], $plan->allocations()->pluck('category_id')->all());
        $this->get('/portal/investments')->assertOk()->assertDontSee('id="plan"', false);
    }

    public function test_requested_changes_show_the_note_and_unlock_the_plan(): void
    {
        $this->actingAs($this->investor())->post('/portal/investments', $this->valid());
        $plan = $this->investor()->plan;
        $this->actingAs($this->staff());
        Livewire::test(EditInvestmentPlan::class, ['record' => $plan->id])->callAction('requestChanges', ['note' => 'Move five points']);

        $this->actingAs($this->investor())->get('/portal/investments')->assertSee('Move five points')->assertSee('id="plan"', false);
        $this->post('/portal/investments', $this->valid(['action' => 'draft']))->assertSessionHasNoErrors();
        $this->assertSame('changes_requested', $plan->refresh()->status); // the note stays until resubmitted
    }

    public function test_investors_only_ever_reach_their_own_plan(): void
    {
        $other = User::where('email', 'investor@demo.test')->sole();
        $this->actingAs($other)->get('/portal/investments')->assertOk()->assertDontSee('50.000');
        $this->post('/portal/investments', $this->valid())->assertSessionHasErrors('plan');
        $this->assertNull($other->plan()->first());
        $this->assertSame(0, $this->investor()->plan->allocations()->count());
    }

    public function test_staff_invite_and_the_investor_creates_an_account_once(): void
    {
        Mail::fake();
        $this->actingAs($this->staff());
        Livewire::test(CreateInvitation::class)
            ->fillForm(['name' => 'Ana Test', 'email' => 'ana@example.test', 'capital' => 75000, 'agreement_signed_at' => '2026-05-01', 'locale' => 'en'])
            ->call('create')->assertHasNoFormErrors();
        $url = null;
        Mail::assertSent(InvestorInvitation::class, function ($mail) use (&$url) {
            $url = parse_url($mail->url, PHP_URL_PATH);

            return $mail->hasTo('ana@example.test');
        });
        auth()->logout();

        $this->get($url)->assertOk()->assertSee('ana@example.test');
        $form = ['name' => 'Ana Test', 'email' => 'intruder@example.test', 'password' => 'long-enough-1', 'password_confirmation' => 'long-enough-1'];
        $this->post($url, $form)->assertSessionHasErrors('terms');
        $this->post($url, $form + ['terms' => 1])->assertRedirect('/portal/investments');

        $user = User::where('email', 'ana@example.test')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertFalse(User::where('email', 'intruder@example.test')->exists());
        $this->assertFalse((bool) $user->is_admin);
        $this->assertNotNull($user->privacy_accepted_at);
        $this->assertSame([75000, 'draft'], [$user->plan->capital, $user->plan->status]);

        auth()->logout();
        $this->get($url)->assertOk()->assertSee(__('invest.invitation.used.0', locale: 'mk'));
        $this->post($url, $form + ['terms' => 1])->assertRedirect($url);
    }

    public function test_expired_replaced_and_unknown_links_do_not_work(): void
    {
        Mail::fake();
        $invitation = Invitation::create(['name' => 'Bo', 'email' => 'bo@example.test', 'capital' => 1000, 'agreement_signed_at' => now()]);
        $old = $invitation->send();
        $new = $invitation->send();
        $expired = __('invest.invitation.expired.0', locale: 'mk');
        $this->get("/portal/invitations/{$old}")->assertSee($expired);
        $this->get('/portal/invitations/nonsense')->assertSee($expired);
        $this->get("/portal/invitations/{$new}")->assertOk()->assertSee('bo@example.test');

        $this->travel(Invitation::DAYS_VALID + 1)->days();
        $this->get("/portal/invitations/{$new}")->assertSee($expired);
        $this->post("/portal/invitations/{$new}", ['name' => 'Bo', 'password' => 'long-enough-1', 'password_confirmation' => 'long-enough-1', 'terms' => 1]);
        $this->assertFalse(User::where('email', 'bo@example.test')->exists());
    }

    public function test_every_page_loads_in_every_language_and_guests_are_redirected(): void
    {
        $this->get('/portal')->assertRedirect('/portal/login');
        $this->get('/portal/login')->assertOk();
        $this->actingAs($this->investor());
        foreach (['mk', 'en', 'tr'] as $locale) {
            $this->withSession(['locale' => $locale]);
            foreach (['/portal', '/portal/investments', '/portal/projects', '/portal/projects/1', '/portal/analytics', '/portal/profile'] as $url) {
                $this->get($url)->assertOk()->assertDontSee('invest.');
            }
        }
    }

    public function test_investments_menu_asks_for_an_account_and_keeps_the_language(): void
    {
        foreach (['mk' => '', 'en' => '/en', 'tr' => '/tr'] as $locale => $prefix) {
            $this->get($prefix.'/pricing')->assertSee('href="'.url($prefix.'/invest/start').'"', false)->assertDontSee('>TR</a>', false);
            $this->get($prefix.'/invest/start')->assertOk()
                ->assertSee(url('/portal/login?lang='.$locale))
                ->assertSee(url($prefix.'/contact').'?interest=invest#inquiry', false);
            $this->get($prefix.'/contact?interest=invest')->assertOk()->assertSee('class="show-inquiry"', false)
                ->assertSeeInOrder(['value="invest" selected', 'name="capital_range"'], false);
            $this->get('/portal/investments?lang='.$locale)->assertRedirect(url('/portal/investments'));
            $this->assertSame($locale, session('locale'));
        }

        $this->actingAs(User::where('email', 'investor@demo.test')->firstOrFail());
        $this->get('/en/invest/start')->assertOk();
        $this->get('/portal/login')->assertOk()->assertSee('type="password"', false)->assertDontSee('portal-side');
    }
}
