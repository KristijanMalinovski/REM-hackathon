<?php

namespace Tests\Feature;

use App\Filament\Resources\Properties\Pages\CreateProperty;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Widgets\BusinessStats;
use App\Filament\Widgets\InquiriesChart;
use App\Filament\Widgets\LatestInquiries;
use App\Filament\Widgets\PropertiesChart;
use App\Filament\Widgets\RecentActivity;
use App\Models\AuditLog;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_only_staff_can_enter_the_admin_panel(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->actingAs(User::where('is_admin', false)->first())->get('/admin')->assertForbidden();

        // Records the seeders don't make: an investor's plan and a lead with qualifiers.
        $plan = User::first()->plan()->create(['capital' => 200000, 'staff_note' => 'Called on Monday']);
        $plan->allocations()->createMany([['category_id' => 1, 'percent' => 60], ['category_id' => 2, 'percent' => 40]]);
        $lead = Inquiry::create(['name' => 'Ana', 'email' => 'ana@example.test', 'interest' => 'invest', 'audience' => 'investor', 'locale' => 'mk',
            'details' => ['capital_range' => '250k+', 'horizon' => '5y'], 'property_id' => 1, 'preferred_at' => now(), 'consent_at' => now()]);

        $this->actingAs(User::where('is_admin', true)->first());
        $this->get("/admin/investment-plans/{$plan->id}/edit")->assertOk()->assertSee('Called on Monday'); // hidden column still editable
        $this->get("/admin/inquiries/{$lead->id}/edit")->assertOk()->assertSee('250k+');
        foreach (['', '/inquiries', '/properties', '/properties/create', '/properties/'.Property::first()->slug.'/edit', '/projects', '/projects/create', '/projects/1/edit',
            '/investment-plans', '/investment-plans/create', '/invitations', '/invitations/create', '/services', '/services/create', '/services/1/edit', '/posts', '/posts/create', '/pages', '/pages/create', '/pages/home/edit', '/faqs',
            '/team-members', '/settings', '/categories', '/users', '/users/create', '/audit-logs'] as $url) {
            $this->get('/admin'.$url)->assertOk();
        }
    }

    public function test_admin_and_website_link_to_each_other_and_staff_can_create_an_investor(): void
    {
        $this->get('/')->assertDontSee(url('admin'));
        $this->actingAs(User::where('is_admin', true)->first());
        $this->get('/')->assertSee(url('admin'));
        $this->get('/admin')->assertSee('View website');

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'New Investor', 'email' => 'new@example.test', 'password' => 'test-password-1'])
            ->call('create')->assertHasNoFormErrors();
        auth()->logout();
        $this->post('/portal/login', ['email' => 'new@example.test', 'password' => 'test-password-1'])->assertRedirect('/portal');
        $this->assertFalse(User::where('email', 'new@example.test')->first()->is_admin);
    }

    public function test_staff_cannot_change_an_existing_password_or_email(): void
    {
        $this->actingAs(User::where('is_admin', true)->first());
        $user = User::where('is_admin', false)->first();
        $hash = $user->password;
        $email = $user->email;

        Livewire::test(EditUser::class, ['record' => $user->getKey()])
            ->assertFormFieldIsHidden('password')
            ->assertFormFieldIsDisabled('email')
            ->set('data.password', 'forced-password-1') // crafted requests
            ->set('data.email', 'staff@example.test')
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame($hash, $user->fresh()->password);
        $this->assertSame($email, $user->fresh()->email);
    }

    public function test_dashboard_widgets_show_live_figures(): void
    {
        $lead = fn (array $attrs) => Inquiry::create(['name' => 'Ana', 'email' => 'ana@example.test', 'interest' => 'buy', 'audience' => 'buyer', 'locale' => 'mk', 'consent_at' => now(), ...$attrs]);
        $lead(['name' => 'Real Lead']);
        $lead(['name' => 'Junk Lead', 'status' => 'spam']);
        $this->actingAs(User::where('is_admin', true)->first());

        Livewire::test(BusinessStats::class)->assertSee('New inquiries')->assertSee('1 received in 7 days')->assertSee('Published properties');
        Livewire::test(LatestInquiries::class)->assertSee('Real Lead')->assertDontSee('Junk Lead');
        Livewire::test(RecentActivity::class)->assertOk()->assertSee('Recent changes');
        Livewire::test(InquiriesChart::class)->assertOk();
        Livewire::test(PropertiesChart::class)->assertOk();
        $this->assertSame([0, 1], array_values(InquiriesChart::perDay(2))); // yesterday, today; spam excluded
    }

    public function test_staff_create_a_property_and_it_is_audited(): void
    {
        $this->actingAs(User::where('is_admin', true)->first());
        Livewire::test(CreateProperty::class)
            ->fillForm([
                'slug' => 'karpos-2br', 'title' => ['en' => 'Bright 2BR in Karpoš', 'mk' => 'Светол двособен стан'],
                'listing_type' => 'sale', 'property_type' => 'apartment', 'region' => 'skopje', 'municipality' => 'Karpoš',
                'price' => 145000, 'price_period' => 'total', 'parking' => '1', 'features' => ['en' => ['Balcony']],
                'address' => 'Private street 1',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $p = Property::where('slug', 'karpos-2br')->sole();
        $this->assertSame(['en' => 'Bright 2BR in Karpoš', 'mk' => 'Светол двособен стан'], $p->title); // empty tr is not stored
        $this->assertSame([145000, true, 'Private street 1'], [$p->price, $p->parking, $p->address]);
        $this->assertTrue(AuditLog::where(['subject_type' => 'Property', 'subject_id' => (string) $p->id, 'action' => 'created'])->exists());
    }
}
