<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EventRegistrationResource\Pages;
use App\Models\EventRegistration;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class EventRegistrationResource extends Resource
{
    protected static ?string $model = EventRegistration::class;

    protected static ?string $navigationIcon = 'heroicon-o-ticket';

    protected static ?string $navigationGroup = 'Events';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'registration';

    protected static ?string $pluralModelLabel = 'registrations';

    protected static ?string $recordTitleAttribute = 'full_name';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Registration')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('event_id')->label('Event')->relationship('event', 'title')->searchable()->preload()->required()->columnSpanFull(),
                    Forms\Components\TextInput::make('full_name')->required()->maxLength(255),
                    Forms\Components\TextInput::make('mobile')->tel()->required()->maxLength(20),
                    Forms\Components\Toggle::make('attending')->default(true)->columnSpanFull(),
                    Forms\Components\Textarea::make('comments')->rows(3)->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('full_name')->label('Name')->searchable()->sortable()->weight('semibold'),
                Tables\Columns\TextColumn::make('mobile')->searchable()->copyable()->copyMessage('Number copied'),
                Tables\Columns\TextColumn::make('event.title')->label('Event')->placeholder('Not recorded')->sortable()->wrap(),
                Tables\Columns\IconColumn::make('attending')->boolean()->alignCenter(),
                Tables\Columns\TextColumn::make('comments')->visibleFrom('sm')->limit(40)->tooltip(fn (EventRegistration $record) => $record->comments)->placeholder('None')->toggleable(),
                Tables\Columns\TextColumn::make('created_at')->label('Received')->since()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('event')->relationship('event', 'title')->searchable()->preload(),
                Tables\Filters\TernaryFilter::make('attending'),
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
            ->emptyStateIcon('heroicon-o-ticket')
            ->emptyStateHeading('No registrations yet')
            ->emptyStateDescription('People who register from the Events page appear here.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEventRegistrations::route('/'),
            'create' => Pages\CreateEventRegistration::route('/create'),
            'edit' => Pages\EditEventRegistration::route('/{record}/edit'),
        ];
    }
}
