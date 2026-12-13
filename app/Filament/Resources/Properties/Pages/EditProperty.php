<?php

namespace App\Filament\Resources\Properties\Pages;

use App\Filament\Resources\Properties\PropertyResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProperty extends EditRecord
{
    protected static string $resource = PropertyResource::class;

    // `address` is $hidden on the model, so attributesToArray() leaves it out; without this a save would blank it.
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [...$data, 'address' => $this->record->address];
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
