<?php

namespace App\Http\Requests\School;

use App\Models\User;
use App\Tenancy\CurrentSchool;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    private const MAX_ATTEMPTS = 5;

    private const LOCKOUT_SECONDS = 60;

    /**
     * Refusals are reported under a key of their own rather than on the email
     * field, so the message is about the pair and not about one box. Same
     * reasoning as the Super Admin's sign-in.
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
     * Sign a member of this school's staff in, or fail with a message that
     * gives nothing away.
     *
     * The school is part of the credentials rather than a test run afterwards.
     * Anything else would sign the person in first and out again, which leaves
     * a real session open for the length of the request, and would report a
     * different failure for an account that exists at another school — which
     * is itself something worth not telling a stranger.
     *
     * A Super Admin cannot get in here either: their school_id is null, so it
     * can never match the school whose address this is.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $credentials = [
            ...$this->only('email', 'password'),
            'school_id' => app(CurrentSchool::class)->getOrFail()->id,
        ];

        /*
         * A deactivated account is refused after its password has matched, so
         * the plainer message only ever reaches the person who owns it. A
         * stranger guessing still gets the same answer as for any wrong pair.
         */
        $deactivated = false;

        $signedIn = Auth::attemptWhen($credentials, function (User $user) use (&$deactivated) {
            $deactivated = $user->isDeactivated();

            return ! $deactivated;
        }, $this->boolean('remember'));

        if (! $signedIn) {
            RateLimiter::hit($this->throttleKey(), self::LOCKOUT_SECONDS);

            throw ValidationException::withMessages([
                self::REFUSAL_KEY => $deactivated
                    ? 'This account has been deactivated. Ask your school admin if you think that is a mistake.'
                    : __('auth.failed'),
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
     * Counted per school as well as per email and address, so one school's
     * traffic can never lock someone out at another.
     */
    private function throttleKey(): string
    {
        return Str::transliterate(
            app(CurrentSchool::class)->getOrFail()->id
            .'|'.Str::lower((string) $this->string('email'))
            .'|'.$this->ip()
        );
    }
}
