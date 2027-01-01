<?php

namespace App\Http\Controllers;

use App\Models\MatchInterest;
use App\Models\Member;
use App\Models\MemberLink;
use App\Models\MemberMessage;
use App\Support\MemberAlert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Messages, follows, blocks and number requests between approved members. */
class MemberConnectController extends Controller
{
    public function inbox()
    {
        $me = $this->me();

        if (! $me->is_active) {
            return redirect('/account/members');
        }

        $latest = MemberMessage::selectRaw('MAX(id) as last_id, CASE WHEN from_id = ? THEN to_id ELSE from_id END as person_id', [$me->id])
            ->where(fn ($query) => $query->where('from_id', $me->id)->orWhere('to_id', $me->id))
            ->groupBy('person_id')->orderByDesc('last_id')->limit(100)->get();
        $links = fn (string $side, string $type, string $status) => MemberLink::where($side, $me->id)->where('type', $type)->where('status', $status)->latest('updated_at')->limit(100);

        return view('account-messages', [
            'people' => Member::select(Member::DIRECTORY_COLUMNS)->where('is_active', true)->findMany($latest->pluck('person_id'))->keyBy('id'),
            'messages' => MemberMessage::findMany($latest->pluck('last_id'))->sortByDesc('id'),
            'unread' => MemberMessage::where('to_id', $me->id)->whereNull('read_at')->selectRaw('from_id, COUNT(*) as total')->groupBy('from_id')->pluck('total', 'from_id'),
            'asking' => $links('other_id', 'number', 'pending')->whereHas('member', fn ($query) => $query->where('is_active', true))->with('member')->get(),
            'allowed' => $links('other_id', 'number', 'accepted')->with('member')->get(),
            'received' => $links('member_id', 'number', 'accepted')->whereHas('other', fn ($query) => $query->where('is_active', true))->with('other')->get(),
            'followers' => MemberLink::where('other_id', $me->id)->where('type', 'follow')->whereHas('member', fn ($query) => $query->where('is_active', true))->with('member')->latest()->limit(30)->get(),
            'blocked' => MemberLink::where('member_id', $me->id)->where('type', 'block')->with('other')->get(),
        ]);
    }

    public function conversation(Request $request, int $id)
    {
        $person = $this->person($id);
        $me = $this->me();
        MemberMessage::where('from_id', $person->id)->where('to_id', $me->id)->whereNull('read_at')->update(['read_at' => now()]);

        return view('account-conversation', [
            'person' => $person,
            'me' => $me,
            'messages' => MemberMessage::between($me->id, $person->id)->latest('id')->limit(100)->get()->reverse(),
            'open' => $me->canContact($person),
            'blocking' => $me->hasLink('block', $person),
            'draft' => $request->has('wish') ? __('जन्मदिन की हार्दिक शुभकामनाएँ!') : '',
        ]);
    }

    public function send(Request $request, int $id)
    {
        $person = $this->person($id);
        $body = trim($request->validate(['body' => 'required|string|max:2000'])['body']);

        if (! $this->me()->canContact($person)) {
            return back()->with('error', __('इस सदस्य को संदेश नहीं भेजा जा सकता।'));
        }

        $waiting = MemberMessage::where('from_id', $this->me()->id)->where('to_id', $person->id)->whereNull('read_at')->exists();
        MemberMessage::create(['from_id' => $this->me()->id, 'to_id' => $person->id, 'body' => $body]);

        // One email for the first unread message, not for every line of a chat.
        if (! $waiting) {
            MemberAlert::message($person, $this->me());
        }

        return redirect("/account/messages/{$person->id}#end");
    }

    public function follow(int $id)
    {
        $person = $this->person($id);
        $me = $this->me();
        $link = $me->links()->where('type', 'follow')->where('other_id', $person->id)->first();

        if ($link) {
            $link->delete();
        } elseif ($me->canContact($person)) {
            $me->links()->firstOrCreate(['type' => 'follow', 'other_id' => $person->id]);
        }

        return back();
    }

    public function askNumber(int $id)
    {
        $person = $this->person($id);
        $me = $this->me();

        if ($me->canContact($person) && ! $person->mobileFor($me)) {
            $link = $me->links()->firstOrCreate(['type' => 'number', 'other_id' => $person->id], ['status' => 'pending']);
            $again = $link->canAskAgain();
            if ($again) {
                $link->update(['status' => 'pending']);
            }
            if ($again || $link->wasRecentlyCreated) {
                MemberAlert::numberAsked($person, $me);
            }
        }

        return back()->with('success', __('नंबर का अनुरोध भेज दिया गया है। स्वीकृति मिलने पर नंबर यहीं दिखेगा।'));
    }

    /** The owner of the number answers a request, or takes back an earlier yes. */
    public function answerNumber(Request $request, int $link)
    {
        $answer = $request->validate(['answer' => 'required|in:yes,no'])['answer'];
        $row = MemberLink::where('other_id', $this->me()->id)->where('type', 'number')->findOrFail($link);
        $row->update(['status' => $answer === 'yes' ? 'accepted' : 'declined']);

        // A no is never announced; to the person who asked, it looks unanswered.
        if ($answer === 'yes' && $row->wasChanged('status') && $row->member->is_active) {
            MemberAlert::numberShared($row->member, $this->me());
        }

        return redirect('/account/messages')->with('success', $answer === 'yes' ? __('अब यह सदस्य आपका मोबाइल नंबर देख सकता है।') : __('यह सदस्य आपका मोबाइल नंबर नहीं देख सकेगा।'));
    }

    public function block(int $id)
    {
        $me = $this->me();
        abort_if($id === $me->id, 404);
        $person = Member::findOrFail($id);
        $link = $me->links()->where('type', 'block')->where('other_id', $person->id)->first();

        if ($link) {
            $link->delete();

            return back()->with('success', __('ब्लॉक हटा दिया गया है।'));
        }

        // Ends follows, number access and marriage interests in both directions.
        MatchInterest::betweenMembers($me->id, $person->id)->delete();
        MemberLink::where('type', '!=', 'block')->where(fn ($query) => $query
            ->where(fn ($q) => $q->where('member_id', $me->id)->where('other_id', $person->id))
            ->orWhere(fn ($q) => $q->where('member_id', $person->id)->where('other_id', $me->id)))->delete();
        $me->links()->firstOrCreate(['type' => 'block', 'other_id' => $person->id]);

        return back()->with('success', __('सदस्य को ब्लॉक कर दिया गया है। अब वे आपको संदेश या अनुरोध नहीं भेज सकते।'));
    }

    private function me(): Member
    {
        return Auth::guard('member')->user();
    }

    private function person(int $id): Member
    {
        abort_unless($this->me()->is_active && $id !== $this->me()->id, 404);

        return Member::where('is_active', true)->findOrFail($id);
    }
}
