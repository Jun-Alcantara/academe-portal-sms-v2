<?php

namespace App\Mail;

use App\Models\Payment;
use App\Models\PaymentLine;
use App\Payments\Peso;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The email a family gets when the cashier records a payment: how much, the
 * invoice no., the day, and what it paid for. It lets the family see exactly
 * what the school wrote down.
 */
class PaymentRecorded extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Payment $payment) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Payment received by {$this->payment->school->name} (Invoice no. {$this->payment->or_number})",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.payment-recorded',
            with: [
                'schoolName' => $this->payment->school->name,
                'studentName' => $this->payment->student->fullName(),
                'amount' => Peso::format($this->payment->amount_centavos),
                'orNumber' => $this->payment->or_number,
                'paidOn' => $this->payment->paid_on->format('F j, Y'),
                'category' => $this->payment->category_name,
                'reference' => $this->payment->reference_number,
                'lines' => $this->payment->lines->map(fn (PaymentLine $line) => [
                    'label' => $line->label,
                    'amount' => Peso::format($line->amount_centavos),
                ])->all(),
            ],
        );
    }
}
