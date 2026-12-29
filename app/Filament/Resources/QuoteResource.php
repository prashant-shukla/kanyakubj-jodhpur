<?php

namespace App\Filament\Resources;

use App\Filament\Resources\QuoteResource\Pages;
use App\Models\Quote;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class QuoteResource extends Resource
{
    protected static ?string $model = Quote::class;

    protected static ?string $navigationIcon = 'heroicon-o-light-bulb';

    protected static ?string $navigationGroup = 'Website';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'quote';

    protected static ?string $pluralModelLabel = 'daily quotes';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Quote')
                ->description('One is picked at random for each visit to the home page.')
                ->columns(1)
                ->schema([
                    Forms\Components\Textarea::make('quote')->rows(3)->required(),
                    Forms\Components\TextInput::make('author')->required()->maxLength(255),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('quote')->searchable()->wrap()->weight('semibold'),
                Tables\Columns\TextColumn::make('author')->searchable()->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()->iconButton(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-light-bulb')
            ->emptyStateHeading('No quotes yet')
            ->emptyStateDescription('The home page shows the community values until you add one.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQuotes::route('/'),
            'create' => Pages\CreateQuote::route('/create'),
            'edit' => Pages\EditQuote::route('/{record}/edit'),
        ];
    }
}
