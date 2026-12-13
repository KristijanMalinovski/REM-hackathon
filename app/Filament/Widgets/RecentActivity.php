<?php

namespace App\Filament\Widgets;

use App\Models\AuditLog;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentActivity extends TableWidget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Recent changes')
            ->query(AuditLog::with('user')->latest('id')->limit(8))
            ->paginated(false)
            ->columns([
                TextColumn::make('created_at')->label('When')->since(),
                TextColumn::make('user.name')->label('Who')->placeholder('(deleted user)'),
                TextColumn::make('action')->badge()->color(fn (string $state) => match ($state) {
                    'created' => 'success', 'deleted' => 'danger', default => 'info',
                }),
                TextColumn::make('subject_type')->label('What'),
                TextColumn::make('subject_id')->label('ID'),
            ]);
    }
}
