<?php

namespace App\Filament\Resources\InvestmentPlans;

use App\Filament\Resources\InvestmentPlans\Pages\EditInvestmentPlan;
use App\Filament\Resources\InvestmentPlans\Pages\ListInvestmentPlans;
use App\Filament\Tr;
use App\Models\InvestmentPlan;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

// Investors submit plans in /portal; staff review them here (SEI brief, step 4). Plans are an intention: no money moves.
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
                Section::make('Plan')->columns(3)->schema([
                    TextEntry::make('user.name')->label('Investor'),
                    TextEntry::make('user.email')->label('Email'),
                    TextEntry::make('capital')->numeric()->suffix(' €'),
                    TextEntry::make('weighted_return')->label('Expected return')
                        ->state(fn (InvestmentPlan $r) => $r->weightedReturn().'%'),
                    TextEntry::make('created_at')->label('Submitted')->dateTime(),
                    TextEntry::make('updated_at')->label('Last changed')->dateTime(),
                    RepeatableEntry::make('allocations')->columns(3)->columnSpanFull()->schema([
                        TextEntry::make('category.name')->label('Category')
                            ->state(fn ($record) => $record->category->t('name', 'en')),
                        TextEntry::make('percent')->suffix('%'),
                        TextEntry::make('category.historical_return')->label('Historical return')->suffix('%'),
                    ]),
                ]),
                Section::make('Review')->columns(2)->schema([
                    Select::make('status')->options(Tr::options(['submitted', 'approved', 'funded']))->required(),
                    TextEntry::make('reviewer.name')->label('Last reviewed')
                        ->state(fn (InvestmentPlan $r) => $r->reviewer ? "{$r->reviewer->name}, {$r->reviewed_at}" : 'Not reviewed yet'),
                    Textarea::make('staff_note')->helperText('Internal: never shown to the investor')->rows(4)->columnSpanFull(),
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
                TextColumn::make('status')->badge(),
                TextColumn::make('updated_at')->label('Last changed')->dateTime()->sortable(),
                TextColumn::make('reviewer.name')->label('Reviewed by')->placeholder('Not reviewed'),
                TextColumn::make('reviewed_at')->dateTime()->sortable()->toggleable(),
            ])
            ->filters([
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
            'edit' => EditInvestmentPlan::route('/{record}/edit'),
        ];
    }
}
