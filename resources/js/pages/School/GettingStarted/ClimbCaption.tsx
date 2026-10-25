import { inWordsCapitalised } from './steps';

/**
 * The words under the picture, saying in a sentence what the picture shows:
 * how far up the climb the school is and how far is left. This is what a
 * screen reader gets instead of the drawing.
 *
 * The steps count rather than match, so it says "Two steps up", never "on
 * step two".
 */
export function ClimbCaption({ done, total }: { done: number; total: number }) {
    const [line, more] = captionFor(done, total);

    return (
        <div className="mt-3 px-0.5">
            <p className="text-primary-700 text-[11px] font-bold tracking-[0.08em] uppercase dark:text-primary-300">
                The climb to opening day
            </p>
            <p className="text-foreground mt-1 text-[0.9375rem] leading-[1.375rem] font-bold">{line}</p>
            <p className="text-muted-foreground-1 mt-0.5 text-[0.8125rem] leading-[1.125rem]">{more}</p>
        </div>
    );
}

/** A headline and a follow-on line for each point of the climb, for five steps or six. */
function captionFor(done: number, total: number): [string, string] {
    const left = total - done;

    if (done === 0) {
        return ['Every school year starts with one step.', `${inWordsCapitalised(total)} steps to opening day.`];
    }

    if (left <= 0) {
        return ['The bell is ringing.', 'Your school is ready for opening day.'];
    }

    if (left === 1) {
        return ['One more step.', 'Then the bell rings and the flag goes up.'];
    }

    if (done * 2 === total) {
        return ['Halfway there.', `${inWordsCapitalised(left)} more to opening day.`];
    }

    return [
        `${inWordsCapitalised(done)} ${done === 1 ? 'step' : 'steps'} up.`,
        `${inWordsCapitalised(left)} more to opening day.`,
    ];
}
