<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Member;
use App\Support\PrivatePhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** The public business directory, and the page where paid members keep their listings. */
class BusinessController extends Controller
{
    public function index(Request $request)
    {
        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $category = is_string($request->query('category')) && isset(Business::CATEGORIES[$request->query('category')]) ? $request->query('category') : '';

        $businesses = Business::listed()->with('member')
            ->when($category !== '', fn ($query) => $query->where('category', $category))
            ->when($search !== '', fn ($query) => $query->where(function ($q) use ($search) {
                foreach (['name', 'about', 'city', 'address'] as $column) {
                    $q->orWhere($column, 'like', "%$search%");
                }
            }))
            ->orderBy('name')->orderBy('id')
            ->paginate(18)->withQueryString();

        return view('businesses', compact('businesses', 'search', 'category'));
    }

    public function show(int $id)
    {
        $business = Business::with('member')->findOrFail($id);
        $mine = $business->member_id === Auth::guard('member')->id();
        abort_unless($mine || Business::listed()->whereKey($id)->exists(), 404);

        return view('business', compact('business', 'mine'));
    }

    /** Owners and the committee see a photo before it is approved. */
    public function photo(int $id)
    {
        $business = Business::findOrFail($id);
        abort_unless($business->photo && Storage::disk('local')->exists($business->photo) && (
            Auth::guard('web')->check() || $business->member_id === Auth::guard('member')->id() || Business::listed()->whereKey($id)->exists()
        ), 404);

        return Storage::disk('local')->response($business->photo, 'photo.jpg', ['Cache-Control' => 'private, max-age=3600', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function mine()
    {
        return view('account-business', ['me' => $this->me(), 'businesses' => $this->me()->businesses()->latest('id')->get()]);
    }

    public function form(?int $id = null)
    {
        return $this->blocked($id) ?? view('account-business-form', ['business' => $id ? $this->me()->businesses()->findOrFail($id) : new Business]);
    }

    public function save(Request $request, ?int $id = null)
    {
        if ($blocked = $this->blocked($id)) {
            return $blocked;
        }

        $business = $id ? $this->me()->businesses()->findOrFail($id) : $this->me()->businesses()->make();

        // People type "example.com"
        $website = $request->input('website');
        if (is_string($website) && $website !== '' && ! preg_match('#^[a-z][a-z0-9+.-]*:#i', $website)) {
            $request->merge(['website' => "https://$website"]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::in(array_keys(Business::CATEGORIES))],
            'about' => ['required', 'string', 'max:1500'],
            'city' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'hours' => ['nullable', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?\d[\d\s-]{6,18}$/'],
            'whatsapp' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'email' => ['nullable', 'string', 'max:255', 'email:rfc,filter'],
            'website' => ['nullable', 'string', 'max:255', 'url:http,https'],
            'photo' => PrivatePhoto::rules(),
            'consent' => ['accepted'],
        ], [
            'phone.regex' => __('सही फ़ोन नंबर लिखें।'),
            'whatsapp.regex' => __('10 अंकों का मोबाइल नंबर लिखें।'),
            'consent.accepted' => __('आगे बढ़ने के लिए यह सहमति ज़रूरी है।'),
        ]);

        $old = $business->photo;
        $business->fill(collect($data)->except(['photo', 'consent'])->all());
        if ($request->hasFile('photo')) {
            $business->photo = PrivatePhoto::store($request->file('photo'), 'business');
        } elseif ($request->boolean('remove_photo')) {
            $business->photo = null;
        }
        $changed = ! $business->exists || $business->isDirty();
        if ($changed) {
            $business->forceFill(['status' => 'pending', 'note' => null])->save();
        }
        if ($old && $old !== $business->photo) {
            Storage::disk('local')->delete($old);
        }

        return redirect('/account/business')->with('success', $changed ? __('जानकारी समिति के पास भेज दी गई है। स्वीकृति के बाद सूची में दिखेगी।') : __('कोई बदलाव नहीं मिला।'));
    }

    /** Hide for a while, show again, or delete. Also open to members whose membership ended. */
    public function change(Request $request, int $id)
    {
        $business = $this->me()->businesses()->findOrFail($id);
        $action = $request->validate(['action' => 'required|in:pause,resume,delete'])['action'];

        if ($action === 'delete') {
            $business->delete();
        } elseif ($business->status === ($action === 'pause' ? 'approved' : 'paused')) {
            $business->forceFill(['status' => $action === 'pause' ? 'paused' : 'approved'])->save();
        }

        return redirect('/account/business')->with('success', $action === 'delete' ? __('व्यापार सूची से हटा दिया गया है।') : __('आपकी पसंद सहेज ली गई है।'));
    }

    /** Only paid members add or change listings, and only a few each. */
    private function blocked(?int $id)
    {
        if (! $this->me()->isPaidMember()) {
            return redirect('/account/business');
        }

        return ! $id && $this->me()->businesses()->count() >= Business::LIMIT
            ? redirect('/account/business')->with('error', __('एक सदस्य :count व्यापार तक जोड़ सकता है।', ['count' => Business::LIMIT]))
            : null;
    }

    private function me(): Member
    {
        return Auth::guard('member')->user();
    }
}
