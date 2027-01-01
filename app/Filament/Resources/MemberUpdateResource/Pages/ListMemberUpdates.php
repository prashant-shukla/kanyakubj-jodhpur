<?php

namespace App\Filament\Resources\MemberUpdateResource\Pages;

use App\Filament\Resources\MemberUpdateResource;
use App\Models\MemberUpdate;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;

class ListMemberUpdates extends ListRecords
{
    protected static string $resource = MemberUpdateResource::class;

    public function getTabs(): array
    {
        return [
            'pending' => Tab::make('Waiting for approval')
                ->badge(MemberUpdate::pending()->count())
                ->modifyQueryUsing(fn ($query) => $query->pending()),
            'decided' => Tab::make('Decided')
                ->modifyQueryUsing(fn ($query) => $query->where('status', '!=', 'pending')),
        ];
    }
}
