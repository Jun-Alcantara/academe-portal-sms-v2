<?php

namespace App\Admission;

use App\Enums\ApplicationStatus;
use App\Enums\StudentStatus;
use App\Models\Application;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentYear;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Approving or declining an application. Each is decided once.
 *
 * The application is locked and read again before anything is written, so
 * two staff clicking at the same moment cannot both decide it: the second
 * finds it already decided and is told so. (The student table allows one
 * student per application as well, should anything get past this.)
 *
 * Approving makes the student, their number, their first yearly record
 * (Pending enrollment) and the guardian link, all in one transaction. The emails are not sent from here: the caller sends them
 * once this has committed, so nobody is told about a student that was then
 * rolled back.
 */
class DecideApplication
{
    public const ERROR_KEY = StudentNumbers::ERROR_KEY;

    public function __construct(
        private readonly StudentNumbers $numbers,
        private readonly LinkGuardian $guardians,
    ) {}

    /**
     * @return array{student: Student, guardian: User, inviteToken: string|null}
     *
     * @throws ValidationException when it was already decided, or the year has no numbers left
     */
    public function approve(School $school, Application $application, User $staff): array
    {
        return DB::transaction(function () use ($school, $application, $staff) {
            $application = $this->undecided($application);

            /*
             * The year is locked too, so two approvals into one year take
             * their numbers in turn. Applications to the year lock it the
             * same way when they take their reference numbers.
             */
            $year = $school->schoolYears()->whereKey($application->school_year_id)->lockForUpdate()->firstOrFail();

            [$sequence, $number] = $this->numbers->next($school, $year);

            $student = $school->students()->create([
                'application_id' => $application->id,
                'school_year_id' => $year->id,
                'number_sequence' => $sequence,
                'student_number' => $number,
                'first_name' => $application->student_first_name,
                'middle_name' => $this->middleName($application),
                'last_name' => $application->student_last_name,
                'gender' => $application->student_gender,
                'birthdate' => $application->student_birthdate,
            ]);

            /*
             * The student's first yearly record, waiting for a section. The
             * plan the parent picked rides along, for staff to confirm or
             * change when they enroll.
             */
            (new StudentYear([
                'school_id' => $school->id,
                'student_id' => $student->id,
                'school_year_id' => $year->id,
                'grade_level_id' => $application->grade_level_id,
                'payment_plan_id' => $application->payment_plan_id,
            ]))->changeStatus(StudentStatus::PendingEnrollment, $staff, note: "Application {$application->reference} approved");

            [$guardian, $token] = $this->guardians->link($school, $application, $student);

            $application->update([
                'status' => ApplicationStatus::Approved,
                'decided_by' => $staff->id,
                'decided_at' => now(),
            ]);

            return ['student' => $student, 'guardian' => $guardian, 'inviteToken' => $token];
        });
    }

    /**
     * @throws ValidationException when it was already decided
     */
    public function decline(Application $application, User $staff, string $reason): Application
    {
        return DB::transaction(function () use ($application, $staff, $reason) {
            $application = $this->undecided($application);

            $application->update([
                'status' => ApplicationStatus::Declined,
                'decided_by' => $staff->id,
                'decided_at' => now(),
                'decline_reason' => trim($reason),
            ]);

            return $application;
        });
    }

    /**
     * The application read again under a lock, refused if someone has
     * decided it since the page was opened.
     *
     * @throws ValidationException
     */
    private function undecided(Application $application): Application
    {
        $locked = Application::query()->whereKey($application->id)->lockForUpdate()->firstOrFail();

        if ($locked->status->isDecided()) {
            throw ValidationException::withMessages([
                self::ERROR_KEY => 'Someone has already '.strtolower($locked->status->label()).' this application.',
            ]);
        }

        return $locked;
    }

    private function middleName(Application $application): ?string
    {
        $answer = $application->answers['mi'] ?? null;

        return is_string($answer) && trim($answer) !== '' ? trim($answer) : null;
    }
}
