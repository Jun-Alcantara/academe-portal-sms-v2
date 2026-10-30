<?php

namespace App\Mail;

use App\Models\Payment;
use App\Payments\Peso;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The email a family gets when a payment they made is voided, with the
 * reason the school gave. What it paid is owed again.
 */
class PaymentVoided extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Payment $payment) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "A payment was voided by {$this->payment->school->name} (Invoice no. {$this->payment->or_number})",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.payment-voided',
            with: [
                'schoolName' => $this->payment->school->name,
                'studentName' => $this->payment->student->fullName(),
                'amount' => Peso::format($this->payment->amount_centavos),
                'orNumber' => $this->payment->or_number,
                'paidOn' => $this->payment->paid_on->format('F j, Y'),
                'reason' => $this->payment->void_reason,
            ],
        );
    }
}
