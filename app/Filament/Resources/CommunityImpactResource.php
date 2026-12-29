<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CommunityImpactResource\Pages;
use App\Models\CommunityImpact;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CommunityImpactResource extends Resource
{
    protected static ?string $model = CommunityImpact::class;

    protected static ?string $navigationIcon = 'heroicon-o-globe-asia-australia';

    protected static ?string $navigationGroup = 'Website';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'activity';

    protected static ?string $pluralModelLabel = 'social activities';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Activity')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('title')->required()->maxLength(255),
                    Forms\Components\TextInput::make('year')->integer()->minValue(1950)->maxValue(2100)->default(now()->year)->required(),
                    Forms\Components\Textarea::make('description')->rows(4)->columnSpanFull(),
                    Forms\Components\FileUpload::make('image')->image()->imageEditor()->maxSize(5120)->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')->label('')->square()->size(48),
                Tables\Columns\TextColumn::make('title')->searchable()->sortable()->weight('semibold')->description(fn (CommunityImpact $record) => str($record->description)->limit(70)),
                Tables\Columns\TextColumn::make('year')->sortable(),
            ])
            ->defaultSort('year', 'desc')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()->iconButton(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-globe-asia-australia')
            ->emptyStateHeading('No activities yet')
            ->emptyStateDescription('These make up the year-by-year timeline on the About page.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCommunityImpacts::route('/'),
            'create' => Pages\CreateCommunityImpact::route('/create'),
            'edit' => Pages\EditCommunityImpact::route('/{record}/edit'),
        ];
    }
}
