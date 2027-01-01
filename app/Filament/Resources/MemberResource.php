<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MemberResource\Pages;
use App\Models\Member;
use App\Models\MemberPayment;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class MemberResource extends Resource
{
    protected static ?string $model = Member::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'Community';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'member';

    protected static ?string $pluralModelLabel = 'members';

    protected static ?string $recordTitleAttribute = 'first_name';

    public static function getNavigationBadge(): ?string
    {
        return (string) Member::where('is_active', false)->count() ?: null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Waiting for approval';
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Status')
                ->columns(1)
                ->schema([
                    Forms\Components\Placeholder::make('member_no')->label('Member ID')->content(fn (?Member $record) => $record?->member_no)->hiddenOn('create'),
                    Forms\Components\Toggle::make('is_active')->label('Approved')->helperText('The public website shows only name, photo, gotra, aspad and occupation. Other approved members also see address, birthday and family after logging in; mobile and blood group only if this member allows it.'),
                ]),
            Forms\Components\Section::make('मुखिया / Head of family')
                ->columns(2)
                ->schema([
                    Forms\Components\FileUpload::make('avatar')->label('प्रोफाइल फोटो / Profile Photo')->directory('uploads/profile_images')->image()->avatar()->imageEditor()->maxSize(2048)->columnSpanFull(),
                    Forms\Components\TextInput::make('first_name')->label('प्रथम नाम / First Name')->required()->maxLength(255),
                    Forms\Components\TextInput::make('last_name')->label('उपनाम / Last Name')->required()->maxLength(255),
                    Forms\Components\DatePicker::make('dob')->label('जन्मतिथि / Date of Birth')->maxDate(today())->required(),
                    Forms\Components\TextInput::make('father_name')->label('पिता का नाम / Father\'s Name')->maxLength(255),
                    Forms\Components\Select::make('gotra')->label('गोत्र / Gotra')->options(Member::GOTRAS)->searchable()->required(),
                    Forms\Components\TextInput::make('aspad')->label('अस्पद / Aspad')->maxLength(255),
                    Forms\Components\Select::make('blood_group')->label('ब्लड ग्रुप / Blood Group')->options(Member::BLOOD_GROUPS),
                    Forms\Components\TextInput::make('occupation')->label('व्यवसाय / Occupation')->maxLength(255),
                ]),
            Forms\Components\Section::make('संपर्क / Contact')
                ->columns(3)
                ->schema([
                    Forms\Components\TextInput::make('mobile')->label('मोबाइल नंबर / Mobile')->tel()->required()->regex('/^[6-9]\d{9}$/')->validationMessages(['regex' => 'Enter a 10-digit mobile number.'])->helperText('10 digits. The member logs in with this number.')->unique(ignoreRecord: true),
                    Forms\Components\TextInput::make('email')->label('ईमेल / Email')->email()->rule('email:rfc,filter')->maxLength(255)
                        ->helperText(fn (?Member $record) => $record?->email_verified_at ? 'Confirmed by the member. A new address must be confirmed again.' : 'Used for alerts. The member gets a link to confirm it first.'),
                    Forms\Components\TextInput::make('resident_phone')->label('फोन (निवास) / Resident Phone')->tel()->maxLength(20),
                    Forms\Components\TextInput::make('office_phone')->label('फोन (कार्यालय) / Office Phone')->tel()->maxLength(20),
                    Forms\Components\Textarea::make('residential_address')->label('निवास पता / Residential Address')->rows(3)->columnSpanFull(),
                    Forms\Components\Textarea::make('office_address')->label('कार्यालय पता / Office Address')->rows(3)->columnSpanFull(),
                ]),
            Forms\Components\Section::make('परिवार / Family')
                ->columns(1)
                ->schema([
                    Forms\Components\Repeater::make('other_members')
                        ->hiddenLabel()
                        ->addActionLabel('अधिक सदस्य जोड़ें / Add family member')
                        ->itemLabel(fn (array $state): ?string => $state['full_name'] ?? null)
                        ->defaultItems(0)
                        ->collapsible()
                        ->collapsed(fn (string $operation) => $operation === 'edit')
                        ->columns(3)
                        ->schema([
                            Forms\Components\TextInput::make('full_name')->label('पूरा नाम / Full Name')->required(),
                            Forms\Components\Select::make('relation')->label('संबंध / Relation with Head')->options(Member::RELATIONS)->required(),
                            Forms\Components\Select::make('maritial_status')->label('वैवाहिक स्थिति / Marital Status')->options(Member::MARITAL_STATUSES)->required(),
                            Forms\Components\DatePicker::make('dob')->label('जन्मतिथि / Date of Birth'),
                            Forms\Components\TextInput::make('education_qualification')->label('शिक्षा / Education'),
                            Forms\Components\TextInput::make('occupation')->label('व्यवसाय / Occupation'),
                            Forms\Components\Select::make('blood_group')->label('ब्लड ग्रुप / Blood Group')->options(Member::BLOOD_GROUPS),
                            Forms\Components\Textarea::make('other')->label('अन्य विवरण / Other Details')->rows(2)->columnSpan(2),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('avatar')
                    ->label('')
                    ->circular()
                    ->size(44)
                    ->defaultImageUrl(fn (Member $record) => 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 44 44"><rect width="44" height="44" fill="#f6e3dc"/><text x="22" y="29" text-anchor="middle" font-size="18" fill="#8c1d18" font-family="sans-serif">'.e(grapheme_substr($record->first_name, 0, 1)).'</text></svg>')),
                Tables\Columns\TextColumn::make('full_name')
                    ->label('Name')
                    ->searchable(['first_name', 'last_name', 'member_no'])
                    ->sortable(['first_name', 'last_name'])
                    ->weight('semibold')
                    ->description(fn (Member $record) => $record->member_no, position: 'above')
                    ->description(fn (Member $record) => $record->occupation),
                Tables\Columns\TextColumn::make('mobile')->searchable()->copyable()->copyMessage('Number copied'),
                Tables\Columns\TextColumn::make('gotra_label')->visibleFrom('2xl')->label('Gotra')->sortable(['gotra']),
                Tables\Columns\TextColumn::make('family_count')->visibleFrom('2xl')->label('Family')->state(fn (Member $record) => count($record->other_members ?? []))->alignEnd(),
                Tables\Columns\TextColumn::make('created_at')->visibleFrom('sm')->label('Applied')->since()->sortable(),
                Tables\Columns\TextColumn::make('membership')->visibleFrom('sm')->badge()->color(fn (string $state) => $state === 'Not paid' ? 'gray' : 'success')
                    ->state(fn (Member $record) => ! $record->hasPaidMembership() ? 'Not paid' : ($record->membership_plan === 'lifetime' ? 'Lifetime' : 'Until '.Carbon::parse($record->membership_until)->format('j M Y'))),
                Tables\Columns\ToggleColumn::make('is_active')->label('Approved'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('gotra')->options(Member::GOTRAS)->searchable(),
                Tables\Filters\TernaryFilter::make('paid')->label('Membership fee')->placeholder('All')->trueLabel('Paid')->falseLabel('Not paid')->queries(
                    true: fn ($query) => $query->paid(),
                    false: fn ($query) => $query->whereNotIn('id', Member::paid()->select('id')),
                ),
                Tables\Filters\SelectFilter::make('blood_group')->options(Member::BLOOD_GROUPS),
            ])
            ->actions([
                Tables\Actions\Action::make('recordFee')
                    ->label('Record fee')
                    ->icon('heroicon-m-banknotes')
                    ->color('success')
                    ->visible(fn (Member $record) => $record->membership_plan !== 'lifetime')
                    ->modalHeading(fn (Member $record) => "Record a fee from {$record->full_name}")
                    ->modalDescription(fn (Member $record) => 'For cash, UPI or bank transfer. '.($record->hasPaidMembership() ? 'Now: annual member until '.Carbon::parse($record->membership_until)->format('j M Y').'.' : 'The member is marked as paid at once.'))
                    ->modalSubmitActionLabel('Save and mark as paid')
                    ->form(fn (Member $record) => [Forms\Components\Grid::make(2)->schema(MemberPaymentResource::feeFields(fn () => $record))])
                    ->action(function (Member $record, array $data) {
                        MemberPayment::recordOffline($record, $data);
                        MemberPaymentResource::saved($record->refresh());
                    }),
                Tables\Actions\EditAction::make()->iconButton()->tooltip('Edit'),
                Tables\Actions\Action::make('resetPassword')
                    ->label('Reset password')
                    ->icon('heroicon-m-key')
                    ->iconButton()
                    ->tooltip('Reset password to date of birth')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading(fn (Member $record) => "Reset password for {$record->full_name}?")
                    ->modalDescription('The password goes back to their date of birth (DDMMYYYY). They are logged out everywhere and must choose a new password at the next login.')
                    ->action(function (Member $record) {
                        $record->update(['password' => null]);
                        Notification::make()->title("Password reset for {$record->full_name}")->body('They can log in with their date of birth as DDMMYYYY.')->success()->send();
                    }),
                Tables\Actions\DeleteAction::make()->iconButton(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-users')
            ->emptyStateHeading('No members here')
            ->emptyStateDescription('Applications from the website registration form arrive here for approval.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMembers::route('/'),
            'create' => Pages\CreateMember::route('/create'),
            'edit' => Pages\EditMember::route('/{record}/edit'),
        ];
    }
}
