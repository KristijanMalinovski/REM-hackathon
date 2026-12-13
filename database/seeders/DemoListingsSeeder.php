<?php
namespace Database\Seeders;
use App\Models\Property;
use Illuminate\Database\Seeder;

// Made-up sale and rent listings so the design and dev teams can see /buy and /rent filled.
// NOT part of the default seed. Run on purpose:  php artisan db:seed --class=DemoListingsSeeder
// Never run on production: every title starts with [DEMO].
class DemoListingsSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['demo-centar-2br', 'sale', 'apartment', 'Centar', 2, 1, 68, 168000, 'total', 4, 8, 'new', 'central', true, true, false],
            ['demo-karpos-3br', 'sale', 'apartment', 'Karpoš', 3, 2, 96, 205000, 'total', 6, 10, 'under_construction', 'heat_pump', true, true, false],
            ['demo-aerodrom-1br', 'sale', 'apartment', 'Aerodrom', 1, 1, 45, 79000, 'total', 2, 7, 'resale', 'central', false, true, true],
            ['demo-centar-office', 'sale', 'office', 'Centar', null, 1, 120, 290000, 'total', 1, 6, 'resale', 'central', true, true, false],
            ['demo-karpos-rent-2br', 'long_term', 'apartment', 'Karpoš', 2, 1, 72, 650, 'month', 3, 9, 'resale', 'central', true, true, true],
        ] as $i => [$slug, $listing, $type, $mun, $bd, $ba, $m2, $price, $period, $floor, $floors, $cons, $heat, $park, $lift, $furn]) {
            Property::create([
                'slug' => $slug, 'title' => ['en' => '[DEMO] '.($bd ? "{$bd}BR " : '')."{$type} in {$mun}", 'mk' => "[ДЕМО] {$type}, {$mun}"],
                'listing_type' => $listing, 'property_type' => $type, 'region' => $mun === 'Centar' ? 'skopje-center' : 'skopje',
                'municipality' => $mun, 'bedrooms' => $bd, 'bathrooms' => $ba, 'area_m2' => $m2,
                'price' => $price, 'currency' => 'EUR', 'price_period' => $period, 'floor' => $floor, 'floors_total' => $floors,
                'construction_status' => $cons, 'completion_date' => $cons === 'under_construction' ? now()->addMonths(14) : null,
                'heating' => $heat, 'parking' => $park, 'elevator' => $lift, 'furnished' => $furn,
                'sort_order' => 100 + $i, 'published_at' => now(),
            ]);
        }
    }
}
