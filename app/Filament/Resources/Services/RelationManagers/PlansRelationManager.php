<?php

namespace App\Filament\Resources\Services\RelationManagers;

use App\Filament\Tr;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

// Rows of the /pricing page.
class PlansRelationManager extends RelationManager
{
    protected static string $relationship = 'plans';

    protected static ?string $title = 'Pricing plans';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(4)
            ->components([
                Tr::make('name', required: true)->columnSpanFull(),
                Tr::make('group')->columnSpanFull(),
                TextInput::make('price_eur')->label('Price (€)')->integer()->minValue(0),
                TextInput::make('price_mkd')->label('Price (MKD)')->integer()->minValue(0),
                TextInput::make('percent')->numeric()->suffix('%'),
                Select::make('billing_unit')->required()
                    ->options(Tr::options(['month', 'one_off', 'hour', 'm2', 'room', 'sale', 'revenue_share', 'quote'])),
                TextInput::make('sort_order')->integer()->default(0)->required(),
                Tr::make('note')->columnSpanFull(),
                Tr::make('bullets', TagsInput::class)->columnSpanFull(),
                Tr::make('exclusions', TagsInput::class)->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tr::column('group'),
                Tr::column('name'),
                TextColumn::make('price_eur')->label('€'),
                TextColumn::make('price_mkd')->label('MKD'),
                TextColumn::make('percent')->suffix('%'),
                TextColumn::make('billing_unit'),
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
