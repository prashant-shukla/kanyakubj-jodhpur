<?php

namespace App\Filament\Resources\BusinessResource\Pages;

use App\Filament\Resources\BusinessResource;
use App\Models\Business;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;

class ListBusinesses extends ListRecords
{
    protected static string $resource = BusinessResource::class;

    public function getTabs(): array
    {
        return [
            'pending' => Tab::make('Waiting for approval')
                ->badge(Business::where('status', 'pending')->count())
                ->modifyQueryUsing(fn ($query) => $query->where('status', 'pending')),
            'decided' => Tab::make('Decided')->modifyQueryUsing(fn ($query) => $query->where('status', '!=', 'pending')),
        ];
    }
}
