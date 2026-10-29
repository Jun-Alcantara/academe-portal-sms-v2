<?php

namespace App\Mail;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The email a guardian gets when the school sends an application back: the
 * school's note on what to fix, and the status page where they fix it.
 */
class ApplicationSentBack extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Application $application) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Changes needed on your application to {$this->application->school->name} ({$this->application->reference})",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.application-sent-back',
            with: [
                'schoolName' => $this->application->school->name,
                'studentName' => $this->application->studentName(),
                'schoolYearName' => $this->application->schoolYear->name,
                'reference' => $this->application->reference,
                'note' => $this->application->staff_note,
                'statusUrl' => $this->application->school->url('online-admission/status'),
            ],
        );
    }
}
