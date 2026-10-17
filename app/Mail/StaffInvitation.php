<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The email that invites a staff member into their school.
 *
 * Carries the one and only plain copy of the invite token, like the school
 * admin's invite: only its hash is stored. No password is set or sent — the
 * person chooses their own on the page the link opens.
 */
class StaffInvitation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $staff,
        public string $token,
        public string $invitedBy,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "You have been invited to join {$this->staff->school->name}",
        );
    }

    public function content(): Content
    {
        $school = $this->staff->school;

        return new Content(
            markdown: 'mail.staff-invitation',
            with: [
                // From the school, not the request, so the link always opens
                // on the school's own address.
                'acceptUrl' => $school->url("invite/{$this->token}"),
                'schoolName' => $school->name,
                'invitedBy' => $this->invitedBy,
                'expiresAfterDays' => (int) config('schools.staff_invite_expires_after_days'),
            ],
        );
    }
}
