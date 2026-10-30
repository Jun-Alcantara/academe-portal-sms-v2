import { useState, type InputHTMLAttributes } from 'react';
import { singleLineClasses } from './Field';

type PasswordInputProps = Omit<InputHTMLAttributes<HTMLInputElement>, 'className' | 'type'> & {
    hasError?: boolean;
};

/**
 * A password, hidden as it is typed, with an eye button at the end that shows
 * it in plain text so a typo can be caught before sending.
 *
 * The button is `type="button"` so pressing it never sends the form, and it
 * says which way it will switch for anyone using a screen reader.
 */
export function PasswordInput({ hasError, ...rest }: PasswordInputProps) {
    const [isShown, setIsShown] = useState(false);

    return (
        <div className="relative">
            <input
                type={isShown ? 'text' : 'password'}
                className={`${singleLineClasses(hasError)} pe-10`}
                {...rest}
            />

            <button
                type="button"
                className="text-muted-foreground hover:text-foreground focus-visible:text-foreground absolute inset-y-0 end-0 flex items-center rounded-e-lg px-3 focus:outline-hidden"
                aria-label={isShown ? 'Hide password' : 'Show password'}
                aria-pressed={isShown}
                onClick={() => setIsShown((shown) => !shown)}
            >
                <EyeIcon crossed={isShown} />
            </button>
        </div>
    );
}

/** An open eye while the password is hidden; a crossed-out one while it shows. */
function EyeIcon({ crossed }: { crossed: boolean }) {
    return (
        <svg
            className="size-4"
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d="M2.06 12.35a1 1 0 0 1 0-.7 10.75 10.75 0 0 1 19.88 0 1 1 0 0 1 0 .7 10.75 10.75 0 0 1-19.88 0" />
            <circle cx="12" cy="12" r="3" />
            {crossed && <path d="m2 2 20 20" />}
        </svg>
    );
}
