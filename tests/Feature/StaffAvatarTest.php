<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Enums\StaffAction;
use App\Models\School;
use App\Models\StaffEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ManagesStaff;
use Tests\TestCase;

/**
 * A staff member's profile picture: giving them one, replacing it, taking it
 * away, and who is allowed to do any of that.
 *
 * Nobody has to have one. What the screens fall back to (their initials) is
 * worked out where they are drawn, so there is nothing here about it.
 */
class StaffAvatarTest extends TestCase
{
    use ManagesStaff, RefreshDatabase;

    private School $school;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Storage::fake('public');

        $this->school = $this->openSchool();
        $this->admin = $this->person($this->school, [School::ADMIN_ROLE]);
    }

    private function picture(string $name = 'face.jpg'): UploadedFile
    {
        return UploadedFile::fake()->image($name, 400, 400);
    }

    public function test_a_staff_member_starts_with_no_picture(): void
    {
        $ana = $this->person($this->school, ['Cashier'], ['name' => 'Ana Reyes']);

        $this->assertNull($ana->avatar_path);
        $this->assertNull($ana->avatarUrl());

        $this->actingAs($this->admin)->get($this->school->url("staff/{$ana->id}"))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('staff.avatarUrl', null));
    }

    public function test_someone_with_manage_staff_can_give_a_staff_member_a_picture(): void
    {
        $ana = $this->person($this->school, ['Cashier']);

        $this->actingAs($this->admin)
            ->post($this->school->url("staff/{$ana->id}/avatar"), ['avatar' => $this->picture()])
            ->assertSessionHasNoErrors();

        $path = $ana->fresh()->avatar_path;

        $this->assertStringStartsWith("{$this->school->subdomain}/staff-avatars/", $path);
        Storage::disk('public')->assertExists($path);

        $this->actingAs($this->admin)->get($this->school->url("staff/{$ana->id}"))
            ->assertInertia(fn ($page) => $page->where('staff.avatarUrl', Storage::disk('public')->url($path)));
    }

    public function test_the_staff_list_carries_each_persons_picture(): void
    {
        $ana = $this->person($this->school, ['Cashier'], ['name' => 'Ana Reyes']);

        $this->actingAs($this->admin)
            ->post($this->school->url("staff/{$ana->id}/avatar"), ['avatar' => $this->picture()]);

        $this->actingAs($this->admin)->get($this->school->url('staff'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('staff', function ($staff) {
                $row = collect($staff)->firstWhere('name', 'Ana Reyes');

                return is_string($row['avatarUrl']) && $row['avatarUrl'] !== '';
            }));
    }

    public function test_replacing_a_picture_lets_the_old_file_go(): void
    {
        $ana = $this->person($this->school, ['Cashier']);

        $this->actingAs($this->admin)
            ->post($this->school->url("staff/{$ana->id}/avatar"), ['avatar' => $this->picture('first.jpg')]);
        $first = $ana->fresh()->avatar_path;

        $this->actingAs($this->admin)
            ->post($this->school->url("staff/{$ana->id}/avatar"), ['avatar' => $this->picture('second.jpg')]);
        $second = $ana->fresh()->avatar_path;

        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);
    }

    public function test_a_picture_can_be_taken_away_and_leaves_nothing_behind(): void
    {
        $ana = $this->person($this->school, ['Cashier']);

        $this->actingAs($this->admin)
            ->post($this->school->url("staff/{$ana->id}/avatar"), ['avatar' => $this->picture()]);
        $path = $ana->fresh()->avatar_path;

        $this->actingAs($this->admin)
            ->post($this->school->url("staff/{$ana->id}/avatar/remove"))
            ->assertSessionHasNoErrors();

        $this->assertNull($ana->fresh()->avatar_path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_a_file_that_is_not_a_picture_is_refused(): void
    {
        $ana = $this->person($this->school, ['Cashier']);

        $this->actingAs($this->admin)->post($this->school->url("staff/{$ana->id}/avatar"), [
            'avatar' => UploadedFile::fake()->create('payroll.pdf', 20, 'application/pdf'),
        ])->assertSessionHasErrors('avatar');

        $this->assertNull($ana->fresh()->avatar_path);
    }

    public function test_a_picture_bigger_than_the_limit_is_refused(): void
    {
        $ana = $this->person($this->school, ['Cashier']);
        $tooBig = config('schools.max_avatar_kilobytes') + 1;

        $this->actingAs($this->admin)->post($this->school->url("staff/{$ana->id}/avatar"), [
            'avatar' => UploadedFile::fake()->create('huge.jpg', $tooBig, 'image/jpeg'),
        ])->assertSessionHasErrors('avatar');

        $this->assertNull($ana->fresh()->avatar_path);
    }

    public function test_an_upload_with_no_file_is_refused(): void
    {
        $ana = $this->person($this->school, ['Cashier']);

        $this->actingAs($this->admin)->post($this->school->url("staff/{$ana->id}/avatar"))
            ->assertSessionHasErrors('avatar');
    }

    public function test_someone_beyond_your_reach_keeps_their_picture_even_by_a_direct_request(): void
    {
        $this->customRole($this->school, 'HR', [Permission::ManageStaff->value]);
        $hr = $this->person($this->school, ['HR']);

        $this->actingAs($hr)
            ->post($this->school->url("staff/{$this->admin->id}/avatar"), ['avatar' => $this->picture()])
            ->assertForbidden();

        $this->assertNull($this->admin->fresh()->avatar_path);
    }

    public function test_someone_beyond_your_reach_cannot_have_their_picture_taken_away(): void
    {
        $this->customRole($this->school, 'HR', [Permission::ManageStaff->value]);
        $hr = $this->person($this->school, ['HR']);

        $this->actingAs($this->admin)
            ->post($this->school->url("staff/{$this->admin->id}/avatar"), ['avatar' => $this->picture()]);

        $this->actingAs($hr)
            ->post($this->school->url("staff/{$this->admin->id}/avatar/remove"))
            ->assertForbidden();

        $this->assertNotNull($this->admin->fresh()->avatar_path);
    }

    public function test_without_manage_staff_the_picture_cannot_be_touched_at_all(): void
    {
        $ana = $this->person($this->school, ['Cashier']);
        $teacher = $this->person($this->school, ['Teacher']);

        $this->actingAs($teacher)
            ->post($this->school->url("staff/{$ana->id}/avatar"), ['avatar' => $this->picture()])
            ->assertForbidden();

        $this->assertNull($ana->fresh()->avatar_path);
    }

    public function test_changing_and_removing_a_picture_are_both_recorded(): void
    {
        $ana = $this->person($this->school, ['Cashier']);

        $this->actingAs($this->admin)
            ->post($this->school->url("staff/{$ana->id}/avatar"), ['avatar' => $this->picture()]);
        $this->actingAs($this->admin)
            ->post($this->school->url("staff/{$ana->id}/avatar/remove"));

        $events = StaffEvent::query()
            ->where('subject_id', $ana->id)
            ->where('action', StaffAction::AvatarChanged)
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $events);
        $this->assertSame($this->admin->id, $events[0]->actor_id);
        $this->assertNull($events[0]->summary());
        $this->assertSame('Back to their initials.', $events[1]->summary());

        $this->actingAs($this->admin)->get($this->school->url("staff/{$ana->id}"))
            ->assertInertia(fn ($page) => $page->where('history', fn ($history) => collect($history)
                ->where('action', 'Changed the profile picture')
                ->count() === 2));
    }

    public function test_removing_a_picture_nobody_has_changes_nothing(): void
    {
        $ana = $this->person($this->school, ['Cashier']);

        $this->actingAs($this->admin)
            ->post($this->school->url("staff/{$ana->id}/avatar/remove"))
            ->assertSessionHasNoErrors();

        $this->assertNull($ana->fresh()->avatar_path);
        $this->assertSame(0, StaffEvent::query()
            ->where('subject_id', $ana->id)
            ->where('action', StaffAction::AvatarChanged)
            ->count());
    }

    public function test_another_schools_staff_member_is_not_found(): void
    {
        $other = $this->openSchool('other');
        $theirs = $this->person($other, ['Cashier']);

        $this->actingAs($this->admin)
            ->post($this->school->url("staff/{$theirs->id}/avatar"), ['avatar' => $this->picture()])
            ->assertNotFound();
    }
}
