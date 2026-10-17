import type { InputHTMLAttributes, ReactNode } from 'react';

type ChoiceProps = Omit<InputHTMLAttributes<HTMLInputElement>, 'className' | 'type'> & {
    label: ReactNode;
    /** Smaller text under the label. */
    help?: ReactNode;
};

/*
 * These stay native controls, so the browser draws the box, the tick and the
 * dot itself — `accent-primary` just tells it which colour to use, and it
 * follows whichever scheme is picked.
 *
 * Do not add a `ring` here. A ring is a box-shadow, and on a native control it
 * renders *around* the widget the browser has already drawn, leaving a second
 * outline that sticks around after a click.
 */
const boxClasses =
    'accent-primary mt-0.5 size-4 shrink-0 cursor-pointer focus-visible:outline-primary focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:opacity-50';

/** A tick box. Several can be ticked at once. */
export function Checkbox({ label, help, id, ...rest }: ChoiceProps) {
    return (
        <div className="flex gap-x-2.5">
            <input id={id} type="checkbox" className={boxClasses} {...rest} />
            <label htmlFor={id} className="cursor-pointer text-sm">
                <span className="text-foreground block">{label}</span>
                {help && <span className="text-muted-foreground block text-xs">{help}</span>}
            </label>
        </div>
    );
}

/** One of several either-or choices. Only one in a group can be picked. */
export function Radio({ label, help, id, ...rest }: ChoiceProps) {
    return (
        <div className="flex gap-x-2.5">
            <input id={id} type="radio" className={boxClasses} {...rest} />
            <label htmlFor={id} className="cursor-pointer text-sm">
                <span className="text-foreground block">{label}</span>
                {help && <span className="text-muted-foreground block text-xs">{help}</span>}
            </label>
        </div>
    );
}

/** An on/off switch, for a setting that takes effect immediately. */
export function Switch({ label, help, id, ...rest }: ChoiceProps) {
    return (
        <div className="flex gap-x-3">
            <input
                id={id}
                type="checkbox"
                role="switch"
                className="bg-switch checked:bg-primary-checked relative h-6 w-11 shrink-0 cursor-pointer appearance-none rounded-full transition-colors focus-visible:outline-primary focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:opacity-50 before:absolute before:top-0.5 before:start-0.5 before:size-5 before:rounded-full before:bg-white before:shadow-sm before:transition-transform checked:before:translate-x-5"
                {...rest}
            />
            <label htmlFor={id} className="cursor-pointer text-sm">
                <span className="text-foreground block">{label}</span>
                {help && <span className="text-muted-foreground block text-xs">{help}</span>}
            </label>
        </div>
    );
}
