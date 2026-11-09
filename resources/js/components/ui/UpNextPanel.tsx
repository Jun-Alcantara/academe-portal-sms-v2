import { useState, type ReactNode } from 'react';

interface UpNextPanelProps {
    /** The step's picture. Until the file exists, `fallbackIcon` stands in. */
    illustration: string;
    /** A 24-unit outline icon, drawn large on a tile if the picture is missing. */
    fallbackIcon: ReactNode;
    title: string;
    description: string;
    /** The one way in, such as a "Set up fees" button. */
    action: ReactNode;
    /** Anything between the words and the button, such as the step's parts. */
    children?: ReactNode;
}

/**
 * The one thing to do now, given room of its own: a picture, a "Up next"
 * tag, what the step is, and a single button.
 *
 * A list says what is left; this says where to start, so nobody has to work
 * out which of five lines matters first.
 */
export function UpNextPanel({ illustration, fallbackIcon, title, description, action, children }: UpNextPanelProps) {
    const [missing, setMissing] = useState(false);

    return (
        <div className="bg-primary-50 flex flex-col items-center rounded-[14px] px-5 pt-5 pb-6 text-center dark:bg-primary-950/50">
            {missing ? (
                <span className="bg-primary-100 text-primary-700 grid h-36 w-full max-w-56 place-items-center rounded-xl dark:bg-primary-900 dark:text-primary-300 [&>svg]:size-14">
                    {fallbackIcon}
                </span>
            ) : (
                <img
                    src={illustration}
                    alt=""
                    aria-hidden="true"
                    draggable={false}
                    onError={() => setMissing(true)}
                    className="h-36 w-full max-w-56 object-contain select-none"
                />
            )}

            <span className="mt-4 rounded-full bg-amber-300 px-2.5 py-0.5 text-[11px] leading-4 font-bold text-amber-950 dark:bg-amber-300/90">
                Up next
            </span>
            <h3 className="text-foreground mt-2 text-lg leading-6 font-bold">{title}</h3>
            <p className="text-muted-foreground-1 mt-1 max-w-xs text-[0.8125rem] leading-[1.15rem]">
                {description}
            </p>
            {children && <div className="mt-3 w-full max-w-xs text-start">{children}</div>}
            <div className="mt-4">{action}</div>
        </div>
    );
}
