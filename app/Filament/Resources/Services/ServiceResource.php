<?php

namespace App\Filament\Resources\Services;

use App\Filament\Resources\Services\Pages\CreateService;
use App\Filament\Resources\Services\Pages\EditService;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Filament\Resources\Services\RelationManagers\PlansRelationManager;
use App\Filament\Tr;
use App\Models\Service;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static string|\UnitEnum|null $navigationGroup = 'Content';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Service')->columns(3)->schema([
                    TextInput::make('slug')->required()->unique(ignoreRecord: true)->alphaDash(),
                    TextInput::make('interest')->required()->alphaDash()->helperText('Contact-form key, e.g. ?interest=cleaning'),
                    Select::make('company')->required()->default('rem')->options([
                        'rem' => 'REM (management)', 'rea' => 'REA (agency)', 'rac' => 'RAC Lynx', 'china' => 'REM China', 'invest' => 'REM Invest',
                    ]),
                    Select::make('status')->options(Tr::options(['active', 'coming_soon', 'hidden']))->default('active')->required(),
                    TextInput::make('sort_order')->integer()->default(0)->required(),
                    TextInput::make('image')->helperText('Image URL or storage path'),
                    CheckboxList::make('audiences')->columns(5)->columnSpanFull()
                        ->options(Tr::options(['buyer', 'investor', 'owner', 'renter', 'guest']))
                        ->helperText('Which audience doors cross-sell this service'),
                ]),
                Tr::make('title', required: true)->columnSpanFull(),
                Tr::make('summary', Textarea::class)->columnSpanFull(),
                Tr::make('body', Textarea::class)->columnSpanFull(),
                Tr::make('bullets', TagsInput::class)->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                Tr::column('title'),
                TextColumn::make('company')->badge(),
                TextColumn::make('status')->badge(),
                TextColumn::make('audiences')->badge(),
                TextColumn::make('plans_count')->counts('plans')->label('Plans'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            PlansRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServices::route('/'),
            'create' => CreateService::route('/create'),
            'edit' => EditService::route('/{record}/edit'),
        ];
    }
}
