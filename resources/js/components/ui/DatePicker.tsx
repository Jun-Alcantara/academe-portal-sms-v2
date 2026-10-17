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
                /*
                 * Sorted because a range can be drawn right to left, and the
                 * two ends mean start and end whichever order they were
                 * clicked in.
                 */
                latestOnPick.current([...self.context.selectedDates].sort());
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
            className={singleLineClasses(hasError)}
        />
    );
}
