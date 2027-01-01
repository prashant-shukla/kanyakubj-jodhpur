<?php

namespace App\Livewire;

use App\Models\Member;
use App\Models\MemberUpdate;
use App\Support\Site;
use Filament\Forms\Components\Section;
use Filament\Forms\Form;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/** The registration fields again, for a logged-in member. Saving sends a request to the admins. */
class ProfileForm extends MemberForm
{
    public function mount(): void
    {
        $this->form->fill($this->member()->only(array_keys(MemberUpdate::LABELS)));
    }

    protected function member(): ?Member
    {
        return Auth::guard('member')->user() ?? abort(403);
    }

    public function form(Form $form): Form
    {
        return $form->statePath('data')->schema([
            Section::make(Site::label('मुखिया की जानकारी / Head Member'))->columns(['sm' => 2])->schema($this->headFields()),
            Section::make(Site::label('सदस्यों की जानकारी / Members'))->schema([$this->familyRepeater()]),
        ]);
    }

    public function submit()
    {
        $member = $this->member();
        $data = $this->form->getState();
        $photo = $data['avatar'] ?? null;

        // The browser sends the path, so only a fresh upload may replace the current photo, never someone else's file.
        if ($photo && $photo !== $member->avatar && (
            ! preg_match('#^'.preg_quote(MemberUpdate::PHOTO_FOLDER, '#').'[^/]+$#', $photo)
            || Member::where('avatar', $photo)->exists()
            || MemberUpdate::where('new_values->avatar', $photo)->orWhere('old_values->avatar', $photo)->exists()
        )) {
            throw ValidationException::withMessages(['data.avatar' => __('फ़ोटो फिर से चुनें।')]);
        }

        $update = MemberUpdate::request($member, $data);

        session()->flash('success', $update
            ? __('आपका अनुरोध समिति को भेज दिया गया है। स्वीकृति के बाद जानकारी बदल जाएगी।')
            : __('कोई बदलाव नहीं मिला, इसलिए अनुरोध नहीं भेजा गया।'));

        return redirect('/account');
    }

    public function render()
    {
        return view('livewire.profile-form');
    }
}
