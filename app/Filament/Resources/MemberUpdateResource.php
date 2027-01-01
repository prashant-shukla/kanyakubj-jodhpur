<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MemberUpdateResource\Pages;
use App\Models\MemberUpdate;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Enums\MaxWidth;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class MemberUpdateResource extends Resource
{
    protected static ?string $model = MemberUpdate::class;

    protected static ?string $navigationIcon = 'heroicon-o-pencil-square';

    protected static ?string $navigationGroup = 'Community';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'profile change';

    protected static ?string $pluralModelLabel = 'profile changes';

    public static function getNavigationBadge(): ?string
    {
        return (string) MemberUpdate::pending()->count() ?: null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Waiting for approval';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        $comparison = fn (MemberUpdate $record) => view('filament.member-update', ['update' => $record]);

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('member'))
            ->columns([
                Tables\Columns\TextColumn::make('member.full_name')
                    ->label('Member')
                    ->searchable(['first_name', 'last_name', 'member_no', 'mobile'])
                    ->weight('semibold')
                    ->description(fn (MemberUpdate $record) => $record->member->member_no, position: 'above'),
                Tables\Columns\TextColumn::make('fields')->label('Wants to change')->state(fn (MemberUpdate $record) => implode(', ', $record->changedLabels()))->wrap(),
                Tables\Columns\TextColumn::make('status')->badge()->formatStateUsing(fn (string $state) => ucfirst($state))->color(fn (string $state) => ['pending' => 'warning', 'approved' => 'success'][$state] ?? 'danger'),
                Tables\Columns\TextColumn::make('created_at')->visibleFrom('sm')->label('Asked')->since()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Tables\Actions\Action::make('approve')
                    ->icon('heroicon-m-check')
                    ->color('success')
                    ->visible(fn (MemberUpdate $record) => $record->isPending())
                    ->modalHeading(fn (MemberUpdate $record) => "Approve changes for {$record->member->full_name}?")
                    ->modalContent($comparison)
                    ->modalWidth(MaxWidth::ThreeExtraLarge)
                    ->modalSubmitActionLabel('Approve changes')
                    ->action(fn (MemberUpdate $record) => self::decide(fn () => $record->approve(), 'Changes approved and saved')),
                Tables\Actions\Action::make('decline')
                    ->icon('heroicon-m-x-mark')
                    ->color('danger')
                    ->visible(fn (MemberUpdate $record) => $record->isPending())
                    ->modalHeading(fn (MemberUpdate $record) => "Decline changes for {$record->member->full_name}?")
                    ->modalContent($comparison)
                    ->modalWidth(MaxWidth::ThreeExtraLarge)
                    ->modalSubmitActionLabel('Decline changes')
                    ->form([Forms\Components\Textarea::make('note')->label('Reason')->helperText('The member sees this on their account page.')->required()->maxLength(500)->rows(2)])
                    ->action(fn (MemberUpdate $record, array $data) => self::decide(fn () => $record->decline($data['note']), 'Changes declined')),
                Tables\Actions\Action::make('details')
                    ->icon('heroicon-m-eye')
                    ->color('gray')
                    ->visible(fn (MemberUpdate $record) => ! $record->isPending())
                    ->modalHeading(fn (MemberUpdate $record) => $record->member->full_name)
                    ->modalContent($comparison)
                    ->modalWidth(MaxWidth::ThreeExtraLarge)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close'),
            ])
            ->emptyStateIcon('heroicon-o-pencil-square')
            ->emptyStateHeading('No profile changes here')
            ->emptyStateDescription('When a member asks to change their details, the request waits here until you approve it.');
    }

    private static function decide(callable $decision, string $done): void
    {
        try {
            $decision();
            Notification::make()->title($done)->success()->send();
        } catch (ValidationException $e) {
            Notification::make()->title('Nothing was changed')->body($e->getMessage())->danger()->persistent()->send();
        }
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListMemberUpdates::route('/')];
    }
}
