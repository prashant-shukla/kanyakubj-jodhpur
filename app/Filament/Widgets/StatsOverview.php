<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ContactUsResource;
use App\Filament\Resources\EventRegistrationResource;
use App\Filament\Resources\EventResource;
use App\Filament\Resources\MemberResource;
use App\Models\ContactUs;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Member;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static ?string $pollingInterval = null;

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $pending = Member::where('is_active', false)->count();
        $next = Event::upcoming()->first();

        return [
            Stat::make('Waiting for approval', $pending)
                ->description($pending ? 'Review applications' : 'All caught up')
                ->color($pending ? 'warning' : 'success')
                ->url(MemberResource::getUrl('index', ['activeTab' => 'pending'])),
            Stat::make('Approved members', Member::where('is_active', true)->count())
                ->description('Families in the directory')
                ->url(MemberResource::getUrl('index', ['activeTab' => 'approved'])),
            Stat::make('Attending the next event', $next ? EventRegistration::where('event_id', $next->id)->where('attending', true)->count() : 0)
                ->description($next ? $next->title : 'No event scheduled')
                ->url($next ? EventRegistrationResource::getUrl('index', ['tableFilters' => ['event' => ['value' => $next->id]]]) : EventResource::getUrl('create')),
            Stat::make('Messages, last 30 days', ContactUs::where('created_at', '>=', now()->subDays(30))->count())
                ->description('Open inbox')
                ->url(ContactUsResource::getUrl()),
        ];
    }
}
