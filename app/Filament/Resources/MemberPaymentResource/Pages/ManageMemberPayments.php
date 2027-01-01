<?php

namespace App\Filament\Resources\MemberPaymentResource\Pages;

use App\Filament\Resources\MemberPaymentResource;
use App\Models\MemberPayment;
use Carbon\Carbon;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageMemberPayments extends ManageRecords
{
    protected static string $resource = MemberPaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Record a fee')->modalHeading('Record a fee paid offline')->createAnother(false)
                ->mutateFormDataUsing(fn (array $data) => [
                    ...$data,
                    'status' => 'paid',
                    // Noon in India, so the day stays the same in every time zone.
                    'paid_at' => Carbon::parse(substr($data['paid_at'], 0, 10).' 12:00', config('samaj.timezone'))->utc(),
                ])
                ->after(fn (MemberPayment $record) => $record->member->refreshMembership()),
        ];
    }
}
