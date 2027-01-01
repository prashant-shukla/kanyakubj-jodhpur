<?php

namespace App\Filament\Resources\MemberPaymentResource\Pages;

use App\Filament\Resources\MemberPaymentResource;
use App\Models\Member;
use App\Models\MemberPayment;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageMemberPayments extends ManageRecords
{
    protected static string $resource = MemberPaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Record a fee')->modalHeading('Record a fee paid offline')->createAnother(false)
                ->using(fn (array $data) => MemberPayment::recordOffline(Member::findOrFail($data['member_id']), $data))
                ->successNotification(null)
                ->after(fn (MemberPayment $record) => MemberPaymentResource::saved($record->member->refresh())),
        ];
    }
}
