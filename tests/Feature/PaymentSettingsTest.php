<?php

namespace Tests\Feature;

use App\Enums\PaymentMode;
use App\Enums\SchoolStatus;
use App\Enums\SetupStep;
use App\Models\PaymentCategory;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * How a school takes payment, and that choosing the Academe Portal page
 * keeps the school's own instructions and payment methods.
 */
class PaymentSettingsTest extends TestCase
{
    use RefreshDatabase, SetsUpSchools;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    /**
     * @return array{0: School, 1: User}
     */
    private function openSchool(): array
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Finish);
        $this->actingAs($admin)->post($school->url('setup/finish'));

        return [$school->fresh(), $admin];
    }

    /**
     * Everything the school's own instructions need, filled in.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function ownInstructions(School $school, array $overrides = []): array
    {
        return [
            'mode' => PaymentMode::Instructions->value,
            'instructions' => "Pay to our BDO account.\nSend the receipt to the cashier.",
            'recipients' => 'cashier@school.test, registrar@school.test',
            'methods' => [[
                'id' => null,
                'name' => 'BDO',
                'category' => (string) $this->category($school, 'Bank Transfer')->id,
                'account_number' => '001234567890',
                'account_name' => 'Mabini National High School',
                'qr' => UploadedFile::fake()->image('qr.png', 300, 300),
            ]],
            ...$overrides,
        ];
    }

    private function category(School $school, string $name): PaymentCategory
    {
        return $this->within($school, fn () => $school->paymentCategories()->where('name', $name)->sole());
    }

    public function test_a_method_picks_from_the_schools_own_categories(): void
    {
        [$school, $admin] = $this->openSchool();
        $this->within($school, fn () => $this->category($school, 'Check')->update(['hidden_at' => now()]));
        $other = School::factory()->create(['subdomain' => 'other']);
        $payload = $this->ownInstructions($school);

        $options = $this->actingAs($admin)->get($school->url('settings/payment'))->inertiaProps('categories');
        // Cash needs no payment method, so it is not one a method can be in.
        $this->assertSame(['Bank Transfer', 'E-Wallet'], array_column($options, 'label'));

        foreach ([$this->category($school, 'Cash'), $this->category($school, 'Check'), $this->category($other, 'E-Wallet')] as $refused) {
            $payload['methods'][0]['category'] = (string) $refused->id;
            $this->post($school->url('settings/payment'), $payload)->assertSessionHasErrors('methods.0.category');
        }
    }

    public function test_the_school_can_save_its_own_payment_instructions(): void
    {
        [$school, $admin] = $this->openSchool();
        $bankTransfer = $this->category($school, 'Bank Transfer');
        $payload = $this->ownInstructions($school);

        $this->actingAs($admin)
            ->post($school->url('settings/payment'), $payload)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $school->refresh();
        $method = $this->within($school, fn () => $school->paymentInstructionMethods()->sole());

        $this->assertSame(PaymentMode::Instructions, $school->payment_mode);
        $this->assertSame(['cashier@school.test', 'registrar@school.test'], $school->payment_notification_emails);
        $this->assertSame('BDO', $method->name);
        $this->assertTrue($bankTransfer->is($method->category));
        $this->assertStringStartsWith("{$school->subdomain}/payment-qr-codes/", $method->qr_path);
        Storage::disk('public')->assertExists($method->qr_path);
    }

    public function test_the_page_shows_what_was_saved(): void
    {
        [$school, $admin] = $this->openSchool();
        $this->actingAs($admin)->post($school->url('settings/payment'), $this->ownInstructions($school));

        $this->actingAs($admin)
            ->get($school->url('settings/payment'))
            ->assertInertia(fn ($page) => $page
                ->component('School/Settings/Payment')
                ->where('mode', 'instructions')
                ->where('recipients', 'cashier@school.test, registrar@school.test')
                ->where('methods.0.name', 'BDO')
                ->where('methods.0.qrUrl', fn ($url) => is_string($url) && $url !== ''));
    }

    public function test_own_instructions_need_instructions_a_method_and_an_email(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->actingAs($admin)
            ->post($school->url('settings/payment'), [
                'mode' => PaymentMode::Instructions->value,
                'instructions' => '',
                'recipients' => '',
                'methods' => [],
            ])
            ->assertSessionHasErrors(['instructions', 'recipients', 'methods']);

        $this->assertSame(PaymentMode::AcademePortal, $school->fresh()->payment_mode);
    }

    public function test_a_method_needs_a_name_a_category_and_account_details_but_not_a_qr(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->actingAs($admin)
            ->post($school->url('settings/payment'), $this->ownInstructions($school, [
                'methods' => [['id' => null, 'name' => '', 'category' => '', 'account_number' => '', 'account_name' => '']],
            ]))
            ->assertSessionHasErrors([
                'methods.0.name',
                'methods.0.category' => 'Pick the category this payment method belongs to.',
                'methods.0.account_number',
                'methods.0.account_name',
            ])
            ->assertSessionDoesntHaveErrors('methods.0.qr');

        $this->actingAs($admin)
            ->post($school->url('settings/payment'), $this->ownInstructions($school, [
                'methods' => [[
                    'id' => null, 'name' => 'GCash', 'category' => (string) $this->category($school, 'E-Wallet')->id,
                    'account_number' => '0917', 'account_name' => 'Juan',
                ]],
            ]))
            ->assertSessionHasNoErrors();
    }

    public function test_a_qr_code_over_3mb_or_not_a_png_or_jpg_is_refused(): void
    {
        [$school, $admin] = $this->openSchool();

        foreach ([
            UploadedFile::fake()->create('qr.png', 3073, 'image/png'),
            UploadedFile::fake()->create('qr.pdf', 20, 'application/pdf'),
            UploadedFile::fake()->create('qr.gif', 20, 'image/gif'),
        ] as $file) {
            $payload = $this->ownInstructions($school);
            $payload['methods'][0]['qr'] = $file;

            $this->actingAs($admin)
                ->post($school->url('settings/payment'), $payload)
                ->assertSessionHasErrors('methods.0.qr');
        }

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_every_notification_address_must_be_valid(): void
    {
        [$school, $admin] = $this->openSchool();

        foreach (['cashier@school.test, not-an-email', "cashier@school.test\r\nBcc: x@evil.test"] as $recipients) {
            $this->actingAs($admin)
                ->post($school->url('settings/payment'), $this->ownInstructions($school, ['recipients' => $recipients]))
                ->assertSessionHasErrors('recipients');
        }
    }

    public function test_switching_to_the_academe_portal_page_keeps_the_instructions_methods_and_qr_files(): void
    {
        [$school, $admin] = $this->openSchool();
        $this->actingAs($admin)->post($school->url('settings/payment'), $this->ownInstructions($school));
        $qrPath = $this->within($school, fn () => $school->paymentInstructionMethods()->sole()->qr_path);

        $this->actingAs($admin)
            ->post($school->url('settings/payment'), [
                'mode' => PaymentMode::AcademePortal->value,
                // Leftovers from the form are ignored, not saved.
                'instructions' => 'stale',
                'methods' => [['name' => '']],
            ])
            ->assertSessionHasNoErrors();

        $school->refresh();

        $this->assertSame(PaymentMode::AcademePortal, $school->payment_mode);
        $this->assertSame("Pay to our BDO account.\nSend the receipt to the cashier.", $school->payment_instructions);
        $this->assertSame(['cashier@school.test', 'registrar@school.test'], $school->payment_notification_emails);
        $this->assertSame('BDO', $this->within($school, fn () => $school->paymentInstructionMethods()->sole()->name));
        Storage::disk('public')->assertExists($qrPath);

        // Switching back finds them as they were.
        $this->actingAs($admin)
            ->get($school->url('settings/payment'))
            ->assertInertia(fn ($page) => $page
                ->where('mode', 'academe_portal')
                ->where('instructions', "Pay to our BDO account.\nSend the receipt to the cashier.")
                ->where('methods.0.name', 'BDO'));
    }

    public function test_replacing_removing_or_dropping_a_qr_deletes_the_old_file(): void
    {
        [$school, $admin] = $this->openSchool();
        $payload = $this->ownInstructions($school);
        $payload['methods'][] = [
            'id' => null, 'name' => 'GCash', 'category' => (string) $this->category($school, 'E-Wallet')->id,
            'account_number' => '0917', 'account_name' => 'Juan',
            'qr' => UploadedFile::fake()->image('gcash.png'),
        ];
        $this->actingAs($admin)->post($school->url('settings/payment'), $payload);

        [$bdo, $gcash] = $this->within($school, fn () => $school->paymentInstructionMethods()->get())->all();

        // BDO gets a new picture; GCash is taken off the list.
        $this->actingAs($admin)->post($school->url('settings/payment'), $this->ownInstructions($school, [
            'methods' => [[
                'id' => $bdo->id, 'name' => 'BDO', 'category' => (string) $bdo->payment_category_id, 'account_number' => '1', 'account_name' => 'School',
                'qr' => UploadedFile::fake()->image('new.png'),
            ]],
        ]))->assertSessionHasNoErrors();

        $kept = $this->within($school, fn () => $school->paymentInstructionMethods()->sole());

        $this->assertSame($bdo->id, $kept->id);
        Storage::disk('public')->assertMissing($bdo->qr_path);
        Storage::disk('public')->assertMissing($gcash->qr_path);
        Storage::disk('public')->assertExists($kept->qr_path);

        // And then the picture is taken away altogether.
        $this->actingAs($admin)->post($school->url('settings/payment'), $this->ownInstructions($school, [
            'methods' => [[
                'id' => $bdo->id, 'name' => 'BDO', 'category' => (string) $bdo->payment_category_id, 'account_number' => '1', 'account_name' => 'School',
                'remove_qr' => true,
            ]],
        ]))->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing($kept->qr_path);
        $this->assertNull($kept->fresh()->qr_path);
    }

    public function test_someone_without_the_permission_cannot_reach_or_save_it(): void
    {
        [$school] = $this->openSchool();
        $teacher = $this->staffWith($school, 'Teacher');

        $this->actingAs($teacher)->get($school->url('settings/payment'))->assertRedirect($school->url());

        $this->actingAs($teacher)
            ->post($school->url('settings/payment'), $this->ownInstructions($school))
            ->assertForbidden();

        $this->actingAs($teacher)
            ->get($school->url())
            ->assertInertia(fn ($page) => $page->where(
                'school.menu',
                fn ($menu) => ! collect($menu)->pluck('key')->contains('settings.payment'),
            ));

        $this->assertSame(PaymentMode::AcademePortal, $school->fresh()->payment_mode);
    }

    public function test_one_schools_payment_settings_never_appear_at_another(): void
    {
        [$first, $firstAdmin] = $this->openSchool();
        $this->actingAs($firstAdmin)->post($first->url('settings/payment'), $this->ownInstructions($first));
        $theirs = $this->within($first, fn () => $first->paymentInstructionMethods()->sole());

        $second = $this->school(['subdomain' => 'bnhs', 'status' => SchoolStatus::Active]);
        $secondAdmin = $this->admin($second);

        $this->actingAs($secondAdmin)
            ->get($second->url('settings/payment'))
            ->assertInertia(fn ($page) => $page->where('mode', 'academe_portal')->has('methods', 0));

        // Their id becomes a new row here, never an edit of theirs.
        $this->actingAs($secondAdmin)->post($second->url('settings/payment'), $this->ownInstructions($second, [
            'methods' => [[
                'id' => $theirs->id, 'name' => 'Stolen', 'category' => (string) $this->category($second, 'Check')->id,
                'account_number' => '1', 'account_name' => 'X',
            ]],
        ]))->assertSessionHasNoErrors();

        $this->assertSame('BDO', $this->within($first, fn () => $first->paymentInstructionMethods()->sole()->name));

        // And switching the second school over touches nothing of the first's.
        $this->actingAs($secondAdmin)->post($second->url('settings/payment'), ['mode' => 'academe_portal']);

        $this->assertSame(1, $this->within($first, fn () => $first->paymentInstructionMethods()->count()));
        Storage::disk('public')->assertExists($theirs->qr_path);
    }
}
