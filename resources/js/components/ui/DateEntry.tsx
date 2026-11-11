import { useEffect, useRef, useState } from 'react';
import { Calendar, type FormatDateString, type Range } from 'vanilla-calendar-pro';
import { asReadable, problemWith, type IsoDate } from './dates';
import { singleLineClasses } from './Field';

/** A year still being typed: the box fills the missing digits with zeros, so it reads below 1000. */
function yearUnfinished(day: string): boolean {
    return day !== '' && Number(day.slice(0, 4)) < 1000;
}

/**
 * One date that can be typed or picked.
 *
 * It is the browser's own date box, where the month, day and year can each
 * be typed or stepped with the arrow keys; clicked or tabbed into, the
 * calendar opens beside it. At rest it reads "June 08, 2027"; with
 * `readableBelow` it keeps showing 06/08/2027 and spells the date out under
 * the box instead. Leaving the field checks what was typed: a real day goes back to the
 * readable form, anything else stays as typed and is reported through
 * `onChange` with the reason, for the Field around it to show.
 *
 * A person who already knows their date should not have to click through
 * months to reach it; one who doesn't still has the calendar.
 */
export function DateEntry({
    id,
    value,
    onChange,
    min,
    max,
    opensOn,
    hasError = false,
    placeholder = 'Pick or type a date',
    readableBelow = false,
}: {
    id: string;
    value: IsoDate | '';
    /** `problem` is set when what was typed is not a usable date; `value` is then ''. */
    onChange: (value: IsoDate | '', problem?: string) => void;
    /** The earliest and latest days allowed, inclusive. With no date yet, the calendar opens on `min`. */
    min?: IsoDate;
    max?: IsoDate;
    /** Where the calendar opens while empty, when that is not `min`: e.g. a due date's school year. */
    opensOn?: IsoDate;
    hasError?: boolean;
    placeholder?: string;
    /** Always mm/dd/yyyy in the box, with a good date spelled out under it. Hidden while the field has an error. */
    readableBelow?: boolean;
}) {
    const input = useRef<HTMLInputElement>(null);
    const calendar = useRef<Calendar | null>(null);
    /* What is in the box while it is being edited, or a typed date that was refused. */
    const [draft, setDraft] = useState<string | null>(null);
    const [focused, setFocused] = useState(false);
    /* Set while the box is being left, which checks the date itself. */
    const leaving = useRef(false);
    const latest = useRef({ draft, value, min, max, onChange });
    latest.current = { draft, value, min, max, onChange };

    const commit = (typed: string) => {
        const { value, min, max, onChange } = latest.current;
        const problem = problemWith(typed, min, max);

        // Settled now, so a blur or a closing calendar right after this finds nothing left to check.
        latest.current.draft = problem ? typed : null;

        // Looked at and left alone: nothing to report, so nothing downstream redoes its work.
        if (!problem && typed !== '' && typed === value) {
            setDraft(null);

            return;
        }

        if (problem) {
            setDraft(typed);
            onChange('', problem);
        } else {
            setDraft(null);
            onChange(typed);
        }
    };

    useEffect(() => {
        const element = input.current;

        if (element === null) {
            return;
        }

        const instance = new Calendar(element, {
            inputMode: true,
            positionToInput: 'auto',
            selectionDatesMode: 'single',
            // Clicking the day already picked picks it again, rather than clearing it.
            enableDateToggle: false,
            selectedTheme: 'light',
            onClickDate(self) {
                const picked = self.context.selectedDates[0];

                if (picked) {
                    commit(picked);
                    // Done with the box: the next click into it starts a fresh edit.
                    requestAnimationFrame(() => {
                        self.hide();
                        element.blur();
                    });
                }
            },
            /*
             * A press inside the calendar keeps the focus in the box, so
             * choosing a month or a day is never mistaken for leaving it, and
             * any real blur (a click elsewhere, Tab) can be checked as one.
             */
            onShow(self) {
                const panel = self.context.mainElement;

                if (panel && !panel.dataset.keepsFocus) {
                    panel.dataset.keepsFocus = 'yes';
                    panel.addEventListener('mousedown', (event) => event.preventDefault());
                }
            },
            /* Closed some other way while a typed date was waiting: check it. */
            onHide() {
                const { draft } = latest.current;

                if (leaving.current || document.activeElement === element) {
                    return;
                }

                // Left from inside the calendar, so the box never saw a blur of its own.
                setFocused(false);

                if (draft !== null) {
                    commit(draft);
                }
            },
        });

        /*
         * Tab leaves the field and Enter finishes it, the way they do in any
         * other box. The calendar would otherwise take Tab to move into
         * itself, and with no day it can focus, the press is swallowed.
         * The arrow keys belong to the date box, to step the day, month and
         * year; the calendar would take them to move into its own days.
         * Registered for the capture phase so it runs before the calendar's.
         */
        const onKey = (event: KeyboardEvent) => {
            if (event.key.startsWith('Arrow')) {
                event.stopImmediatePropagation();
            } else if (event.key === 'Tab') {
                instance.hide();
            } else if (event.key === 'Enter') {
                event.preventDefault();
                element.blur();
            }
        };
        element.addEventListener('keydown', onKey, true);

        instance.init();
        calendar.current = instance;

        return () => {
            element.removeEventListener('keydown', onKey, true);
            calendar.current = null;
            instance.destroy();
        };
        // Built once; the handlers read the current props through `latest`.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    /* Points the calendar at a day: the value, or the earliest allowed day while empty. */
    const aimCalendar = (day: IsoDate | '') => {
        const target = day !== '' && problemWith(day, min, max) === null ? day : '';
        const [year, month] = (target || min || opensOn || '').split('-').map(Number);

        calendar.current?.set({
            selectedDates: (target ? [target] : []) as FormatDateString[],
            dateMin: (min ?? '1970-01-01') as FormatDateString,
            dateMax: (max ?? '2470-12-31') as FormatDateString,
            ...(year
                ? {
                      selectedYear: year,
                      selectedMonth: (month - 1) as Range<12>,
                  }
                : {}),
        });
    };

    const shown = draft ?? value;
    /* The readable date sits over the box at rest, unless it is spelled out under it. */
    const covered = !focused && !readableBelow;
    const spelledOut = readableBelow && !hasError && shown !== '' && problemWith(shown, min, max) === null;

    return (
        <>
            <div className="relative">
                {/*
                 * Always the browser's own date box, even at rest. Turning a text
                 * box into a date box while it has the focus leaves Chrome unable
                 * to take the focus away again, so Enter and blur stop working.
                 * At rest its own digits are hidden under the readable date.
                 */}
                <input
                    ref={input}
                    id={id}
                    type="date"
                    autoComplete="off"
                    min={min}
                    // A latest day keeps the year to four digits; with none, the box takes six.
                    max={max ?? '9999-12-31'}
                    value={shown}
                    className={`${singleLineClasses(hasError)} [&::-webkit-calendar-picker-indicator]:hidden ${
                        covered ? '[&::-webkit-datetime-edit]:opacity-0' : ''
                    }`}
                    onFocus={() => {
                        const editing = draft ?? value;
                        setFocused(true);
                        setDraft(editing);
                        aimCalendar(editing);
                        calendar.current?.show();
                    }}
                    onChange={(event) => {
                        setDraft(event.target.value);

                        /* Typing a year passes through 0002, 0020 and 0202, which the
                           calendar cannot draw, so it waits for all four digits. */
                        if (problemWith(event.target.value, min, max) === null && !yearUnfinished(event.target.value)) {
                            aimCalendar(event.target.value);
                        }
                    }}
                    onBlur={(event) => {
                        /* Choosing a month or a year moves the cursor onto the calendar's
                           own list. That is still working on this date, not leaving it. */
                        const panel = calendar.current?.context.mainElement;

                        if (panel && event.relatedTarget instanceof Node && panel.contains(event.relatedTarget)) {
                            return;
                        }

                        setFocused(false);

                        // Some of the day, month and year left blank: the box reports no date at all.
                        if (event.currentTarget.validity.badInput) {
                            latest.current.draft = '';
                            setDraft('');
                            onChange('', 'Finish the date: the month, the day and the year.');
                        } else if (latest.current.draft !== null) {
                            // Nothing being edited (a day was just picked): nothing to check.
                            commit(latest.current.draft);
                        }
                        leaving.current = true;
                        calendar.current?.hide();
                        leaving.current = false;
                    }}
                />
                {covered && (
                    <span
                        aria-hidden="true"
                        className="pointer-events-none absolute inset-y-0 start-0 flex items-center px-3 text-sm"
                    >
                        {/* Even a day refused for being out of range reads "June 08, 2027". */}
                        {shown === '' ? (
                            <span className="text-placeholder">{placeholder}</span>
                        ) : (
                            <span className="text-foreground">{asReadable(shown)}</span>
                        )}
                    </span>
                )}
            </div>
            {spelledOut && <p className="text-muted-foreground mt-1.5 text-xs">{asReadable(shown)}</p>}
        </>
    );
}
