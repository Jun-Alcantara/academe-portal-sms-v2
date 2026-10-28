<?php

namespace App\Admission;

use App\Enums\AdmissionFieldType;
use App\Enums\ApplicationEventKind;
use App\Enums\ApplicationStatus;
use App\Http\Requests\Admission\SubmitApplicationRequest;
use App\Http\Requests\Admission\UpdateApplicationRequest;
use App\Models\AdmissionFormField;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\School;
use App\Models\SchoolYear;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Turns a checked admission form into an application.
 *
 * The request has already checked every answer, but a school year can be
 * switched off, or a plan lose a due date, between that check and this
 * write. So the year is locked and asked again here, and what it offers is
 * read again under that lock. A form left open before admission closed is
 * refused rather than slipping in.
 *
 * No account is made. That comes with approval.
 *
 * An application the school sent back for changes is sent again through
 * resubmit(), which keeps its reference and replaces its answers.
 */
class SubmitApplication
{
    /**
     * The fields the system reads for itself, by the keys the default form
     * gives them. They are system fields, so no school can remove them.
     */
    private const COPIED = [
        'student_first_name' => 'fn',
        'student_last_name' => 'ln',
        'student_gender' => 'gender',
        'student_birthdate' => 'birthdate',
        'guardian_first_name' => 'guardian_fn',
        'guardian_last_name' => 'guardian_ln',
        'guardian_email' => 'guardian_email',
    ];

    public function __construct(
        private readonly AdmissionOffer $offer,
        private readonly Places $places,
        private readonly AnswerChanges $changes,
    ) {}

    /**
     * @param  Collection<string, AdmissionFormField>  $fields  the fields shown for these answers
     * @param  array<string, mixed>  $answers
     * @param  bool  $privacyAccepted  whether the parent ticked the privacy notice; the request requires it when the school has one
     * @param  array<int, int>  $sizes  fee item id to the size picked, already checked against the grade level
     *
     * @throws ValidationException when the year has closed or the choice is no longer offered
     */
    public function submit(School $school, Collection $fields, array $answers, ?int $paymentPlanId, bool $privacyAccepted = false, array $sizes = []): Application
    {
        return DB::transaction(function () use ($school, $fields, $answers, $paymentPlanId, $privacyAccepted, $sizes) {
            $yearId = (int) $this->ofType($fields, $answers, AdmissionFieldType::SchoolYear);

            /*
             * Locked, so admission turned off a moment ago is seen here,
             * and so two applications to the same year take their numbers
             * one after the other rather than the same one.
             */
            $year = $school->schoolYears()->whereKey($yearId)->lockForUpdate()->first();

            if ($year === null || ! $this->offer->years($school)->contains('id', $year->id)) {
                throw ValidationException::withMessages([SubmitApplicationRequest::FORM_ERROR => SubmitApplicationRequest::CLOSED]);
            }

            $gradeLevelId = (int) $this->ofType($fields, $answers, AdmissionFieldType::GradeLevel);
            $offered = $this->offer->gradeLevels($school, $year)[$gradeLevelId] ?? null;

            if ($offered === null || ($school->admission_parents_pick_plan && ! in_array($paymentPlanId, $offered['planIds'], true))) {
                throw ValidationException::withMessages([
                    SubmitApplicationRequest::FORM_ERROR => 'That grade level or payment plan is no longer offered. Reload the page and choose again.',
                ]);
            }

            $sequence = (int) $year->applications()->max('sequence') + 1;
            $documents = $this->claimable($fields, $answers);

            $application = $school->applications()->create([
                'school_year_id' => $year->id,
                'level_category_id' => $offered['level']->level_category_id,
                'grade_level_id' => $gradeLevelId,
                'payment_plan_id' => $school->admission_parents_pick_plan ? $paymentPlanId : null,
                'sizes' => $school->admission_parents_pick_plan && $sizes !== [] ? $sizes : null,
                'reference' => $this->reference($school, $year, $sequence),
                'sequence' => $sequence,
                'status' => ApplicationStatus::Submitted,
                'student_category' => $this->ofType($fields, $answers, AdmissionFieldType::StudentCategory),
                'answers' => $this->kept($fields, $answers, $documents),
                'privacy_accepted_at' => $privacyAccepted && $school->admission_privacy_text !== null ? now() : null,
                ...collect(self::COPIED)->map(fn (string $key) => trim((string) ($answers[$key] ?? '')))->all(),
            ]);

            ApplicationDocument::query()
                ->whereKey($documents->pluck('id'))
                ->update(['application_id' => $application->id]);

            $application->record(ApplicationEventKind::Sent);

            return $application;
        });
    }

    /**
     * An application the school sent back, sent again with the family's
     * changes: the same reference, its answers replaced, and Submitted again
     * for staff to review.
     *
     * Checked again under a lock, like a first send: staff may have decided
     * it, or the year closed, since the form was opened. The year must only
     * be not closed, since the school asked for the change.
     *
     * @param  Collection<string, AdmissionFormField>  $fields  the fields shown for these answers
     * @param  array<string, mixed>  $answers
     * @param  array<string, int>  $keptDocuments  question key to the id of a file already sent with it, kept as it is
     * @param  array<int, int>  $sizes
     *
     * @throws ValidationException when it can no longer be changed, or the choice is no longer offered
     */
    public function resubmit(School $school, Application $application, Collection $fields, array $answers, array $keptDocuments, ?int $paymentPlanId, bool $privacyAccepted = false, array $sizes = []): Application
    {
        return DB::transaction(function () use ($school, $application, $fields, $answers, $keptDocuments, $paymentPlanId, $privacyAccepted, $sizes) {
            $application = Application::query()->whereKey($application->id)->lockForUpdate()->firstOrFail();
            $year = $school->schoolYears()->whereKey($application->school_year_id)->lockForUpdate()->firstOrFail();

            if ($application->status !== ApplicationStatus::NeedsChanges) {
                throw ValidationException::withMessages([SubmitApplicationRequest::FORM_ERROR => UpdateApplicationRequest::NOT_OPEN]);
            }

            if (! $year->allowsChanges()) {
                throw ValidationException::withMessages([SubmitApplicationRequest::FORM_ERROR => UpdateApplicationRequest::YEAR_CLOSED]);
            }

            $gradeLevelId = (int) $this->ofType($fields, $answers, AdmissionFieldType::GradeLevel);
            $offered = $this->offer->gradeLevels($school, $year)[$gradeLevelId] ?? null;

            if ($offered === null || ($school->admission_parents_pick_plan && ! in_array($paymentPlanId, $offered['planIds'], true))) {
                throw ValidationException::withMessages([
                    SubmitApplicationRequest::FORM_ERROR => 'That grade level or payment plan is no longer offered. Reload the page and choose again.',
                ]);
            }

            $documents = $this->claimable($fields, $answers)
                ->union($application->documents()->whereKey(array_values($keptDocuments))->get()
                    ->filter(fn (ApplicationDocument $document) => ($keptDocuments[$document->field_key] ?? null) === $document->id)
                    ->keyBy('field_key'));

            $kept = $this->kept($fields, $answers, $documents);
            $planId = $school->admission_parents_pick_plan ? $paymentPlanId : null;
            $sizes = $school->admission_parents_pick_plan && $sizes !== [] ? $sizes : null;
            // Read before saving: what it was against what it is about to be.
            $changes = $this->changes->between($application, $kept, $planId, $sizes);

            $application->update([
                'level_category_id' => $offered['level']->level_category_id,
                'grade_level_id' => $gradeLevelId,
                'payment_plan_id' => $planId,
                'sizes' => $sizes,
                'status' => ApplicationStatus::Submitted,
                'student_category' => $this->ofType($fields, $answers, AdmissionFieldType::StudentCategory),
                'answers' => $kept,
                'privacy_accepted_at' => $privacyAccepted && $school->admission_privacy_text !== null ? now() : $application->privacy_accepted_at,
                'resubmitted_at' => now(),
                ...collect(self::COPIED)->map(fn (string $key) => trim((string) ($answers[$key] ?? '')))->all(),
            ]);

            // Files replaced along the way stay with the application, unread: the answers point at the new ones.
            ApplicationDocument::query()
                ->whereKey($documents->pluck('id'))
                ->update(['application_id' => $application->id]);

            $application->record(ApplicationEventKind::Changed, changes: $changes);

            return $application;
        });
    }

    /**
     * The held files these answers attach, by the question they answer,
     * locked so the same file can never be sent with two applications.
     *
     * The request checked each one was held, but two sends at once could
     * both have passed that check. Under the lock only the first finds it.
     *
     * @param  Collection<string, AdmissionFormField>  $fields
     * @param  array<string, mixed>  $answers
     * @return Collection<string, ApplicationDocument>
     *
     * @throws ValidationException when a file is no longer held
     */
    private function claimable(Collection $fields, array $answers): Collection
    {
        $documents = collect();

        foreach ($fields as $key => $field) {
            $token = $field->type === AdmissionFieldType::File
                ? SubmitApplicationRequest::tokenOf($answers[$key] ?? null)
                : null;

            if ($token === null) {
                continue;
            }

            $document = ApplicationDocument::query()->held()
                ->where('token', $token)
                ->where('field_key', $key)
                ->lockForUpdate()
                ->first();

            if ($document === null) {
                throw ValidationException::withMessages(["answers.{$key}" => 'This file has expired. Attach it again.']);
            }

            $documents->put($key, $document);
        }

        return $documents;
    }

    /**
     * "SJ-A2026-00042": the school prefix, "A" for application and the
     * year the school year starts, then a counter that restarts each
     * school year. The "A" keeps it from ever looking like a student number.
     */
    private function reference(School $school, SchoolYear $year, int $sequence): string
    {
        return sprintf('%s-A%d-%05d', $school->prefix, $year->startYear(), $sequence);
    }

    /**
     * Every shown field's answer, under its key, trimmed. An address keeps
     * each place's name beside its code, so the record still reads if the
     * PSA's list changes later.
     *
     * A file is kept as which document it is and its name, never its token,
     * which only ever held it until now.
     *
     * @param  Collection<string, AdmissionFormField>  $fields
     * @param  array<string, mixed>  $answers
     * @param  Collection<string, ApplicationDocument>  $documents  the files claimed, by question
     * @return array<string, mixed>
     */
    private function kept(Collection $fields, array $answers, Collection $documents): array
    {
        $kept = [];

        foreach ($fields as $key => $field) {
            $answer = $answers[$key] ?? null;
            $document = $documents->get($key);

            $kept[$key] = match (true) {
                $field->type === AdmissionFieldType::File => $document === null ? null : [
                    'document_id' => $document->id,
                    'name' => $document->original_name,
                ],
                $field->type === AdmissionFieldType::Address => is_array($answer) ? $this->places->resolve($answer) : null,
                is_string($answer) => trim($answer) === '' ? null : trim($answer),
                default => $answer,
            };
        }

        return $kept;
    }

    /**
     * @param  Collection<string, AdmissionFormField>  $fields
     * @param  array<string, mixed>  $answers
     */
    private function ofType(Collection $fields, array $answers, AdmissionFieldType $type): mixed
    {
        $field = $fields->first(fn (AdmissionFormField $field) => $field->type === $type);

        return $field === null ? null : ($answers[$field->key] ?? null);
    }
}
