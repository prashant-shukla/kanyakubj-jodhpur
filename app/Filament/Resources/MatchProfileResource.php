<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MatchProfileResource\Pages;
use App\Models\MatchProfile;
use App\Support\Site;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Enums\MaxWidth;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class MatchProfileResource extends Resource
{
    protected static ?string $model = MatchProfile::class;

    protected static ?string $navigationIcon = 'heroicon-o-heart';

    protected static ?string $navigationGroup = 'Community';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'marriage profile';

    protected static ?string $pluralModelLabel = 'marriage profiles';

    public static function getNavigationBadge(): ?string
    {
        return (string) MatchProfile::where('status', 'pending')->orWhereHas('reports', fn ($query) => $query->whereNull('handled_at'))->count() ?: null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Waiting for approval or reported';
    }

    public static function canAccess(): bool
    {
        return Site::has('matrimonial') && parent::canAccess();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        $details = fn (MatchProfile $record) => view('filament.match-profile', ['profile' => $record]);
        $seen = Forms\Components\Hidden::make('seen');
        $fill = fn (MatchProfile $record) => ['seen' => $record->version()];

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('member')->withCount(['reports as open_reports' => fn ($reports) => $reports->whereNull('handled_at')]))
            ->columns([
                Tables\Columns\TextColumn::make('full_name')->label('Candidate')->searchable(['first_name', 'last_name'])->weight('semibold')
                    ->icon(fn (MatchProfile $record) => $record->open_reports ? 'heroicon-m-flag' : null)->iconColor('danger')
                    ->description(fn (MatchProfile $record) => ($record->gender === 'male' ? 'Groom' : 'Bride').", {$record->age}"),
                Tables\Columns\TextColumn::make('member.full_name')->label('Added by')->description(fn (MatchProfile $record) => $record->member->member_no),
                Tables\Columns\TextColumn::make('city')->visibleFrom('sm')->searchable(),
                Tables\Columns\TextColumn::make('status')->badge()->formatStateUsing(fn (string $state) => ucfirst($state))
                    ->color(fn (string $state) => ['pending' => 'warning', 'approved' => 'success', 'declined' => 'danger', 'settled' => 'info'][$state] ?? 'gray'),
                Tables\Columns\TextColumn::make('updated_at')->visibleFrom('sm')->label('Changed')->since()->sortable(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->actions([
                Tables\Actions\Action::make('approve')->icon('heroicon-m-check')->color('success')
                    ->visible(fn (MatchProfile $record) => $record->status === 'pending')
                    ->modalHeading(fn (MatchProfile $record) => "Approve {$record->full_name}?")
                    ->modalDescription('Other paid members will see this profile. The surname, birth details and mobile number stay hidden until an interest is accepted.')
                    ->modalContent($details)->modalWidth(MaxWidth::ThreeExtraLarge)->modalSubmitActionLabel('Approve')
                    ->form([$seen])->fillForm($fill)
                    ->action(fn (MatchProfile $record, array $data) => self::decide($record, 'approved', $data)),
                Tables\Actions\Action::make('decline')->label(fn (MatchProfile $record) => $record->status === 'pending' ? 'Decline' : 'Take down')->icon('heroicon-m-x-mark')->color('danger')
                    ->visible(fn (MatchProfile $record) => $record->status !== 'declined')
                    ->modalHeading(fn (MatchProfile $record) => "Hide {$record->full_name} from other members?")
                    ->modalContent($details)->modalWidth(MaxWidth::ThreeExtraLarge)
                    ->form([$seen, Forms\Components\Textarea::make('note')->label('Reason')->helperText('The family sees this and can correct the profile.')->required()->maxLength(500)->rows(2)])->fillForm($fill)
                    ->action(fn (MatchProfile $record, array $data) => self::decide($record, 'declined', $data)),
                Tables\Actions\Action::make('checked')->label('Close report')->icon('heroicon-m-flag')->color('gray')
                    ->visible(fn (MatchProfile $record) => $record->open_reports > 0)
                    ->modalHeading(fn (MatchProfile $record) => "Close the reports about {$record->full_name}?")
                    ->modalDescription('Do this when you have checked them. The profile stays as it is; use "Take down" to hide it.')
                    ->modalContent($details)->modalWidth(MaxWidth::ThreeExtraLarge)->modalSubmitActionLabel('Close reports')
                    ->action(fn (MatchProfile $record) => $record->reports()->whereNull('handled_at')->update(['handled_at' => now()]))
                    ->successNotificationTitle('Reports closed'),
                Tables\Actions\Action::make('details')->icon('heroicon-m-eye')->color('gray')
                    ->visible(fn (MatchProfile $record) => $record->status !== 'pending')
                    ->modalHeading(fn (MatchProfile $record) => $record->full_name)
                    ->modalContent($details)->modalWidth(MaxWidth::ThreeExtraLarge)->modalSubmitAction(false)->modalCancelActionLabel('Close'),
            ])
            ->emptyStateIcon('heroicon-o-heart')
            ->emptyStateHeading('No marriage profiles here')
            ->emptyStateDescription('When a paid member adds or changes a profile, it waits here until you approve it.');
    }

    private static function decide(MatchProfile $record, string $status, array $data): void
    {
        try {
            $record->decide($status, (string) ($data['seen'] ?? ''), $data['note'] ?? null);
            Notification::make()->title($status === 'approved' ? 'Profile approved' : 'Profile hidden')->success()->send();
        } catch (ValidationException $e) {
            Notification::make()->title('Nothing was changed')->body($e->getMessage())->danger()->persistent()->send();
        }
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListMatchProfiles::route('/')];
    }
}
