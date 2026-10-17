import { useEffect, useRef } from 'react';
import { Calendar, type FormatDateString } from 'vanilla-calendar-pro';
import { singleLineClasses } from './Field';

/** Dates travel as "2026-06-01": what the calendar emits, and what the server stores. */
type IsoDate = string;

/*
 * The library types a date as a template literal, `${number}-${MM}-${DD}`.
 * Ours arrive from the server as plain strings and cannot satisfy that
 * without a parse, so the cast happens here, at the one place the two meet,
 * rather than being pushed out to every screen with a date on it.
 */
const forCalendar = (dates: IsoDate[]) => dates as FormatDateString[];

/**
 * One date, as a person would write it: "June 01, 2026".
 *
 * Built from the parts rather than parsed from the string, because
 * `new Date('2026-06-01')` is midnight UTC — which, anywhere behind UTC,
 * is the day before the one that was picked.
 */
function asReadable(iso: IsoDate): string {
    const [year, month, day] = iso.split('-').map(Number);

    return new Date(year, month - 1, day).toLocaleDateString('en-US', {
        month: 'long',
        day: '2-digit',
        year: 'numeric',
    });
}

/**
 * What the field reads once something is picked.
 *
 * The calendar keeps its selection but never writes it anywhere — it has no
 * opinion about the input it is attached to, which is why reopening it shows
 * the right days while the field beside it stayed empty. Putting the text in
 * is the caller's job, so it is done here.
 *
 * The text is for reading; the ISO dates still go to the server through the
 * callback, so what is shown and what is stored never have to agree on a
 * format.
 */
function asText(dates: IsoDate[]): string {
    if (dates.length === 0) {
        return '';
    }

    const first = dates[0];
    const last = dates[dates.length - 1];

    return first === last
        ? asReadable(first)
        : `${asReadable(first)} to ${asReadable(last)}`;
}

interface SharedProps {
    /** Unique on the page. */
    id: string;
    hasError?: boolean;
    /** The earliest and latest days that can be picked, inclusive. */
    min?: IsoDate;
    max?: IsoDate;
    placeholder?: string;
    disabled?: boolean;
}

/**
 * A calendar to pick one day from.
 *
 * The browser's own date control looks different in every browser and cannot
 * be styled, which is why this exists. It is driven straight from
 * vanilla-calendar rather than through Preline's wrapper: that wrapper ships
 * as a bundle with no exports, which a bundler is free to drop — and does,
 * leaving the field dead in production while working fine in dev.
 */
export function DatePicker({
    value,
    onChange,
    ...shared
}: SharedProps & {
    value: IsoDate | '';
    onChange: (value: IsoDate | '') => void;
}) {
    return (
        <CalendarInput
            {...shared}
            selected={value === '' ? [] : [value]}
            mode="single"
            onPick={(dates) => onChange(dates[0] ?? '')}
        />
    );
}

/**
 * The same calendar, picking a span rather than a day.
 *
 * For the things that genuinely are one: a school year, a term. Two separate
 * fields let someone save an end that falls before its start — a span drawn
 * on a calendar cannot run backwards.
 */
export function DateRangePicker({
    start,
    end,
    onChange,
    ...shared
}: SharedProps & {
    start: IsoDate | '';
    end: IsoDate | '';
    onChange: (start: IsoDate | '', end: IsoDate | '') => void;
}) {
    return (
        <CalendarInput
            {...shared}
            selected={start === '' || end === '' ? [] : [start, end]}
            mode="multiple-ranged"
            /*
             * A range is reported only once both ends exist. The callback
             * fires on the first click too, and calling that a span from a
             * day to itself would have the server answer "it has to end
             * after it starts" — which is true, and no help at all when the
             * person is simply mid-way through drawing it.
             */
            onPick={(dates) =>
                dates.length < 2 ? onChange(dates[0] ?? '', '') : onChange(dates[0], dates[dates.length - 1])
            }
        />
    );
}

function CalendarInput({
    id,
    selected,
    mode,
    onPick,
    hasError = false,
    min,
    max,
    placeholder = 'Pick a date',
    disabled = false,
}: SharedProps & {
    selected: IsoDate[];
    mode: 'single' | 'multiple-ranged';
    onPick: (dates: IsoDate[]) => void;
}) {
    const input = useRef<HTMLInputElement>(null);
    /*
     * Held in a ref and replaced on every render, so the calendar is built
     * once but always calls the current handler. Rebuilding it whenever the
     * form changes would shut the calendar under the person using it.
     */
    const latestOnPick = useRef(onPick);
    latestOnPick.current = onPick;

    useEffect(() => {
        const element = input.current;

        if (element === null) {
            return;
        }

        /*
         * Sorted every time: a range can be drawn right to left, and its two
         * ends mean start and end whichever order they were clicked in.
         */
        const ends = (dates: readonly IsoDate[]) => [...dates].sort();

        element.value = asText(ends(selected));

        const calendar = new Calendar(element, {
            inputMode: true,
            positionToInput: 'auto',
            selectionDatesMode: mode,
            selectedDates: forCalendar(selected),
            ...(min ? { dateMin: forCalendar([min])[0] } : {}),
            ...(max ? { dateMax: forCalendar([max])[0] } : {}),
            /*
             * Pinned rather than detected. The library watches an attribute
             * of its own for light and dark; ours is a class, and the CSS
             * variables in app.css carry both themes anyway.
             */
            selectedTheme: 'light',
            onClickDate(self) {
                const dates = ends(self.context.selectedDates);

                element.value = asText(dates);
                latestOnPick.current(dates);

                /*
                 * Shut once the answer is complete — one day for a single
                 * picker, both ends for a range. Staying open afterwards
                 * leaves the person to work out that they are finished and
                 * close it themselves.
                 *
                 * Deferred by a frame so the library finishes its own click
                 * handling against a calendar that is still on screen.
                 */
                if (dates.length >= (mode === 'single' ? 1 : 2)) {
                    requestAnimationFrame(() => self.hide());
                }
            },
        });

        calendar.init();

        return () => calendar.destroy();
        /*
         * Built once per field. The value goes in at construction and comes
         * back through the callback; re-running this would throw an open
         * calendar away mid-pick.
         */
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    return (
        <input
            ref={input}
            id={id}
            type="text"
            readOnly
            disabled={disabled}
            placeholder={placeholder}
            /* A box you can only open a calendar from, so the pointer says
               so. The base rule in app.css covers buttons, not inputs. */
            className={`${singleLineClasses(hasError)} cursor-pointer`}
        />
    );
}
