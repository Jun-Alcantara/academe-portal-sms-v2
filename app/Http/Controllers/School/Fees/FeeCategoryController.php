<?php

namespace App\Http\Controllers\School\Fees;

use App\Fees\SyncFeeCategories;
use App\Http\Controllers\Controller;
use App\Http\Requests\School\Fees\UpdateFeeCategoriesRequest;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;

/**
 * How a school groups what it charges for.
 *
 * Saved as one short list, unlike the fee items it groups: a school has a
 * handful of groups, they are all on screen together in one box, and they
 * are dragged as a set.
 */
class FeeCategoryController extends Controller
{
    public function __construct(private readonly SyncFeeCategories $sync) {}

    public function update(UpdateFeeCategoriesRequest $request): RedirectResponse
    {
        $this->sync->sync(
            app(CurrentSchool::class)->getOrFail(),
            $request->validated('categories'),
        );

        return back()->with('status', 'Your fee groups have been saved.');
    }
}
