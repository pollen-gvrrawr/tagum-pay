<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveMemberRequest;
use App\Models\Log;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Members tab for admins and employees. Each page renders admin.members.* or
 * employee.members.*, depending on who is logged in.
 */
class MemberController extends Controller
{
    public function index(): View
    {
        // load each member's login account together with the member
        $members = Member::with('user')->orderBy('member_id')->paginate(10);

        return view($this->viewFor('index'), compact('members'));
    }

    public function create(): View
    {
        return view($this->viewFor('create'), [
            'member' => new Member,
            'accounts' => $this->linkableAccounts(),
        ]);
    }

    public function store(SaveMemberRequest $request): RedirectResponse
    {
        $member = Member::create($request->validated());

        $this->log("Added member #{$member->member_id}");

        return redirect()->route($this->routeFor('show'), $member)
            ->with('status', "{$member->first_name} {$member->last_name} was added as a member.");
    }

    public function show(Member $member): View
    {
        $member->load(['user', 'loans' => fn ($query) => $query->with('loanType')->orderByDesc('loan_id')]);

        return view($this->viewFor('show'), compact('member'));
    }

    public function edit(Member $member): View
    {
        return view($this->viewFor('edit'), [
            'member' => $member,
            'accounts' => $this->linkableAccounts($member),
        ]);
    }

    public function update(SaveMemberRequest $request, Member $member): RedirectResponse
    {
        $member->update($request->validated());

        $this->log("Updated member #{$member->member_id}");

        return redirect()->route($this->routeFor('show'), $member)
            ->with('status', 'The member details were saved.');
    }

    /**
     * Delete a member. Members with loans are kept, because deleting them would
     * also delete their loans and payment history.
     */
    public function destroy(Member $member): RedirectResponse
    {
        if ($member->loans()->exists()) {
            return redirect()->route($this->routeFor('show'), $member)
                ->with('error', 'This member has loans, so they cannot be deleted. Their loan and payment records must be kept.');
        }

        $name = "{$member->first_name} {$member->last_name}";
        $member->delete();

        $this->log("Deleted member #{$member->member_id} ({$name})");

        return redirect()->route($this->routeFor('index'))
            ->with('status', "{$name} was deleted.");
    }

    /**
     * Member-role accounts that have no member profile yet, plus the one already
     * linked to this member (when editing).
     *
     * @return Collection<int, User>
     */
    private function linkableAccounts(?Member $member = null): Collection
    {
        return User::where('role', 'member')
            ->where(fn ($query) => $query
                ->whereDoesntHave('member')
                ->when($member?->user_id, fn ($query, $userId) => $query->orWhere('user_id', $userId)))
            ->orderBy('username')
            ->get(['user_id', 'username', 'first_name', 'last_name']);
    }

    private function viewFor(string $page): string
    {
        return Auth::user()->role.'.members.'.$page;
    }

    private function routeFor(string $action): string
    {
        return Auth::user()->role.'.members.'.$action;
    }

    private function log(string $action): void
    {
        Log::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'date' => now(),
        ]);
    }
}
