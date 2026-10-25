<?php

namespace App\Http\Controllers\School\Fees;

use App\Fees\SyncDiscountTypes;
use App\Http\Controllers\Controller;
use App\Http\Requests\School\Fees\SaveDiscountTypesRequest;
use App\Models\DiscountType;
use App\Models\FeeCategory;
use App\Models\FeeItem;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The discounts a school offers, and the order they apply in.
 *
 * Staff will hand these out by picking one from the list, so the list has to
 * exist first. The order is saved with it and is not cosmetic: a student
 * with two discounts has them taken off in this order (see ApplyDiscounts).
 */
class DiscountTypeController extends Controller
{
    public function __construct(private readonly SyncDiscountTypes $syncer) {}

    public function index(): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();

        return Inertia::render('School/Fees/Discounts', [
            'discounts' => $school->discountTypes()->with('feeItems:id')->get()
                ->map(fn (DiscountType $discount) => [
                    'id' => $discount->id,
                    'name' => $discount->name,
                    'kind' => $discount->kind->value,
                    'amount' => $discount->amount,
                    /*
                     * Strings, because the checklist they are ticked on
                     * deals in strings. A hidden fee item a discount still
                     * names is left out: it can no longer be ticked, and
                     * the next save quietly lets it go.
                     */
                    'feeItemIds' => $discount->feeItems->pluck('id')->map(fn (int $id) => (string) $id)->values(),
                ])->values(),

            'feeItemGroups' => $this->feeItemGroups(),
            'feeItemsUrl' => route('school.fees.items'),
            'saveUrl' => route('school.fees.discounts.save'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    /** The whole list, written together or not at all. */
    public function save(SaveDiscountTypesRequest $request): RedirectResponse
    {
        $this->syncer->sync(app(CurrentSchool::class)->getOrFail(), $request->validated('discounts'), $request->user());

        return back()->with('status', 'Your discounts have been saved.');
    }

    /**
     * The fee items a discount can come off, grouped the way the fee items
     * screen groups them, ungrouped ones last.
     *
     * @return list<array{label: string, permissions: list<array{value: string, label: string}>}>
     */
    private function feeItemGroups(): array
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $items = $school->feeItems()->inUse()->get()->groupBy('fee_category_id');

        $asOptions = fn ($group) => $group
            ->map(fn (FeeItem $item) => ['value' => (string) $item->id, 'label' => $item->name])
            ->values()
            ->all();

        $groups = $school->feeCategories()->get()
            ->filter(fn (FeeCategory $category) => $items->has($category->id))
            ->map(fn (FeeCategory $category) => [
                'label' => $category->name,
                'permissions' => $asOptions($items->get($category->id)),
            ])
            ->values()
            ->all();

        if ($items->has('')) {
            $groups[] = ['label' => 'Not grouped', 'permissions' => $asOptions($items->get(''))];
        }

        return $groups;
    }
}
