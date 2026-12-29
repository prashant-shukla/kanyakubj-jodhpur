<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TenureResource\Pages;
use App\Models\Tenure;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TenureResource extends Resource
{
    protected static ?string $model = Tenure::class;

    protected static ?string $navigationIcon = 'heroicon-o-clock';

    protected static ?string $navigationGroup = 'Community';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'tenure';

    protected static ?string $pluralModelLabel = 'committee tenures';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Tenure')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('title')->placeholder('2024-2028')->required()->maxLength(255),
                    Forms\Components\Toggle::make('status')->label('Show on website')->default(true)->inline(false),
                    Forms\Components\Textarea::make('description')->rows(3)->required()->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')->searchable()->sortable()->weight('semibold')->description(fn (Tenure $record) => $record->description),
                Tables\Columns\TextColumn::make('committee_members_count')->visibleFrom('sm')->label('Members')->counts('committeeMembers')->alignEnd(),
                Tables\Columns\ToggleColumn::make('status')->label('On website'),
            ])
            ->defaultSort('title', 'desc')
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-clock')
            ->emptyStateHeading('No tenures yet')
            ->emptyStateDescription('Add a period such as 2024-2028, then add its committee members.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTenures::route('/'),
            'create' => Pages\CreateTenure::route('/create'),
            'edit' => Pages\EditTenure::route('/{record}/edit'),
        ];
    }
}
