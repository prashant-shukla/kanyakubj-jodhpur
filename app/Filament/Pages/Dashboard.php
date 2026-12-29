<?php

namespace App\Filament\Pages;

use App\Filament\Resources\EventResource;
use App\Filament\Resources\GalleryResource;
use App\Support\Site;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-home';

    public function getHeading(): string
    {
        return 'नमस्ते, '.auth()->user()->name;
    }

    public function getSubheading(): string
    {
        return Site::now()->format('l, j F Y');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('site')->label('View website')->icon('heroicon-m-arrow-top-right-on-square')->color('gray')->url(url('/'), shouldOpenInNewTab: true),
            Action::make('photos')->label('Add photos')->icon('heroicon-m-photo')->color('gray')->url(GalleryResource::getUrl('create')),
            Action::make('event')->label('Add event')->icon('heroicon-m-plus')->url(EventResource::getUrl('create')),
        ];
    }
}
