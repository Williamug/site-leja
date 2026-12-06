<?php

use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\Site;
use App\Models\User;
use App\Models\UserInvitation;
use App\Notifications\UserInvited;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    Notification::fake();
    $this->company = companyWithRoles();
    $this->admin = memberOf($this->company, 'Director');
});

/**
 * Invite as the admin and return the emailed token.
 *
 * @param  array<string, mixed>  $overrides
 */
function inviteAndCatchToken(array $overrides = []): string
{
    $token = null;

    test()->actingAs(test()->admin)
        ->post(route('invitations.store'), [
            'name' => 'Esther Namata',
            'email' => 'esther@example.com',
            'role_id' => roleNamed(test()->company, 'Site Manager')->id,
            ...$overrides,
        ])
        ->assertSessionHasNoErrors();

    Notification::assertSentOnDemand(UserInvited::class, function (UserInvited $notification) use (&$token): bool {
        $token = $notification->token;

        return true;
    });

    return $token;
}

test('an invitation is emailed, and only the token\'s hash is stored', function () {
    $token = inviteAndCatchToken();

    $invitation = UserInvitation::query()->acrossAllCompanies()->sole();

    expect($invitation)
        ->company_id->toBe($this->company->id)
        ->email->toBe('esther@example.com')
        ->token_hash->toBe(hash('sha256', $token))
        ->and($invitation->token_hash)->not->toBe($token);

    Notification::assertSentOnDemand(UserInvited::class, fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'esther@example.com');
});

test('accepting creates the account with the invited role and projects, and signs in', function () {
    $project = Project::factory()->create(['company_id' => $this->company->id]);
    $site = Site::factory()->create(['project_id' => $project->id]);
    $token = inviteAndCatchToken(['assignments' => [['project_id' => $project->id, 'site_id' => $site->id]]]);
    auth()->logout();

    $this->get(route('invitations.show', $token))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/AcceptInvitation')
            ->where('invitation.email', 'esther@example.com')
            ->where('invitation.role', 'Site Manager'));

    $this->post(route('invitations.accept', $token), ['password' => 'a-strong-passphrase-9', 'password_confirmation' => 'a-strong-passphrase-9'])
        ->assertRedirect(route('dashboard'));

    $user = User::query()->where('email', 'esther@example.com')->sole();

    expect($user)
        ->company_id->toBe($this->company->id)
        ->role_id->toBe(roleNamed($this->company, 'Site Manager')->id)
        ->email_verified_at->not->toBeNull()
        ->and(ProjectAssignment::query()->acrossAllCompanies()->where('user_id', $user->id)->get(['project_id', 'site_id'])->toArray())
        ->toBe([['project_id' => $project->id, 'site_id' => $site->id]])
        ->and(UserInvitation::query()->acrossAllCompanies()->sole()->user_id)->toBe($user->id);

    $this->assertAuthenticatedAs($user);
});

test('a link works once', function () {
    $token = inviteAndCatchToken();
    auth()->logout();
    $this->post(route('invitations.accept', $token), ['password' => 'a-strong-passphrase-9', 'password_confirmation' => 'a-strong-passphrase-9']);
    auth()->logout();

    $this->get(route('invitations.show', $token))->assertInertia(fn (Assert $page) => $page->where('invitation', null));
    $this->post(route('invitations.accept', $token), ['password' => 'a-strong-passphrase-9', 'password_confirmation' => 'a-strong-passphrase-9'])
        ->assertStatus(410);
});

test('an expired, cancelled or replaced link can\'t be used', function () {
    $token = inviteAndCatchToken();
    $invitation = UserInvitation::query()->acrossAllCompanies()->sole();

    $this->travel(UserInvitation::DAYS_VALID + 1)->days();
    $this->get(route('invitations.show', $token))->assertInertia(fn (Assert $page) => $page->where('invitation', null));
    $this->travelBack();

    $this->actingAs($this->admin)->post(route('invitations.resend', $invitation))->assertSessionHasNoErrors();
    $this->get(route('invitations.show', $token))->assertInertia(fn (Assert $page) => $page->where('invitation', null));

    $this->actingAs($this->admin)->delete(route('invitations.destroy', $invitation))->assertSessionHasNoErrors();
    expect($invitation->refresh()->cancelled_at)->not->toBeNull();
});

test('an Administrator invites into business roles, but only a Director invites a Director', function () {
    $admin = memberOf($this->company, 'Administrator');

    $this->actingAs($admin)
        ->post(route('invitations.store'), ['name' => 'Peter Mukasa', 'email' => 'peter@example.com', 'role_id' => roleNamed($this->company, 'Finance Manager')->id])
        ->assertSessionHasNoErrors();

    $this->actingAs($admin)
        ->post(route('invitations.store'), ['name' => 'Moses Kizza', 'email' => 'moses@example.com', 'role_id' => roleNamed($this->company, 'Director')->id])
        ->assertSessionHasErrors('role_id');

    expect(UserInvitation::query()->acrossAllCompanies()->pluck('email')->all())->toBe(['peter@example.com']);
});

test('an existing account or a waiting invitation can\'t be invited again', function () {
    memberOf($this->company, 'Site Manager', ['email' => 'taken@example.com']);
    inviteAndCatchToken(['email' => 'waiting@example.com']);

    foreach (['taken@example.com', 'WAITING@example.com'] as $email) {
        $this->actingAs($this->admin)
            ->post(route('invitations.store'), ['name' => 'X', 'email' => $email, 'role_id' => roleNamed($this->company, 'Site Manager')->id])
            ->assertSessionHasErrors('email');
    }
});

test('another company\'s role, projects and invitations are out of reach', function () {
    $other = companyWithRoles();
    $otherProject = Project::factory()->create(['company_id' => $other->id]);

    $this->actingAs($this->admin)
        ->post(route('invitations.store'), ['name' => 'X', 'email' => 'x@example.com', 'role_id' => roleNamed($other, 'Site Manager')->id])
        ->assertSessionHasErrors('role_id');

    inviteAndCatchToken(['assignments' => [['project_id' => $otherProject->id, 'site_id' => null]]]);
    expect(UserInvitation::query()->acrossAllCompanies()->sole()->assignments)->toBe([]);

    $foreign = UserInvitation::factory()->create(['company_id' => $other->id]);
    $this->actingAs($this->admin)->post(route('invitations.resend', $foreign))->assertNotFound();
});

test('inviting needs users.invite', function () {
    $this->actingAs(memberOf($this->company, 'Finance Manager'))
        ->post(route('invitations.store'), ['name' => 'X', 'email' => 'x@example.com', 'role_id' => roleNamed($this->company, 'Site Manager')->id])
        ->assertForbidden();
});
