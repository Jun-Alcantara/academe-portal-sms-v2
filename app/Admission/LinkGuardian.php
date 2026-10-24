<?php

namespace App\Admission;

use App\Models\Application;
use App\Models\School;
use App\Models\SchoolInvite;
use App\Models\Student;
use App\Models\User;

/**
 * Ties a newly approved student to the guardian named on the application.
 *
 * One account per email, wherever it came from. A guardian already known,
 * from another child here or at another school, is linked again and no
 * second account is made. Someone new gets an account with no school and
 * no password, and an invite to choose their own: a password is never set
 * for them, and never sent.
 *
 * An account that exists but was never set up (a sibling approved earlier,
 * whose invite went unused) gets a fresh invite, so this email still lets
 * them in.
 */
class LinkGuardian
{
    /**
     * @return array{0: User, 1: string|null} the guardian, and the plain invite token when one was issued
     */
    public function link(School $school, Application $application, Student $student): array
    {
        $email = trim($application->guardian_email);

        $guardian = User::query()->whereRaw('lower(email) = ?', [mb_strtolower($email)])->first()
            // Two approvals for siblings at once: the second finds the first's account instead of failing.
            ?? User::query()->createOrFirst(['email' => $email], [
                'name' => $application->guardianName(),
                'school_id' => null,
            ]);

        $student->guardians()->attach($guardian->id, [
            'relationship' => $this->relationship($application),
        ]);

        $token = $guardian->hasNotJoined() && $guardian->school_id === null && ! $guardian->isSuperAdmin()
            ? SchoolInvite::issueForGuardian($school, $guardian)[1]
            : null;

        return [$guardian, $token];
    }

    private function relationship(Application $application): ?string
    {
        $answer = $application->answers['guardian_relationship_to_student'] ?? null;

        return is_string($answer) && trim($answer) !== '' ? trim($answer) : null;
    }
}
