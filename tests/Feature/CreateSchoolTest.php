<?php

namespace Tests\Feature;

use App\Enums\SchoolStatus;
use App\Mail\SchoolAdminInvitation;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The Super Admin's school list, and the form that creates a school.
 */
class CreateSchoolTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Mail::fake();
    }

    private function superAdmin(): User
    {
        return User::factory()->create(['is_super_admin' => true]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return [
            'subdomain' => 'mpnhs',
            'name' => 'Mariano Ponce National High School',
            'prefix' => 'MPNHS',
            'logo' => UploadedFile::fake()->image('logo.png'),
            'admin_email' => 'principal@example.com',
            ...$overrides,
        ];
    }

    public function test_a_super_admin_can_reach_the_create_form(): void
    {
        $this->actingAs($this->superAdmin())
            ->get(route('admin.schools.create'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Schools/Create')
                // The screen shows the full address as it is typed, so it is
                // handed the base rather than guessing at it.
                ->where('baseDomain', config('schools.base_domain')));
    }

    public function test_creating_a_school_saves_it_as_pending_setup(): void
    {
        $this->actingAs($this->superAdmin())
            ->post(route('admin.schools.store'), $this->validPayload())
            ->assertRedirect(route('admin.dashboard'));

        $school = School::firstWhere('subdomain', 'mpnhs');

        $this->assertNotNull($school);
        $this->assertSame(SchoolStatus::PendingSetup, $school->status);
        $this->assertSame('Mariano Ponce National High School', $school->name);
    }

    public function test_creating_a_school_stores_the_logo_and_sends_the_invite(): void
    {
        $this->actingAs($this->superAdmin())
            ->post(route('admin.schools.store'), $this->validPayload());

        $school = School::firstWhere('subdomain', 'mpnhs');

        $this->assertStringStartsWith('mpnhs/logos/', $school->logo_path);
        Storage::disk('public')->assertExists($school->logo_path);

        Mail::assertSent(
            SchoolAdminInvitation::class,
            fn (SchoolAdminInvitation $mail) => $mail->hasTo('principal@example.com')
                && $mail->school->is($school)
        );

        $this->assertDatabaseHas('school_invites', [
            'school_id' => $school->id,
            'email' => 'principal@example.com',
            'accepted_at' => null,
        ]);
    }

    public function test_the_new_school_appears_on_the_list(): void
    {
        $this->actingAs($this->superAdmin())
            ->post(route('admin.schools.store'), $this->validPayload());

        $this->actingAs($this->superAdmin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Schools/Index')
                ->has('schools', 1)
                ->where('schools.0.name', 'Mariano Ponce National High School')
                ->where('schools.0.host', 'mpnhs.localhost:8000')
                ->where('schools.0.statusLabel', 'Pending setup'));
    }

    public function test_the_list_says_so_when_there_are_no_schools(): void
    {
        $this->actingAs($this->superAdmin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('schools', 0));
    }

    public function test_a_web_address_another_school_uses_is_refused(): void
    {
        School::factory()->create(['subdomain' => 'mpnhs']);

        $this->actingAs($this->superAdmin())
            ->post(route('admin.schools.store'), $this->validPayload())
            ->assertSessionHasErrors('subdomain');

        $this->assertSame(1, School::count());
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function malformedSubdomains(): array
    {
        return [
            'spaces' => ['my school'],
            'capitals that are not just case' => ['MP NHS'],
            'punctuation' => ['mpnhs!'],
            'a dot' => ['mp.nhs'],
            'a leading hyphen' => ['-mpnhs'],
            'a trailing hyphen' => ['mpnhs-'],
            'underscore' => ['mp_nhs'],
        ];
    }

    #[DataProvider('malformedSubdomains')]
    public function test_a_web_address_that_is_not_a_valid_host_is_refused(string $subdomain): void
    {
        $this->actingAs($this->superAdmin())
            ->post(route('admin.schools.store'), $this->validPayload(['subdomain' => $subdomain]))
            ->assertSessionHasErrors('subdomain');

        $this->assertSame(0, School::count());
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function reservedSubdomains(): array
    {
        return [
            'the super admin area' => ['admin'],
            'the guardian dashboard' => ['app'],
            'www' => ['www'],
            'mail' => ['mail'],
        ];
    }

    #[DataProvider('reservedSubdomains')]
    public function test_a_web_address_the_system_keeps_is_refused(string $subdomain): void
    {
        $this->actingAs($this->superAdmin())
            ->post(route('admin.schools.store'), $this->validPayload(['subdomain' => $subdomain]))
            ->assertSessionHasErrors('subdomain');

        $this->assertSame(0, School::count());
    }

    public function test_an_email_already_used_by_any_account_is_refused(): void
    {
        // Not just this school's accounts: every account in the system has
        // its own email, staff and guardians alike.
        User::factory()->create(['email' => 'principal@example.com']);

        $this->actingAs($this->superAdmin())
            ->post(route('admin.schools.store'), $this->validPayload())
            ->assertSessionHasErrors('admin_email');

        $this->assertSame(0, School::count());
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function requiredFields(): array
    {
        return [
            'web address' => ['subdomain'],
            'name' => ['name'],
            'prefix' => ['prefix'],
            'logo' => ['logo'],
            "school admin's email" => ['admin_email'],
        ];
    }

    #[DataProvider('requiredFields')]
    public function test_a_missing_field_is_refused_naming_that_field(string $field): void
    {
        $payload = $this->validPayload();
        unset($payload[$field]);

        $this->actingAs($this->superAdmin())
            ->post(route('admin.schools.store'), $payload)
            ->assertSessionHasErrors($field);

        $this->assertSame(0, School::count());
    }

    public function test_a_file_that_is_not_an_image_is_refused_as_a_logo(): void
    {
        $this->actingAs($this->superAdmin())
            ->post(route('admin.schools.store'), $this->validPayload([
                'logo' => UploadedFile::fake()->create('prospectus.pdf', 100, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('logo');
    }

    public function test_a_logo_over_the_size_limit_is_refused(): void
    {
        $tooBig = config('schools.max_logo_kilobytes') + 1;

        $this->actingAs($this->superAdmin())
            ->post(route('admin.schools.store'), $this->validPayload([
                'logo' => UploadedFile::fake()->image('huge.png')->size($tooBig),
            ]))
            ->assertSessionHasErrors('logo');
    }

    /**
     * Two schools may share a prefix. A student number is only ever used
     * inside its own school, so the system has no reason to police it.
     */
    public function test_two_schools_may_use_the_same_prefix(): void
    {
        School::factory()->create(['prefix' => 'MPNHS', 'subdomain' => 'other']);

        $this->actingAs($this->superAdmin())
            ->post(route('admin.schools.store'), $this->validPayload())
            ->assertSessionHasNoErrors();

        $this->assertSame(2, School::where('prefix', 'MPNHS')->count());
    }

    public function test_a_stray_capital_in_the_web_address_is_tidied_rather_than_refused(): void
    {
        $this->actingAs($this->superAdmin())
            ->post(route('admin.schools.store'), $this->validPayload(['subdomain' => '  MPNHS  ']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('schools', ['subdomain' => 'mpnhs']);
    }

    public function test_someone_who_is_not_a_super_admin_cannot_create_a_school(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('admin.schools.store'), $this->validPayload())
            ->assertForbidden();

        $this->assertSame(0, School::count());
    }

    public function test_a_signed_out_visitor_cannot_create_a_school(): void
    {
        $this->post(route('admin.schools.store'), $this->validPayload())
            ->assertRedirect(route('admin.login'));

        $this->assertSame(0, School::count());
    }
}
