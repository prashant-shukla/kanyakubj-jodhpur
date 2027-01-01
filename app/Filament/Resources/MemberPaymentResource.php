<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MemberPaymentResource\Pages;
use App\Models\Member;
use App\Models\MemberPayment;
use App\Support\Cashfree;
use App\Support\Site;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class MemberPaymentResource extends Resource
{
    protected static ?string $model = MemberPayment::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'Community';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'membership fee';

    protected static ?string $pluralModelLabel = 'membership fees';

    /** For fees paid in cash, by QR code or by bank transfer. Online fees arrive by themselves. */
    public static function form(Form $form): Form
    {
        return $form->columns(2)->schema([
            Forms\Components\Select::make('member_id')->label('Member')->required()->columnSpanFull()->searchable()->live()
                ->getSearchResultsUsing(fn (string $search) => Member::query()
                    ->where(fn ($query) => $query->where('first_name', 'like', "%$search%")->orWhere('last_name', 'like', "%$search%")->orWhere('member_no', 'like', "%$search%")->orWhere('mobile', 'like', "%$search%"))
                    ->limit(20)->get()->mapWithKeys(fn (Member $member) => [$member->id => "{$member->full_name} ({$member->member_no})".($member->is_active ? '' : ', waiting for approval')]))
                ->getOptionLabelUsing(fn ($value) => Member::find($value)?->full_name)
                ->rule(fn () => fn ($attribute, $value, $fail) => Member::find($value)?->membership_plan === 'lifetime' ? $fail('This person is already a lifetime member.') : null),
            ...self::feeFields(fn (Forms\Get $get) => Member::find($get('member_id'))),
        ]);
    }

    /** Also used by the button in the members list. $member finds the person the fee is for. */
    public static function feeFields(\Closure $member): array
    {
        return [
            Forms\Components\Select::make('plan')->options(MemberPayment::PLANS)->required()->live()
                ->afterStateUpdated(fn ($state, Forms\Set $set) => $set('amount', $state ? Site::fee($state) : null)),
            Forms\Components\TextInput::make('amount')->numeric()->minValue(1)->maxValue(999999)->prefix('₹')->required(),
            Forms\Components\Select::make('method')->label('Paid by')->options(array_diff_key(MemberPayment::METHODS, ['cashfree' => 1]))->default('cash')->required(),
            Forms\Components\DatePicker::make('paid_at')->label('Paid on')->default(fn () => Site::now()->toDateString())->maxDate(fn () => Site::now()->toDateString())->required()
                ->helperText('An annual membership runs for one year from this day, or from the end of the current one.'),
            Forms\Components\TextInput::make('reference')->label('Receipt or transaction number')->maxLength(255)->columnSpanFull(),
            Forms\Components\Toggle::make('approve')->label('Also approve this member')->default(true)->columnSpanFull()
                ->helperText('Still waiting for approval. Paid features open only for approved members.')
                ->visible(fn (Forms\Get $get) => $member($get)?->is_active === false),
        ];
    }

    public static function saved(Member $member): void
    {
        $paid = $member->isPaidMember();
        $state = match (true) {
            ! $member->hasPaidMembership() => 'This fee covers a year that is already over, so the membership is not active.',
            ! $member->is_active => 'The fee counts, but paid features open only after you approve this member.',
            $member->membership_plan === 'lifetime' => 'Lifetime member.',
            default => 'Annual member until '.Carbon::parse($member->membership_until)->format('j M Y').'.',
        };
        Notification::make()->title("Fee recorded for {$member->full_name}")->body($state)->status($paid ? 'success' : 'warning')->send();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('payer')->label('Member')->searchable()->wrap()->weight('semibold')->description(fn (MemberPayment $record) => $record->order_id),
                Tables\Columns\TextColumn::make('plan')->formatStateUsing(fn (string $state) => MemberPayment::PLANS[$state] ?? $state),
                Tables\Columns\TextColumn::make('amount')->money('INR')->sortable(),
                Tables\Columns\TextColumn::make('method')->visibleFrom('sm')->formatStateUsing(fn (string $state) => MemberPayment::METHODS[$state] ?? $state),
                Tables\Columns\TextColumn::make('status')->badge()->formatStateUsing(fn (string $state) => ucfirst($state))
                    ->color(fn (string $state) => ['paid' => 'success', 'pending' => 'warning', 'failed' => 'danger'][$state] ?? 'gray'),
                Tables\Columns\TextColumn::make('created_at')->visibleFrom('sm')->label('Date')->state(fn (MemberPayment $record) => $record->paid_at ?? $record->created_at)->dateTime('j M Y', config('samaj.timezone'))->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(['paid' => 'Paid', 'pending' => 'Pending', 'expired' => 'Expired', 'failed' => 'Failed', 'refunded' => 'Refunded']),
                Tables\Filters\SelectFilter::make('plan')->options(MemberPayment::PLANS),
            ])
            ->actions([
                Tables\Actions\Action::make('check')->label('Check with Cashfree')->icon('heroicon-m-arrow-path')->color('gray')
                    ->visible(fn (MemberPayment $record) => $record->method === 'cashfree' && in_array($record->status, ['pending', 'expired', 'failed'], true) && Cashfree::configured())
                    ->action(function (MemberPayment $record) {
                        try {
                            $record->sync();
                            Notification::make()->title('Status: '.ucfirst($record->status))->success()->send();
                        } catch (\Throwable $e) {
                            report($e);
                            Notification::make()->title('Cashfree could not be asked just now')->danger()->send();
                        }
                    }),
                Tables\Actions\Action::make('refunded')->label('Mark refunded')->icon('heroicon-m-arrow-uturn-left')->color('danger')->requiresConfirmation()
                    ->modalDescription('This sends no money. Return the fee first (for online fees, in the Cashfree dashboard). The membership this fee paid for ends at once.')
                    ->visible(fn (MemberPayment $record) => $record->isPaid())
                    ->action(function (MemberPayment $record) {
                        $record->update(['status' => 'refunded']);
                        $record->member?->refreshMembership();
                    }),
            ])
            ->emptyStateIcon('heroicon-o-banknotes')
            ->emptyStateHeading('No fees yet')
            ->emptyStateDescription('Online fees appear here by themselves. Use "Record a fee" for cash, QR code or bank transfers.');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageMemberPayments::route('/')];
    }
}
