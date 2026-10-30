<?php

namespace App\Http\Controllers\School\Payments;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\School\Payments\VoidPaymentRequest;
use App\Models\Payment;
use App\Models\User;
use App\Payments\NotifyFamily;
use App\Payments\PaymentRows;
use App\Payments\VoidPayment;
use App\Tenancy\CurrentSchool;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Every payment taken in a date range, today unless asked otherwise, with a
 * total for each category so the cashier can count the drawer. Voided ones
 * are shown, crossed out, and left out of the totals.
 *
 * Voiding a payment lives here too, though it is reached from wherever the
 * payment is shown.
 */
class PaymentController extends Controller
{
    public function __construct(private readonly PaymentRows $rows) {}

    public function index(Request $request): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();
        [$from, $to] = $this->range($request);
        $recorder = $request->integer('recorded_by') ?: null;
        $canVoid = $request->user()->can(Permission::VoidPayments->value);

        $payments = $school->payments()
            ->with(PaymentRows::WITH)
            ->whereDate('paid_on', '>=', $from->toDateString())
            ->whereDate('paid_on', '<=', $to->toDateString())
            ->when($recorder !== null, fn ($query) => $query->where('recorded_by', $recorder))
            ->orderBy('paid_on')
            ->orderBy('id')
            ->get();

        return Inertia::render('School/Payments/Index', [
            'filters' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'recordedBy' => $recorder === null ? '' : (string) $recorder,
            ],
            'payments' => $payments->map(fn (Payment $payment) => $this->rows->row($payment, $canVoid))->values(),
            'totals' => $this->totals($payments),
            'recorders' => $this->recorders(),
            'listUrl' => route('school.payments'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    public function void(VoidPaymentRequest $request, Payment $payment, VoidPayment $voider, NotifyFamily $family): RedirectResponse
    {
        $payment = $voider->void($payment, $request->validated('reason'), $request->user());

        $family->voided($payment);

        return back()->with('status', "Invoice no. {$payment->or_number} is voided. What it paid is owed again.");
    }

    /**
     * The dates asked for, or today. A range given backwards is turned
     * around rather than refused.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function range(Request $request): array
    {
        $read = function (string $key) use ($request): CarbonImmutable {
            $value = (string) $request->query($key, '');

            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1
                ? CarbonImmutable::createFromFormat('Y-m-d', $value)->startOfDay()
                : CarbonImmutable::today();
        };

        $from = $read('from');
        $to = $read('to');

        return $from->gt($to) ? [$to, $from] : [$from, $to];
    }

    /**
     * What came in for each category, and all together. Voided payments
     * took nothing in, so they are left out.
     *
     * @param  Collection<int, Payment>  $payments
     * @return array{byCategory: list<array{name: string, count: int, amount: int}>, overall: int, count: int}
     */
    private function totals(Collection $payments): array
    {
        $counted = $payments->reject(fn (Payment $payment) => $payment->isVoided());

        return [
            'byCategory' => $counted->groupBy('category_name')
                ->map(fn (Collection $group, string $name) => [
                    'name' => $name,
                    'count' => $group->count(),
                    'amount' => $group->sum('amount_centavos'),
                ])
                ->sortBy('name')
                ->values()
                ->all(),
            'overall' => $counted->sum('amount_centavos'),
            'count' => $counted->count(),
        ];
    }

    /**
     * Everyone who has recorded a payment at the school, for the filter.
     *
     * @return list<array{value: string, label: string}>
     */
    private function recorders(): array
    {
        $school = app(CurrentSchool::class)->getOrFail();

        return User::query()
            ->whereIn('id', $school->payments()->whereNotNull('recorded_by')->select('recorded_by'))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $user) => ['value' => (string) $user->id, 'label' => $user->name])
            ->all();
    }
}
