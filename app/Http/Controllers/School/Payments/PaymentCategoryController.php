<?php

namespace App\Http\Controllers\School\Payments;

use App\Http\Controllers\Controller;
use App\Http\Requests\School\Payments\UpdatePaymentCategoriesRequest;
use App\Models\PaymentCategory;
use App\Payments\SyncPaymentCategories;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The school's own list of how money reaches it: Cash, GCash, a bank
 * transfer. The cashier picks one for every payment, and a payment method
 * on Payment Settings may say which it is.
 */
class PaymentCategoryController extends Controller
{
    public function index(): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $offered = $school->paymentCategories()->offered()->withCount(['payments', 'paymentMethods'])->get();

        return Inertia::render('School/Settings/PaymentCategories', [
            'categories' => $offered
                ->reject(fn (PaymentCategory $category) => $category->is_cash)
                ->map(fn (PaymentCategory $category) => [
                    'key' => "saved-{$category->id}",
                    'id' => $category->id,
                    'name' => $category->name,
                    'used' => $category->payments_count + $category->payment_methods_count > 0,
                ])
                ->values(),
            'saveUrl' => route('school.settings.payment_categories.save'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    public function save(UpdatePaymentCategoriesRequest $request, SyncPaymentCategories $sync): RedirectResponse
    {
        $sync->sync(
            app(CurrentSchool::class)->getOrFail(),
            array_map(
                fn (array $category) => ['id' => $category['id'] === null ? null : (int) $category['id'], 'name' => $category['name']],
                $request->validated('categories'),
            ),
        );

        return back()->with('status', 'Your payment categories have been saved.');
    }
}
