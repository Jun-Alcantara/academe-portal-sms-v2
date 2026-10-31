<?php

namespace App\Http\Controllers\School\Staff;

use App\Enums\StaffAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\School\Staff\UpdateStaffAvatarRequest;
use App\Models\School;
use App\Models\StaffEvent;
use App\Models\User;
use App\Staff\StaffRules;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * A staff member's profile picture.
 *
 * Its own controller because it is its own form: a picture is picked and
 * saved on its own, without carrying the name and email along with it.
 *
 * Nobody has to have one. Taking it away is a real action with its own
 * address, and what it leaves behind is the person's initials, never a
 * missing picture.
 */
class StaffAvatarController extends Controller
{
    public function __construct(private StaffRules $rules) {}

    public function update(UpdateStaffAvatarRequest $request, User $staff): RedirectResponse
    {
        $actor = $request->user();
        $this->rules->ensureCanManage($actor, $staff);

        /*
         * The new file is stored before the old one is forgotten, and the old
         * one deleted only once the record points at the new one, the same
         * order a school's logo is replaced in. A record holding a path to a
         * file that is gone shows a broken picture on every screen it is on.
         */
        $previous = $staff->avatar_path;
        $folder = School::uploadFolder(app(CurrentSchool::class)->getOrFail()->subdomain, 'staff-avatars');
        $staff->update(['avatar_path' => $request->file('avatar')->store($folder, 'public')]);

        $this->forget($previous);

        StaffEvent::record($staff, StaffAction::AvatarChanged, $actor);

        return back()->with('status', 'Their profile picture has been saved.');
    }

    public function destroy(Request $request, User $staff): RedirectResponse
    {
        $actor = $request->user();
        $this->rules->ensureCanManage($actor, $staff);

        if ($staff->avatar_path === null) {
            return back();
        }

        $previous = $staff->avatar_path;
        $staff->update(['avatar_path' => null]);

        $this->forget($previous);

        StaffEvent::record($staff, StaffAction::AvatarChanged, $actor, ['removed' => true]);

        return back()->with('status', 'Their profile picture has been removed.');
    }

    /**
     * Delete a picture that nothing points at any more.
     *
     * Every upload is stored under a name of its own, so the file being let
     * go here is never the one just saved.
     */
    private function forget(?string $path): void
    {
        if ($path !== null) {
            Storage::disk('public')->delete($path);
        }
    }
}
