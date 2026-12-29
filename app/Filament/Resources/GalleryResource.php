<?php

namespace App\Filament\Resources;

use App\Filament\Resources\GalleryResource\Pages;
use App\Models\Gallery;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class GalleryResource extends Resource
{
    protected static ?string $model = Gallery::class;

    protected static ?string $navigationIcon = 'heroicon-o-photo';

    protected static ?string $navigationGroup = 'Events';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'photo album';

    protected static ?string $pluralModelLabel = 'photo gallery';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Album')
                ->columns(1)
                ->schema([
                    Forms\Components\Select::make('event_id')->label('Event')->relationship('event', 'title')->searchable()->preload()->required(),
                    Forms\Components\FileUpload::make('images')
                        ->label('Photos')
                        ->image()
                        ->multiple()
                        ->reorderable()
                        ->appendFiles()
                        ->panelLayout('grid')
                        ->maxFiles(20)
                        ->maxSize(5120)
                        ->helperText('Up to 20 photos, 5 MB each. Drag to change the order.')
                        ->required(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('event.title')->label('Event')->searchable()->sortable()->weight('semibold'),
                Tables\Columns\ImageColumn::make('images')->label('Photos')->square()->size(48)->stacked()->limit(5)->limitedRemainingText(),
                Tables\Columns\TextColumn::make('photo_count')->visibleFrom('sm')->label('Count')->state(fn (Gallery $record) => count($record->images ?? []))->alignEnd(),
                Tables\Columns\TextColumn::make('created_at')->visibleFrom('sm')->label('Added')->date('j M Y')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()->iconButton(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-photo')
            ->emptyStateHeading('No albums yet')
            ->emptyStateDescription('Create an event first, then add its photos here.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGalleries::route('/'),
            'create' => Pages\CreateGallery::route('/create'),
            'edit' => Pages\EditGallery::route('/{record}/edit'),
        ];
    }
}
