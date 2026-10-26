import { useEffect, useState } from 'react';

/**
 * Tells screen readers what changed since their last visit, such as
 * "Payment settings saved. 3 of 5 done.", once, politely.
 *
 * The words are put in a moment after the card appears. A live region that
 * already holds its words when it arrives is often not read out at all; one
 * whose words change while it is on the page is.
 */
export function ClimbAnnouncer({ message }: { message: string }) {
    const [spoken, setSpoken] = useState('');

    useEffect(() => {
        if (message === '') {
            return;
        }

        const timer = window.setTimeout(() => setSpoken(message), 1200);

        return () => window.clearTimeout(timer);
    }, [message]);

    return (
        <p role="status" className="sr-only">
            {spoken}
        </p>
    );
}
