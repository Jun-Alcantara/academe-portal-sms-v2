<?php

namespace App\Payments;

use App\Mail\PaymentRecorded;
use App\Mail\PaymentVoided;
use App\Models\Payment;
use Illuminate\Support\Facades\Mail;

/**
 * Tells the family what the school wrote down about their money: a payment
 * recorded, or one voided. Sent to the guardian email on the student's
 * application; a student without one gets nothing, and everything else
 * still works from the school's side.
 */
class NotifyFamily
{
    public function recorded(Payment $payment): void
    {
        $email = $this->emailFor($payment);

        if ($email !== null) {
            Mail::to($email)->send(new PaymentRecorded($payment->loadMissing('lines', 'student', 'school')));
        }
    }

    public function voided(Payment $payment): void
    {
        $email = $this->emailFor($payment);

        if ($email !== null) {
            Mail::to($email)->send(new PaymentVoided($payment->loadMissing('student', 'school')));
        }
    }

    private function emailFor(Payment $payment): ?string
    {
        $email = $payment->student->application?->guardian_email;

        return $email === null || trim($email) === '' ? null : $email;
    }
}
