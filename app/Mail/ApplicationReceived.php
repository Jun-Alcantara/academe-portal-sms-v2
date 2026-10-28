<?php

namespace App\Mail;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The email a guardian gets when an application is sent: proof the school
 * has it, the reference number to quote, and where to check on it.
 */
class ApplicationReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Application $application) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "{$this->application->school->name} received your application ({$this->application->reference})",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.application-received',
            with: [
                'schoolName' => $this->application->school->name,
                'studentName' => $this->application->studentName(),
                'reference' => $this->application->reference,
                'schoolYearName' => $this->application->schoolYear->name,
                'statusUrl' => $this->application->school->url('online-admission/status'),
            ],
        );
    }
}
