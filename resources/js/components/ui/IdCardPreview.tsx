interface IdCardPreviewProps {
    schoolName: string;
    /** The school code that starts every student number. */
    prefix: string;
    logoUrl: string;
    /** The first year in the sample number. Defaults to this year. */
    year?: number;
}

/**
 * A pretend student ID, drawn from the school's name, logo and code.
 *
 * The school code goes inside every student number the school gives out,
 * which is easy to say and easy to skim past. Seeing "SCC-2026-0001" on a
 * card makes it plain, and it changes as the code is typed.
 */
export function IdCardPreview({ schoolName, prefix, logoUrl, year = new Date().getFullYear() }: IdCardPreviewProps) {
    const code = prefix.trim() === '' ? '????' : prefix.trim().toUpperCase();
    const name = schoolName.trim() === '' ? 'Your school' : schoolName.trim();

    return (
        <figure
            aria-label="Sample student ID"
            className="bg-card ring-card-line w-full max-w-xs overflow-hidden rounded-2xl shadow-sm ring-1"
        >
            <div className="bg-primary text-primary-foreground flex items-center gap-2.5 px-4 py-3">
                <span className="bg-card grid size-9 shrink-0 place-items-center overflow-hidden rounded-full">
                    {logoUrl !== '' && <img src={logoUrl} alt="" className="size-full object-contain" />}
                </span>
                <span className="min-w-0 text-sm leading-tight font-semibold">{name}</span>
            </div>

            <div className="flex items-center gap-3 px-4 py-3.5">
                <PhotoPlaceholder />
                <div className="min-w-0">
                    <p className="text-foreground text-sm font-semibold">Juan Dela Cruz</p>
                    <p className="text-muted-foreground text-xs">Student number</p>
                    <p className="text-primary-700 mt-0.5 font-mono text-sm font-bold tracking-wide dark:text-primary-300">
                        {code}-{year}-0001
                    </p>
                </div>
            </div>

            <figcaption className="text-muted-foreground border-card-divider border-t px-4 py-2 text-xs">
                A sample. Every student number starts with your school code.
            </figcaption>
        </figure>
    );
}

function PhotoPlaceholder() {
    return (
        <span className="bg-muted text-muted-foreground-1 grid size-14 shrink-0 place-items-center rounded-lg">
            <svg
                className="size-7"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="1.75"
                strokeLinecap="round"
                strokeLinejoin="round"
                aria-hidden="true"
            >
                <circle cx="12" cy="8" r="4" />
                <path d="M4 21a8 8 0 0 1 16 0" />
            </svg>
        </span>
    );
}
