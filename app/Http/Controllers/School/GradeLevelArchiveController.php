<?php

namespace App\Http\Controllers\School;

use App\GradeLevels\ArchiveGradeLevels;
use App\Http\Controllers\Controller;
use App\Models\GradeLevel;
use App\Models\LevelCategory;
use App\Models\School;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;

/**
 * Archiving and restoring grade levels and groups, one row at a time.
 *
 * Each is an address of its own rather than part of the save, so that a save
 * can never make anything disappear, and so the server alone says what still
 * relies on a row. There is no address that deletes one: sections, price
 * lists and past years point at it for good.
 *
 * A refusal comes back as an `archive` error, which the screen shows above
 * the editor.
 */
class GradeLevelArchiveController extends Controller
{
    public function __construct(private readonly ArchiveGradeLevels $archiver) {}

    public function archiveLevel(GradeLevel $gradeLevel): RedirectResponse
    {
        $this->archiver->archiveLevel($this->school(), $gradeLevel);

        return back()->with('status', "{$gradeLevel->name} has been archived. Its sections and price lists are kept.");
    }

    public function restoreLevel(GradeLevel $gradeLevel): RedirectResponse
    {
        $this->archiver->restoreLevel($this->school(), $gradeLevel);

        return back()->with('status', "{$gradeLevel->name} has been restored, back in its place.");
    }

    public function archiveGroup(LevelCategory $levelCategory): RedirectResponse
    {
        $this->archiver->archiveGroup($this->school(), $levelCategory);

        return back()->with('status', "{$levelCategory->name} has been archived, with its grade levels. Their sections and price lists are kept.");
    }

    public function restoreGroup(LevelCategory $levelCategory): RedirectResponse
    {
        $this->archiver->restoreGroup($this->school(), $levelCategory);

        return back()->with('status', "{$levelCategory->name} has been restored, back in its place.");
    }

    private function school(): School
    {
        return app(CurrentSchool::class)->getOrFail();
    }
}
