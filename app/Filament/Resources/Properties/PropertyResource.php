<?php

namespace App\Filament\Resources\Properties;

use App\Filament\Resources\Properties\Pages\CreateProperty;
use App\Filament\Resources\Properties\Pages\EditProperty;
use App\Filament\Resources\Properties\Pages\ListProperties;
use App\Filament\Resources\Properties\RelationManagers\ImagesRelationManager;
use App\Filament\Tr;
use App\Models\Property;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PropertyResource extends Resource
{
    protected static ?string $model = Property::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHomeModern;

    protected static ?int $navigationSort = 2;

    public const LISTING_TYPES = ['sale', 'long_term', 'short_term'];
    public const STATUSES = ['available', 'reserved', 'sold', 'rented'];
    public const REGIONS = ['skopje-center', 'skopje', 'skopje-suburbs', 'kvarner-bay'];

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Listing')->columns(3)->schema([
                    TextInput::make('slug')->required()->unique(ignoreRecord: true)->alphaDash(),
                    Select::make('listing_type')->options(Tr::options(self::LISTING_TYPES))->default('sale')->required()
                        ->helperText('Sale → /buy, long term → /rent, short term → /stay'),
                    Select::make('status')->options(Tr::options(self::STATUSES))->default('available')->required(),
                    DateTimePicker::make('published_at')->helperText('Empty = draft, not on the site'),
                    Toggle::make('is_featured')->default(false)->inline(false),
                    TextInput::make('sort_order')->numeric()->default(0)->required(),
                ]),
                Tr::make('title', required: true)->columnSpanFull(),
                Tr::make('description', Textarea::class)->columnSpanFull(),
                Section::make('Price')->columns(3)->schema([
                    TextInput::make('price')->integer()->minValue(0)->helperText('Whole units, no decimals'),
                    Select::make('currency')->options(['EUR' => 'EUR', 'MKD' => 'MKD'])->default('EUR')->required(),
                    Select::make('price_period')->options(Tr::options(['total', 'month', 'night'])),
                ]),
                Section::make('Location')->columns(3)->schema([
                    Select::make('region')->options(Tr::options(self::REGIONS))->required(),
                    TextInput::make('municipality')->helperText('Centar, Karpoš, Aerodrom…'),
                    TextInput::make('country')->length(2)->default('MK')->required(),
                    TextInput::make('address')->helperText('Private: never shown on the site')->columnSpan(3),
                    TextInput::make('lat')->numeric()->helperText('Approximate pin only'),
                    TextInput::make('lng')->numeric(),
                ]),
                Section::make('Property')->columns(4)->schema([
                    Select::make('property_type')->options(Tr::options(['apartment', 'house', 'penthouse', 'plot', 'commercial']))->required(),
                    TextInput::make('area_m2')->label('Area (m²)')->integer()->minValue(0),
                    TextInput::make('bedrooms')->integer()->minValue(0),
                    TextInput::make('bathrooms')->integer()->minValue(0),
                    TextInput::make('guests')->integer()->minValue(0),
                    TextInput::make('floor')->integer()->helperText('0 = ground, -1 = basement'),
                    TextInput::make('floors_total')->integer()->minValue(0),
                    Select::make('construction_status')->options(Tr::options(['new', 'under_construction', 'resale'])),
                    DatePicker::make('completion_date'),
                    Select::make('heating')->options(Tr::options(['central', 'heat_pump', 'electric', 'gas', 'none'])),
                    // Nullable booleans: "unknown" stays NULL instead of a false "no".
                    Select::make('furnished')->boolean('Yes', 'No', 'Unknown'),
                    Select::make('parking')->boolean('Yes', 'No', 'Unknown'),
                    Select::make('elevator')->boolean('Yes', 'No', 'Unknown'),
                ]),
                Tr::make('features', TagsInput::class)->columnSpanFull(),
                Section::make('Links and SEO')->columns(2)->collapsed()->schema([
                    TextInput::make('airbnb_id')->unique(ignoreRecord: true),
                    TextInput::make('external_url')->url(),
                    Tr::make('meta_title')->columnSpanFull(),
                    Tr::make('meta_description', Textarea::class)->columnSpanFull(),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                Tr::column('title'),
                TextColumn::make('slug')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('listing_type')->badge(),
                TextColumn::make('status')->badge(),
                TextColumn::make('property_type'),
                TextColumn::make('region')->toggleable(),
                TextColumn::make('municipality')->toggleable(),
                TextColumn::make('area_m2')->label('m²')->sortable(),
                TextColumn::make('price')->numeric()->suffix(fn (Property $r) => " {$r->currency}")->sortable(),
                IconColumn::make('is_featured')->boolean()->label('Featured'),
                TextColumn::make('published_at')->dateTime()->sortable()->placeholder('Draft'),
            ])
            ->filters([
                SelectFilter::make('listing_type')->options(Tr::options(self::LISTING_TYPES)),
                SelectFilter::make('status')->options(Tr::options(self::STATUSES)),
                SelectFilter::make('region')->options(Tr::options(self::REGIONS)),
                TernaryFilter::make('published_at')->label('Published')->nullable(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            ImagesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProperties::route('/'),
            'create' => CreateProperty::route('/create'),
            'edit' => EditProperty::route('/{record}/edit'),
        ];
    }
}
