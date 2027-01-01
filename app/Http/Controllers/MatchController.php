<?php

namespace App\Http\Controllers;

use App\Models\MatchInterest;
use App\Models\MatchProfile;
use App\Models\Member;
use App\Support\MemberAlert;
use App\Support\PrivatePhoto;
use App\Support\Site;
use Carbon\Carbon;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** The matrimonial section, for approved members with a paid membership. */
class MatchController extends Controller
{
    public function index(Request $request)
    {
        $me = $this->me();

        if (! $me->canUseMatrimonial()) {
            return view('match-index', ['profiles' => null, 'me' => $me]);
        }

        $own = $me->matchProfiles()->where('status', 'approved')->get();
        $for = $own->firstWhere('id', (int) $request->query('for')) ?? $own->first();
        $gender = (string) $request->query('gender');
        $gender = isset(MatchProfile::GENDERS[$gender]) ? $gender : ($for ? ($for->gender === 'male' ? 'female' : 'male') : '');
        $min = (int) $request->query('min');
        $max = (int) $request->query('max');
        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $skip = $request->boolean('other_gotra');
        $today = Carbon::parse(Site::now()->toDateString());

        $profiles = MatchProfile::visibleTo($me)
            ->when($gender !== '', fn ($query) => $query->where('gender', $gender))
            ->when($min > 0 && $min < 100, fn ($query) => $query->whereDate('dob', '<=', $today->copy()->subYears($min)->toDateString()))
            ->when($max > 0 && $max < 100, fn ($query) => $query->whereDate('dob', '>', $today->copy()->subYears($max + 1)->toDateString()))
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('city', 'like', "%$search%")->orWhere('education', 'like', "%$search%")->orWhere('occupation', 'like', "%$search%")))
            ->when($skip && $for, fn ($query) => $query->where('gotra', '!=', $for->gotra))
            ->latest('reviewed_at')->orderByDesc('id')
            ->paginate(18)->withQueryString();

        return view('match-index', compact('me', 'own', 'for', 'profiles', 'gender', 'min', 'max', 'search', 'skip'));
    }

    /** The family's own profiles, with the interests they sent and received. */
    public function mine()
    {
        $me = $this->paid();
        $profiles = $me->matchProfiles()->latest('id')->get();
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

        return view('match-show', [
            'profile' => $profile,
            'mine' => $profile->member_id === $me->id,
            'connected' => $profile->connectedTo($me),
            'photo' => $this->photoVisible($profile, $me),
            'own' => $own,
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

        // Contact details in free text would get around the accepted interest.
        $clean = function ($attribute, $value, $fail) {
            if (preg_match('/\d(?:[\s().-]*\d){9,}|@\w|https?:|www\./iu', $value)) {
                $fail(__('यहाँ फ़ोन नंबर, ईमेल या लिंक न लिखें। रुचि स्वीकार होने पर संपर्क अपने आप दिखेगा।'));
            }
        };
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
            'photo' => ['bail', 'nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192', function ($attribute, $value, $fail) {
                [$width, $height] = @getimagesize($value->getRealPath()) ?: [0, 0];
                if (! $width || $width * $height > 50_000_000) {
                    $fail(__('यह फ़ोटो पढ़ी नहीं जा सकी। कृपया दूसरी फ़ोटो चुनें।'));
                }
            }],
            'consent' => ['accepted'],
        ], ['consent.accepted' => __('उम्मीदवार की सहमति ज़रूरी है।')]);

        $old = $profile->photo;
        $profile->fill([...collect($data)->except(['photo', 'consent'])->all(), 'hide_photo' => $request->boolean('hide_photo')]);
        if ($request->hasFile('photo')) {
            $profile->photo = PrivatePhoto::store($request->file('photo'), 'match');
        } elseif ($request->boolean('remove_photo')) {
            $profile->photo = null;
        }

        // Anything new is read by the committee before others see it. Who may see the photo is the family's own choice.
        if (! $profile->exists || $profile->isDirty(array_diff([...$profile->getFillable(), 'photo'], ['hide_photo']))) {
            $profile->forceFill(['status' => 'pending', 'note' => null]);
        }
        $profile->save();

        if ($old && $old !== $profile->photo) {
            Storage::disk('local')->delete($old);
        }

        return redirect('/account/matrimonial/mine')->with('success', $profile->status === 'pending' ? __('प्रोफ़ाइल समिति के पास भेज दी गई है। स्वीकृति के बाद दूसरे परिवारों को दिखेगी।') : __('आपकी पसंद सहेज ली गई है।'));
    }

    /** Hide for a while, show again, or delete. */
    public function change(Request $request, int $id)
    {
        $profile = $this->me()->matchProfiles()->findOrFail($id);
        $action = $request->validate(['action' => 'required|in:pause,resume,delete'])['action'];

        if ($action === 'delete') {
            $profile->delete();
        } elseif ($profile->status === ($action === 'pause' ? 'approved' : 'paused')) {
            $profile->forceFill(['status' => $action === 'pause' ? 'paused' : 'approved'])->save();
        }

        return redirect('/account/matrimonial/mine')->with('success', $action === 'delete' ? __('प्रोफ़ाइल हटा दी गई है।') : __('आपकी पसंद सहेज ली गई है।'));
    }

    public function interest(Request $request, int $id)
    {
        $me = $this->paid();
        $to = MatchProfile::visibleTo($me)->findOrFail($id);
        $from = $me->matchProfiles()->where('status', 'approved')->where('gender', '!=', $to->gender)->findOrFail((int) $request->input('from'));

        // If that family already asked, their question is waiting for an answer.
        if (MatchInterest::where('from_id', $to->id)->where('to_id', $from->id)->exists()) {
            return redirect('/account/matrimonial/mine');
        }

        $interest = MatchInterest::firstOrCreate(['from_id' => $from->id, 'to_id' => $to->id]);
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

    /** Photos have no public address. Members need the same rights as for the profile; the committee sees all. */
    public function photo(int $id)
    {
        $profile = MatchProfile::findOrFail($id);
        $me = Auth::guard('member')->user();
        $allowed = Auth::guard('web')->check()
            || ($me && session('member_password') === $me->passwordStamp() && ! $me->usesDefaultPassword() && $me->canUseMatrimonial() && $this->canSee($profile, $me) && $this->photoVisible($profile, $me));
        abort_unless($allowed && $profile->photo && Storage::disk('local')->exists($profile->photo), 404);

        return Storage::disk('local')->response($profile->photo, 'photo.jpg', ['Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff']);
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
        return $profile->photo && ($profile->member_id === $me->id || ! $profile->hide_photo || $profile->connectedTo($me));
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
