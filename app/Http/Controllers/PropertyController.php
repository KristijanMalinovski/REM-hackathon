<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Property;
use App\Models\Service;
use Illuminate\Http\Request;

// Listings for the three property audiences. Same table, split by listing_type:
// /buy = sale (REA), /rent = long_term, /stay = short_term (managed Airbnb units).
class PropertyController extends Controller
{
    private const PER_PAGE = 12;

    public function buy(Request $r)
    {
        return $this->listing($r, 'sale', 'buy');
    }

    public function rent(Request $r)
    {
        return $this->listing($r, 'long_term', 'rent');
    }

    public function stay(Request $r)
    {
        return $this->listing($r, 'short_term', 'stay');
    }

    private function listing(Request $r, string $listingType, string $slug)
    {
        $f = $r->validate([
            'type' => 'nullable|string|max:30',
            'municipality' => 'nullable|string|max:60',
            'region' => 'nullable|string|max:50',
            'bedrooms' => 'nullable|integer|min:1|max:5',
            'price_min' => 'nullable|integer|min:0',
            'price_max' => 'nullable|integer|min:0',
            'area_min' => 'nullable|integer|min:0',
            'construction' => 'nullable|in:new,under_construction,resale',
            'sort' => 'nullable|in:newest,price_asc,price_desc',
        ]);
        $base = fn () => Property::published()->where('listing_type', $listingType)
            ->when($listingType !== 'short_term', fn ($q) => $q->whereIn('status', ['available', 'reserved']));

        $properties = $base()->with('images')
            ->when($f['type'] ?? null, fn ($q, $v) => $q->where('property_type', $v))
            ->when($f['municipality'] ?? null, fn ($q, $v) => $q->where('municipality', $v))
            ->when($f['region'] ?? null, fn ($q, $v) => $q->where('region', $v))
            ->when($f['bedrooms'] ?? null, fn ($q, $b) => $b >= 5 ? $q->where('bedrooms', '>=', 5) : $q->where('bedrooms', $b))
            ->when($f['price_min'] ?? null, fn ($q, $v) => $q->where('price', '>=', $v))
            ->when($f['price_max'] ?? null, fn ($q, $v) => $q->where('price', '<=', $v))
            ->when($f['area_min'] ?? null, fn ($q, $v) => $q->where('area_m2', '>=', $v))
            ->when($f['construction'] ?? null, fn ($q, $v) => $q->where('construction_status', $v))
            ->when($f['sort'] ?? null, fn ($q, $s) => match ($s) {
                'price_asc' => $q->orderBy('price'), 'price_desc' => $q->orderByDesc('price'), default => $q->latest('published_at'),
            }, fn ($q) => $q->orderBy('sort_order')->latest('published_at'))
            ->orderBy('id')->paginate(self::PER_PAGE)->withQueryString();

        // Nothing to sell or rent long-term: show REM's real short stays instead of an empty page, labelled as what they are.
        $stays = $listingType !== 'short_term' && $properties->total() === 0 && ! $r->except('page')
            ? Property::published()->where('listing_type', 'short_term')->with('images')->orderBy('sort_order')->orderBy('id')->paginate(self::PER_PAGE)
            : null;

        return view('site.listings', [
            'stays' => $stays,
            'page' => Page::where('slug', $slug)->firstOrFail(),
            'listingType' => $listingType,
            'hasTour' => $listingType === 'short_term' && Property::published()->where('building', 'diamond')->exists(),
            'properties' => $properties,
            'types' => $base()->distinct()->orderBy('property_type')->pluck('property_type'),
            'municipalities' => $base()->whereNotNull('municipality')->distinct()->orderBy('municipality')->pluck('municipality'),
            'regions' => $base()->distinct()->orderBy('region')->pluck('region'),
        ]);
    }

    public function show(Property $property)
    {
        abort_unless($property->published_at?->isPast(), 404);
        // Cross-sell: what a buyer or renter of this place may need next (renovation, furniture, 3D, cleaning, transfers).
        $audience = ['sale' => 'buyer', 'long_term' => 'renter', 'short_term' => 'guest'][$property->listing_type] ?? 'buyer';

        return view('site.property', [
            'p' => $property->load('images'),
            'services' => Service::listed()->where('status', 'active')->whereJsonContains('audiences', $audience)->get(),
            'similar' => Property::published()->with('images')->where('listing_type', $property->listing_type)
                ->whereKeyNot($property->id)->where('region', $property->region)->take(3)->get(),
        ]);
    }
}
