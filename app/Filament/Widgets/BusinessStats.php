<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Inquiries\InquiryResource;
use App\Filament\Resources\InvestmentPlans\InvestmentPlanResource;
use App\Filament\Resources\Invitations\InvitationResource;
use App\Filament\Resources\Properties\PropertyResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Inquiry;
use App\Models\InvestmentPlan;
use App\Models\Invitation;
use App\Models\Property;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

// Live counts only. Project figures are left out on purpose: most projects are demo data.
class BusinessStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $leads = fn () => Inquiry::where('status', '!=', 'spam');
        $thisWeek = $leads()->where('created_at', '>=', now()->subDays(7))->count();
        $lastWeek = $leads()->whereBetween('created_at', [now()->subDays(14), now()->subDays(7)])->count();
        $plans = InvestmentPlan::selectRaw('status, count(*) as total, sum(capital) as capital')->groupBy('status')->get()->keyBy('status');
        $confirmed = $plans->get(InvestmentPlan::CONFIRMED);
        $listings = Property::published()->selectRaw('listing_type, count(*) as total')->groupBy('listing_type')->pluck('total', 'listing_type');

        return [
            Stat::make('New inquiries', Inquiry::where('status', 'new')->count())
                ->description("{$thisWeek} received in 7 days, {$lastWeek} the week before")
                ->chart(array_values(InquiriesChart::perDay(14)))
                ->color('warning')
                ->url(InquiryResource::getUrl('index')),
            Stat::make('Published properties', $listings->sum())
                ->description(sprintf('%d short stay · %d for sale · %d long-term', $listings->get('short_term', 0), $listings->get('sale', 0), $listings->get('long_term', 0)))
                ->url(PropertyResource::getUrl('index')),
            Stat::make('In Diamond of Skopje', Property::published()->where('building', 'diamond')->count())
                ->description('Apartments shown in the 3D building')
                ->url(PropertyResource::getUrl('index')),
            Stat::make('Plans awaiting review', $plans->get(InvestmentPlan::SUBMITTED)->total ?? 0)
                ->description(sprintf('%d draft · %d changes requested', $plans->get(InvestmentPlan::DRAFT)->total ?? 0, $plans->get(InvestmentPlan::CHANGES_REQUESTED)->total ?? 0))
                ->url(InvestmentPlanResource::getUrl('index')),
            Stat::make('Confirmed capital', '€'.number_format((int) ($confirmed->capital ?? 0), 0, ',', '.'))
                ->description(($confirmed->total ?? 0).' confirmed agreements')
                ->color('success')
                ->url(InvestmentPlanResource::getUrl('index')),
            Stat::make('Investor accounts', User::where('is_admin', false)->count())
                ->description(Invitation::whereNull('accepted_at')->where('expires_at', '>', now())->count().' invitations still open')
                ->url(Invitation::exists() ? InvitationResource::getUrl('index') : UserResource::getUrl('index')),
        ];
    }
}
