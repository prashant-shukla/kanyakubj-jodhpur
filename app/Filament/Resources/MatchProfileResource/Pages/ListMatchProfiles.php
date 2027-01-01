<?php

namespace App\Filament\Resources\MatchProfileResource\Pages;

use App\Filament\Resources\MatchProfileResource;
use App\Models\MatchProfile;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;

class ListMatchProfiles extends ListRecords
{
    protected static string $resource = MatchProfileResource::class;

    public function getTabs(): array
    {
        return [
            'pending' => Tab::make('Waiting for approval')
                ->badge(MatchProfile::where('status', 'pending')->count())
                ->modifyQueryUsing(fn ($query) => $query->where('status', 'pending')),
            'decided' => Tab::make('Decided')->modifyQueryUsing(fn ($query) => $query->where('status', '!=', 'pending')),
        ];
    }
}
