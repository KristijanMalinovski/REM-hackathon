<?php

namespace App\Filament\Resources\Inquiries;

use App\Filament\Resources\Inquiries\Pages\EditInquiry;
use App\Filament\Resources\Inquiries\Pages\ListInquiries;
use App\Filament\Tr;
use App\Models\Inquiry;
use App\Models\User;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

// Leads from the contact form. Visitors create them; staff only move them through the pipeline.
class InquiryResource extends Resource
{
    protected static ?string $model = Inquiry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static ?int $navigationSort = 1;

    public const STATUSES = ['new', 'contacted', 'closed', 'spam'];

    public static function getNavigationBadge(): ?string
    {
        return (string) Inquiry::where('status', 'new')->count() ?: null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Lead')->columns(3)->schema([
                    TextEntry::make('name'),
                    TextEntry::make('email')->placeholder('-'),
                    TextEntry::make('phone')->placeholder('-'),
                    TextEntry::make('audience'),
                    TextEntry::make('interest'),
                    TextEntry::make('locale'),
                    TextEntry::make('property.slug')->label('Property')->placeholder('-')
                        ->url(fn (Inquiry $r) => $r->property ? lurl("/properties/{$r->property->slug}") : null, true),
                    TextEntry::make('preferred_at')->label('Preferred time')->dateTime()->placeholder('-'),
                    TextEntry::make('created_at')->label('Received')->dateTime(),
                    TextEntry::make('message')->placeholder('-')->columnSpanFull(),
                    KeyValueEntry::make('details')->label('Qualifiers')->columnSpanFull()
                        ->state(fn (Inquiry $r) => array_map(fn ($v) => is_array($v) ? implode(', ', $v) : (string) $v, $r->details ?? [])),
                ]),
                Section::make('Attribution')->columns(4)->collapsed()->schema([
                    TextEntry::make('utm_source')->placeholder('-'),
                    TextEntry::make('utm_medium')->placeholder('-'),
                    TextEntry::make('utm_campaign')->placeholder('-'),
                    TextEntry::make('referrer')->placeholder('-'),
                    TextEntry::make('consent_at')->label('Privacy consent')->dateTime(),
                ]),
                Section::make('Handling')->columns(2)->schema([
                    Select::make('status')->options(Tr::options(self::STATUSES))->required(),
                    Select::make('handled_by')->label('Handled by')
                        ->options(fn () => User::where('is_admin', true)->pluck('name', 'id')),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Received')->dateTime()->sortable(),
                TextColumn::make('name')->searchable(),
                TextColumn::make('email')->searchable()->toggleable(),
                TextColumn::make('phone')->searchable()->toggleable(),
                TextColumn::make('audience')->badge(),
                TextColumn::make('interest'),
                TextColumn::make('property.slug')->label('Property')->toggleable(),
                TextColumn::make('preferred_at')->label('Preferred')->dateTime()->sortable()->toggleable(),
                TextColumn::make('utm_source')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'new' => 'warning', 'contacted' => 'info', 'closed' => 'success', default => 'gray',
                }),
                TextColumn::make('handler.name')->label('Handled by')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(Tr::options(self::STATUSES)),
                SelectFilter::make('audience')->options(Tr::options(['buyer', 'investor', 'owner', 'renter', 'guest', 'other'])),
                SelectFilter::make('interest')->options(fn () => Inquiry::distinct()->orderBy('interest')->pluck('interest', 'interest')),
                SelectFilter::make('utm_source')->options(fn () => Inquiry::whereNotNull('utm_source')->distinct()->orderBy('utm_source')->pluck('utm_source', 'utm_source')),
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

    public static function getPages(): array
    {
        return [
            'index' => ListInquiries::route('/'),
            'edit' => EditInquiry::route('/{record}/edit'),
        ];
    }
}
