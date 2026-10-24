<?php

namespace App\Mail;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The email a guardian gets when an application is declined, with the
 * school's reason, so the family knows where they stand.
 */
class ApplicationDeclined extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Application $application) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "About your application to {$this->application->school->name} ({$this->application->reference})",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.application-declined',
            with: [
                'schoolName' => $this->application->school->name,
                'studentName' => $this->application->studentName(),
                'schoolYearName' => $this->application->schoolYear->name,
                'reference' => $this->application->reference,
                'reason' => $this->application->decline_reason,
            ],
        );
    }
}
