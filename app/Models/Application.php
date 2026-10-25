<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Enums\StudentCategory;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * One application for one student to one school year.
 *
 * Every answer is in `answers`, keyed by field. The columns beside it are
 * copies of the answers the system itself reads. No account is made when a
 * parent applies; that comes with approval (see DecideApplication).
 */
#[Fillable([
    'school_id', 'school_year_id', 'level_category_id', 'grade_level_id', 'payment_plan_id', 'sizes',
    'reference', 'sequence', 'status', 'student_category',
    'student_first_name', 'student_last_name', 'student_gender', 'student_birthdate',
    'guardian_first_name', 'guardian_last_name', 'guardian_email', 'answers', 'privacy_accepted_at',
    'decided_by', 'decided_at', 'decline_reason',
])]
class Application extends Model
{
    use BelongsToSchool, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'student_category' => StudentCategory::class,
            'student_birthdate' => 'date',
            'answers' => 'array',
            // Fee item id to the size picked, as the parent chose on the form.
            'sizes' => 'array',
            'privacy_accepted_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    /**
     * The staff member who approved or declined it.
     *
     * @return BelongsTo<User, $this>
     */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * The student approving it made, if it was approved.
     *
     * @return HasOne<Student, $this>
     */
    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    /**
     * Other applications this school year for a student with the same name
     * and birthdate: most likely the same child sent twice. Staff are warned
     * and decide; nothing is refused for it.
     *
     * @return Builder<self>
     */
    public function lookalikes(): Builder
    {
        return self::query()
            ->where('school_year_id', $this->school_year_id)
            ->whereKeyNot($this->id)
            ->where('student_first_name', $this->student_first_name)
            ->where('student_last_name', $this->student_last_name)
            ->whereDate('student_birthdate', $this->student_birthdate);
    }

    /**
     * @return BelongsTo<SchoolYear, $this>
     */
    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    /**
     * @return BelongsTo<GradeLevel, $this>
     */
    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class);
    }

    /**
     * @return BelongsTo<PaymentPlan, $this>
     */
    public function paymentPlan(): BelongsTo
    {
        return $this->belongsTo(PaymentPlan::class);
    }

    /**
     * The files the parent attached, in the order they were uploaded.
     *
     * @return HasMany<ApplicationDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class)->orderBy('id');
    }

    public function studentName(): string
    {
        return "{$this->student_first_name} {$this->student_last_name}";
    }

    public function guardianName(): string
    {
        return "{$this->guardian_first_name} {$this->guardian_last_name}";
    }

    /**
     * Applications whose reference, student or guardian matches what staff
     * typed. Each word has to match somewhere, so "Juan Cruz" finds Juan
     * dela Cruz.
     *
     * @param  Builder<self>  $query
     */
    public function scopeMatching(Builder $query, string $search): void
    {
        foreach (preg_split('/\s+/', trim($search), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $word).'%';

            $query->where(fn (Builder $query) => $query
                ->where('reference', 'like', $like)
                ->orWhere('student_first_name', 'like', $like)
                ->orWhere('student_last_name', 'like', $like)
                ->orWhere('guardian_first_name', 'like', $like)
                ->orWhere('guardian_last_name', 'like', $like));
        }
    }
}
