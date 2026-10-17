<?php

namespace App\Mail;

use App\Models\School;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The email that invites someone to run a school.
 *
 * Carries the one and only plain copy of the invite token: only its hash is
 * stored, so once this message is sent the link cannot be recovered or shown
 * again anywhere. No password is set here and none is ever sent by email —
 * the person chooses their own on the page the link opens.
 */
class SchoolAdminInvitation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public School $school,
        public string $token,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "You have been invited to set up {$this->school->name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.school-admin-invitation',
            with: [
                /*
                 * Built from the school rather than from the current request,
                 * so the link points at the school's own address and carries
                 * its port. A link generated from the Super Admin's address
                 * would send the person to the wrong place entirely.
                 */
                'acceptUrl' => $this->school->url("invite/{$this->token}"),
                'schoolName' => $this->school->name,
                'expiresAfterDays' => (int) config('schools.invite_expires_after_days'),
            ],
        );
    }
}
