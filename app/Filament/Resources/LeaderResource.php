<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LeaderResource\Pages;
use App\Models\Leader;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class LeaderResource extends Resource
{
    protected static ?string $model = Leader::class;

    protected static ?string $navigationIcon = 'heroicon-o-star';

    protected static ?string $navigationGroup = 'Community';

    protected static ?int $navigationSort = 6;

    protected static ?string $modelLabel = 'past leader';

    protected static ?string $pluralModelLabel = 'past leaders';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Leader')
                ->columns(2)
                ->schema([
                    Forms\Components\FileUpload::make('image')->label('Photo')->image()->avatar()->imageEditor()->maxSize(2048)->columnSpanFull(),
                    Forms\Components\TextInput::make('name')->required()->maxLength(255),
                    Forms\Components\TextInput::make('years_served')->placeholder('1998-2004')->required()->maxLength(255),
                    Forms\Components\Textarea::make('description')->rows(4)->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')->label('')->circular()->size(44),
                Tables\Columns\TextColumn::make('name')->searchable()->sortable()->weight('semibold')->description(fn (Leader $record) => str($record->description)->limit(70)),
                Tables\Columns\TextColumn::make('years_served')->sortable(),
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
            ->emptyStateIcon('heroicon-o-star')
            ->emptyStateHeading('No past leaders yet')
            ->emptyStateDescription('Not shown on the website at the moment.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLeaders::route('/'),
            'create' => Pages\CreateLeader::route('/create'),
            'edit' => Pages\EditLeader::route('/{record}/edit'),
        ];
    }
}
