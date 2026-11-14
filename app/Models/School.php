<?php

namespace App\Models;

use App\Enums\PaymentMode;
use App\Enums\SchoolStatus;
use App\Enums\SetupStep;
use App\SchoolYears\MissingTermSetRecord;
use Database\Factories\SchoolFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'subdomain', 'name', 'prefix', 'logo_path', 'status', 'setup_step', 'setup_template_id',
    'admission_privacy_text', 'admission_parents_pick_plan', 'admission_next_steps',
    'payment_mode', 'payment_instructions', 'payment_notification_emails',
    'payment_settings_saved_at', 'admission_form_saved_at', 'sections_skipped_at', 'roles_checked_at', 'starter_plan_added_at',
])]
class School extends Model
{
    /**
     * The role that runs a school. It holds every permission inside its own
     * school and cannot be edited or removed (see the Gate::before bypass in
     * AppServiceProvider). The ready-made roles beside it are in StarterRole.
     */
    public const ADMIN_ROLE = 'School Admin';

    /**
     * What the application status page tells a parent once the application
     * is approved, until the school writes its own.
     */
    public const DEFAULT_ADMISSION_NEXT_STEPS = "Your application has been approved. Please visit the school to complete your child's enrollment and settle the enrollment payment. Bring your reference number.";

    /** @use HasFactory<SchoolFactory> */
    use HasFactory;

    /** Every school starts with the payment categories its cashier will pick from. */
    protected static function booted(): void
    {
        static::created(fn (School $school) => PaymentCategory::startFor($school));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SchoolStatus::class,
            'setup_step' => SetupStep::class,
            'admission_parents_pick_plan' => 'boolean',
            'allows_multiple_discounts' => 'boolean',
            'payment_mode' => PaymentMode::class,
            'payment_notification_emails' => 'array',
            'payment_settings_saved_at' => 'datetime',
            'admission_form_saved_at' => 'datetime',
            'sections_skipped_at' => 'datetime',
            'roles_checked_at' => 'datetime',
            'starter_plan_added_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<SchoolInvite, $this>
     */
    public function invites(): HasMany
    {
        return $this->hasMany(SchoolInvite::class);
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<TermSet, $this>
     */
    public function termSets(): HasMany
    {
        return $this->hasMany(TermSet::class)->orderBy('position');
    }

    /**
     * Every term the school has, across all its term sets.
     *
     * @return HasMany<Term, $this>
     */
    public function terms(): HasMany
    {
        return $this->hasMany(Term::class);
    }

    /**
     * Every grade level group, archived ones included, in order. Anywhere a
     * school is making something new asks for inUse() on top, as with
     * feeItems below.
     *
     * @return HasMany<LevelCategory, $this>
     */
    public function levelCategories(): HasMany
    {
        return $this->hasMany(LevelCategory::class)->orderBy('position')->orderBy('id');
    }

    /**
     * Every grade level, archived ones included, for the same reason.
     *
     * @return HasMany<GradeLevel, $this>
     */
    public function gradeLevels(): HasMany
    {
        return $this->hasMany(GradeLevel::class);
    }

    /**
     * @return HasMany<SchoolYear, $this>
     */
    public function schoolYears(): HasMany
    {
        return $this->hasMany(SchoolYear::class);
    }

    /**
     * The school year everything is currently happening in.
     *
     * There is only ever one (the database will not hold two), so this is a
     * HasOne even though the underlying relation is a list.
     *
     * @return HasOne<SchoolYear, $this>
     */
    public function activeSchoolYear(): HasOne
    {
        return $this->hasOne(SchoolYear::class)->active();
    }

    /**
     * @return HasMany<Section, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(Section::class);
    }

    /**
     * What the school charges for, A to Z. Not arranged by hand; see the
     * note on FeeItem.
     *
     * Hidden items are included. Anywhere a school is choosing a fee item
     * afresh asks for inUse() on top; the relation itself has to still
     * reach a hidden item, or the price lists already pointing at one could
     * not be read.
     *
     * @return HasMany<FeeItem, $this>
     */
    public function feeItems(): HasMany
    {
        return $this->hasMany(FeeItem::class)->orderBy('name');
    }

    /**
     * How the school groups what it charges for, in its own order.
     *
     * @return HasMany<FeeCategory, $this>
     */
    public function feeCategories(): HasMany
    {
        return $this->hasMany(FeeCategory::class)->orderBy('position');
    }

    /**
     * @return HasMany<FeeItemOption, $this>
     */
    public function feeItemOptions(): HasMany
    {
        return $this->hasMany(FeeItemOption::class);
    }

    /**
     * The ways a family can pay, A to Z. Hidden plans included, for the
     * same reason as feeItems above.
     *
     * @return HasMany<PaymentPlan, $this>
     */
    public function paymentPlans(): HasMany
    {
        return $this->hasMany(PaymentPlan::class)->orderBy('name');
    }

    /**
     * The discounts the school offers, in the order they are applied. See
     * the note on DiscountType: this order changes what a family pays.
     *
     * A type the school removed while a student who has paid still holds it
     * is hidden, and left out here: it is no longer offered, but that
     * student's discount still reads it.
     *
     * @return HasMany<DiscountType, $this>
     */
    public function discountTypes(): HasMany
    {
        return $this->hasMany(DiscountType::class)->whereNull('hidden_at')->orderBy('position')->orderBy('id');
    }

    /**
     * Where families send money while the school takes payment itself.
     *
     * @return HasMany<PaymentInstructionMethod, $this>
     */
    public function paymentInstructionMethods(): HasMany
    {
        return $this->hasMany(PaymentInstructionMethod::class)->orderBy('position')->orderBy('id');
    }

    /**
     * How money reaches the school, Cash first, removed ones included: ask
     * for offered() when only the ones still on offer will do.
     *
     * @return HasMany<PaymentCategory, $this>
     */
    public function paymentCategories(): HasMany
    {
        return $this->hasMany(PaymentCategory::class)->orderByDesc('is_cash')->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasMany<PlanPayment, $this>
     */
    public function planPayments(): HasMany
    {
        return $this->hasMany(PlanPayment::class);
    }

    /**
     * Every grade level price list the school has written, across all its
     * school years.
     *
     * @return HasMany<FeeSchedule, $this>
     */
    public function feeSchedules(): HasMany
    {
        return $this->hasMany(FeeSchedule::class);
    }

    /**
     * Everything every grade level pays for, across all the school's
     * years. Reached directly rather than through the schedules, so "what
     * relies on this fee item" is one query rather than a walk.
     *
     * @return HasMany<FeeScheduleItem, $this>
     */
    public function feeScheduleItems(): HasMany
    {
        return $this->hasMany(FeeScheduleItem::class);
    }

    /**
     * Every price the school has written, for the same reason.
     *
     * @return HasMany<FeeSchedulePrice, $this>
     */
    public function feeSchedulePrices(): HasMany
    {
        return $this->hasMany(FeeSchedulePrice::class);
    }

    /**
     * The groups of the school's admission form, in order. Removed ones
     * are left out; they are kept only so old answers keep their labels.
     *
     * @return HasMany<AdmissionFormGroup, $this>
     */
    public function admissionFormGroups(): HasMany
    {
        return $this->hasMany(AdmissionFormGroup::class)
            ->whereNull('removed_at')
            ->orderBy('position')
            ->orderBy('id');
    }

    /**
     * Every question the school's admission form has ever had, across its
     * groups, removed ones included, so no key is ever handed out twice.
     *
     * @return HasMany<AdmissionFormField, $this>
     */
    public function admissionFormFields(): HasMany
    {
        return $this->hasMany(AdmissionFormField::class);
    }

    /**
     * Changes to the admission form saved aside without going live, if any.
     *
     * @return HasOne<AdmissionFormDraft, $this>
     */
    public function admissionFormDraft(): HasOne
    {
        return $this->hasOne(AdmissionFormDraft::class);
    }

    /**
     * @return HasMany<Application, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /**
     * @return HasMany<Student, $this>
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    /**
     * The grade level groups a school year has to answer for, in order.
     *
     * Every group in use, plus any archived group that still has sections or
     * a price list in that year: those sections are still taught, so their
     * terms still need dates. With no year, only the groups in use.
     *
     * @return Collection<int, LevelCategory>
     */
    public function groupsCountingFor(?SchoolYear $schoolYear): Collection
    {
        return $this->levelCategories()
            ->where(fn (Builder $groups) => $groups
                ->inUse()
                ->when($schoolYear !== null, fn (Builder $groups) => $groups->orWhereHas(
                    'gradeLevels',
                    fn (Builder $levels) => $levels->where(fn (Builder $levels) => $levels
                        ->whereHas('sections', fn (Builder $sections) => $sections->where('school_year_id', $schoolYear->id))
                        ->orWhereHas('feeSchedules', fn (Builder $schedules) => $schedules->where('school_year_id', $schoolYear->id))),
                )))
            ->get();
    }

    /**
     * Every term a school year has to answer for, in order.
     *
     * A term set nothing points at is a term set nobody teaches in, so its
     * dates are not asked for. Which term sets count depends on the year:
     *
     * - With no year (a year being added, or setup), the groups in use now.
     * - An upcoming year follows the groups as they are now, so a term set
     *   change reaches it straight away. See groupsCountingFor.
     * - A running or closed year keeps the term sets recorded when it
     *   started, so a later change cannot rewrite the dates it was taught on.
     *
     * @return Collection<int, Term>
     *
     * @throws MissingTermSetRecord when a started year has no record at all
     */
    public function termsInUse(?SchoolYear $schoolYear = null): Collection
    {
        return $this->terms()
            ->whereIn('term_set_id', $this->termSetIdsFor($schoolYear))
            ->orderBy('term_set_id')
            ->orderBy('position')
            ->get();
    }

    /**
     * @return list<int>
     */
    private function termSetIdsFor(?SchoolYear $schoolYear): array
    {
        if ($schoolYear !== null && $schoolYear->hasStarted()) {
            $recorded = $schoolYear->levelCategoryTermSets()->pluck('term_set_id');

            /*
             * Every started year has a row per group, null term sets
             * included, so no rows at all means the record is missing.
             * Reading that as "no terms" would let the next save of the year
             * delete every date it has.
             */
            if ($recorded->isEmpty()) {
                throw MissingTermSetRecord::for($schoolYear);
            }

            return $recorded->filter()->unique()->values()->all();
        }

        return $this->groupsCountingFor($schoolYear)
            ->pluck('term_set_id')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * The step of setup this school admin should be looking at.
     *
     * Read from the furthest step completed, so a school that has completed
     * nothing starts at the beginning and one that stopped after step three
     * comes back to step four.
     */
    public function currentSetupStep(): SetupStep
    {
        return SetupStep::after($this->setup_step);
    }

    /**
     * Whether a step is one the admin is allowed to open.
     *
     * Anything already finished can be gone back to and changed, and the one
     * after it is the step being worked on. Nothing further is reachable,
     * which is what stops someone typing their way past a step.
     */
    public function canOpenSetupStep(SetupStep $step): bool
    {
        return ! $step->isAfter($this->currentSetupStep());
    }

    /**
     * Record that a step has been completed, without ever moving backwards.
     *
     * Going back to change step two must not undo the fact that steps three
     * and four were already done, so a step earlier than the one recorded is
     * ignored rather than written.
     */
    public function completeSetupStep(SetupStep $step): void
    {
        if ($step->isAfter($this->setup_step)) {
            $this->update(['setup_step' => $step]);
        }
    }

    /**
     * The newest school admin invite this school has issued, whatever became
     * of it. Staff invites are not counted: this is the Super Admin's view of
     * whether the school has been handed over.
     *
     * The school list reads it to say who was invited and how that invite
     * ended: still outstanding, used, or run out of time.
     *
     * @return HasOne<SchoolInvite, $this>
     */
    public function latestInvite(): HasOne
    {
        return $this->hasOne(SchoolInvite::class)->ofMany(
            ['id' => 'max'],
            fn ($query) => $query->whereNull('user_id'),
        );
    }

    /**
     * The school's first School Admin, once someone has accepted the invite,
     * or null while nobody has.
     *
     * Looked up by role rather than taken as the oldest account, because a
     * school can have staff, and a second School Admin, of its own. Read
     * straight from the role tables rather than through Spatie, whose
     * relations filter by the team of the current request, and the Super
     * Admin's address has none.
     *
     * @return HasOne<User, $this>
     */
    public function admin(): HasOne
    {
        return $this->hasOne(User::class)
            ->whereExists(fn ($query) => $query
                ->from('model_has_roles')
                ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->whereColumn('model_has_roles.model_id', 'users.id')
                ->where('model_has_roles.model_type', User::class)
                ->whereColumn('roles.school_id', 'users.school_id')
                ->where('roles.name', self::ADMIN_ROLE))
            ->oldest('id');
    }

    /**
     * @return HasMany<StaffEvent, $this>
     */
    public function staffEvents(): HasMany
    {
        return $this->hasMany(StaffEvent::class);
    }

    /**
     * The school's own web address, e.g. "http://mpnhs.localhost:8000".
     *
     * Built from the configured base domain rather than from the incoming
     * request, so a link to one school generated while on another school's
     * address still points where it should.
     */
    public function url(string $path = ''): string
    {
        $scheme = str_contains(config('schools.base_domain'), 'localhost') ? 'http' : 'https';
        $path = ltrim($path, '/');

        // No trailing slash on the bare address, so this matches what
        // route() produces for the same screen and the two can be compared.
        return $scheme.'://'.$this->host().($path === '' ? '' : '/'.$path);
    }

    /**
     * The host part of the school's address, with its port if the base domain
     * carries one. A generated link that drops the port is dead locally.
     */
    public function host(): string
    {
        return $this->subdomain.'.'.config('schools.base_domain');
    }

    /**
     * The folder a school's uploads of one kind go in, e.g. "jlf/logos", so
     * each school's files sit together. Takes the subdomain rather than a
     * school because a new school's logo is saved before the school is.
     *
     * Each file's whole path is kept on its record, so a school whose
     * subdomain later changes still finds its older files.
     */
    public static function uploadFolder(string $subdomain, string $kind): string
    {
        return "{$subdomain}/{$kind}";
    }

    /**
     * A link the browser can show the logo from.
     */
    public function logoUrl(): string
    {
        return Storage::disk('public')->url($this->logo_path);
    }

    /**
     * What a parent is told to do once their application is approved: the
     * school's own words, or the standard text while it has none.
     */
    public function admissionNextSteps(): string
    {
        return $this->admission_next_steps ?? self::DEFAULT_ADMISSION_NEXT_STEPS;
    }
}
