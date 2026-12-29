<?php

namespace App\Filament\Resources\TributeResource\Pages;

use App\Filament\Resources\TributeResource;
use App\Models\Tribute;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;

class ListTributes extends ListRecords
{
    protected static string $resource = TributeResource::class;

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
                ->badge(Tribute::where('is_approved', false)->count())
                ->modifyQueryUsing(fn ($query) => $query->where('is_approved', false)),
            'approved' => Tab::make('Approved')
                ->modifyQueryUsing(fn ($query) => $query->where('is_approved', true)),
        ];
    }
}
