<?php

namespace App\Filament\Resources\InvestmentPlans\Pages;

use App\Filament\Resources\InvestmentPlans\InvestmentPlanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListInvestmentPlans extends ListRecords
{
    protected static string $resource = InvestmentPlanResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New agreement')];
    }
}
