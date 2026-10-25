import { Head, usePage } from '@inertiajs/react';
import { useRef } from 'react';
import { GettingStarted } from './GettingStarted/GettingStarted';
import type { GettingStartedData } from './GettingStarted/types';
import { SchoolShell } from './SchoolShell';

interface DashboardProps {
    schoolName: string;
    logoUrl: string;
    logoutUrl: string;
    /** Only a School Admin gets the list of what is left to set up; everyone else gets null. */
    gettingStarted: GettingStartedData | null;
}

/**
 * A school's landing screen once its setup is finished.
 *
 * A School Admin finds "Getting started" first: what is left to set up before
 * the school opens, as a climb to opening day. Everyone else sees the plain
 * welcome until the screens they use arrive.
 */
export default function Dashboard({ schoolName, logoutUrl, gettingStarted }: DashboardProps) {
    const user = usePage().props.auth.user;
    const headingRef = useRef<HTMLHeadingElement>(null);

    // Focusable from script, so focus has somewhere to go when "Getting started" is put away.
    const heading = (
        <h1 ref={headingRef} tabIndex={-1} className="text-foreground text-xl font-semibold focus:outline-none">
            Welcome{user ? `, ${user.name.split(' ')[0]}` : ''}.
        </h1>
    );

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title={schoolName} />

            {gettingStarted ? (
                <GettingStarted
                    data={gettingStarted}
                    storageKey={`getting-started:${schoolName}:${user?.email ?? ''}`}
                    heading={heading}
                    headingRef={headingRef}
                />
            ) : (
                heading
            )}
        </SchoolShell>
    );
}
