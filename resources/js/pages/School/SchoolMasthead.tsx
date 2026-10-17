interface SchoolMastheadProps {
    schoolName: string;
    logoUrl: string;
    tagline?: string;
}

/**
 * A school's logo and name above a signed-out screen.
 *
 * Shared by the sign-in and invite screens so a school is recognisable
 * before anyone has signed in — which is the whole point of giving each one
 * an address of its own.
 */
export function SchoolMasthead({ schoolName, logoUrl, tagline }: SchoolMastheadProps) {
    return (
        <div className="mb-6 text-center">
            <img
                src={logoUrl}
                alt=""
                className="bg-muted mx-auto mb-3 size-14 rounded-lg object-cover"
            />
            <h1 className="text-foreground text-xl font-semibold">{schoolName}</h1>
            {tagline && <p className="text-muted-foreground mt-1 text-sm">{tagline}</p>}
        </div>
    );
}
