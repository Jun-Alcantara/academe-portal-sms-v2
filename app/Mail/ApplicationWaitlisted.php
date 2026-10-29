<?php

namespace App\Mail;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The email a guardian gets when the school puts an application on its
 * waiting list, with the school's note if it wrote one.
 */
class ApplicationWaitlisted extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Application $application) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Your application to {$this->application->school->name} is on the waiting list ({$this->application->reference})",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.application-waitlisted',
            with: [
                'schoolName' => $this->application->school->name,
                'studentName' => $this->application->studentName(),
                'schoolYearName' => $this->application->schoolYear->name,
                'gradeLevelName' => $this->application->gradeLevel->name,
                'reference' => $this->application->reference,
                'note' => $this->application->staff_note,
                'statusUrl' => $this->application->school->url('online-admission/status'),
            ],
        );
    }
}
