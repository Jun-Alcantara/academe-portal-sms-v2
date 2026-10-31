<?php

namespace App\Fees;

use App\Enums\PaymentMode;
use App\Models\PaymentInstructionMethod;
use App\Models\School;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Writes how a school takes payment.
 *
 * Choosing the Academe Portal page only switches the mode. The school's own
 * instructions, payment methods, QR images and notification addresses are
 * all kept: the cashier still records payments through those methods, and
 * switching back finds everything as it was.
 *
 * Files are handled the way a school's logo is. New QR codes are stored
 * before anything is written, so a failed upload changes nothing, and
 * removed from disk again if the write fails. Old ones are deleted only once
 * nothing points at them, so no record is ever left holding a path to a file
 * that is gone.
 *
 * Every save, either way, records when it happened. Choosing the Academe
 * Portal page can leave the school looking exactly as it did before anyone
 * opened the screen, so the record is the only way the dashboard's
 * "Getting started" list can tell that a choice was made.
 */
class SavePaymentSettings
{
    private const QR_FOLDER = 'payment-qr-codes';

    /**
     * @param  list<array{id?: int|null, name: string, category?: int|string|null, account_number: string, account_name: string, qr?: UploadedFile|null, remove_qr?: bool|null}>  $methods
     * @param  list<string>  $recipients
     */
    public function save(School $school, PaymentMode $mode, ?string $instructions, array $methods, array $recipients): void
    {
        if ($mode === PaymentMode::AcademePortal) {
            $school->update([
                'payment_mode' => PaymentMode::AcademePortal,
                'payment_settings_saved_at' => now(),
            ]);

            return;
        }

        $stored = [];

        foreach ($methods as $index => $method) {
            if (($method['qr'] ?? null) instanceof UploadedFile) {
                $stored[$index] = $method['qr']->store(School::uploadFolder($school->subdomain, self::QR_FOLDER), 'public');
            }
        }

        try {
            $letGo = DB::transaction(fn () => $this->writeInstructions($school, $instructions, $methods, $recipients, $stored));
        } catch (Throwable $exception) {
            $this->forget(array_values($stored));

            throw $exception;
        }

        $this->forget($letGo);
    }

    /**
     * @param  list<array<string, mixed>>  $methods
     * @param  list<string>  $recipients
     * @param  array<int, string>  $stored  the QR codes just uploaded, by method
     * @return list<string> the QR files nothing points at any more
     */
    private function writeInstructions(School $school, ?string $instructions, array $methods, array $recipients, array $stored): array
    {
        $school->update([
            'payment_mode' => PaymentMode::Instructions,
            'payment_instructions' => $instructions,
            'payment_notification_emails' => $recipients,
            'payment_settings_saved_at' => now(),
        ]);

        $letGo = [];
        $kept = [];

        foreach ($methods as $position => $input) {
            // Through the school, so another school's id finds nothing.
            $method = empty($input['id']) ? null : $school->paymentInstructionMethods()->find($input['id']);
            $method ??= new PaymentInstructionMethod(['school_id' => $school->id]);

            $qrPath = $method->qr_path;

            if (isset($stored[$position]) || ! empty($input['remove_qr'])) {
                if ($qrPath !== null) {
                    $letGo[] = $qrPath;
                }

                $qrPath = $stored[$position] ?? null;
            }

            $method->fill([
                'name' => trim($input['name']),
                'payment_category_id' => empty($input['category']) ? null : (int) $input['category'],
                'account_number' => trim($input['account_number']),
                'account_name' => trim($input['account_name']),
                'qr_path' => $qrPath,
                'position' => $position,
            ])->save();

            $kept[] = $method->id;
        }

        $dropped = $school->paymentInstructionMethods()->whereNotIn('id', $kept);
        $letGo = [...$letGo, ...(clone $dropped)->whereNotNull('qr_path')->pluck('qr_path')->all()];
        $dropped->delete();

        return $letGo;
    }

    /**
     * @param  list<string>  $paths
     */
    private function forget(array $paths): void
    {
        if ($paths !== []) {
            Storage::disk('public')->delete($paths);
        }
    }
}
