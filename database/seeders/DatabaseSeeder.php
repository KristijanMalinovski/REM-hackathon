<?php
namespace Database\Seeders;
use App\Models\{Category, Project, User};
use Illuminate\Support\Str;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create(['name' => 'Филип Филиповски', 'email' => 'investor@demo.test', 'password' => 'password']); // stays User::first() (tests)
        User::create(['name' => 'REM Admin', 'email' => 'admin@demo.test', 'password' => 'password'])->forceFill(['is_admin' => true])->save(); // /admin
        $c = [];
        // Order matters: AllocationTest relies on ids 1 and 2 (18.4% and 28.6%).
        foreach ([
            ['Rental and resale', 'Купување имоти за издавање и продажба', 18.4],
            ['Renovation', 'Купување за реновирање', 28.6],
            ['Equities', 'Акции', 11.2],
            ['Businesses', 'Бизниси', 22.1],
            ['Construction', 'Градење', 31.5],
            ['Furnishing and rental', 'Опремување станови и издавање', 24.8],
        ] as [$en, $mk, $r])
            $c[$en] = Category::create(['name' => ['en' => $en, 'mk' => $mk], 'historical_return' => $r])->id;
        foreach ([
            ['Diamond Residence 18', 'Renovation', 'Центар, Скопје', 185000, 245000, 32.4, 72],
            ['Grand River Apartments', 'Rental and resale', 'Карпош, Скопје', 240000, 286000, 19.2, 86],
            ['Sky City Suites', 'Furnishing and rental', 'Аеродром, Скопје', 75000, 94000, 25.3, 58],
            ['Urban Living Development', 'Construction', 'Кисела Вода, Скопје', 420000, 570000, 35.7, 36],
            ['Balkan Growth Portfolio', 'Equities', 'Регионален пазар', 120000, 135000, 12.5, 64],
            ['Hospitality Growth', 'Businesses', 'Скопје', 160000, 205000, 28.1, 45],
        ] as [$name, $cat, $loc, $inv, $target, $ret, $prog])
            $p[$name] = Project::create(['name' => $name, 'slug' => Str::slug($name), 'category_id' => $c[$cat], 'location' => $loc, 'invested' => $inv, 'target_value' => $target, 'return_pct' => $ret, 'progress' => $prog]);
        $p['Central Flip 01'] = Project::create(['name' => 'Central Flip 01', 'slug' => 'central-flip-01', 'category_id' => $c['Rental and resale'], 'location' => 'Центар, Скопје', 'invested' => 90000, 'target_value' => 116460, 'return_pct' => 29.4, 'progress' => 100, 'status' => 'completed', 'completed_at' => now()->subDays(2)]);

        // Activity feed, as in the portal demo video. All project figures are demo (data_status defaults to 'demo').
        $p['Central Flip 01']->updates()->create(['title' => ['en' => 'Sold: realised return +29.4%', 'mk' => 'Продаден: реализиран принос +29,4%'], 'progress' => 100, 'published_at' => now()->subDays(2)]);
        $p['Diamond Residence 18']->updates()->create(['title' => ['en' => 'Renovation reached 72%', 'mk' => 'Реновирањето достигна 72%'], 'progress' => 72, 'published_at' => now()->subDays(5)]);
        $this->call(SiteSeeder::class);
        $this->call(DiamondToursSeeder::class);
    }
}
