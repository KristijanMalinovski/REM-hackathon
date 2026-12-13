<?php

namespace App\Filament\Resources\Categories;

use App\Filament\Resources\Categories\Pages\ManageCategories;
use App\Filament\Tr;
use App\Models\Category;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

// Investment types and their historical return (performance data the portal's calculator uses).
class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Investment categories';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Tr::make('name', required: true)->columnSpanFull(),
                TextInput::make('historical_return')->label('Historical return (%)')->numeric()->required(),
                Select::make('data_status')->label('Figures')->required()->default('demo')
                    ->options(['demo' => 'Demo (made-up figures)', 'verified' => 'Verified (real figures)']),
            ]);
    }

    // No delete: projects and investors' allocations point at categories.
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tr::column('name'),
                TextColumn::make('historical_return')->suffix('%')->sortable(),
                TextColumn::make('data_status')->label('Figures')->badge()
                    ->color(fn (string $state) => $state === 'verified' ? 'success' : 'warning'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCategories::route('/'),
        ];
    }
}
