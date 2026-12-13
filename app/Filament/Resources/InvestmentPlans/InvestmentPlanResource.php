<?php

namespace App\Filament\Resources\InvestmentPlans;

use App\Filament\Resources\InvestmentPlans\Pages\CreateInvestmentPlan;
use App\Filament\Resources\InvestmentPlans\Pages\EditInvestmentPlan;
use App\Filament\Resources\InvestmentPlans\Pages\ListInvestmentPlans;
use App\Filament\Tr;
use App\Models\InvestmentPlan;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

// Staff record the agreement here and review submitted plans (request changes or confirm). Plans are an intention: no money moves.
class InvestmentPlanResource extends Resource
{
    protected static ?string $model = InvestmentPlan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartPie;

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Agreement')->columns(3)->schema([
                    Select::make('user_id')->label('Investor')->visibleOn('create')->required()->searchable()->preload()
                        ->relationship('user', 'name', fn ($query) => $query->where('is_admin', false)->whereDoesntHave('plan')),
                    TextEntry::make('user.name')->label('Investor')->hiddenOn('create'),
                    TextEntry::make('user.email')->label('Email')->hiddenOn('create'),
                    TextInput::make('capital')->label('Committed capital')->integer()->minValue(1)->maxValue(1000000000)->suffix('€')->required()
                        ->disabled(fn (?InvestmentPlan $record) => $record?->status === InvestmentPlan::CONFIRMED),
                    DatePicker::make('agreement_signed_at')->label('Agreement signed')->required()->maxDate(now())
                        ->disabled(fn (?InvestmentPlan $record) => $record?->status === InvestmentPlan::CONFIRMED),
                ]),
                Section::make('Plan')->columns(3)->hiddenOn('create')->schema([
                    TextEntry::make('status')->badge()->formatStateUsing(fn (string $state) => Tr::options([$state])[$state]),
                    TextEntry::make('weighted_return')->label('Weighted historical return')
                        ->state(fn (InvestmentPlan $r) => $r->weightedReturn().'%'),
                    TextEntry::make('submitted_at')->label('Submitted')->dateTime()->placeholder('-'),
                    TextEntry::make('confirmed_at')->label('Confirmed')->dateTime()->placeholder('-'),
                    TextEntry::make('review_note')->label('Note shown to the investor')->placeholder('-')->columnSpan(2),
                    RepeatableEntry::make('allocations')->columns(4)->columnSpanFull()->schema([
                        TextEntry::make('category.name')->label('Category')
                            ->state(fn ($record) => $record->category->t('name', 'en')),
                        TextEntry::make('percent')->suffix('%'),
                        TextEntry::make('category.historical_return')->label('Historical return')->suffix('%'),
                        TextEntry::make('split')->label('Projects')->listWithLineBreaks()->placeholder('REM to propose')
                            ->state(fn ($record) => $record->projects->map(fn ($p) => "{$p->project->name}: {$p->percent}%")->all()),
                    ]),
                ]),
                Section::make('Internal')->hiddenOn('create')->schema([
                    TextEntry::make('reviewer.name')->label('Last reviewed')
                        ->state(fn (InvestmentPlan $r) => $r->reviewer ? "{$r->reviewer->name}, {$r->reviewed_at}" : 'Not reviewed yet'),
                    Textarea::make('staff_note')->helperText('Internal: never shown to the investor')->rows(4),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('allocations.category'))
            ->columns([
                TextColumn::make('user.name')->label('Investor')->searchable(),
                TextColumn::make('capital')->numeric()->suffix(' €')->sortable(),
                TextColumn::make('weighted_return')->label('Expected return')
                    ->state(fn (InvestmentPlan $r) => $r->weightedReturn().'%'),
                TextColumn::make('status')->badge()->formatStateUsing(fn (string $state) => Tr::options([$state])[$state]),
                TextColumn::make('updated_at')->label('Last changed')->dateTime()->sortable(),
                TextColumn::make('reviewer.name')->label('Reviewed by')->placeholder('Not reviewed'),
                TextColumn::make('reviewed_at')->dateTime()->sortable()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(Tr::options(['draft', 'submitted', 'changes_requested', 'confirmed'])),
                TernaryFilter::make('reviewed_at')->label('Reviewed')->nullable(),
            ])
            ->recordActions([
                EditAction::make()->label('Review'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvestmentPlans::route('/'),
            'create' => CreateInvestmentPlan::route('/create'),
            'edit' => EditInvestmentPlan::route('/{record}/edit'),
        ];
    }
}
