<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DocumentCategoryResource\Pages;
use App\Models\DocumentCategory;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class DocumentCategoryResource extends Resource
{
    protected static ?string $model = DocumentCategory::class;

    protected static ?string $navigationIcon = 'heroicon-o-folder';

    protected static ?string $navigationGroup = 'Downloads';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'category';

    protected static ?string $pluralModelLabel = 'document categories';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Category')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('name')->required()->maxLength(255),
                    Forms\Components\TextInput::make('slug')->label('Web address')->disabled()->dehydrated(false)->placeholder('Created from the name'),
                    Forms\Components\FileUpload::make('thumb')->label('Cover picture')->image()->imageEditor()->maxSize(5120)->required()->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('thumb')->label('')->square()->size(48),
                Tables\Columns\TextColumn::make('name')->searchable()->sortable()->weight('semibold')->description(fn (DocumentCategory $record) => "/download/{$record->slug}"),
                Tables\Columns\TextColumn::make('documents_count')->visibleFrom('sm')->label('Documents')->counts('documents')->alignEnd()->sortable(),
                Tables\Columns\TextColumn::make('updated_at')->visibleFrom('sm')->label('Updated')->since()->sortable(),
            ])
            ->defaultSort('name')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()->iconButton(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-folder')
            ->emptyStateHeading('No categories yet')
            ->emptyStateDescription('Documents are grouped into categories on the Downloads page.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDocumentCategories::route('/'),
            'create' => Pages\CreateDocumentCategory::route('/create'),
            'edit' => Pages\EditDocumentCategory::route('/{record}/edit'),
        ];
    }
}
