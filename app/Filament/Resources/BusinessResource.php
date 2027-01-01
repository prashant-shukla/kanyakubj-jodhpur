<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BusinessResource\Pages;
use App\Models\Business;
use App\Support\Site;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Enums\MaxWidth;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class BusinessResource extends Resource
{
    protected static ?string $model = Business::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?string $navigationGroup = 'Community';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'business';

    protected static ?string $pluralModelLabel = 'businesses';

    public static function getNavigationBadge(): ?string
    {
        return (string) Business::where('status', 'pending')->count() ?: null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Waiting for approval';
    }

    public static function canAccess(): bool
    {
        return Site::has('business') && parent::canAccess();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        $details = fn (Business $record) => view('filament.business', ['business' => $record]);
        $seen = Forms\Components\Hidden::make('seen');
        $fill = fn (Business $record) => ['seen' => $record->version()];

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('member'))
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Business')->searchable()->weight('semibold')
                    ->description(fn (Business $record) => Site::label(Business::CATEGORIES[$record->category] ?? null)),
                Tables\Columns\TextColumn::make('member.full_name')->label('Added by')->description(fn (Business $record) => $record->member->member_no),
                Tables\Columns\TextColumn::make('city')->visibleFrom('sm')->searchable(),
                Tables\Columns\TextColumn::make('status')->badge()->formatStateUsing(fn (string $state) => ucfirst($state))
                    ->color(fn (string $state) => ['pending' => 'warning', 'approved' => 'success', 'declined' => 'danger'][$state] ?? 'gray'),
                Tables\Columns\TextColumn::make('updated_at')->visibleFrom('sm')->label('Changed')->since()->sortable(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->actions([
                Tables\Actions\Action::make('approve')->icon('heroicon-m-check')->color('success')
                    ->visible(fn (Business $record) => $record->status === 'pending')
                    ->modalHeading(fn (Business $record) => "Approve {$record->name}?")
                    ->modalDescription('Everyone will see this listing on the website, including its phone number.')
                    ->modalContent($details)->modalWidth(MaxWidth::ThreeExtraLarge)->modalSubmitActionLabel('Approve')
                    ->form([$seen])->fillForm($fill)
                    ->action(fn (Business $record, array $data) => self::decide($record, 'approved', $data)),
                Tables\Actions\Action::make('decline')->label(fn (Business $record) => $record->status === 'pending' ? 'Decline' : 'Take down')->icon('heroicon-m-x-mark')->color('danger')
                    ->visible(fn (Business $record) => $record->status !== 'declined')
                    ->modalHeading(fn (Business $record) => "Hide {$record->name} from the website?")
                    ->modalContent($details)->modalWidth(MaxWidth::ThreeExtraLarge)
                    ->form([$seen, Forms\Components\Textarea::make('note')->label('Reason')->helperText('The member sees this and can correct the listing.')->required()->maxLength(500)->rows(2)])->fillForm($fill)
                    ->action(fn (Business $record, array $data) => self::decide($record, 'declined', $data)),
                Tables\Actions\Action::make('details')->icon('heroicon-m-eye')->color('gray')
                    ->visible(fn (Business $record) => $record->status !== 'pending')
                    ->modalHeading(fn (Business $record) => $record->name)
                    ->modalContent($details)->modalWidth(MaxWidth::ThreeExtraLarge)->modalSubmitAction(false)->modalCancelActionLabel('Close'),
            ])
            ->emptyStateIcon('heroicon-o-building-storefront')
            ->emptyStateHeading('No businesses here')
            ->emptyStateDescription('When a paid member adds or changes a business, it waits here until you approve it.');
    }

    private static function decide(Business $record, string $status, array $data): void
    {
        try {
            $record->decide($status, (string) ($data['seen'] ?? ''), $data['note'] ?? null);
            Notification::make()->title($status === 'approved' ? 'Business approved' : 'Business hidden')->success()->send();
        } catch (ValidationException $e) {
            Notification::make()->title('Nothing was changed')->body($e->getMessage())->danger()->persistent()->send();
        }
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListBusinesses::route('/')];
    }
}
