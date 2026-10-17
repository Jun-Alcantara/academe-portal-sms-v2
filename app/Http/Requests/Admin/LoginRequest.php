<?php

namespace App\Http\Requests\Admin;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * How many wrong attempts are allowed before the lockout starts, and how
     * long it lasts. The most powerful account in the system is the one worth
     * guessing at, so this is deliberately short and strict.
     */
    private const MAX_ATTEMPTS = 5;

    private const LOCKOUT_SECONDS = 60;

    /**
     * Refusals are reported under a key of their own rather than on the email
     * field. A refusal is about the pair, not about one box: pinning it to the
     * email reads as "this email is wrong", which is the one thing the message
     * is careful not to say. It also keeps it clear of the ordinary "this
     * field is required" errors, which do belong under their own fields.
     */
    public const REFUSAL_KEY = 'credentials';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['boolean'],
        ];
    }

    /**
     * Sign the person in, or fail with a message that gives nothing away.
     *
     * The Super Admin check is part of the credentials rather than a test run
     * afterwards: anything else would log the account in first and sign it
     * out again, which leaves a real session open for the length of the
     * request and reports a different failure for an account that exists.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $credentials = [
            ...$this->only('email', 'password'),
            'is_super_admin' => true,
        ];

        if (! Auth::attempt($credentials, $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey(), self::LOCKOUT_SECONDS);

            throw ValidationException::withMessages([
                self::REFUSAL_KEY => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * @throws ValidationException
     */
    private function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($this));

        throw ValidationException::withMessages([
            self::REFUSAL_KEY => __('auth.throttle', [
                'seconds' => RateLimiter::availableIn($this->throttleKey()),
            ]),
        ]);
    }

    /**
     * Counted per email and per address, so one person being hammered at does
     * not lock out everybody else on the way in.
     */
    private function throttleKey(): string
    {
        return Str::transliterate(
            Str::lower((string) $this->string('email')).'|'.$this->ip()
        );
    }
}
