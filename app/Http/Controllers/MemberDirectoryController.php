<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\MemberLink;
use App\Support\CardFile;
use App\Support\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** The member list for approved members, with the contact details people chose to share. */
class MemberDirectoryController extends Controller
{
    public function index(Request $request)
    {
        if (! $this->allowed()) {
            return view('account-members', ['members' => null]);
        }

        $search = trim((string) $request->string('q'));
        $gotra = (string) $request->string('gotra');
        $blood = (string) $request->string('blood');
        $following = $request->boolean('following');
        $me = Auth::guard('member')->user();

        $members = Member::select(Member::DIRECTORY_COLUMNS)->where('is_active', true)
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('first_name', 'like', "%$search%")
                ->orWhere('last_name', 'like', "%$search%")
                ->orWhere('occupation', 'like', "%$search%")))
            ->when($gotra !== '', fn ($query) => $query->where('gotra', $gotra))
            // Only donors: filtering everyone would reveal blood groups that were not shared.
            ->when($blood !== '', fn ($query) => $query->where('blood_donor', true)
                ->when($blood !== 'any', fn ($query) => $query->where('blood_group', $blood)))
            ->when($following, fn ($query) => $query->whereIn('id', $me->links()->where('type', 'follow')->select('other_id')))
            ->orderBy('first_name')->orderBy('id')
            ->paginate(24)
            ->withQueryString();

        $birthdays = Member::select(Member::DIRECTORY_COLUMNS)->where('is_active', true)->get()
            ->filter(fn (Member $member) => $member->daysToBirthday() <= 30)
            ->sortBy(fn (Member $member) => $member->daysToBirthday())
            ->take(8);

        // This member's own links to the people on this page, by type and person.
        $links = $me->links()->whereIn('other_id', $members->pluck('id'))->get()->groupBy('type')->map->keyBy('other_id');

        return view('account-members', compact('members', 'search', 'gotra', 'blood', 'following', 'birthdays', 'me', 'links'));
    }

    public function show(int $id)
    {
        if (! $this->allowed()) {
            return redirect('/account/members');
        }

        $me = Auth::guard('member')->user();
        $person = Member::where('is_active', true)->findOrFail($id);

        return view('account-member', [
            'person' => $person,
            'me' => $me,
            'links' => $me->links()->where('other_id', $person->id)->get()->groupBy('type')->map->keyBy('other_id'),
            'followers' => MemberLink::where('type', 'follow')->where('other_id', $person->id)->count(),
        ]);
    }

    /** A contact file for the phone book, only when this member may see the number. */
    public function contact(int $id)
    {
        abort_unless($this->allowed(), 404);
        $person = Member::where('is_active', true)->findOrFail($id);
        $mobile = $person->mobileFor(Auth::guard('member')->user()) ?? abort(404);

        return CardFile::download("{$person->member_no}.vcf", 'text/vcard', [
            'BEGIN:VCARD', 'VERSION:3.0',
            'N:'.CardFile::text($person->last_name).';'.CardFile::text($person->first_name).';;;',
            'FN:'.CardFile::text($person->full_name),
            'ORG:'.CardFile::text(Site::name()),
            "TEL;TYPE=CELL:+91$mobile",
            'END:VCARD',
        ]);
    }

    /** Anyone can register, so applicants wait for approval before they see what members share. */
    private function allowed(): bool
    {
        return Auth::guard('member')->user()->is_active;
    }
}
