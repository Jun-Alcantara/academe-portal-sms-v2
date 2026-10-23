<?php

namespace App\Enums;

/**
 * What kind of answer an admission form field takes.
 *
 * The first group are plain inputs a school can add more of. The rest are
 * the form's own: their choices come from the school's setup rather than
 * from the field, so a school can relabel them but never add another.
 */
enum AdmissionFieldType: string
{
    case Text = 'text';
    case Email = 'email';
    case Date = 'date';
    case Select = 'select';
    case Checkbox = 'checkbox';
    case Radio = 'radio';
    case Address = 'address';
    case File = 'file';

    case SchoolYear = 'school_year';
    case LevelCategory = 'level_category';
    case GradeLevel = 'grade_level';
    case StudentCategory = 'student_category';
}
