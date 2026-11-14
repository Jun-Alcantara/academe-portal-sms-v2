import { useId, type ReactNode } from 'react';
import { Checkbox } from './Choice';
import { centavosToPesos, formatPeso, MoneyInput } from './MoneyInput';
import { perPayment } from './priceTable';

/*
 * The insides of a PriceGrid: one price, one name, one heading, and the
 * button that takes a row off the list.
 *
 * Apart from the table that arranges them because they are four separate
 * jobs (a cell knows about money and blankness, a name cell knows about
 * staying put while the table scrolls), and together with the table they
 * made one file nobody could hold in their head.
 */

/**
 * One price. Blank while nothing is charged, which is why its box is left
 * empty rather than showing 0.00. A zero sitting in every untouched box
 * reads as a decision somebody made. Read-only, a blank price says
 * "Not charged" in words.
 */
export function Cell({
    label,
    centavos,
    placeholder,
    readOnly,
    payments,
    split = true,
    onChange,
}: {
    label: string;
    centavos: number | null;
    placeholder?: string;
    readOnly: boolean;
    /** How many payments this column splits into. */
    payments: number;
    /** Whether this row is spread across them at all. */
    split?: boolean;
    onChange: (centavos: number | null) => void;
}) {
    const each = split ? perPayment(centavos, payments) : null;

    if (readOnly) {
        return (
            <span className="block px-2 text-end">
                <span className="text-foreground block text-sm tabular-nums">
                    {centavos === null ? (
                        <span className="text-muted-foreground">Not charged</span>
                    ) : (
                        centavosToPesos(centavos)
                    )}
                </span>
                <PerPayment centavos={each} />
            </span>
        );
    }

    return (
        <span className="inline-block w-32 text-start">
            <MoneyInput
                aria-label={label}
                placeholder={placeholder ?? ''}
                valueCentavos={centavos}
                onChange={onChange}
                // Emptying the box is how a school says it does not charge
                // this here at all, so it clears rather than becoming zero.
                onBlank={() => onChange(null)}
            />
            <PerPayment centavos={each} />
        </span>
    );
}

/**
 * What one payment of this price works out at, under the price itself.
 *
 * Nothing at all where there is nothing to say: paid in full, not
 * charged, or a charge that is taken at enrollment rather than spread.
 */
function PerPayment({ centavos }: { centavos: number | null }) {
    /* Kept as an empty line when there is nothing to say, so a box with no
       "each" under it sits level with the boxes beside it that have one. */
    if (centavos === null) {
        return <span className="mt-0.5 block h-4" aria-hidden="true" />;
    }

    return (
        <span className="text-muted-foreground mt-0.5 block text-end text-xs tabular-nums">
            {formatPeso(centavos)} each
        </span>
    );
}

/**
 * Takes the whole row off the list. This grade level does not pay for it
 * at all, which is a different thing from paying nothing for it.
 */
export function RemoveButton({ label, onClick }: { label: string; onClick: () => void }) {
    return (
        <button
            type="button"
            onClick={onClick}
            aria-label={`Take ${label} off this list`}
            className="text-muted-foreground hover:text-destructive focus-visible:ring-ring rounded-md p-1.5 transition-colors focus-visible:ring-2 focus-visible:outline-none"
        >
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
                <path d="M18 6 6 18M6 6l12 12" />
            </svg>
        </button>
    );
}

/**
 * A column heading. The two that say what a row is about are held
 * against the left edge; the money columns scroll past them.
 */
export function HeadCell({
    children,
    sticky,
    payments,
}: {
    children: ReactNode;
    /** "second" is the Option column, which starts where the first ends. */
    sticky?: boolean | 'second';
    /** How many payments this plan splits into, said under its name. */
    payments?: number;
}) {
    const held = sticky === true ? 'sticky start-0 z-10 w-44 text-start' : '';
    const heldSecond = sticky === 'second' ? 'sticky start-44 z-10 w-28 text-start' : '';

    return (
        <th
            scope="col"
            /* A quiet grey, not the primary colour: Save and Add fees beside
               the table are primary, and a header in the same colour pulls
               the eye away from them. */
            className={`bg-muted text-foreground border-card-line border-b px-4 py-2.5 text-xs font-semibold tracking-wide uppercase ${
                sticky ? `${held}${heldSecond}` : 'text-end'
            }`}
        >
            {children}

            {/* Under the name, because what a plan costs and how many
                goes it is paid in are two different questions and the
                second one is the smaller. */}
            {payments !== undefined && payments > 1 && (
                <span className="text-muted-foreground block text-[0.6875rem] font-normal normal-case">
                    {payments} payments
                </span>
            )}
        </th>
    );
}

/**
 * Which choice of the thing this row prices, such as "Medium".
 *
 * Blank for an item that has no choices. Anything written here could be
 * mistaken for the "Not charged" in a price box, which means something
 * else entirely.
 */
/** `className` carries the row's line and background, which change with the row. */
export function OptionCell({ className, children }: { className: string; children?: ReactNode }) {
    return (
        <td className={`${className} sticky start-44 z-10 w-28 px-4 py-2 align-middle`}>
            <span className="text-foreground block truncate text-sm">{children}</span>
        </td>
    );
}

/**
 * The name of what is being priced, held against the left edge while the
 * prices scroll past it. Without that, a wide table scrolled halfway is a
 * row of numbers belonging to nothing.
 */
/** The background of a row lit up for a moment. Opaque, since these cells stick while the prices scroll under them. */
export const LIT = 'bg-accent-soft';

export function NameCell({
    label,
    note,
    strong,
    lit,
    rowSpan,
    colSpan,
    children,
}: {
    label: string;
    note?: string;
    strong?: boolean;
    /** Lit up for a moment, as when a tick has just moved it. */
    lit?: boolean;
    /** How many rows this name covers, as with one thing in several sizes. */
    rowSpan?: number;
    colSpan?: number;
    /** Anything that belongs to the thing as a whole, under its name. */
    children?: ReactNode;
}) {
    return (
        <th
            scope="row"
            rowSpan={rowSpan}
            colSpan={colSpan}
            className={`border-card-line sticky start-0 z-10 w-44 border-b-2 px-4 py-2 text-start align-middle transition-colors duration-700 ${
                strong ? 'bg-muted' : lit ? LIT : 'bg-card'
            }`}
        >
            <span
                className={`text-foreground block truncate text-sm ${strong ? 'font-semibold' : 'font-medium'}`}
            >
                {label}
            </span>
            {note && <span className="text-muted-foreground block truncate text-xs">{note}</span>}
            {children}
        </th>
    );
}

/**
 * Whether this thing is taken in full at enrollment rather than spread
 * across the plan's payments. Under the name, because it is said once
 * for the whole thing: every size of a uniform is paid the same way.
 */
export function UpfrontTick({
    label,
    checked,
    onChange,
}: {
    label: string;
    checked: boolean;
    onChange: (checked: boolean) => void;
}) {
    const id = useId();

    return (
        <span className="mt-1 block">
            <Checkbox
                id={id}
                size="sm"
                label="Paid on enrollment"
                aria-label={`${label} is paid in full on enrollment`}
                checked={checked}
                onChange={(event) => onChange(event.target.checked)}
            />
        </span>
    );
}
