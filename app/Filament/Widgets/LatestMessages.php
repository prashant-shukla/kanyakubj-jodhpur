<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ContactUsResource;
use App\Models\ContactUs;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestMessages extends TableWidget
{
    protected static ?int $sort = 4;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Latest messages')
            ->query(ContactUs::query()->latest()->limit(5))
            ->paginated(false)
            ->recordUrl(fn () => ContactUsResource::getUrl())
            ->columns([
                Tables\Columns\TextColumn::make('subject')->weight('semibold')->description(fn (ContactUs $record) => $record->fullname)->wrap(),
                Tables\Columns\TextColumn::make('created_at')->label('Received')->since()->alignEnd(),
            ])
            ->emptyStateIcon('heroicon-o-inbox')
            ->emptyStateHeading('Inbox is empty');
    }
}
