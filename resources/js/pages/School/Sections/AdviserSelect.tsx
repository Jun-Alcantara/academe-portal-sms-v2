import { Select } from '@/components/ui';
import type { Adviser, AdviserOption } from './types';

/**
 * Who advises one section, picked from the school's staff.
 *
 * A native Select with a "No adviser" choice. A person who was invited and
 * has not joined yet is offered, marked as such. An adviser who has been
 * deactivated since stays shown and chosen, so saving the year does not
 * quietly drop them, but nobody new can pick a deactivated person.
 */
export function AdviserSelect({
    value,
    saved,
    advisers,
    sectionName,
    onChange,
}: {
    value: number | null;
    /** The adviser the section had when the page loaded. */
    saved: Adviser | null;
    advisers: AdviserOption[];
    sectionName: string;
    onChange: (adviserId: number | null) => void;
}) {
    const options = [
        { value: '', label: 'No adviser' },
        ...advisers.map((person) => ({
            value: String(person.id),
            label: person.invited ? `${person.name} (invited, not joined yet)` : person.name,
        })),
    ];

    if (saved !== null && !advisers.some((person) => person.id === saved.id)) {
        options.push({ value: String(saved.id), label: `${saved.name} (deactivated)` });
    }

    return (
        <Select
            aria-label={`Adviser of ${sectionName.trim() === '' ? 'this section' : sectionName}`}
            value={value === null ? '' : String(value)}
            options={options}
            onChange={(event) =>
                onChange(event.target.value === '' ? null : Number(event.target.value))
            }
        />
    );
}
