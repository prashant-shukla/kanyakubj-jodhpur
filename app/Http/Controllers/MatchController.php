<?php

namespace App\Http\Controllers;

use App\Models\MatchInterest;
use App\Models\MatchMark;
use App\Models\MatchProfile;
use App\Models\MatchReport;
use App\Models\Member;
use App\Support\Gunas;
use App\Support\MemberAlert;
use App\Support\MemberPdf;
use App\Support\PrivatePhoto;
use App\Support\Site;
use Carbon\Carbon;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** The matrimonial section, for approved members with a paid membership. */
class MatchController extends Controller
{
    private const SORTS = ['best', 'guna', 'new', 'young', 'old'];

    public function index(Request $request)
    {
        $me = $this->me();

        if (! $me->canUseMatrimonial()) {
            return view('match-index', ['profiles' => null, 'me' => $me]);
        }

        $own = $me->matchProfiles()->where('status', 'approved')->get();
        $for = $own->firstWhere('id', (int) $request->query('for')) ?? $own->first();
        $pick = function (string $name, array $options) use ($request) {
            $value = $request->query($name);

            return is_string($value) && isset($options[$value]) ? $value : '';
        };
        $f = [
            'gender' => $pick('gender', MatchProfile::GENDERS) ?: ($for ? ($for->gender === 'male' ? 'female' : 'male') : ''),
            'min' => max(0, min(99, (int) $request->query('min'))),
            'max' => max(0, min(99, (int) $request->query('max'))),
            'tall' => $pick('tall', MatchProfile::heights()),
            'short' => $pick('short', MatchProfile::heights()),
            'level' => $pick('level', MatchProfile::EDUCATION),
            'work' => $pick('work', MatchProfile::WORK),
            'marital' => $pick('marital', MatchProfile::MARITAL),
            'manglik' => $pick('manglik', MatchProfile::MANGLIK),
            'diet' => $pick('diet', MatchProfile::DIET),
            'q' => is_string($request->query('q')) ? trim($request->query('q')) : '',
            'other_gotra' => $request->boolean('other_gotra'),
            'photo' => $request->boolean('photo'),
            'guna' => $request->boolean('guna'),
            'list' => $pick('list', ['saved' => 1, 'skipped' => 1]),
            'sort' => $pick('sort', array_flip(self::SORTS)) ?: 'best',
        ];
        $today = Carbon::parse(Site::now()->toDateString());
        $marks = MatchMark::where('member_id', $me->id)->whereNotNull('mark')->pluck('mark', 'profile_id');
        $marked = fn (string $mark) => $marks->filter(fn ($value) => $value === $mark)->keys();

        // The lists of saved and set aside profiles show all of them, whatever the search says.
        $found = MatchProfile::visibleTo($me)
            ->when($f['list'], fn ($query) => $query->whereIn('id', $marked($f['list'])), fn ($query) => $query
                ->whereNotIn('id', $marked('skipped'))
                ->when($f['gender'], fn ($q) => $q->where('gender', $f['gender']))
                ->when($f['min'], fn ($q) => $q->whereDate('dob', '<=', $today->copy()->subYears($f['min'])->toDateString()))
                ->when($f['max'], fn ($q) => $q->whereDate('dob', '>', $today->copy()->subYears($f['max'] + 1)->toDateString()))
                ->when($f['tall'], fn ($q) => $q->where('height', '>=', $f['tall']))
                ->when($f['short'], fn ($q) => $q->where('height', '<=', $f['short']))
                ->when($f['level'], fn ($q) => $q->where('education_level', '>=', $f['level']))
                ->when($f['work'], fn ($q) => $q->where('work_type', $f['work']))
                ->when($f['marital'], fn ($q) => $q->where('marital_status', $f['marital']))
                ->when($f['manglik'], fn ($q) => $q->where('manglik', $f['manglik']))
                ->when($f['diet'], fn ($q) => $q->where('diet', $f['diet']))
                ->when($f['photo'], fn ($q) => $q->whereNotNull('photo'))
                ->when($f['q'] !== '', fn ($q) => $q->where(fn ($any) => collect(['city', 'native_place', 'education', 'occupation'])->each(fn ($column) => $any->orWhere($column, 'like', "%{$f['q']}%"))))
                ->when($f['other_gotra'] && $for, fn ($q) => $q->where('gotra', '!=', $for->gotra)))
            ->latest('reviewed_at')->orderByDesc('id')->limit(1000)->get();

        // Preferences of both sides are compared here, because the database cannot sort by that.
        $percent = $found->mapWithKeys(fn (MatchProfile $profile) => [$profile->id => $for && $for->gender !== $profile->gender ? $for->matchPercent($profile) : null]);
        $gunas = $found->mapWithKeys(fn (MatchProfile $profile) => [$profile->id => $for?->gunas($profile)['total'] ?? null]);
        if ($f['guna'] && ! $f['list'] && $for?->star()) {
            $found = $found->filter(fn (MatchProfile $profile) => $gunas[$profile->id] >= Gunas::ENOUGH);
        }
        $found = match ($f['sort']) {
            'guna' => $found->sortByDesc(fn (MatchProfile $profile) => $gunas[$profile->id] ?? -1),
            'new' => $found,
            'young' => $found->sortByDesc('dob'),
            'old' => $found->sortBy('dob'),
            default => $found->sortByDesc(fn (MatchProfile $profile) => $percent[$profile->id] ?? -1),
        };
        $page = Paginator::resolveCurrentPage();
        $profiles = (new LengthAwarePaginator($found->forPage($page, 18)->values(), $found->count(), 18, $page, ['path' => $request->url()]))->withQueryString();

        return view('match-index', [
            ...compact('me', 'own', 'for', 'profiles', 'percent', 'gunas', 'marks', 'f'),
            'more' => (bool) array_filter(Arr::only($f, ['tall', 'short', 'level', 'work', 'marital', 'manglik', 'diet', 'photo', 'guna'])),
            'saved' => MatchProfile::visibleTo($me)->whereIn('id', $marked('saved'))->count(),
            'skipped' => MatchProfile::visibleTo($me)->whereIn('id', $marked('skipped'))->count(),
        ]);
    }

    /** The family's own profiles, with the interests they sent and received. */
    public function mine()
    {
        $me = $this->paid();
        $profiles = $me->matchProfiles()->withCount(['marks as views', 'marks as saves' => fn ($query) => $query->where('mark', 'saved')])->latest('id')->get();
        $ids = $profiles->pluck('id');
        // Names of profiles that are no longer visible to this member are left out with their interest.
        $list = fn (string $side, string $other) => MatchInterest::whereIn($side, $ids)->with(['from.member', 'to.member'])->latest('updated_at')->limit(100)->get()
            ->filter(fn (MatchInterest $interest) => $this->canSee($interest->$other, $me));

        return view('match-mine', [
            'profiles' => $profiles,
            'received' => $list('to_id', 'from'),
            'sent' => $list('from_id', 'to'),
        ]);
    }

    public function show(int $id)
    {
        $me = $this->paid();
        $profile = MatchProfile::with('member')->findOrFail($id);
        abort_unless($this->canSee($profile, $me), 404);
        $own = $me->matchProfiles()->where('status', 'approved')->where('gender', '!=', $profile->gender)->get();
        $mark = $profile->member_id === $me->id ? null : MatchMark::firstOrCreate(['member_id' => $me->id, 'profile_id' => $profile->id])->mark;

        return view('match-show', [
            'profile' => $profile,
            'mine' => $profile->member_id === $me->id,
            'connected' => $profile->connectedTo($me),
            'photo' => $this->photoVisible($profile, $me),
            'own' => $own,
            'mark' => $mark,
            'reported' => $profile->reports()->where('member_id', $me->id)->whereNull('handled_at')->exists(),
            'interests' => $profile->interests()->where(fn ($query) => $query->whereIn('from_id', $me->matchProfiles()->select('id'))->orWhereIn('to_id', $me->matchProfiles()->select('id')))->with(['from', 'to'])->get(),
        ]);
    }

    public function form(?int $id = null)
    {
        $me = $this->paid();

        if (! $id && $me->matchProfiles()->count() >= MatchProfile::LIMIT) {
            return redirect('/account/matrimonial/mine')->with('error', __('एक सदस्य :count प्रोफ़ाइल तक बना सकता है।', ['count' => MatchProfile::LIMIT]));
        }

        return view('match-form', ['profile' => $id ? $me->matchProfiles()->findOrFail($id) : new MatchProfile(['gotra' => $me->gotra])]);
    }

    public function save(Request $request, ?int $id = null)
    {
        $me = $this->paid();
        $profile = $id ? $me->matchProfiles()->findOrFail($id) : $me->matchProfiles()->make();

        if (! $id && $me->matchProfiles()->count() >= MatchProfile::LIMIT) {
            return redirect('/account/matrimonial/mine');
        }

        $clean = $this->noContactDetails(...);
        $kept = array_diff_key(array_slice($profile->photos(), $profile->photo ? 1 : 0), array_flip(array_filter((array) $request->input('remove_more'), 'is_string')));
        $choice = fn (array $options) => ['nullable', Rule::in(array_keys($options))];
        $data = $request->validate([
            'relation' => ['required', Rule::in(array_keys(MatchProfile::RELATIONS))],
            'gender' => ['required', Rule::in(array_keys(MatchProfile::GENDERS))],
            'first_name' => ['required', 'string', 'max:100', $clean],
            'last_name' => ['required', 'string', 'max:100', $clean],
            'dob' => ['required', 'date_format:Y-m-d', 'after:1920-01-01', function ($attribute, $value, $fail) use ($request) {
                $min = MatchProfile::MIN_AGE[$request->input('gender')] ?? 21;
                if (strtotime($value) > strtotime(Site::now()->subYears($min)->toDateString())) {
                    $fail(__('आयु कम से कम :age वर्ष होनी चाहिए।', ['age' => $min]));
                }
            }],
            'birth_time' => ['nullable', 'date_format:H:i'],
            'birth_place' => ['nullable', 'string', 'max:100', $clean],
            'height' => ['nullable', Rule::in(array_keys(MatchProfile::heights()))],
            'marital_status' => ['required', Rule::in(array_keys(MatchProfile::MARITAL))],
            'gotra' => ['required', Rule::in(array_keys(Member::GOTRAS))],
            'manglik' => ['nullable', Rule::in(array_keys(MatchProfile::MANGLIK))],
            'education' => ['required', 'string', 'max:200', $clean],
            'occupation' => ['required', 'string', 'max:200', $clean],
            'income' => ['nullable', 'string', 'max:100', $clean],
            'city' => ['required', 'string', 'max:100', $clean],
            'about' => ['nullable', 'string', 'max:1500', $clean],
            'family' => ['nullable', 'string', 'max:1500', $clean],
            'expectations' => ['nullable', 'string', 'max:1500', $clean],
            'education_level' => $choice(MatchProfile::EDUCATION),
            'work_type' => $choice(MatchProfile::WORK),
            'diet' => $choice(MatchProfile::DIET),
            'habits' => $choice(MatchProfile::HABITS),
            'rashi' => $choice(MatchProfile::RASHI),
            'nakshatra' => [...$choice(MatchProfile::NAKSHATRA), function ($attribute, $value, $fail) use ($request) {
                $star = array_search($value, array_keys(MatchProfile::NAKSHATRA), true);
                $sign = array_search($request->input('rashi'), array_keys(MatchProfile::RASHI), true);
                if ($star !== false && $sign !== false && ! in_array($sign, Gunas::signsOf($star), true)) {
                    $fail(__('यह नक्षत्र चुनी गई राशि में नहीं आता। कृपया कुंडली से मिलाएँ।'));
                }
            }],
            'native_place' => ['nullable', 'string', 'max:100', $clean],
            'father_occupation' => ['nullable', 'string', 'max:200', $clean],
            'mother_occupation' => ['nullable', 'string', 'max:200', $clean],
            'siblings' => ['nullable', 'string', 'max:200', $clean],
            'pref_age_min' => ['nullable', 'integer', 'between:18,80'],
            'pref_age_max' => ['nullable', 'integer', 'between:18,80', ...($request->filled('pref_age_min') ? ['gte:pref_age_min'] : [])],
            'pref_height_min' => $choice(MatchProfile::heights()),
            'pref_height_max' => [...$choice(MatchProfile::heights()), function ($attribute, $value, $fail) use ($request) {
                if ((int) $value < (int) $request->input('pref_height_min')) {
                    $fail(__('अधिकतम कद न्यूनतम कद से कम नहीं हो सकता।'));
                }
            }],
            'pref_education' => $choice(MatchProfile::EDUCATION),
            'pref_marital' => $choice(MatchProfile::MARITAL),
            'pref_manglik' => ['nullable', 'in:yes,no'],
            'pref_diet' => $choice(MatchProfile::DIET),
            'pref_city' => ['nullable', 'string', 'max:100', $clean],
            'photo' => PrivatePhoto::rules(),
            'more' => ['array', 'max:'.max(0, MatchProfile::MORE_PHOTOS - count($kept))],
            'more.*' => PrivatePhoto::rules(),
            'consent' => ['accepted'],
        ], [
            'consent.accepted' => __('उम्मीदवार की सहमति ज़रूरी है।'),
            'more.max' => __('मुख्य फ़ोटो के अलावा :count फ़ोटो तक जोड़ सकते हैं।', ['count' => MatchProfile::MORE_PHOTOS]),
            'pref_age_max.gte' => __('अधिकतम आयु न्यूनतम आयु से कम नहीं हो सकती।'),
        ]);

        $old = $profile->photos();
        $profile->fill([...collect($data)->except(['photo', 'more', 'consent'])->all(), 'hide_photo' => $request->boolean('hide_photo')]);
        if ($request->hasFile('photo')) {
            $profile->photo = PrivatePhoto::store($request->file('photo'), 'match');
        } elseif ($request->boolean('remove_photo')) {
            $profile->photo = null;
        }
        $more = [...array_values($kept), ...array_map(fn ($file) => PrivatePhoto::store($file, 'match'), array_values($request->file('more', [])))];
        if ($more !== array_values($profile->more_photos ?? [])) {
            $profile->more_photos = $more ?: null;
        }

        // Anything new is read by the committee before others see it. Who may see the photo and which partner they look for is
        // the family's own choice.
        if (! $profile->exists || $profile->isDirty(array_diff([...$profile->getFillable(), 'photo'], ['hide_photo', ...MatchProfile::PREFERENCES]))) {
            $profile->forceFill(['status' => 'pending', 'note' => null]);
        }
        $profile->save();

        Storage::disk('local')->delete(array_values(array_diff($old, $profile->photos())));

        return redirect('/account/matrimonial/mine')->with('success', $profile->status === 'pending' ? __('प्रोफ़ाइल समिति के पास भेज दी गई है। स्वीकृति के बाद दूसरे परिवारों को दिखेगी।') : __('आपकी पसंद सहेज ली गई है।'));
    }

    /** Moon sign and star from the birth date and time on the form. The family checks them before sending. */
    public function star(Request $request)
    {
        $this->paid();
        $data = $request->validate(['dob' => 'required|date_format:Y-m-d|after:1920-01-01|before:tomorrow', 'birth_time' => 'required|date_format:H:i']);
        $born = Gunas::atBirth($data['dob'], $data['birth_time']);

        return response()->json([
            'rashi' => array_keys(MatchProfile::RASHI)[$born['sign']],
            'nakshatra' => array_keys(MatchProfile::NAKSHATRA)[$born['star']],
            'unsure' => $born['unsure'],
        ]);
    }

    /** Hide for a while, show again, mark as settled, or delete. */
    public function change(Request $request, int $id)
    {
        $profile = $this->me()->matchProfiles()->findOrFail($id);
        $action = $request->validate(['action' => 'required|in:pause,resume,settled,delete'])['action'];

        if ($action === 'delete') {
            $profile->delete();
        } elseif (in_array($profile->status, ['pause' => ['approved'], 'settled' => ['approved', 'paused'], 'resume' => ['paused', 'settled']][$action], true)) {
            $profile->forceFill(['status' => ['pause' => 'paused', 'settled' => 'settled', 'resume' => 'approved'][$action]])->save();
            if ($action === 'settled') {
                $profile->interests()->where('status', 'pending')->delete(); // nobody has to answer these any more
            }
        }

        return redirect('/account/matrimonial/mine')->with('success', ['delete' => __('प्रोफ़ाइल हटा दी गई है।'), 'settled' => __('बहुत-बहुत बधाई! यह प्रोफ़ाइल अब दूसरे परिवारों को नहीं दिखेगी।')][$action] ?? __('आपकी पसंद सहेज ली गई है।'));
    }

    public function interest(Request $request, int $id)
    {
        $me = $this->paid();
        $to = MatchProfile::visibleTo($me)->findOrFail($id);
        $message = $request->validate(['message' => ['nullable', 'string', 'max:300', $this->noContactDetails(...)]])['message'] ?? null;
        $from = $me->matchProfiles()->where('status', 'approved')->where('gender', '!=', $to->gender)->findOrFail((int) $request->input('from'));

        // If that family already asked, their question is waiting for an answer.
        if (MatchInterest::where('from_id', $to->id)->where('to_id', $from->id)->exists()) {
            return redirect('/account/matrimonial/mine');
        }

        $interest = MatchInterest::firstOrCreate(['from_id' => $from->id, 'to_id' => $to->id], ['message' => $message]);
        if ($interest->wasRecentlyCreated) {
            MemberAlert::interest($interest);
        }

        return back()->with('success', __('रुचि भेज दी गई है। स्वीकार होने पर दोनों परिवारों को संपर्क दिखेगा।'));
    }

    /** The asked family answers; the asking family may take the question back. Either may end an accepted one. */
    public function answer(Request $request, int $id)
    {
        $me = $this->paid();
        $answer = $request->validate(['answer' => 'required|in:accept,decline,withdraw'])['answer'];
        $own = $me->matchProfiles()->pluck('id');
        $interest = MatchInterest::with(['from', 'to'])->whereIn($answer === 'withdraw' ? 'from_id' : 'to_id', $own)->findOrFail($id);

        if ($answer === 'withdraw') {
            // A refused interest stays, so that it cannot be sent again and again.
            $interest->status === 'declined' || $interest->delete();
        } elseif ($answer === 'accept') {
            abort_unless($this->canSee($interest->from, $me) && in_array($interest->to->status, ['approved', 'paused'], true), 404);
            $interest->update(['status' => 'accepted']);
            if ($interest->wasChanged('status')) {
                MemberAlert::interestAccepted($interest);
            }
        } else {
            $interest->update(['status' => 'declined']);
        }

        return redirect('/account/matrimonial/mine')->with('success', $answer === 'accept' ? __('रुचि स्वीकार हुई। अब दोनों परिवार एक-दूसरे का संपर्क देख सकते हैं।') : __('आपका उत्तर सहेज लिया गया है।'));
    }

    /** Save a profile for later, set it aside, or undo that. */
    public function mark(Request $request, int $id)
    {
        $me = $this->paid();
        $mark = $request->validate(['mark' => 'required|in:saved,skipped,none'])['mark'];
        $profile = MatchProfile::visibleTo($me)->findOrFail($id);
        MatchMark::updateOrCreate(['member_id' => $me->id, 'profile_id' => $profile->id], ['mark' => $mark === 'none' ? null : $mark]);

        return back()->with('success', ['saved' => __('प्रोफ़ाइल सहेज ली गई है।'), 'skipped' => __('यह प्रोफ़ाइल अब सूची में नहीं दिखेगी।')][$mark] ?? __('आपकी पसंद सहेज ली गई है।'));
    }

    public function report(Request $request, int $id)
    {
        $me = $this->paid();
        $data = $request->validate(['reason' => ['required', Rule::in(array_keys(MatchReport::REASONS))], 'details' => 'nullable|string|max:500']);
        $profile = MatchProfile::findOrFail($id);
        abort_unless($profile->member_id !== $me->id && $this->canSee($profile, $me), 404);
        MatchReport::updateOrCreate(['member_id' => $me->id, 'profile_id' => $profile->id], ['details' => null, ...$data, 'handled_at' => null]);

        return back()->with('success', __('धन्यवाद। समिति इस प्रोफ़ाइल को देखेगी। उस परिवार को आपका नाम नहीं बताया जाएगा।'));
    }

    /**
     * The biodata as a PDF, for the family itself and for families whose interest was accepted. The owner decides what is in it.
     * A birth date that is also the member's login date is never printed together with the mobile number.
     */
    public function biodata(Request $request, int $id)
    {
        $me = $this->paid();
        $profile = MatchProfile::with('member')->findOrFail($id);
        $mine = $profile->member_id === $me->id;
        abort_unless($mine || ($this->canSee($profile, $me) && $profile->connectedTo($me)), 404);
        $contact = ! $mine || $request->boolean('contact');
        $private = $profile->privateDetails($mine && ! $contact);

        return MemberPdf::biodata($profile, $contact ? $private : Arr::except($private, [__('मोबाइल')]), ! $mine || $request->boolean('photo'));
    }

    /** Photos have no public address. Members need the same rights as for the profile; the committee sees all. */
    public function photo(int $id, ?string $key = null)
    {
        $profile = MatchProfile::findOrFail($id);
        $me = Auth::guard('member')->user();
        $allowed = Auth::guard('web')->check()
            || ($me && session('member_password') === $me->passwordStamp() && ! $me->usesDefaultPassword() && $me->canUseMatrimonial() && $this->canSee($profile, $me) && $this->photoVisible($profile, $me));
        $path = $key === null ? $profile->photo : ($profile->photos()[$key] ?? null);
        abort_unless($allowed && $path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, 'photo.jpg', ['Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff']);
    }

    /** Own profiles; visible ones; and hidden ones of a connected family. Unapproved text is never shown to others. */
    private function canSee(MatchProfile $profile, Member $me): bool
    {
        return $profile->member_id === $me->id
            || MatchProfile::visibleTo($me)->whereKey($profile->id)->exists()
            || ($profile->status === 'paused' && $profile->connectedTo($me) && $profile->member->canUseMatrimonial());
    }

    private function photoVisible(MatchProfile $profile, Member $me): bool
    {
        return $profile->photos() && ($profile->member_id === $me->id || ! $profile->hide_photo || $profile->connectedTo($me));
    }

    /** Contact details in free text would get around the accepted interest. */
    private function noContactDetails(string $attribute, mixed $value, callable $fail): void
    {
        if (is_string($value) && preg_match('/\d(?:[\s().-]*\d){9,}|@\w|https?:|www\./iu', $value)) {
            $fail(__('यहाँ फ़ोन नंबर, ईमेल या लिंक न लिखें। रुचि स्वीकार होने पर संपर्क अपने आप दिखेगा।'));
        }
    }

    private function paid(): Member
    {
        if (! $this->me()->canUseMatrimonial()) {
            throw new HttpResponseException(redirect('/account/matrimonial'));
        }

        return $this->me();
    }

    private function me(): Member
    {
        return Auth::guard('member')->user();
    }
}
