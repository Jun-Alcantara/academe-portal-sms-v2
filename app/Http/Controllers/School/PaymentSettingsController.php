<?php

namespace App\Http\Controllers\School;

use App\Enums\PaymentMethodCategory;
use App\Enums\PaymentMode;
use App\Fees\SavePaymentSettings;
use App\Http\Controllers\Controller;
use App\Http\Requests\School\SavePaymentSettingsRequest;
use App\Models\PaymentInstructionMethod;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * How a school takes payment: Academe Portal's own payment page, or the
 * school's own accounts with its own written instructions.
 *
 * This only records the choice and its details. Nothing here takes a
 * payment; the screens that do will read what is saved here.
 */
class PaymentSettingsController extends Controller
{
    public function __construct(private readonly SavePaymentSettings $saver) {}

    public function index(): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();

        return Inertia::render('School/Settings/Payment', [
            'mode' => $school->payment_mode->value,
            'instructions' => $school->payment_instructions ?? '',
            'recipients' => implode(', ', $school->payment_notification_emails ?? []),
            'methods' => $school->paymentInstructionMethods()->get()
                ->map(fn (PaymentInstructionMethod $method) => [
                    'id' => $method->id,
                    'name' => $method->name,
                    'category' => $method->category?->value,
                    'accountNumber' => $method->account_number,
                    'accountName' => $method->account_name,
                    'qrUrl' => $method->qrUrl(),
                ])->values(),
            'categories' => PaymentMethodCategory::options(),
            'saveUrl' => route('school.settings.payment.save'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    public function save(SavePaymentSettingsRequest $request): RedirectResponse
    {
        $mode = PaymentMode::from($request->validated('mode'));

        $this->saver->save(
            app(CurrentSchool::class)->getOrFail(),
            $mode,
            $request->validated('instructions'),
            $request->validated('methods') ?? [],
            $request->recipients(),
        );

        return back()->with('status', $mode === PaymentMode::AcademePortal
            ? 'Families will pay through the Academe Portal payment page.'
            : 'Your payment instructions have been saved.');
    }
}
