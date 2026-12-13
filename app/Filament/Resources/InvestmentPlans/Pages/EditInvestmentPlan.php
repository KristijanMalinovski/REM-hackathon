<?php

namespace App\Filament\Resources\InvestmentPlans\Pages;

use App\Filament\Resources\InvestmentPlans\InvestmentPlanResource;
use Filament\Resources\Pages\EditRecord;

class EditInvestmentPlan extends EditRecord
{
    protected static string $resource = InvestmentPlanResource::class;

    protected static ?string $title = 'Review plan';

    // `staff_note` is $hidden on the model (investors never see it), so attributesToArray() leaves it out.
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [...$data, 'staff_note' => $this->record->staff_note];
    }

    // Saving the review records who reviewed it and when.
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return [...$data, 'reviewed_by' => auth()->id(), 'reviewed_at' => now()];
    }
}
