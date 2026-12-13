<?php

namespace App\Filament\Resources\InvestmentPlans\Pages;

use App\Filament\Resources\InvestmentPlans\InvestmentPlanResource;
use Filament\Resources\Pages\CreateRecord;

// For investor accounts that already exist; new investors get their agreement through an invitation.
class CreateInvestmentPlan extends CreateRecord
{
    protected static string $resource = InvestmentPlanResource::class;

    protected static ?string $title = 'New agreement';
}
