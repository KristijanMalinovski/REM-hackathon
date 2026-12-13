<?php

namespace Tests\Feature;

use App\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// The 3D building's list and panels are server-rendered, so they work without JavaScript and are indexable.
class Building3dTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_home_lists_the_diamond_units_with_real_floors_and_unit_inquiry_links(): void
    {
        $this->assertSame(20, Property::where('building', 'diamond')->count());
        $this->assertSame(10, Property::where('building', 'diamond')->whereNotNull('floor')->count()); // only floors the listings state

        $this->get('/en')->assertOk()
            ->assertSeeInOrder(['id="diamond"', 'data-b3d-browse', 'class="mobile-design home-page"'], false)
            ->assertSee('REM apartments in Diamond of Skopje')
            ->assertDontSee('mobile-hero', false)
            ->assertSeeInOrder(['Floor 19', 'Residence Opatija', 'Floor 18', 'Floor not published'])
            ->assertSee('Floor 19, as stated in the listing')
            ->assertSee('110 m² (rem.mk) · 106 m² (Airbnb listing)') // conflicting sources are both shown, never silently picked
            ->assertSee('?interest=stay&amp;property=rem-1738665580671035714', false)
            ->assertSee('Simplified model, not the real building')
            ->assertSee('Living room')
            ->assertSee('/js/building3d.js', false);

        // One apartment's page shows the same model only when the apartment is in Diamond.
        $this->get('/en/properties/rem-1738665580671035714')->assertOk()->assertSee('id="diamond"', false)->assertSee('openstreetmap.org', false);
        $this->get('/en/properties/rem-1268276185590675214')->assertOk()->assertDontSee('id="diamond"', false);
        $this->get('/en/rent')->assertOk()->assertSee('REM short stays')->assertSee('Charming boutique apartment');
        $this->get('/en/buy')->assertOk()->assertSee('are not for sale')->assertSee('leaflet.js', false)->assertSee('Diamond of Skopje')->assertSee('Charming boutique apartment');

        $this->get('/')->assertOk()->assertSee('Кат 19')->assertSee('Дневна соба');
        $this->get('/en/contact?interest=stay&property=rem-1738665580671035714')->assertOk()->assertSee('Residence Opatija');
    }
}
