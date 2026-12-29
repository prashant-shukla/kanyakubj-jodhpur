<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\EventResource;
use App\Models\Event;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class UpcomingEvents extends TableWidget
{
    protected static ?int $sort = 3;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Upcoming events')
            ->query(Event::upcoming()->withCount(['registrations as attending_count' => fn ($query) => $query->where('attending', true)]))
            ->paginated(false)
            ->recordUrl(fn (Event $record) => EventResource::getUrl('edit', ['record' => $record]))
            ->columns([
                Tables\Columns\TextColumn::make('title')->weight('semibold')->description(fn (Event $record) => $record->venue)->wrap(),
                Tables\Columns\TextColumn::make('start_date')->label('Date')->date('j M'),
                Tables\Columns\TextColumn::make('attending_count')->label('Attending')->alignEnd(),
            ])
            ->emptyStateIcon('heroicon-o-calendar-days')
            ->emptyStateHeading('No upcoming events')
            ->emptyStateActions([
                Tables\Actions\Action::make('create')->label('Add event')->url(EventResource::getUrl('create')),
            ]);
    }
}
