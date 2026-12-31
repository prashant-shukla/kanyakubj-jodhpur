<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EventResource\Pages;
use App\Models\Event;
use App\Support\Site;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class EventResource extends Resource
{
    protected static ?string $model = Event::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Events';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'event';

    protected static ?string $pluralModelLabel = 'events';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Event')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('title')->required()->maxLength(255)->columnSpanFull(),
                    Forms\Components\TextInput::make('venue')->required()->maxLength(255),
                    Forms\Components\TextInput::make('speaker_chief_guest')->label('Speaker / chief guest')->maxLength(255),
                    Forms\Components\Textarea::make('description')->rows(4)->columnSpanFull(),
                ]),
            Forms\Components\Section::make('When')
                ->description('Optional. Leave a field empty to hide it on the website.')
                ->columns(2)
                ->schema([
                    Forms\Components\DatePicker::make('start_date')->live(),
                    Forms\Components\DatePicker::make('end_date')
                        ->minDate(fn (Forms\Get $get) => $get('start_date'))
                        ->rule(fn (Forms\Get $get) => filled($get('start_date')) ? 'after_or_equal:start_date' : 'nullable'),
                    Forms\Components\TimePicker::make('start_time')->seconds(false),
                    Forms\Components\TimePicker::make('end_time')->seconds(false),
                ]),
            Forms\Components\Section::make('Picture')
                ->description('Shown beside the event on the website. A landscape photo works best.')
                ->columns(1)
                ->schema([
                    Forms\Components\FileUpload::make('image')->image()->imageEditor()->maxSize(5120)->hiddenLabel(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')->label('')->square()->size(48),
                Tables\Columns\TextColumn::make('title')->searchable()->sortable()->weight('semibold')->description(fn (Event $record) => $record->venue),
                Tables\Columns\TextColumn::make('start_date')->label('Starts')->date('j M Y')->sortable(),
                Tables\Columns\TextColumn::make('end_date')->visibleFrom('sm')->label('Ends')->date('j M Y')->sortable()->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->state(fn (Event $record) => ! $record->end_date || $record->end_date >= Site::now()->toDateString() ? 'Upcoming' : 'Past')
                    ->color(fn (string $state) => $state === 'Upcoming' ? 'success' : 'gray'),
                Tables\Columns\TextColumn::make('attending_count')->visibleFrom('sm')
                    ->label('Attending')
                    ->counts(['registrations as attending_count' => fn ($query) => $query->where('attending', true)])
                    ->alignEnd()
                    ->sortable(),
            ])
            ->defaultSort('start_date', 'desc')
            ->filters([
                Tables\Filters\Filter::make('upcoming')->label('Upcoming only')->query(fn ($query) => $query->where(fn ($query) => $query->whereNull('end_date')->orWhereDate('end_date', '>=', Site::now()->toDateString()))),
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
            ->emptyStateIcon('heroicon-o-calendar-days')
            ->emptyStateHeading('No events yet')
            ->emptyStateDescription('Add your next event and visitors can register for it on the website.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEvents::route('/'),
            'create' => Pages\CreateEvent::route('/create'),
            'edit' => Pages\EditEvent::route('/{record}/edit'),
        ];
    }
}
