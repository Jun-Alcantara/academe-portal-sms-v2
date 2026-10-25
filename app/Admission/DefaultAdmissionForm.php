<?php

namespace App\Admission;

use App\Enums\AdmissionFieldType as Type;

/**
 * The admission form every school starts with: the decisions document's
 * default field table, group by group, in order.
 *
 * Copied into each school's own rows when it is first needed (see
 * ProvisionAdmissionForm), so a school changing its form changes its copy
 * and never this. System fields are the starred ones: always asked, always
 * required. Everything else starts on and optional.
 *
 * Three departures from the table, all deliberate:
 * - The school year comes first in its group. Which grade levels and plans
 *   are offered depends on the year, so it has to be answered first.
 * - "Applying for" (the System group) holds only the four questions the
 *   system runs on, and is locked in the builder (see LOCKED_GROUP). LRN
 *   and Highest Ed. Attainment open Student Information instead, where a
 *   school can still change them.
 * - Academic Term is left out until a level that admits per term needs it.
 *   The PEAC ESC Grantee checkbox comes with the PEAC/ESC form (SV-022).
 */
class DefaultAdmissionForm
{
    /** The group no school may change: its label, its questions and its place, first. */
    public const LOCKED_GROUP = 'system';

    /**
     * @return list<array{key: string, label: string, fields: list<array{key: string, label: string, type: Type, system?: bool, options?: list<string>, width?: string}>}>
     */
    public static function groups(): array
    {
        return [
            [
                'key' => 'system',
                'label' => 'Applying for',
                'fields' => [
                    ['key' => 'academic_year_id', 'label' => 'Academic Year', 'type' => Type::SchoolYear, 'system' => true],
                    ['key' => 'education_level_id', 'label' => 'Education Level', 'type' => Type::LevelCategory, 'system' => true],
                    ['key' => 'program_id', 'label' => 'Program/Level', 'type' => Type::GradeLevel, 'system' => true],
                    ['key' => 'student_type', 'label' => 'Student Category', 'type' => Type::StudentCategory, 'system' => true],
                ],
            ],
            [
                'key' => 'guardian',
                'label' => 'Guardian Information',
                'fields' => [
                    ['key' => 'guardian_fn', 'label' => 'Guardian First Name', 'type' => Type::Text, 'system' => true],
                    ['key' => 'guardian_mi', 'label' => 'Guardian Middle Initial', 'type' => Type::Text],
                    ['key' => 'guardian_ln', 'label' => 'Guardian Last Name', 'type' => Type::Text, 'system' => true],
                    ['key' => 'guardian_email', 'label' => 'Guardian Email', 'type' => Type::Email, 'system' => true],
                    ['key' => 'guardian_mobile_no', 'label' => 'Guardian Mobile No.', 'type' => Type::Text],
                    ['key' => 'guardian_relationship_to_student', 'label' => 'Guardian Relationship', 'type' => Type::Text],
                ],
            ],
            [
                'key' => 'student',
                'label' => 'Student Information',
                'fields' => [
                    ['key' => 'lrn', 'label' => 'LRN', 'type' => Type::Text],
                    ['key' => 'highest_ed_attainment', 'label' => 'Highest Ed. Attainment', 'type' => Type::Text],
                    ['key' => 'fn', 'label' => 'First Name', 'type' => Type::Text, 'system' => true],
                    ['key' => 'mi', 'label' => 'Middle Name', 'type' => Type::Text],
                    ['key' => 'ln', 'label' => 'Last Name', 'type' => Type::Text, 'system' => true],
                    ['key' => 'nickname', 'label' => 'Nickname', 'type' => Type::Text],
                    ['key' => 'gender', 'label' => 'Gender', 'type' => Type::Select, 'system' => true, 'options' => ['Male', 'Female']],
                    ['key' => 'birthdate', 'label' => 'Birthdate', 'type' => Type::Date, 'system' => true],
                    ['key' => 'birthplace', 'label' => 'Birthplace', 'type' => Type::Text],
                    ['key' => 'religion', 'label' => 'Religion', 'type' => Type::Text],
                    ['key' => 'citizenship', 'label' => 'Citizenship', 'type' => Type::Text],
                    ['key' => 'student_email', 'label' => 'Student Email', 'type' => Type::Email],
                    ['key' => 'previous_school_name', 'label' => 'Previous School Name', 'type' => Type::Text],
                    ['key' => 'handwriting', 'label' => 'Handwriting', 'type' => Type::Select, 'options' => ['Left Handed', 'Right Handed']],
                    ['key' => 'allergies', 'label' => 'Allergies', 'type' => Type::Text],
                    ['key' => 'feeding', 'label' => 'Feeding', 'type' => Type::Select, 'options' => ['Bottle-feeding', 'Breastfeeding', 'Mix']],
                    ['key' => 'no_of_siblings', 'label' => 'No. of Siblings', 'type' => Type::Text],
                    ['key' => 'birth_order', 'label' => 'Birth Order', 'type' => Type::Select, 'options' => ['Eldest', 'Youngest', 'Only Child', 'Others']],
                    ['key' => 'languages', 'label' => 'Languages', 'type' => Type::Text],
                ],
            ],
            [
                'key' => 'address',
                'label' => 'Address',
                'fields' => [
                    ['key' => 'contact_no', 'label' => 'Contact No.', 'type' => Type::Text],
                    ['key' => 'address', 'label' => 'Address', 'type' => Type::Address, 'width' => 'full'],
                ],
            ],
            [
                'key' => 'mother',
                'label' => 'Mother Information',
                'fields' => [
                    ['key' => 'mother_name', 'label' => "Mother's Name", 'type' => Type::Text],
                    ['key' => 'mother_contact_no', 'label' => 'Mother Contact No.', 'type' => Type::Text],
                    ['key' => 'mother_occupation', 'label' => 'Mother Occupation', 'type' => Type::Text],
                    ['key' => 'mother_employer_company_name', 'label' => 'Mother Employer', 'type' => Type::Text],
                ],
            ],
            [
                'key' => 'father',
                'label' => 'Father Information',
                'fields' => [
                    ['key' => 'father_name', 'label' => "Father's Name", 'type' => Type::Text],
                    ['key' => 'father_contact_no', 'label' => 'Father Contact No.', 'type' => Type::Text],
                    ['key' => 'father_occupation', 'label' => 'Father Occupation', 'type' => Type::Text],
                    ['key' => 'father_employer_company_name', 'label' => 'Father Employer', 'type' => Type::Text],
                ],
            ],
            [
                'key' => 'documents',
                'label' => 'Documents',
                'fields' => [
                    ['key' => 'psa_birth_certificate', 'label' => 'PSA Birth Certificate', 'type' => Type::File],
                    ['key' => 'report_card', 'label' => 'Report Card', 'type' => Type::File],
                ],
            ],
        ];
    }
}
