<?php

namespace App\Http\Requests\Admission;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A parent looking up an application: the reference number and the
 * guardian email used on it. Both are needed, so an overheard reference
 * number alone never shows a child's name.
 *
 * Only that something was typed is checked here. Whether the two match is
 * the controller's question, answered with one message whichever was wrong.
 */
class CheckApplicationStatusRequest extends FormRequest
{
    /** One message for every miss, so the page cannot be used to find out which part was right. */
    public const NOT_FOUND = 'We could not find an application with that reference number and email. Check both and try again.';

    /** Where a miss, or too many tries, is shown on the page. */
    public const FORM_ERROR = 'form';

    public const TOO_MANY = 'Too many tries from here. Wait an hour, then try again.';

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'reference' => ['required', 'string', 'max:40'],
            'guardian_email' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reference.required' => 'Type the reference number from your email.',
            'guardian_email.required' => 'Type the guardian email used on the application.',
        ];
    }

    /** "sj-a2026-00042 " finds SJ-A2026-00042. */
    public function reference(): string
    {
        return mb_strtoupper(trim((string) $this->validated('reference')));
    }

    /** Compared without regard to capital letters. */
    public function email(): string
    {
        return mb_strtolower(trim((string) $this->validated('guardian_email')));
    }
}
