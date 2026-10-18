<?php

namespace App\Enums;

/**
 * The ready-made roles every school starts with.
 *
 * These are copied into a school when it is created, and from then on they are
 * the school's own: renamed, changed or removed as it likes, and nothing here
 * reaches back into them. Adding a permission to one of these only changes
 * what schools created afterwards start with.
 *
 * Teacher starts with nothing ticked. What a teacher does — their own classes,
 * grades and attendance — arrives with those features, and so do its
 * permissions.
 */
enum StarterRole: string
{
    case Registrar = 'Registrar';
    case Cashier = 'Cashier';
    case Teacher = 'Teacher';

    /**
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Registrar => [
                Permission::ManageGradeLevelsAndSections,
                Permission::ReviewApplicants,
                Permission::EditStudentNumbers,
                Permission::EnrollStudents,
                Permission::MoveStudentsToNextYear,
            ],
            self::Cashier => [
                Permission::GiveDiscounts,
                Permission::AddCharges,
                Permission::ChangePaymentPlan,
                Permission::RecordPayments,
                Permission::ValidateOnlinePayments,
                Permission::ViewFeeReports,
            ],
            self::Teacher => [],
        };
    }
}
