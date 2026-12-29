<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AchieverResource\Pages;
use App\Models\Achiever;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AchieverResource extends Resource
{
    protected static ?string $model = Achiever::class;

    protected static ?string $navigationIcon = 'heroicon-o-trophy';

    protected static ?string $navigationGroup = 'Community';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'achiever';

    protected static ?string $pluralModelLabel = 'achievers';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Achiever')
                ->columns(2)
                ->schema([
                    Forms\Components\FileUpload::make('image')->label('Photo')->image()->avatar()->imageEditor()->maxSize(2048)->columnSpanFull(),
                    Forms\Components\TextInput::make('name')->required()->maxLength(255)->columnSpanFull(),
                    Forms\Components\TextInput::make('field')->placeholder('Education, sport, art')->required()->maxLength(255),
                    Forms\Components\TextInput::make('year')->integer()->minValue(1950)->maxValue(2100)->default(now()->year)->required(),
                    Forms\Components\Textarea::make('description')->label('Achievement')->rows(4)->required()->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')->label('')->circular()->size(44),
                Tables\Columns\TextColumn::make('name')->searchable()->sortable()->weight('semibold')->description(fn (Achiever $record) => str($record->description)->limit(70)),
                Tables\Columns\TextColumn::make('field')->badge()->color('gray')->searchable(),
                Tables\Columns\TextColumn::make('year')->sortable(),
            ])
            ->defaultSort('year', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('year')->options(fn () => Achiever::distinct()->orderByDesc('year')->pluck('year', 'year')->all()),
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
            ->emptyStateIcon('heroicon-o-trophy')
            ->emptyStateHeading('No achievers yet')
            ->emptyStateDescription('Celebrate members who made the community proud.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAchievers::route('/'),
            'create' => Pages\CreateAchiever::route('/create'),
            'edit' => Pages\EditAchiever::route('/{record}/edit'),
        ];
    }
}
