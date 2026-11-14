import type { InputHTMLAttributes, ReactNode } from 'react';

/**
 * How big the control is drawn. Small is for a choice offered inside
 * something else (a size picked within a price list), where the full
 * size would shout over what it belongs to.
 */
type ChoiceSize = 'md' | 'sm';

/*
 * `size` is dropped from the input's own attributes before ours is
 * added: a native input already has one, meaning its width in
 * characters, and leaving both in place leaves a type nothing can
 * satisfy.
 */
type ChoiceProps = Omit<InputHTMLAttributes<HTMLInputElement>, 'className' | 'type' | 'size'> & {
    label: ReactNode;
    /** Smaller text under the label. */
    help?: ReactNode;
    size?: ChoiceSize;
    /**
     * Where the box sits beside a label with help under it: level with the
     * first line (the default), or centred on both lines, as on a row in
     * a list.
     */
    align?: ChoiceAlign;
};

type ChoiceAlign = 'top' | 'center';

/*
 * These stay native controls, so the browser draws the box, the tick and the
 * dot itself. `accent-primary` just tells it which colour to use, and it
 * follows whichever scheme is picked.
 *
 * Do not add a `ring` here. A ring is a box-shadow, and on a native control it
 * renders *around* the widget the browser has already drawn, leaving a second
 * outline that sticks around after a click.
 */
const boxClasses =
    'accent-primary shrink-0 cursor-pointer focus-visible:outline-primary focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:opacity-50';

const boxes: Record<ChoiceSize, string> = {
    md: 'size-4 mt-0.5',
    sm: 'size-3.5 mt-px',
};

const rows: Record<ChoiceSize, string> = {
    md: 'gap-x-2.5',
    sm: 'gap-x-2',
};

/* Centred, the box drops the nudge that lines it up with a first line. */
const aligns: Record<ChoiceAlign, string> = {
    top: '',
    center: 'items-center [&>input]:mt-0',
};

const labels: Record<ChoiceSize, string> = {
    md: 'text-sm',
    sm: 'text-xs',
};

/** A tick box. Several can be ticked at once. */
export function Checkbox(props: ChoiceProps) {
    return <Choice type="checkbox" {...props} />;
}

/** One of several either-or choices. Only one in a group can be picked. */
export function Radio(props: ChoiceProps) {
    return <Choice type="radio" {...props} />;
}

/**
 * What both are: a native control the browser draws, and a label you
 * can click. They differ only in the type, so they are written once.
 */
function Choice({
    label,
    help,
    id,
    size = 'md',
    align = 'top',
    type,
    ...rest
}: ChoiceProps & { type: 'checkbox' | 'radio' }) {
    return (
        <div className={`flex ${rows[size]} ${aligns[align]}`}>
            <input id={id} type={type} className={`${boxClasses} ${boxes[size]}`} {...rest} />
            <label htmlFor={id} className={`cursor-pointer ${labels[size]}`}>
                <span className="text-foreground block">{label}</span>
                {help && <span className="text-muted-foreground block text-xs">{help}</span>}
            </label>
        </div>
    );
}

/** An on/off switch, for a setting that takes effect immediately. */
export function Switch({ label, help, id, ...rest }: Omit<ChoiceProps, 'size' | 'align'>) {
    return (
        <div className="flex gap-x-3">
            <input
                id={id}
                type="checkbox"
                role="switch"
                /*
                 * The off track is the text colour at 20%, not the `switch`
                 * token: that one resolves to white, which is invisible on a
                 * light card and glaring on a dark one. At 20% of the text
                 * colour it reads as a grey track in light and a pale one in
                 * dark, either way clearly a thing you can flip.
                 *
                 * The knob keeps its own colour in both themes so the contrast
                 * against the track never inverts.
                 */
                className="bg-foreground/20 checked:bg-primary relative h-6 w-11 shrink-0 cursor-pointer appearance-none rounded-full transition-colors duration-200 focus-visible:outline-primary focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:opacity-50 before:absolute before:top-0.5 before:start-0.5 before:size-5 before:rounded-full before:bg-white before:shadow-md before:transition-transform before:duration-200 checked:before:translate-x-5"
                {...rest}
            />
            <label htmlFor={id} className="cursor-pointer text-sm">
                <span className="text-foreground block">{label}</span>
                {help && <span className="text-muted-foreground block text-xs">{help}</span>}
            </label>
        </div>
    );
}
