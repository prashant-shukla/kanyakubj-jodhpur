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
            'reported' => Tab::make('Reported')
                ->badge(MatchProfile::whereHas('reports', fn ($query) => $query->whereNull('handled_at'))->count() ?: null)->badgeColor('danger')
                ->modifyQueryUsing(fn ($query) => $query->whereHas('reports', fn ($reports) => $reports->whereNull('handled_at'))),
            'decided' => Tab::make('Decided')->modifyQueryUsing(fn ($query) => $query->where('status', '!=', 'pending')),
        ];
    }
}
