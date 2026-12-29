<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TributeResource\Pages;
use App\Models\Tribute;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TributeResource extends Resource
{
    protected static ?string $model = Tribute::class;

    protected static ?string $navigationIcon = 'heroicon-o-heart';

    protected static ?string $navigationGroup = 'Community';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'tribute';

    protected static ?string $pluralModelLabel = 'tributes';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationBadge(): ?string
    {
        return (string) Tribute::where('is_approved', false)->count() ?: null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Waiting for approval';
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Tribute')
                ->columns(2)
                ->schema([
                    Forms\Components\FileUpload::make('image')->label('Photo')->image()->directory('tributes')->avatar()->imageEditor()->maxSize(2048)->columnSpanFull(),
                    Forms\Components\TextInput::make('name')->required()->maxLength(255)->columnSpanFull(),
                    Forms\Components\DatePicker::make('d_o_b')->label('Date of birth')->maxDate(today()),
                    Forms\Components\DatePicker::make('d_o_d')->label('Date of passing')->maxDate(today())->afterOrEqual('d_o_b')->required(),
                    Forms\Components\Textarea::make('description')->rows(4)->required()->maxLength(1000)->columnSpanFull(),
                    Forms\Components\Toggle::make('is_approved')->label('Approved')->helperText('Only approved tributes are shown on the website.')->default(true)->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')->label('')->circular()->size(44),
                Tables\Columns\TextColumn::make('name')->searchable()->sortable()->weight('semibold')->description(fn (Tribute $record) => str($record->description)->limit(70)),
                Tables\Columns\TextColumn::make('d_o_b')->visibleFrom('sm')->label('Born')->date('j M Y')->placeholder('Unknown')->sortable(),
                Tables\Columns\TextColumn::make('d_o_d')->label('Passed')->date('j M Y')->sortable(),
                Tables\Columns\TextColumn::make('created_at')->visibleFrom('sm')->label('Submitted')->since()->sortable(),
                Tables\Columns\ToggleColumn::make('is_approved')->label('Approved'),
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
            ->emptyStateIcon('heroicon-o-heart')
            ->emptyStateHeading('No tributes yet')
            ->emptyStateDescription('Tributes sent from the website wait here until you approve them.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTributes::route('/'),
            'create' => Pages\CreateTribute::route('/create'),
            'edit' => Pages\EditTribute::route('/{record}/edit'),
        ];
    }
}
