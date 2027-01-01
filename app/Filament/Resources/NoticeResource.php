<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NoticeResource\Pages;
use App\Models\Notice;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class NoticeResource extends Resource
{
    protected static ?string $model = Notice::class;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $navigationGroup = 'Community';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'notice';

    protected static ?string $pluralModelLabel = 'member notices';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Notice')
                ->description('Approved members see this on their account page after they log in. It is not shown to other visitors.')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('title')->required()->maxLength(255)->columnSpanFull(),
                    Forms\Components\Textarea::make('body')->label('Message')->rows(4)->maxLength(2000)->columnSpanFull(),
                    Forms\Components\DatePicker::make('show_until')->label('Show until')->helperText('Leave empty to show it until you switch it off.'),
                    Forms\Components\Toggle::make('is_active')->label('Show to members')->default(true)->inline(false),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')->searchable()->wrap()->weight('semibold')->description(fn (Notice $record) => str($record->body)->limit(80)),
                Tables\Columns\TextColumn::make('show_until')->date('j M Y')->placeholder('No end date')->sortable(),
                Tables\Columns\TextColumn::make('created_at')->visibleFrom('sm')->label('Added')->since()->sortable(),
                Tables\Columns\ToggleColumn::make('is_active')->label('Shown'),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()->iconButton(),
            ])
            ->emptyStateIcon('heroicon-o-megaphone')
            ->emptyStateHeading('No notices yet')
            ->emptyStateDescription('Write one to tell all approved members about a meeting, a deadline or good news.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListNotices::route('/'),
            'create' => Pages\CreateNotice::route('/create'),
            'edit' => Pages\EditNotice::route('/{record}/edit'),
        ];
    }
}
