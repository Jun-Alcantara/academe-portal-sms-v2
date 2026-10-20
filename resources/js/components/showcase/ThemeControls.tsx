import { useEffect, useState } from 'react';

/**
 * What SMS v2 actually looks like. It is set on the page itself, in
 * resources/views/app.blade.php, so changing the application's colours means
 * changing it there, not here.
 */
const APP_SCHEME = 'theme-ocean';

/** The eight colour schemes Preline ships, plus its own default. */
export const SCHEMES = [
    { value: '', label: 'Preline default' },
    { value: 'theme-autumn', label: 'Autumn' },
    { value: 'theme-bubblegum', label: 'Bubblegum' },
    { value: 'theme-cashmere', label: 'Cashmere' },
    { value: 'theme-harvest', label: 'Harvest' },
    { value: 'theme-moon', label: 'Moon' },
    { value: 'theme-ocean', label: 'Ocean' },
    { value: 'theme-olive', label: 'Olive' },
    { value: 'theme-retro', label: 'Retro' },
] as const;

/**
 * Light/dark and colour-scheme pickers for the showcase.
 *
 * Deliberately **not** saved anywhere: no browser storage, no server. A choice
 * lasts for this visit only, so the page always opens on the agreed default and
 * nobody can quietly leave it on a scheme that was only being tried out.
 * Preline's own theme-switch plugin stores its choice, which is why it is not
 * used here.
 */
export function ThemeControls() {
    const [dark, setDark] = useState(false);
    const [scheme, setScheme] = useState<string>(APP_SCHEME);

    useEffect(() => {
        const root = document.documentElement;

        root.classList.toggle('dark', dark);

        if (scheme) {
            root.setAttribute('data-theme', scheme);
        } else {
            root.removeAttribute('data-theme');
        }
    }, [dark, scheme]);

    // Leaving the showcase must not leave the rest of the app recoloured, so
    // whatever was being tried out is put back to what the app really is.
    useEffect(() => {
        return () => {
            document.documentElement.classList.remove('dark');
            document.documentElement.setAttribute('data-theme', APP_SCHEME);
        };
    }, []);

    return (
        <div className="flex flex-wrap items-center gap-2">
            <div
                className="ring-surface-line inline-flex rounded-lg ring-1"
                role="group"
                aria-label="Light or dark"
            >
                <ModeButton label="Light" active={!dark} onClick={() => setDark(false)} />
                <ModeButton label="Dark" active={dark} onClick={() => setDark(true)} />
            </div>

            <label htmlFor="scheme" className="sr-only">
                Colour scheme
            </label>
            <select
                id="scheme"
                value={scheme}
                onChange={(event) => setScheme(event.target.value)}
                className="bg-surface text-foreground ring-surface-line focus:outline-primary rounded-lg px-3 py-1.5 text-sm ring-1 ring-inset focus:outline-2"
            >
                {SCHEMES.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </select>
        </div>
    );
}

function ModeButton({
    label,
    active,
    onClick,
}: {
    label: string;
    active: boolean;
    onClick: () => void;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            aria-pressed={active}
            className={[
                'rounded-lg px-3 py-1.5 text-sm transition-colors',
                active
                    ? 'bg-primary text-primary-foreground font-medium'
                    : 'text-muted-foreground hover:text-foreground',
            ].join(' ')}
        >
            {label}
        </button>
    );
}
