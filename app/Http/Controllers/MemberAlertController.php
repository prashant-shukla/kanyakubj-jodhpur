<?php

namespace App\Http\Controllers;

use App\Support\MemberAlert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Email address, alert choice, and the links inside the emails. */
class MemberAlertController extends Controller
{
    public function save(Request $request)
    {
        $member = Auth::guard('member')->user();
        $request->validate(['email' => ['nullable', 'string', 'max:255', 'email:rfc,filter']]);
        $member->update(['email' => $request->input('email'), 'email_alerts' => $request->boolean('email_alerts')]);

        if ($member->wasChanged('email') && $member->email) {
            return $this->sent(MemberAlert::confirmEmail($member));
        }

        return redirect('/account')->with('success', __('आपकी पसंद सहेज ली गई है।'));
    }

    public function resend()
    {
        $member = Auth::guard('member')->user();

        return $member->email && ! $member->email_verified_at ? $this->sent(MemberAlert::confirmEmail($member)) : redirect('/account');
    }

    /** Opening a link changes nothing, because mail scanners open links too. The button on the page does. */
    public function show(Request $request, int $id, string $action)
    {
        return $this->page(['member' => MemberAlert::memberFrom($request, $id), 'action' => $action, 'done' => false]);
    }

    public function apply(Request $request, int $id, string $action)
    {
        $member = MemberAlert::memberFrom($request, $id);
        $member?->update($action === 'confirm' ? ['email_verified_at' => $member->email_verified_at ?? now()] : ['email_alerts' => false]);

        return $this->page(['member' => $member, 'action' => $action, 'done' => (bool) $member]);
    }

    private function page(array $data)
    {
        return response()->view('alert-link', $data, $data['member'] ? 200 : 403)
            ->withHeaders(['Cache-Control' => 'no-store, private', 'Referrer-Policy' => 'no-referrer']);
    }

    private function sent(bool $sent)
    {
        return redirect('/account')->with($sent
            ? ['success' => __('पुष्टि का लिंक आपके ईमेल पर भेज दिया गया है। सूचनाएँ पुष्टि के बाद शुरू होंगी।')]
            : ['error' => __('बहुत सारे लिंक भेजे जा चुके हैं। कृपया एक घंटे बाद फिर कोशिश करें।')]);
    }
}
