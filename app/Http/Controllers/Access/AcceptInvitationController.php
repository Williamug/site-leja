<?php

namespace App\Http\Controllers\Access;

use App\Http\Controllers\Controller;
use App\Http\Requests\Access\AcceptInvitationRequest;
use App\Models\Scopes\CompanyContext;
use App\Services\Access\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The link in the invitation email: choose a password, and the account is
 * created with the role and projects the inviter chose.
 */
class AcceptInvitationController extends Controller
{
    public function __construct(private UserService $users) {}

    public function show(string $token): Response
    {
        $invitation = $this->users->findUsable($token);

        return Inertia::render('auth/AcceptInvitation', [
            'token' => $token,
            'invitation' => $invitation === null ? null : CompanyContext::runFor($invitation->company_id, fn (): array => [
                'name' => $invitation->name,
                'email' => $invitation->email,
                'company' => $invitation->company->name,
                'role' => $invitation->role->name,
            ]),
        ]);
    }

    public function store(AcceptInvitationRequest $request, string $token): RedirectResponse
    {
        $invitation = $this->users->findUsable($token);
        abort_if($invitation === null, 410, 'This invitation can no longer be used.');

        $user = $this->users->accept($invitation, $request->validated('password'));

        Auth::login($user);
        $request->session()->regenerate();

        Inertia::flash('toast', ['type' => 'success', 'message' => "Welcome to {$invitation->company->name}."]);

        return redirect()->route('dashboard');
    }
}
