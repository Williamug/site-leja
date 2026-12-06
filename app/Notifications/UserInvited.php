<?php

namespace App\Notifications;

use App\Models\UserInvitation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The invitation email (D19). Sent at once, never queued: a queued
 * notification would store the sign-up token in the jobs table.
 */
class UserInvited extends Notification
{
    public function __construct(public UserInvitation $invitation, public string $token) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $company = $this->invitation->company->name ?? config('app.name');

        return (new MailMessage)
            ->subject("You're invited to {$company} on SiteLedger")
            ->greeting("Hello {$this->invitation->name},")
            ->line("{$this->invitation->inviter->name} has invited you to join {$company} on SiteLedger as {$this->invitation->role->name}.")
            ->action('Accept the invitation', route('invitations.show', $this->token))
            ->line('The link works once and expires in '.UserInvitation::DAYS_VALID.' days. If you weren\'t expecting it, you can ignore this email.');
    }
}
