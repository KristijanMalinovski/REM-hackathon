<?php

namespace App\Filament\Resources\InvestmentPlans\Pages;

use App\Filament\Resources\InvestmentPlans\InvestmentPlanResource;
use App\Models\InvestmentPlan;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\DB;

class EditInvestmentPlan extends EditRecord
{
    protected static string $resource = InvestmentPlanResource::class;

    protected static ?string $title = 'Review plan';

    protected function getHeaderActions(): array
    {
        $submitted = fn () => $this->record->status === InvestmentPlan::SUBMITTED;

        return [
            Action::make('confirm')->label('Confirm plan')->color('success')->visible($submitted)->requiresConfirmation()
                ->modalDescription('The investor can no longer change the plan after this.')
                ->action(fn () => $this->review(['status' => InvestmentPlan::CONFIRMED, 'confirmed_at' => now()])),
            Action::make('requestChanges')->label('Request changes')->color('warning')->visible($submitted)
                ->schema([Textarea::make('note')->label('Note to the investor')->required()->maxLength(2000)->rows(4)])
                ->action(fn (array $data) => $this->review(['status' => InvestmentPlan::CHANGES_REQUESTED, 'review_note' => $data['note'], 'review_note_at' => now()])),
        ];
    }

    // The investor may have reopened the plan since this page was loaded, so re-check under a lock.
    private function review(array $changes): void
    {
        $done = DB::transaction(function () use ($changes) {
            $plan = InvestmentPlan::lockForUpdate()->findOrFail($this->record->getKey());
            if ($plan->status !== InvestmentPlan::SUBMITTED) {
                return false;
            }
            $plan->update([...$changes, 'reviewed_by' => auth()->id(), 'reviewed_at' => now()]);

            return true;
        });
        Notification::make()->title($done ? 'Plan updated' : 'The plan is no longer waiting for review')
            ->{$done ? 'success' : 'danger'}()->send();
        $this->redirect(static::getResource()::getUrl('edit', ['record' => $this->record]));
    }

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
