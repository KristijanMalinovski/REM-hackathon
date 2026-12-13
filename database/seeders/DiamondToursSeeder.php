<?php
namespace Database\Seeders;
use App\Models\Property;
use Illuminate\Database\Seeder;

// The 20 rem.mk units whose own Airbnb listing says they are in Limak's Diamond of Skopje, with their photo tours (fetched 2026-12-13).
// building, floor and listing_area_m2 are filled only where the listing states them; building_source and floor_source in the CSV
// are the sentences they come from (two building sources are marked WEAK). Never guess.
// Safe to re-run: it updates the units by slug and replaces only their room photos.  php artisan db:seed --class=DiamondToursSeeder
class DiamondToursSeeder extends Seeder
{
    public function run(): void
    {
        $read = function (string $file) {
            $rows = array_map('str_getcsv', file(__DIR__.'/data/'.$file, FILE_IGNORE_NEW_LINES));
            $head = array_shift($rows);
            return array_map(fn ($r) => array_combine($head, $r), $rows);
        };
        $photos = collect($read('diamond_photos.csv'))->groupBy('airbnb_id');

        foreach ($read('diamond_units.csv') as $u) {
            $p = Property::where('slug', 'rem-'.$u['airbnb_id'])->first();
            if (! $p) continue;
            $p->update(['building' => $u['building'], 'floor' => $u['floor'] === '' ? null : (int) $u['floor'], 'guests' => $u['guests'] ?: $p->guests,
                'listing_area_m2' => $u['listing_area_m2'] === '' ? null : (int) $u['listing_area_m2']]);
            $p->images()->whereNotNull('room')->delete();
            foreach ($photos->get($u['airbnb_id'], []) as $i => $ph)
                $p->images()->create(['url' => $ph['url'], 'room' => $ph['room'], 'alt' => ['en' => $ph['caption'] ?: $ph['room']], 'sort_order' => 100 + $i]);
        }
    }
}
