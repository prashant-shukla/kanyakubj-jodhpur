<?php

namespace App\Livewire;

use App\Models\Member;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class MemberForm extends Component implements HasForms
{
    use InteractsWithForms;

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        return $form
            ->statePath('data')
            ->schema([
                Wizard::make([
                    Wizard\Step::make('head')
                        ->label('मुखिया की जानकारी / Head Member')
                        ->description('अपनी जानकारी भरें')
                        ->icon('heroicon-o-user')
                        ->completedIcon('heroicon-m-check')
                        ->columns(['sm' => 2])
                        ->schema($this->headFields()),
                    Wizard\Step::make('family')
                        ->label('सदस्यों की जानकारी / Members')
                        ->description('परिवार के सदस्यों को जोड़ें')
                        ->icon('heroicon-o-user-group')
                        ->completedIcon('heroicon-m-check')
                        ->schema([$this->familyRepeater()]),
                ])
                    ->nextAction(fn (Action $action) => $action->label('आगे / Next')->color('primary')->size('lg'))
                    ->previousAction(fn (Action $action) => $action->label('पीछे / Back')->size('lg'))
                    ->submitAction(new HtmlString(
                        '<button type="submit" class="btn" wire:loading.attr="disabled" wire:target="submit">आवेदन जमा करें / Submit</button>'
                    )),
            ]);
    }

    protected function headFields(): array
    {
        return [
            FileUpload::make('avatar')
                ->label('प्रोफाइल फोटो / Profile Photo')
                ->helperText('JPG, PNG या WebP, अधिकतम 2 MB')
                ->disk('public')
                ->directory('uploads/profile_images')
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->maxSize(2048)
                ->columnSpanFull(),
            TextInput::make('first_name')->label('प्रथम नाम / First Name')->required()->maxLength(255),
            TextInput::make('last_name')->label('उपनाम / Last Name')->required()->maxLength(255),
            DatePicker::make('dob')->label('जन्मतिथि / Date of Birth')->required()->maxDate(today()),
            TextInput::make('father_name')->label('पिता का नाम / Father\'s Name')->maxLength(255),
            TextInput::make('mobile')
                ->label('मोबाइल नंबर / Mobile')
                ->tel()
                ->required()
                ->maxLength(20)
                ->unique(Member::class, 'mobile'),
            TextInput::make('occupation')->label('व्यवसाय / Occupation')->maxLength(255),
            Select::make('gotra')->label('गोत्र / Gotra')->options(Member::GOTRAS)->required(),
            TextInput::make('aspad')->label('अस्पद / Aspad')->maxLength(255),
            Select::make('blood_group')->label('ब्लड ग्रुप / Blood Group')->options(Member::BLOOD_GROUPS),
            TextInput::make('resident_phone')->label('फोन नंबर (निवास) / Resident Phone')->tel()->maxLength(20),
            Textarea::make('residential_address')->label('निवास पता / Residential Address')->rows(3)->maxLength(255),
            Textarea::make('office_address')->label('कार्यालय पता / Office Address')->rows(3)->maxLength(255),
            TextInput::make('office_phone')->label('फोन नंबर (कार्यालय) / Office Phone')->tel()->maxLength(20),
        ];
    }

    protected function familyRepeater(): Repeater
    {
        return Repeater::make('other_members')
            ->label('सदस्य विवरण / Member Details')
            ->addActionLabel('अधिक सदस्य जोड़ें / Add more members')
            ->itemLabel(fn (array $state): ?string => $state['full_name'] ?? null)
            ->defaultItems(0)
            ->maxItems(30)
            ->collapsible()
            ->columns(['sm' => 2])
            ->schema([
                TextInput::make('full_name')->label('पूरा नाम / Full Name')->required()->maxLength(255)->live(onBlur: true),
                Select::make('relation')->label('मुखिया से संबंध / Relation with Head')->options(Member::RELATIONS)->required(),
                Select::make('maritial_status')->label('वैवाहिक स्थिति / Marital Status')->options(Member::MARITAL_STATUSES)->required(),
                DatePicker::make('dob')->label('जन्मतिथि / Date of Birth')->maxDate(today()),
                TextInput::make('education_qualification')->label('शैक्षणिक योग्यता / Education')->maxLength(255),
                TextInput::make('occupation')->label('व्यवसाय / Occupation')->maxLength(255),
                Select::make('blood_group')->label('ब्लड ग्रुप / Blood Group')->options(Member::BLOOD_GROUPS),
                Textarea::make('other')->label('अन्य विवरण / Other Details')->rows(2)->maxLength(500),
            ]);
    }

    public function submit()
    {
        $data = $this->form->getState();

        $alreadyRegistered = Member::where('first_name', $data['first_name'])
            ->where('last_name', $data['last_name'])
            ->whereDate('dob', $data['dob'])
            ->exists();

        if ($alreadyRegistered) {
            throw ValidationException::withMessages([
                'data.first_name' => 'आप पहले से पंजीकृत लगते हैं: इसी नाम और जन्मतिथि का एक सदस्य मौजूद है। कृपया व्यवस्थापक से संपर्क करें।',
            ]);
        }

        // is_active stays false until an admin approves the application.
        Member::create($data);

        return redirect('/registration-success');
    }

    public function render()
    {
        return view('livewire.member-form');
    }
}
