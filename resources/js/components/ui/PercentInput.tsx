import { useState, type InputHTMLAttributes } from 'react';
import { singleLineClasses } from './Field';

/**
 * A percentage as basis points: 50% is 5000, 12.5% is 1250. Whole numbers,
 * for the same reason money is kept in centavos, so a percentage of a
 * price never has to be multiplied as a float.
 */
export function basisPointsToPercent(basisPoints: number): string {
    const whole = Math.floor(basisPoints / 100);
    const hundredths = basisPoints % 100;

    if (hundredths === 0) {
        return String(whole);
    }

    return `${whole}.${String(hundredths).padStart(2, '0').replace(/0$/, '')}`;
}

/**
 * What was typed, as basis points. Null when it does not read as a
 * percentage with at most two decimal places.
 *
 * Split on the point rather than multiplied, for the reason given on
 * pesosToCentavos: 8.07 times 100 is not 807.
 */
export function percentToBasisPoints(typed: string): number | null {
    const cleaned = typed.replace(/[\s%]/g, '');

    if (!/^\d*(\.\d{0,2})?$/.test(cleaned) || cleaned === '' || cleaned === '.') {
        return null;
    }

    const [whole, hundredths = ''] = cleaned.split('.');

    return Number(whole || '0') * 100 + Number(hundredths.padEnd(2, '0'));
}

type PercentInputProps = Omit<
    InputHTMLAttributes<HTMLInputElement>,
    'className' | 'value' | 'onChange' | 'type'
> & {
    /** The percentage, in basis points. Null shows an empty field. */
    valueBasisPoints: number | null;
    /** Called with basis points, or null once the field is emptied. */
    onChange: (basisPoints: number | null) => void;
    hasError?: boolean;
};

/**
 * A percentage, such as a discount's 50% off.
 *
 * Works like MoneyInput: what is typed is held as text while the field has
 * focus, so a half-typed "12." is not rewritten under the cursor, and the
 * last good value stands until the text reads as a number again.
 */
export function PercentInput({ valueBasisPoints, onChange, hasError, ...rest }: PercentInputProps) {
    const [typed, setTyped] = useState<string | null>(null);
    const shown =
        typed ?? (valueBasisPoints === null ? '' : basisPointsToPercent(valueBasisPoints));

    return (
        <div className="relative">
            <input
                {...rest}
                type="text"
                inputMode="decimal"
                value={shown}
                className={`${singleLineClasses(hasError)} pe-8 text-end`}
                onChange={(event) => {
                    setTyped(event.target.value);

                    if (event.target.value.trim() === '') {
                        onChange(null);

                        return;
                    }

                    const basisPoints = percentToBasisPoints(event.target.value);

                    if (basisPoints !== null) {
                        onChange(basisPoints);
                    }
                }}
                onFocus={(event) => event.target.select()}
                onBlur={() => setTyped(null)}
            />

            <span
                className="text-muted-foreground pointer-events-none absolute inset-y-0 end-3 flex items-center text-sm"
                aria-hidden="true"
            >
                %
            </span>
        </div>
    );
}
