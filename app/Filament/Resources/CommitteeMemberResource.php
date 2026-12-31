<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CommitteeMemberResource\Pages;
use App\Models\CommitteeMember;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CommitteeMemberResource extends Resource
{
    protected static ?string $model = CommitteeMember::class;

    protected static ?string $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationGroup = 'Community';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'committee member';

    protected static ?string $pluralModelLabel = 'committee';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Member')
                ->columns(2)
                ->schema([
                    Forms\Components\FileUpload::make('image')->label('Photo')->image()->avatar()->imageEditor()->maxSize(2048)->columnSpanFull(),
                    Forms\Components\TextInput::make('name')->required()->maxLength(255),
                    Forms\Components\TextInput::make('position')->placeholder('अध्यक्ष')->required()->maxLength(255),
                    Forms\Components\TextInput::make('mobile')->label('Phone')->tel()->maxLength(20),
                    Forms\Components\Select::make('tenure_id')->label('Tenure')->relationship('tenure', 'title')->searchable()->preload()->required(),
                    Forms\Components\TextInput::make('order_number')->label('Display order')->helperText('1 is shown first')->integer()->minValue(0)->default(1)->required(),
                ]),
            Forms\Components\Section::make('Social links')
                ->description('Optional')
                ->columns(3)
                ->schema([
                    Forms\Components\TextInput::make('social_media_links.facebook')->label('Facebook')->url()->placeholder('https://'),
                    Forms\Components\TextInput::make('social_media_links.instagram')->label('Instagram')->url()->placeholder('https://'),
                    Forms\Components\TextInput::make('social_media_links.x')->label('X')->url()->placeholder('https://'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('order_number')->visibleFrom('sm')->label('#')->sortable(),
                Tables\Columns\ImageColumn::make('image')->label('')->circular()->size(44),
                Tables\Columns\TextColumn::make('name')->searchable()->sortable()->weight('semibold')->description(fn (CommitteeMember $record) => collect([$record->position, $record->mobile])->filter()->implode(' · ')),
                Tables\Columns\TextColumn::make('tenure.title')->label('Tenure')->badge()->color('gray')->sortable(),
            ])
            ->defaultSort('order_number')
            ->filters([
                Tables\Filters\SelectFilter::make('tenure')->relationship('tenure', 'title'),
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
            ->emptyStateIcon('heroicon-o-identification')
            ->emptyStateHeading('No committee members yet')
            ->emptyStateDescription('Add a tenure first, then its office bearers.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCommitteeMembers::route('/'),
            'create' => Pages\CreateCommitteeMember::route('/create'),
            'edit' => Pages\EditCommitteeMember::route('/{record}/edit'),
        ];
    }
}
