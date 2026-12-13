<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Inquiries\InquiryResource;
use App\Models\Inquiry;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestInquiries extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Latest inquiries')
            ->query(Inquiry::where('status', '!=', 'spam')->latest()->latest('id')->limit(5))
            ->paginated(false)
            ->recordUrl(fn (Inquiry $record) => InquiryResource::getUrl('edit', ['record' => $record]))
            ->columns([
                TextColumn::make('created_at')->label('Received')->since(),
                TextColumn::make('name'),
                TextColumn::make('contact')->state(fn (Inquiry $record) => $record->email ?? $record->phone),
                TextColumn::make('interest'),
                TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'new' => 'warning', 'contacted' => 'info', 'closed' => 'success', default => 'gray',
                }),
            ]);
    }
}
