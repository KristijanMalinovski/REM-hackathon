<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Filament\Tr;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

// Timeline entries: the portal's activity feed and the public case-study story. Drafts (no publish date) are listed too.
class AllUpdatesRelationManager extends RelationManager
{
    protected static string $relationship = 'allUpdates';

    protected static ?string $title = 'Updates';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tr::make('title', required: true)->columnSpanFull(),
                Tr::make('body', Textarea::class)->columnSpanFull(),
                TextInput::make('progress')->integer()->minValue(0)->maxValue(100)->suffix('%')
                    ->helperText('Progress reached with this update'),
                DateTimePicker::make('published_at')->helperText('Empty = draft, not shown anywhere'),
                TextInput::make('image')->helperText('Image URL or storage path')->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                Tr::column('title'),
                TextColumn::make('progress')->suffix('%'),
                TextColumn::make('published_at')->dateTime()->sortable()->placeholder('Draft'),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
