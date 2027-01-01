<?php

namespace App\Http\Controllers;

use App\Models\Member;

/** Opened by scanning the QR code on a membership card. It reads the live record, so an old or printed card cannot claim more. */
class MemberCardController extends Controller
{
    public function __invoke(string $number, string $code)
    {
        $member = Member::firstWhere('member_no', $number);
        abort_unless($member && hash_equals($member->cardCode(), $code), 404);

        // Personal pages: not for search engines, and never an old answer from a cache.
        return response()->view('card-check', compact('member'))->withHeaders(['X-Robots-Tag' => 'noindex', 'Cache-Control' => 'no-store, private']);
    }
}
