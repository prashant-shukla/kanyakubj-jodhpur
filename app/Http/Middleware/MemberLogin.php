<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Pages for logged-in members. Those still on the default password may only choose a new one. */
class MemberLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        $member = Auth::guard('member')->user();

        // The password was changed elsewhere or reset by an admin after this session logged in.
        if ($member && $request->session()->get('member_password') !== $member->passwordStamp()) {
            Auth::guard('member')->logout();
            $member = null;
        }

        if (! $member) {
            // Links in emails lead to one page; the login returns there.
            if ($request->isMethod('GET') && $request->is('account/*')) {
                $request->session()->put('member_page', $request->getRequestUri());
            }

            return redirect('/login');
        }

        if ($member->usesDefaultPassword() && ! $request->is('account/password')) {
            return redirect('/account/password');
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
