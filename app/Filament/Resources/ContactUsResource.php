<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ContactUsResource\Pages;
use App\Models\ContactUs;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ContactUsResource extends Resource
{
    protected static ?string $model = ContactUs::class;

    protected static ?string $navigationIcon = 'heroicon-o-inbox';

    protected static ?string $navigationGroup = 'Inbox';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'message';

    protected static ?string $pluralModelLabel = 'messages';

    protected static ?string $recordTitleAttribute = 'subject';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Message')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('fullname')->label('From'),
                    Forms\Components\TextInput::make('email'),
                    Forms\Components\TextInput::make('phone_number')->label('Phone'),
                    Forms\Components\TextInput::make('subject'),
                    Forms\Components\Textarea::make('message')->rows(8)->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('fullname')->label('From')->searchable()->sortable()->weight('semibold')->description(fn (ContactUs $record) => $record->email),
                Tables\Columns\TextColumn::make('subject')->searchable(['subject', 'message'])->description(fn (ContactUs $record) => str($record->message)->limit(80))->wrap(),
                Tables\Columns\TextColumn::make('phone_number')->label('Phone')->placeholder('Not given')->copyable(),
                Tables\Columns\TextColumn::make('created_at')->label('Received')->since()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('reply')->icon('heroicon-m-arrow-uturn-left')->url(fn (ContactUs $record) => 'mailto:'.$record->email.'?subject='.rawurlencode('Re: '.$record->subject)),
                Tables\Actions\DeleteAction::make()->iconButton(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-inbox')
            ->emptyStateHeading('Inbox is empty')
            ->emptyStateDescription('Messages from the Contact page arrive here.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListContactUs::route('/'),
        ];
    }
}
