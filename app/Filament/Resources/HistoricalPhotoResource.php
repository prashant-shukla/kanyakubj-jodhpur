<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HistoricalPhotoResource\Pages;
use App\Models\HistoricalPhoto;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class HistoricalPhotoResource extends Resource
{
    protected static ?string $model = HistoricalPhoto::class;

    protected static ?string $navigationIcon = 'heroicon-o-camera';

    protected static ?string $navigationGroup = 'Website';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'historical photo';

    protected static ?string $pluralModelLabel = 'historical photos';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Photo')
                ->columns(1)
                ->schema([
                    Forms\Components\FileUpload::make('image')->image()->imageEditor()->maxSize(5120)->hiddenLabel()->required(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->contentGrid(['md' => 3, 'xl' => 4])
            ->columns([
                Tables\Columns\Layout\Stack::make([
                    Tables\Columns\ImageColumn::make('image')->height(180)->extraImgAttributes(['class' => 'w-full rounded-lg object-cover']),
                    Tables\Columns\TextColumn::make('created_at')->date('j M Y')->color('gray'),
                ])->space(2),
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
            ->emptyStateIcon('heroicon-o-camera')
            ->emptyStateHeading('No historical photos yet')
            ->emptyStateDescription('Shown on the About page.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListHistoricalPhotos::route('/'),
            'create' => Pages\CreateHistoricalPhoto::route('/create'),
            'edit' => Pages\EditHistoricalPhoto::route('/{record}/edit'),
        ];
    }
}
