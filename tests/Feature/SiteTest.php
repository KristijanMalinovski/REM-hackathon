<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Inquiry;
use App\Models\Project;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function forSale(array $attrs = []): Property
    {
        return Property::create([
            'slug' => 'sale-1', 'title' => ['en' => 'Sunny 2BR'], 'listing_type' => 'sale', 'property_type' => 'apartment',
            'region' => 'skopje', 'municipality' => 'Karpoš', 'bedrooms' => 2, 'area_m2' => 80, 'price' => 160000,
            'price_period' => 'total', 'published_at' => now(), ...$attrs,
        ]);
    }

    public function test_every_public_page_loads_in_every_language(): void
    {
        $this->forSale();
        foreach (['/', '/buy', '/buy/guide', '/rent', '/stay', '/stay?bedrooms=5', '/properties/sale-1', '/properties/rem-1268276185590675214',
            '/invest', '/projects', '/services', '/services/cleaning', '/pricing', '/team', '/blog', '/contact', '/contact?interest=invest',
            '/about', '/real-estate-agencies-macedonia', '/privacy'] as $url) {
            $this->get($url)->assertOk();
            $this->get('/en'.($url === '/' ? '' : $url))->assertOk();
        }
        $this->get('/tr/invest')->assertOk();
        $this->get('/sitemap.xml')->assertOk()->assertSee('/en/properties/sale-1');
        $this->get('/xx/buy')->assertNotFound();
    }

    public function test_property_journeys_link_to_local_listings_and_fees(): void
    {
        foreach (['', '/en', '/tr'] as $prefix) {
            $this->get($prefix.'/services')->assertOk()->assertSee(url($prefix.'/sell'));
            $this->get($prefix.'/buy/start')->assertOk()->assertSee(url($prefix.'/buy'))->assertSee('https://wa.me/');
            $this->get($prefix.'/sell')->assertOk()->assertSee(url($prefix.'/pricing').'#selling');
            $this->get($prefix.'/rent/start')->assertOk()->assertSee(url($prefix.'/stay'))->assertSee(url($prefix.'/rent'));
        }
    }

    public function test_desktop_navigation_and_service_pages(): void
    {
        $this->get('/en')->assertOk()->assertSeeInOrder([
            'site-header', 'Services', 'About us', 'Pricing', 'Investments', 'Contact', 'desktop-theme', 'EN', 'MK',
            'Leading Real Estate Agency in Macedonia', 'Buy a property', 'Sell a property', 'Rent a property',
        ]);
        $this->get('/en/pricing')->assertSeeInOrder(['Monthly subscriptions', 'One-off services', 'Deep and industrial cleaning', 'Individual services']);
        foreach (['services', 'about', 'pricing', 'contact'] as $path) {
            $html = $this->get('/tr/'.$path)->assertOk()->getContent();
            $href = preg_quote(url('/tr/'.$path), '~');
            $this->assertMatchesRegularExpression('~<header class="site-header">.*?href="'.$href.'"\s+aria-current="page"~s', $html);
        }
    }

    public function test_language_comes_from_the_url(): void
    {
        $this->get('/')->assertSee('Купи')->assertSee('hreflang="en"', false);
        $this->get('/en')->assertSee('Buy')->assertDontSee('Купи');
        $this->get('/en/pricing')->assertSee('/ month')->assertSeeInOrder(['70/30% Profit Sharing Plan', '70%', 'Owner keeps']);
        $this->get('/en/buy')->assertSee('href="'.url('/en/invest/start').'"', false);
    }

    public function test_old_rem_mk_urls_keep_working(): void
    {
        $this->get('/properties')->assertRedirect('/stay')->assertStatus(301);
        $this->get('/properties/rem-53776856')->assertOk();
    }

    public function test_buyers_filter_and_never_see_sold_or_draft(): void
    {
        $this->forSale();
        $this->forSale(['slug' => 'sale-2', 'title' => ['en' => 'Big Villa'], 'price' => 900000, 'property_type' => 'house']);
        $this->forSale(['slug' => 'sale-3', 'title' => ['en' => 'Gone Flat'], 'status' => 'sold']);
        $this->forSale(['slug' => 'sale-4', 'title' => ['en' => 'Draft Flat'], 'published_at' => null]);

        $this->get('/en/buy')->assertSee('Sunny 2BR')->assertSee('Big Villa')->assertDontSee('Gone Flat')->assertDontSee('Draft Flat')
            ->assertDontSee('Villa All Seasons'); // short stays are not for sale
        $this->get('/en/buy?price_max=200000')->assertSee('Sunny 2BR')->assertDontSee('Big Villa');
        $this->get('/en/buy?type=house')->assertSee('Big Villa')->assertDontSee('Sunny 2BR');
        $this->get('/en/properties/sale-1')->assertSee('2.000 EUR/m²'); // 160000 / 80
        $this->get('/properties/sale-4')->assertNotFound();
    }

    public function test_listing_pages_show_twelve_per_page(): void
    {
        // Nothing for sale: /buy falls back to the seeded short stays, which must page too.
        $this->assertSame(12, substr_count($this->get('/en/buy')->assertSee('?page=2')->getContent(), 'class="card listing'));
        $this->get('/en/buy?page=2')->assertSee('Homes REM manages');

        foreach (range(1, 13) as $i) {
            $this->forSale(['slug' => "sale-$i"]);
        }
        $this->assertSame(12, substr_count($this->get('/en/buy')->getContent(), 'class="card listing'));
        $this->assertSame(1, substr_count($this->get('/en/buy?page=2')->getContent(), 'class="card listing'));
    }

    public function test_buying_guide_explains_the_steps_and_can_be_inquired_from(): void
    {
        $this->get('/en/buy/guide')->assertOk()->assertSeeInOrder(['Share what you need', 'Paperwork and purchase', '2%'])
            ->assertSee('action="'.url('/en/contact').'"', false);
    }

    public function test_demo_projects_never_appear_publicly(): void
    {
        $this->get('/en/projects')->assertDontSee('Diamond Residence 18');
        $this->get('/projects/central-flip-01')->assertNotFound();

        Project::where('slug', 'central-flip-01')->first()->update(['is_public' => true]); // public but still demo figures
        $this->get('/projects/central-flip-01')->assertNotFound();

        Project::where('slug', 'central-flip-01')->first()->update(['data_status' => 'verified']);
        $this->get('/en/projects/central-flip-01')->assertOk()->assertSee('Sold: realised return');
        $this->get('/en/invest')->assertSee('Central Flip 01');
    }

    public function test_leads_are_qualified_and_attributed(): void
    {
        $this->get('/?utm_source=meta&utm_medium=paid&utm_campaign=buyers-dec');
        $this->forSale();
        $this->post('/en/contact', [
            'name' => 'Ana', 'phone' => '070 000 000', 'interest' => 'buy', 'property' => 'sale-1',
            'budget_eur' => 170000, 'financing' => 'mortgage', 'consent' => '1',
        ])->assertSessionHasNoErrors();
        $this->post('/contact', ['name' => 'Marko', 'email' => 'm@example.test', 'interest' => 'invest', 'capital_range' => '500k_1m', 'country' => 'DE', 'consent' => '1'])
            ->assertSessionHasNoErrors();

        [$buyer, $investor] = Inquiry::orderBy('id')->get();
        $this->assertSame(['buyer', 'en', 'meta', 'buyers-dec'], [$buyer->audience, $buyer->locale, $buyer->utm_source, $buyer->utm_campaign]);
        $this->assertSame(['budget_eur' => 170000, 'financing' => 'mortgage'], $buyer->details);
        $this->assertSame('sale-1', $buyer->property->slug);
        $this->assertSame(['investor', 'mk'], [$investor->audience, $investor->locale]);
        $this->assertSame('500k_1m', $investor->details['capital_range']);
    }

    public function test_inquiry_needs_contact_and_consent(): void
    {
        $this->post('/contact', ['name' => 'Ana', 'interest' => 'cleaning', 'consent' => '1'])->assertSessionHasErrors(['email', 'phone']);
        $this->post('/contact', ['name' => 'Ana', 'email' => 'ana@example.test', 'interest' => 'cleaning'])->assertSessionHasErrors('consent');
        $this->post('/contact', ['name' => 'Bot', 'email' => 'b@example.test', 'interest' => 'other', 'consent' => '1', 'website' => 'x'])->assertSessionHasErrors('website');
        $this->post('/contact', ['name' => 'Ana', 'email' => 'ana@example.test', 'interest' => 'invest', 'capital_range' => 'all', 'consent' => '1'])->assertSessionHasErrors('capital_range');
        $this->assertSame(0, Inquiry::count());
    }

    public function test_staff_changes_are_audited(): void
    {
        $this->forSale(['slug' => 'by-seeder']);
        $this->assertSame(0, AuditLog::count()); // seeders and visitors are not audited
        $admin = User::first();
        $this->actingAs($admin);
        $p = $this->forSale();
        $p->update(['price' => 155000]);
        $log = AuditLog::where('subject_type', 'Property')->where('action', 'updated')->sole();
        $this->assertSame([$admin->id, ['price' => [160000, 155000]]], [$log->user_id, $log->changes]);

        $admin->update(['password' => 'new-secret-password']);
        $this->assertArrayNotHasKey('password', AuditLog::where('subject_type', 'User')->latest('id')->first()->changes ?? []);
    }
}
