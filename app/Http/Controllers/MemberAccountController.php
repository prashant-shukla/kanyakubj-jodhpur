<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Notice;
use App\Support\MemberPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class MemberAccountController extends Controller
{
    /** Shown after the form is submitted, with the login details of the member this visitor just registered. */
    public function registered(Request $request)
    {
        return response()
            ->view('registration-success', ['member' => $this->justRegistered($request)])
            ->header('Cache-Control', 'no-store, private');
    }

    public function registeredPdf(Request $request)
    {
        $member = $this->justRegistered($request);

        return $member ? MemberPdf::download($member) : redirect('/login');
    }

    public function loginForm()
    {
        return Auth::guard('member')->check() ? redirect('/account') : view('login');
    }

    public function login(Request $request)
    {
        $request->validate(['mobile' => 'required|string|max:20', 'password' => 'required|string|max:255']);

        $mobile = substr(preg_replace('/\D/', '', $request->input('mobile')), -10);

        // A date of birth is easy to guess, so wrong tries are limited per visitor and, more loosely, per number.
        $limits = ["member-login:$mobile|{$request->ip()}" => [5, 300], "member-login:$mobile" => [30, 3600]];
        foreach ($limits as $key => [$tries]) {
            if (RateLimiter::tooManyAttempts($key, $tries)) {
                throw ValidationException::withMessages(['mobile' => __('बहुत बार गलत प्रयास हुआ। :minutes मिनट बाद फिर कोशिश करें।', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)])]);
            }
        }

        $member = Member::where('mobile', $mobile)->first();

        if (! $member?->passwordMatches($request->input('password'))) {
            foreach ($limits as $key => [, $seconds]) {
                RateLimiter::hit($key, $seconds);
            }

            throw ValidationException::withMessages(['mobile' => __('मोबाइल नंबर या पासवर्ड सही नहीं है।')]);
        }

        array_map(RateLimiter::clear(...), array_keys($limits));
        Auth::guard('member')->login($member);
        $request->session()->forget('registered_member');
        $request->session()->put('member_password', $member->passwordStamp());

        return redirect($request->session()->pull('member_page', '/account'));
    }

    public function logout(Request $request)
    {
        Auth::guard('member')->logout();
        $request->session()->forget(['registered_member', 'member_password', 'member_page']);
        $request->session()->regenerate(true);
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    public function account()
    {
        $member = Auth::guard('member')->user();

        // Emails follow the language the member uses on the site.
        if ($member->lang !== app()->getLocale()) {
            $member->updateQuietly(['lang' => app()->getLocale()]);
        }

        return view('account', [
            'member' => $member,
            'update' => $member->updates()->latest('id')->first(),
            'notices' => $member->is_active ? Notice::current()->limit(5)->get() : collect(),
        ]);
    }

    public function accountPdf()
    {
        return MemberPdf::download(Auth::guard('member')->user());
    }

    /** The membership card is only for approved members. */
    public function card()
    {
        $member = Auth::guard('member')->user();

        return $member->is_active ? MemberPdf::card($member) : redirect('/account');
    }

    public function edit()
    {
        // One request at a time, so that an admin never approves something other than what they read.
        return Auth::guard('member')->user()->updates()->pending()->exists() ? redirect('/account') : view('account-edit');
    }

    public function withdraw()
    {
        $update = Auth::guard('member')->user()->updates()->pending()->first();
        $update?->withdraw();

        return redirect('/account')->with('success', $update ? __('आपका अनुरोध वापस ले लिया गया है।') : null);
    }

    public function sharing(Request $request)
    {
        Auth::guard('member')->user()->update([
            'show_contact' => $request->boolean('show_contact'),
            'show_blood' => $request->boolean('show_blood'),
            'blood_donor' => $request->boolean('blood_donor'),
        ]);

        return redirect('/account')->with('success', __('आपकी पसंद सहेज ली गई है।'));
    }

    public function passwordForm()
    {
        return view('account-password', ['member' => Auth::guard('member')->user()]);
    }

    public function updatePassword(Request $request)
    {
        $member = Auth::guard('member')->user();

        $request->validate([
            'current_password' => $member->usesDefaultPassword() ? 'nullable' : ['required', 'string', function ($attribute, $value, $fail) use ($member) {
                $member->passwordMatches($value) || $fail(__('वर्तमान पासवर्ड सही नहीं है।'));
            }],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed', function ($attribute, $value, $fail) use ($member) {
                $digits = preg_replace('/\D/', '', $value);
                if (in_array($digits, [$member->defaultPassword(), $member->mobile], true)) {
                    $fail(__('जन्मतिथि या मोबाइल नंबर को पासवर्ड न बनाएँ।'));
                }
            }],
        ]);

        $member->update(['password' => $request->input('password')]);
        $request->session()->regenerate(true);
        $request->session()->put('member_password', $member->passwordStamp());

        return redirect('/account')->with('success', __('आपका नया पासवर्ड सहेज लिया गया है।'));
    }

    private function justRegistered(Request $request): ?Member
    {
        $id = $request->session()->get('registered_member');

        return $id ? Member::find($id) : null;
    }
}
