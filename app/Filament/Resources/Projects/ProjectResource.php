<?php

namespace App\Filament\Resources\Projects;

use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Filament\Resources\Projects\RelationManagers\AllUpdatesRelationManager;
use App\Filament\Tr;
use App\Models\Category;
use App\Models\Project;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

// Portal projects. A project is a public case study only when it is Public AND its figures are Verified (Project::scopePublic).
class ProjectResource extends Resource
{
    protected static ?string $model = Project::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 3;

    public static function onSite(Project $p): bool
    {
        return $p->is_public && $p->data_status === 'verified' && filled($p->slug);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Public website')
                    ->description('Shown on /projects only when "Public" is on AND figures are "Verified" (and it has a slug). Demo figures are never shown publicly.')
                    ->columns(3)
                    ->schema([
                        Toggle::make('is_public')->label('Public: REM approves showing this project')->default(false)->inline(false),
                        Select::make('data_status')->label('Figures')->required()->default('demo')
                            ->options(['demo' => 'Demo (made-up figures)', 'verified' => 'Verified (real figures)']),
                        TextInput::make('slug')->unique(ignoreRecord: true)->alphaDash()->helperText('URL: /projects/{slug}'),
                        TextEntry::make('on_site')->label('On the site now')->columnSpanFull()
                            ->state(fn (?Project $record) => $record && self::onSite($record) ? 'Yes' : 'No')
                            ->badge()->color(fn (string $state) => $state === 'Yes' ? 'success' : 'gray'),
                        Tr::make('summary', Textarea::class)->columnSpanFull(),
                    ]),
                Section::make('Project')->columns(3)->schema([
                    TextInput::make('name')->required(),
                    Select::make('category_id')->label('Category')->required()
                        ->options(fn () => Category::all()->mapWithKeys(fn ($c) => [$c->id => $c->t('name', 'en')])),
                    TextInput::make('location')->required(),
                    TextInput::make('invested')->label('Invested (€)')->integer()->minValue(0)->required(),
                    TextInput::make('target_value')->label('Target value (€)')->integer()->minValue(0)->required(),
                    TextInput::make('return_pct')->label('Return (%)')->numeric()->required()
                        ->helperText('Target while active, actual once completed'),
                    TextInput::make('progress')->integer()->minValue(0)->maxValue(100)->suffix('%')->default(0)->required(),
                    Select::make('status')->options(Tr::options(['active', 'completed']))->default('active')->required(),
                    DatePicker::make('completed_at'),
                    Select::make('property_id')->label('Listed property')->relationship('property', 'slug')->searchable()
                        ->helperText('A finished flip that is listed for sale'),
                    TextInput::make('image_url')->label('Image URL')->columnSpan(2),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('category.name')->label('Category')->state(fn (Project $r) => $r->category?->t('name', 'en')),
                TextColumn::make('status')->badge(),
                TextColumn::make('progress')->suffix('%')->sortable(),
                TextColumn::make('return_pct')->label('Return')->suffix('%')->sortable(),
                IconColumn::make('is_public')->boolean()->label('Public'),
                TextColumn::make('data_status')->label('Figures')->badge()
                    ->color(fn (string $state) => $state === 'verified' ? 'success' : 'warning'),
                IconColumn::make('on_site')->label('On site')->boolean()->state(fn (Project $r) => self::onSite($r)),
            ])
            ->filters([
                SelectFilter::make('data_status')->label('Figures')->options(Tr::options(['demo', 'verified'])),
                SelectFilter::make('status')->options(Tr::options(['active', 'completed'])),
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
            AllUpdatesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProjects::route('/'),
            'create' => CreateProject::route('/create'),
            'edit' => EditProject::route('/{record}/edit'),
        ];
    }
}
