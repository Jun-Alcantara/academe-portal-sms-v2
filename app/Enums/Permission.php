<?php

namespace App\Enums;

/**
 * Everything a school's roles can be allowed to do: the one list of them.
 *
 * Schools tick these onto roles; they cannot invent their own. The list grows
 * with the system: every new feature adds the permissions it checks, here, as
 * part of being built, and decides in StarterRole which ready-made roles get
 * them. Roles a school already has get nothing new ticked, because the school opts in.
 *
 * Some of these have no screen yet. They are listed now so the ready-made
 * roles are right from the start; ticking one simply has no effect until its
 * feature lands.
 *
 * School Admin is not given any of these. It holds all of them through the
 * Gate::before bypass in AppServiceProvider, which is what keeps it from going
 * stale as this list grows.
 *
 * The values are what Spatie stores, so they must never be renamed once a
 * school has ticked one. Changing a label is free.
 */
enum Permission: string
{
    case ManageSchoolYears = 'school_setup.manage_school_years';
    case ManageGradeLevelsAndSections = 'school_setup.manage_grade_levels_and_sections';

    case ManageAdmissionForm = 'admission.manage_form';
    case ReviewApplicants = 'admission.review_applicants';
    case EditStudentNumbers = 'admission.edit_student_numbers';

    case EnrollStudents = 'enrollment.enroll_students';
    case MoveStudentsToNextYear = 'enrollment.move_to_next_year';

    case ManageFeeSetup = 'fees.manage_setup';
    case GiveDiscounts = 'fees.give_discounts';
    case AddCharges = 'fees.add_charges';
    case ChangePaymentPlan = 'fees.change_payment_plan';
    case RecordPayments = 'fees.record_payments';
    case VoidPayments = 'fees.void_payments';
    case ValidateOnlinePayments = 'fees.validate_online_payments';
    case ManagePaymentSettings = 'fees.manage_payment_settings';
    case ViewFeeReports = 'fees.view_reports';

    case ManageStaff = 'staff.manage';

    /**
     * The feature this belongs to, which is how the roles screen groups them.
     */
    public function group(): string
    {
        return match ($this) {
            self::ManageSchoolYears, self::ManageGradeLevelsAndSections => 'School setup',
            self::ManageAdmissionForm, self::ReviewApplicants, self::EditStudentNumbers => 'Admission',
            self::EnrollStudents, self::MoveStudentsToNextYear => 'Enrollment',
            self::ManageStaff => 'Staff',
            default => 'Fees',
        };
    }

    /**
     * How the permission reads on the roles screen.
     */
    public function label(): string
    {
        return match ($this) {
            self::ManageSchoolYears => 'Manage school years and terms',
            self::ManageGradeLevelsAndSections => 'Manage grade levels and sections',
            self::ManageAdmissionForm => 'Manage admission form and settings',
            self::ReviewApplicants => 'Review applicants (approve or decline)',
            self::EditStudentNumbers => 'Edit student numbers',
            self::EnrollStudents => 'Enroll students',
            self::MoveStudentsToNextYear => 'Move students to the next school year',
            self::ManageFeeSetup => 'Manage fee setup (fee items, schedule of fees, payment plans, discount types)',
            self::GiveDiscounts => 'Give discounts',
            self::AddCharges => 'Add charges (one student and bulk)',
            self::ChangePaymentPlan => "Change a student's payment plan",
            self::RecordPayments => 'Record payments',
            self::VoidPayments => 'Void payments',
            self::ValidateOnlinePayments => 'Validate online payments (approve or reject)',
            self::ManagePaymentSettings => 'Manage payment settings',
            self::ViewFeeReports => 'View fee reports',
            self::ManageStaff => 'Manage staff',
        };
    }

    /**
     * Every permission, grouped by feature in the order they are listed here.
     *
     * @return array<string, list<self>>
     */
    public static function grouped(): array
    {
        $groups = [];

        foreach (self::cases() as $permission) {
            $groups[$permission->group()][] = $permission;
        }

        return $groups;
    }
}
