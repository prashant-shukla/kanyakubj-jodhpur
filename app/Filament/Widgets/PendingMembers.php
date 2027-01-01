<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\MemberResource;
use App\Models\Member;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PendingMembers extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Membership applications')
            ->query(Member::query()->where('is_active', false)->latest())
            ->paginated([5])
            ->defaultPaginationPageOption(5)
            ->columns([
                Tables\Columns\TextColumn::make('full_name')->label('Name')->weight('semibold')->description(fn (Member $record) => $record->occupation),
                Tables\Columns\TextColumn::make('mobile'),
                Tables\Columns\TextColumn::make('gotra_label')->label('Gotra'),
                Tables\Columns\TextColumn::make('created_at')->label('Applied')->since(),
            ])
            ->actions([
                Tables\Actions\Action::make('review')
                    ->icon('heroicon-m-eye')
                    ->color('gray')
                    ->url(fn (Member $record) => MemberResource::getUrl('edit', ['record' => $record])),
                Tables\Actions\Action::make('approve')
                    ->icon('heroicon-m-check')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription('Their name, photo, gotra, aspad and occupation will appear on the website. Other logged-in members also see their address, birthday and family. Mobile and blood group stay hidden until the member allows it.')
                    ->action(function (Member $record) {
                        $record->update(['is_active' => true]);
                        Notification::make()->title("{$record->full_name} approved")->success()->send();
                    }),
            ])
            ->emptyStateIcon('heroicon-o-check-circle')
            ->emptyStateHeading('No applications waiting')
            ->emptyStateDescription('New registrations from the website appear here.');
    }
}
