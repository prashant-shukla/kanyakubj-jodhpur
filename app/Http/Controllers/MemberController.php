<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Tenure;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    /** Executive committee, one tenure at a time. */
    public function index(Request $request)
    {
        $tenures = Tenure::where('status', true)->orderByDesc('title')->get();
        // Query values arrive trimmed, but a saved title may have a stray space at the end.
        $tenure = $tenures->first(fn ($tenure) => trim($tenure->title) === $request->query('tenure')) ?? $tenures->first();

        return view('members', [
            'tenures' => $tenures,
            'tenure' => $tenure,
            'members' => $tenure ? $tenure->committeeMembers()->orderBy('order_number')->get() : collect(),
        ]);
    }

    public function members_detail(int $id)
    {
        // Applications that are not approved yet must not be readable by guessing the id.
        return view('member_detail', [
            'member' => Member::select(Member::PUBLIC_COLUMNS)->where('is_active', true)->findOrFail($id),
        ]);
    }

    public function members_details(Request $request)
    {
        $search = trim((string) $request->string('q'));
        $gotra = (string) $request->string('gotra');

        $members = Member::select(Member::PUBLIC_COLUMNS)->where('is_active', true)
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('first_name', 'like', "%$search%")
                ->orWhere('last_name', 'like', "%$search%")))
            ->when($gotra !== '', fn ($query) => $query->where('gotra', $gotra))
            ->orderBy('first_name')
            ->paginate(24)
            ->withQueryString();

        return view('member_details', compact('members', 'search', 'gotra'));
    }
}
