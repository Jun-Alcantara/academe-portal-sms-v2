<?php

namespace App\Mail;

use App\Models\Application;
use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The email a guardian gets when their child's application is approved.
 *
 * A guardian new to Academe Portal gets the link to choose their password
 * in it, carrying the one and only plain copy of the invite token. One who
 * already has an account is told the child was added to it. Either way no
 * password is set or sent.
 */
class ApplicationApproved extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  string|null  $inviteToken  set when the guardian still has to choose a password
     */
    public function __construct(
        public Application $application,
        public Student $student,
        public ?string $inviteToken,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "{$this->application->school->name} accepted {$this->student->fullName()}",
        );
    }

    public function content(): Content
    {
        $school = $this->application->school;

        return new Content(
            markdown: 'mail.application-approved',
            with: [
                'schoolName' => $school->name,
                'studentName' => $this->student->fullName(),
                'studentNumber' => $this->student->student_number,
                'schoolYearName' => $this->application->schoolYear->name,
                'reference' => $this->application->reference,
                // From the school, not the request, so the link always opens on the school's own address.
                'setupUrl' => $this->inviteToken === null ? null : $school->url("invite/{$this->inviteToken}"),
                'expiresAfterDays' => (int) config('schools.guardian_invite_expires_after_days'),
            ],
        );
    }
}
