<?php

namespace App\Filament\Resources\Posts;

use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Tr;
use App\Models\Post;
use App\Models\User;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|\UnitEnum|null $navigationGroup = 'Content';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Post')->columns(3)->schema([
                    TextInput::make('slug')->required()->unique(ignoreRecord: true)->alphaDash(),
                    Select::make('audience')->options(Tr::options(['buyer', 'investor', 'owner']))->helperText('Which door it supports'),
                    DateTimePicker::make('published_at')->helperText('Empty = draft'),
                    Select::make('author_id')->label('Author')->default(fn () => auth()->id())
                        ->options(fn () => User::where('is_admin', true)->pluck('name', 'id')),
                    TextInput::make('cover')->label('Cover image URL')->columnSpan(2),
                ]),
                Tr::make('title', required: true)->columnSpanFull(),
                Tr::make('excerpt', Textarea::class)->columnSpanFull(),
                Tr::make('body', Textarea::class)->columnSpanFull(),
                Section::make('SEO')->collapsed()->schema([
                    Tr::make('meta_title'),
                    Tr::make('meta_description', Textarea::class),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                Tr::column('title'),
                TextColumn::make('audience')->badge(),
                TextColumn::make('author.name')->label('Author'),
                TextColumn::make('published_at')->dateTime()->sortable()->placeholder('Draft'),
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
            'index' => ListPosts::route('/'),
            'create' => CreatePost::route('/create'),
            'edit' => EditPost::route('/{record}/edit'),
        ];
    }
}
