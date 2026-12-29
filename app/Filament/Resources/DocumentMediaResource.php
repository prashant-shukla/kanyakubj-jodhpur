<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DocumentMediaResource\Pages;
use App\Models\DocumentMedia;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class DocumentMediaResource extends Resource
{
    protected static ?string $model = DocumentMedia::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Downloads';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'document';

    protected static ?string $pluralModelLabel = 'documents';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Document')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('title')->required()->maxLength(255),
                    Forms\Components\Select::make('document_category_id')->label('Category')->relationship('documentCategory', 'name')->searchable()->preload()->required(),
                    Forms\Components\FileUpload::make('file_path')
                        ->label('PDF file')
                        ->acceptedFileTypes(['application/pdf'])
                        ->disk('public')
                        ->directory('documents')
                        ->maxSize(10 * 1024)
                        ->helperText('PDF, up to 10 MB')
                        ->downloadable()
                        ->openable()
                        ->required()
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')->searchable()->sortable()->weight('semibold'),
                Tables\Columns\TextColumn::make('documentCategory.name')->label('Category')->badge()->color('gray')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('file_type')->visibleFrom('sm')->label('Type')->formatStateUsing(fn (?string $state) => strtoupper((string) $state)),
                Tables\Columns\TextColumn::make('updated_at')->visibleFrom('sm')->label('Updated')->since()->sortable(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('category')->relationship('documentCategory', 'name'),
            ])
            ->actions([
                Tables\Actions\Action::make('open')->icon('heroicon-m-arrow-top-right-on-square')->color('gray')->url(fn (DocumentMedia $record) => asset("storage/{$record->file_path}"), shouldOpenInNewTab: true),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-document-text')
            ->emptyStateHeading('No documents yet')
            ->emptyStateDescription('Create a category, then upload forms and notices as PDF.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDocumentMedias::route('/'),
            'create' => Pages\CreateDocumentMedia::route('/create'),
            'edit' => Pages\EditDocumentMedia::route('/{record}/edit'),
        ];
    }
}
