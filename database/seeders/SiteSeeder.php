<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\Page;
use App\Models\Property;
use App\Models\Service;
use App\Models\Setting;
use App\Models\TeamMember;
use Illuminate\Database\Seeder;

// Content as published on rem.mk (December 2026), English only. mk/tr are added through the admin panel later.
class SiteSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'phone' => '+389 70 886 624',
            'email' => 'info@rem.mk',
            'whatsapp' => '38970886624',
            'instagram' => 'remrealestate.mk',
            'address' => ['en' => 'Sv. Kiril i Metodij 3, Skopje'],
            'stat_locations' => 90,
        ] as $key => $value) {
            Setting::create(['key' => $key, 'value' => $value]);
        }

        $en = fn ($v) => $v === null ? null : ['en' => $v];

        // [slug, interest, company, audiences, title, bullets]. Companies: rem = Real Estate Management, rea = Real Estate Agency,
        // rac = RAC Lynx (rent a car & transport), china = REM China (furniture import), invest = REM Invest.
        foreach ([
            ['furnishing-renovating', 'furnishing', 'rem', ['owner', 'buyer'], 'Furnishing / Renovating', ['Interior planning and sourcing', 'Supplier coordination', 'On-site setup and styling']],
            ['3d-rendering', '3d-rendering', 'rem', ['owner', 'buyer'], '3D Rendering & Visualization', ['Photorealistic room renders', 'Layout and furniture placement testing', 'Material, colour and finish comparison', 'Revision rounds', 'Renders as marketing visuals', 'Shortlist and shopping plan']],
            ['unoccupied-property-management', 'management', 'rem', ['owner'], 'Unoccupied Property Management', ['Regular inspections', 'Damage reporting and emergency support', 'Cleaning coordination', 'Maintenance coordination', 'Utility checks', 'Transport assistance on arrival', 'Owner updates after inspections']],
            ['short-term-rental-management', 'short-term', 'rem', ['owner', 'investor'], 'Short-Term Rental Management', ['Listing management', 'Multi-platform booking distribution', 'Guest communication', 'Check-in/check-out and turnover coordination', 'Performance tracking and reporting', 'Guest issues and emergencies', 'Damage assessment and resolution', 'Ongoing property oversight']],
            ['long-term-rent-management', 'management', 'rem', ['owner', 'investor'], 'Long-Term Rent Management', ['Tenant communication', 'Maintenance and repairs coordination', 'Utility bill management', 'Rent collection and payment handling', 'Tenant requests and issues', 'Regular owner updates', 'Day-to-day rental management']],
            ['selling', 'sales', 'rea', ['owner'], 'Selling Plots & Properties', ['Photography and presentation', 'Targeted listing and outreach', 'Negotiation and closing support']],
            ['rent-a-car', 'rent-a-car', 'rac', ['guest', 'buyer', 'renter'], 'Rent a Car & Transfers', ['Curated vehicles', 'Flexible daily or weekly terms', 'Coordinated with rental stays', 'Transport services', 'Transfers for REM clients']],
            ['cleaning', 'cleaning', 'rem', ['owner', 'buyer', 'renter', 'guest'], 'Cleaning Services', ['Deep and regular cleaning', 'Turnover cleaning between guests', 'Vetted cleaning teams', 'Quality checks after each visit', 'One-off or recurring schedules']],
            ['furniture-supply', 'furniture', 'china', ['owner', 'buyer', 'investor'], 'Furniture Supply', ['Furniture import, mainly from China', 'Supply for REM renovation and furnishing projects', 'Sales to third parties']],
            ['other-services', 'other', 'rem', ['owner'], 'Other Services', ['Custom scopes and consultation', 'Multi-property portfolio support', 'Diaspora and remote-owner workflows']],
        ] as $i => [$slug, $interest, $company, $audiences, $title, $bullets]) {
            $s[$slug] = Service::create([
                'slug' => $slug, 'interest' => $interest, 'company' => $company, 'audiences' => $audiences,
                'title' => $en($title), 'bullets' => $en($bullets),
                'status' => $slug === 'rent-a-car' ? 'coming_soon' : 'active', 'sort_order' => $i + 1,
            ]);
        }

        // [service, group, name, eur, mkd, percent, unit, note]
        foreach ([
            ['short-term-rental-management', null, '70/30% Profit Sharing Plan', null, null, 70, 'revenue_share', 'Owner keeps 70%'],
            ['long-term-rent-management', null, 'Long-term rent management', 50, 3075, null, 'month', null],
            ['unoccupied-property-management', null, 'Unoccupied property management', 25, 1537, null, 'month', null],
            ['selling', null, 'Selling', null, null, 2, 'sale', '2% from the buyer and 2% from the seller'],
            ['furnishing-renovating', null, 'Furnishing / renovating', null, null, null, 'quote', 'Custom, scope-based quote'],
            ['rent-a-car', null, 'Rent a car', null, null, null, 'quote', 'Custom by terms'],
            ['cleaning', 'Monthly subscription', 'Essential', 100, 6150, null, 'month', 'Municipality of Centar only'],
            ['cleaning', 'Monthly subscription', 'Comfort', 130, 7995, null, 'month', 'Municipality of Centar only'],
            ['cleaning', 'Monthly subscription', 'Business Family', 200, 12300, null, 'month', 'Municipality of Centar only'],
            ['cleaning', 'Monthly subscription', 'Premium Lux', 450, 27675, null, 'month', 'Municipality of Centar only'],
            ['cleaning', 'One-off', 'Essential', null, 1700, null, 'one_off', 'Minimum standalone booking 1,500 MKD'],
            ['cleaning', 'One-off', 'Comfort', null, 2200, null, 'one_off', 'Minimum standalone booking 1,500 MKD'],
            ['cleaning', 'Deep cleaning', 'Studio', null, 2900, null, 'one_off', null],
            ['cleaning', 'Deep cleaning', 'Family', null, 4500, null, 'one_off', null],
            ['cleaning', 'Deep cleaning', 'Large', null, 5900, null, 'one_off', null],
            ['cleaning', 'Extras', 'Industrial cleaning', null, 90, null, 'm2', null],
            ['cleaning', 'Extras', 'Window cleaning', null, 400, null, 'room', null],
            ['cleaning', 'Extras', 'Ironing', null, 600, null, 'hour', 'Minimum 3 hours'],
        ] as $i => [$svc, $group, $name, $eur, $mkd, $pct, $unit, $note]) {
            $s[$svc]->plans()->create([
                'group' => $en($group), 'name' => $en($name), 'price_eur' => $eur, 'price_mkd' => $mkd,
                'percent' => $pct, 'billing_unit' => $unit, 'note' => $en($note), 'sort_order' => $i + 1,
            ]);
        }

        $regions = ['Skopje Center' => 'skopje-center', 'Skopje' => 'skopje', 'Skopje Suburbs' => 'skopje-suburbs', 'Kvarner Bay Croatia' => 'kvarner-bay'];
        $rows = array_map('str_getcsv', file(__DIR__.'/data/properties.csv', FILE_IGNORE_NEW_LINES));
        $head = array_shift($rows);
        foreach ($rows as $i => $row) {
            $r = array_combine($head, $row);
            $p = Property::create([
                'slug' => 'rem-'.$r['airbnb_id'], 'title' => $en($r['title']),
                'property_type' => $r['property_type'], 'listing_type' => 'short_term',
                'region' => $regions[$r['region']], 'country' => $r['region'] === 'Kvarner Bay Croatia' ? 'HR' : 'MK',
                'bedrooms' => $r['bedrooms'] ?: null, 'bathrooms' => $r['bathrooms'] ?: null,
                'area_m2' => $r['area_m2'] ?: null, 'guests' => $r['guests'] ?: null,
                'lat' => $r['lat'] ?: null, 'lng' => $r['lng'] ?: null,
                'airbnb_id' => $r['airbnb_id'], 'external_url' => 'https://www.airbnb.com/rooms/'.$r['airbnb_id'],
                'is_featured' => (bool) $r['is_featured'], 'sort_order' => $i + 1, 'published_at' => now(),
            ]);
            $p->images()->create(['url' => $r['first_image_url'], 'alt' => $en($r['title'])]);
        }

        foreach ([['Filip Dimitrov', 'Founder'], ['Jordan Milenkov', 'Manager'], ['Leon Stojanovski', 'Manager'], ['Luka Trendafilovik', 'Manager'], ['Zivko Churukovski', 'Manager']] as $i => [$name, $role]) {
            TeamMember::create(['name' => $name, 'role' => $en($role), 'sort_order' => $i + 1]);
        }

        // Answers are not readable on rem.mk without JavaScript: fill them in the admin panel. Unanswered FAQs stay hidden.
        foreach (['What services does REM provide?', 'How does property management work?', 'How are prices determined?', 'Can REM help with short-term rental?', 'Can I contact REM from abroad?', 'How do I submit property details?'] as $i => $q) {
            Faq::create(['question' => $en($q), 'sort_order' => $i + 1]);
        }

        // One row per fixed page: titles (en + mk) and search titles. Bodies are written by the content team.
        foreach ([
            'home' => ['REM Group', 'REM Група', 'REM Real Estate'],
            'buy' => ['Properties for sale', 'Имоти за продажба', 'Properties for sale in Skopje - REM'],
            'buying-guide' => ['How buying with REM works', 'Како се купува со REM', 'Buying property in North Macedonia - REM'],
            'rent' => ['Long-term rentals', 'Долгорочен наем', 'Apartments for rent in Skopje - REM'],
            'stay' => ['Short stays', 'Краток престој', 'Short-term apartments in Skopje - REM'],
            'invest' => ['Invest with REM', 'Инвестирај со REM', 'Real estate investment in Skopje - REM Invest'],
            'projects' => ['Projects', 'Проекти', 'Projects - REM Invest'],
            'services' => ['Services for owners', 'Услуги за сопственици', 'Property services - REM'],
            'pricing' => ['Pricing', 'Цени', 'Pricing - REM Real Estate'],
            'about' => ['About REM Group', 'За REM Група', 'About - REM Group'],
            'team' => ['Team', 'Тим', 'Team - REM Real Estate'],
            'blog' => ['Guides', 'Водичи', 'Real estate guides - REM'],
            'contact' => ['Contact', 'Контакт', 'Contact - REM Real Estate'],
            'real-estate-agencies-macedonia' => ['Leading Real Estate Agency in Macedonia', 'Водечка агенција за недвижности во Македонија', 'Leading Real Estate Agency in Macedonia - REM'],
            'privacy' => ['Privacy policy', 'Политика за приватност', 'Privacy policy - REM Real Estate'],
        ] as $slug => [$title, $mk, $meta]) {
            Page::create(['slug' => $slug, 'title' => ['en' => $title, 'mk' => $mk], 'meta_title' => $en($meta)]);
        }
    }
}
