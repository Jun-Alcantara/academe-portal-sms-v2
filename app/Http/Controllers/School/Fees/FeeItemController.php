<?php

namespace App\Http\Controllers\School\Fees;

use App\Fees\FeeSetupDependants;
use App\Fees\SaveFeeItems;
use App\Http\Controllers\Controller;
use App\Http\Requests\School\Fees\SaveFeeItemsRequest;
use App\Models\FeeCategory;
use App\Models\FeeItem;
use App\Models\FeeItemOption;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * What a school charges for: the list, how it is grouped, and what each
 * item costs where it has priced choices.
 *
 * One Save covers everything the person has changed, and says how much
 * that is before they press it. What it sends is the changed items only,
 * never the whole list: the list runs to tens or hundreds and the screen
 * searches through it, so writing all of it would mean rewriting rows
 * nobody has looked at.
 *
 * Nothing is arranged by hand. Items read A to Z inside their group, and
 * the groups are the only thing the school puts in an order of its own.
 */
class FeeItemController extends Controller
{
    public function __construct(
        private readonly SaveFeeItems $saver,
        private readonly FeeSetupDependants $dependants,
    ) {}

    public function index(): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();

        return Inertia::render('School/Fees/Items', [
            /*
             * Every item, not a page of them. They are names and a handful
             * of prices — a few hundred of those is a small payload, and
             * sending the lot is what lets searching and grouping happen
             * the instant someone types instead of after a round trip.
             */
            'items' => $school->feeItems()->inUse()->with('options')
                ->get()
                ->map(fn (FeeItem $item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'categoryId' => $item->fee_category_id,
                    'paidUponEnrollment' => $item->paid_upon_enrollment,
                    'options' => $item->options
                        ->map(fn (FeeItemOption $option) => [
                            'id' => $option->id,
                            'name' => $option->name,
                            'priceCentavos' => $option->price_centavos,
                        ])->values(),
                    /*
                     * Sent with the list rather than fetched when the
                     * remove button is pressed, so the warning can say what
                     * it is about to disturb the moment it opens.
                     */
                    'dependants' => $this->readableDependants($this->dependants->forFeeItem($item)),
                    'removeUrl' => route('school.fees.items.destroy', $item),
                ])->values(),

            'categories' => $school->feeCategories()->withCount(['feeItems' => fn ($query) => $query->whereNull('hidden_at')])->get()
                ->map(fn (FeeCategory $category) => [
                    'id' => $category->id,
                    'name' => $category->name,
                    // So removing a group can say how many items it holds.
                    'itemCount' => $category->fee_items_count,
                ])->values(),

            'saveUrl' => route('school.fees.items.save'),
            'categoriesUrl' => route('school.fees.categories.update'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    /** Everything the person changed, written together or not at all. */
    public function save(SaveFeeItemsRequest $request): RedirectResponse
    {
        $counts = $this->saver->save(
            app(CurrentSchool::class)->getOrFail(),
            $request->validated('items'),
        );

        return back()->with('status', $this->saidPlainly($counts));
    }

    /**
     * Remove a fee item, hiding it if anything relies on it.
     *
     * The screen has already said what relies on it and how many. Nothing
     * does, so it goes for good; something does, so it is hidden instead —
     * it stops being offered anywhere new and every price list and student
     * already pointing at it is left exactly as it was.
     *
     * The choice is made here and not on the screen. A request aimed
     * straight at this address has to take the same path, or hiding is a
     * courtesy rather than a rule.
     */
    public function destroy(FeeItem $item): RedirectResponse
    {
        $relied = $this->dependants->forFeeItem($item);

        if ($this->dependants->anything($relied)) {
            $item->update(['hidden_at' => now()]);

            return back()->with(
                'status',
                "{$item->name} has been removed from your fee items. What already uses it is unchanged.",
            );
        }

        $name = $item->name;
        $item->delete();

        return back()->with('status', "{$name} has been removed.");
    }

    /**
     * What the save did, in the same words the button offered to do it:
     * "3 fee items added, 5 saved."
     *
     * @param  array{added: int, updated: int}  $counts
     */
    private function saidPlainly(array $counts): string
    {
        $said = [];

        if ($counts['added'] > 0) {
            $said[] = $counts['added'].' '.($counts['added'] === 1 ? 'fee item' : 'fee items').' added';
        }

        if ($counts['updated'] > 0) {
            $said[] = $counts['updated'].' saved';
        }

        return $said === [] ? 'Nothing had changed.' : ucfirst(implode(', ', $said)).'.';
    }

    /**
     * Counts as the screen reads them out — "2 grade level price lists".
     *
     * @param  array<string, int>  $dependants
     * @return list<array{label: string, count: int}>
     */
    private function readableDependants(array $dependants): array
    {
        return collect($dependants)
            ->filter(fn (int $count) => $count > 0)
            ->map(fn (int $count, string $label) => ['label' => $label, 'count' => $count])
            ->values()
            ->all();
    }
}
