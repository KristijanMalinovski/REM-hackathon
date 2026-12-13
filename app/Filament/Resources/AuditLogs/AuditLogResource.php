<?php

namespace App\Filament\Resources\AuditLogs;

use App\Filament\Resources\AuditLogs\Pages\ManageAuditLogs;
use App\Models\AuditLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

// Read-only: who changed what (written by the Audited trait). Nobody edits or deletes history from the panel.
class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|\UnitEnum|null $navigationGroup = 'Access';

    protected static ?string $navigationLabel = 'Audit log';

    public static function canCreate(): bool { return false; }
    public static function canEdit(Model $record): bool { return false; }
    public static function canDelete(Model $record): bool { return false; }
    public static function canDeleteAny(): bool { return false; }

    public static function table(Table $table): Table
    {
        $v = fn ($x) => is_scalar($x) || $x === null ? var_export($x, true) : json_encode($x, JSON_UNESCAPED_UNICODE);

        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime()->sortable(),
                TextColumn::make('user.name')->label('Who')->placeholder('(deleted user)'),
                TextColumn::make('action')->badge()->color(fn (string $state) => match ($state) {
                    'created' => 'success', 'deleted' => 'danger', default => 'info',
                }),
                TextColumn::make('subject_type')->label('What'),
                TextColumn::make('subject_id')->label('ID')->searchable(),
                TextColumn::make('changes')->wrap()
                    ->state(fn (AuditLog $r) => collect($r->changes ?? [])->map(fn ($c, $k) => "$k: {$v($c[0] ?? null)} → {$v($c[1] ?? null)}")->implode("\n") ?: null)
                    ->placeholder('-')->limit(300),
            ])
            ->filters([
                SelectFilter::make('action')->options(['created' => 'Created', 'updated' => 'Updated', 'deleted' => 'Deleted']),
                SelectFilter::make('subject_type')->label('What')
                    ->options(fn () => AuditLog::distinct()->orderBy('subject_type')->pluck('subject_type', 'subject_type')),
                SelectFilter::make('user_id')->label('Who')->relationship('user', 'name'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAuditLogs::route('/'),
        ];
    }
}
