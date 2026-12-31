<?php

namespace App\Filament\Resources\AchieverResource\Pages;

use App\Filament\Resources\AchieverResource;
use App\Models\Achiever;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;

class ListAchievers extends ListRecords
{
    protected static string $resource = AchieverResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All'),
            'pending' => Tab::make('Waiting for approval')
                ->badge(Achiever::where('is_approved', false)->count())
                ->modifyQueryUsing(fn ($query) => $query->where('is_approved', false)),
            'approved' => Tab::make('Approved')
                ->modifyQueryUsing(fn ($query) => $query->where('is_approved', true)),
        ];
    }
}
