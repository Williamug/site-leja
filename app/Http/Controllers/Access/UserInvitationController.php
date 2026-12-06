<?php

namespace App\Http\Controllers\Access;

use App\Http\Controllers\Controller;
use App\Http\Requests\Access\StoreInvitationRequest;
use App\Models\Role;
use App\Models\UserInvitation;
use App\Services\Access\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class UserInvitationController extends Controller
{
    public function __construct(private UserService $users) {}

    public function store(StoreInvitationRequest $request): RedirectResponse
    {
        $invitation = $this->users->invite(
            $request->validated('name'),
            $request->validated('email'),
            Role::query()->findOrFail($request->integer('role_id')),
            $request->validated('assignments') ?? [],
            $request->user(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => "Invitation sent to {$invitation->email}."]);

        return back();
    }

    public function resend(UserInvitation $invitation): RedirectResponse
    {
        Gate::authorize('users.invite');
        $this->users->resend($invitation);

        Inertia::flash('toast', ['type' => 'success', 'message' => "A new link was sent to {$invitation->email}. The old one no longer works."]);

        return back();
    }

    public function destroy(UserInvitation $invitation): RedirectResponse
    {
        Gate::authorize('users.invite');
        $this->users->cancel($invitation);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Invitation for {$invitation->email} cancelled."]);

        return back();
    }
}
