import { useState, type InputHTMLAttributes } from 'react';
import { singleLineClasses } from './Field';

/**
 * Money is kept as whole centavos everywhere in SMS v2 — PHP 500.50 is
 * 50050 — because adding and splitting pesos written as decimals drifts by
 * a fraction of a centavo, and a fee that is one centavo out is a fee
 * somebody has to explain.
 *
 * Centavos are no way to ask a person for a price, so this is the one place
 * the two meet: it shows and takes pesos, and gives back centavos. Nothing
 * else in the app should be dividing by a hundred.
 */
export function centavosToPesos(centavos: number): string {
    const sign = centavos < 0 ? '-' : '';
    const whole = Math.floor(Math.abs(centavos) / 100);
    const cents = Math.abs(centavos) % 100;

    return `${sign}${whole}.${String(cents).padStart(2, '0')}`;
}

/** Pesos as the school writes them, in full, with the sign. */
export function formatPeso(centavos: number): string {
    const [whole, cents] = centavosToPesos(centavos).split('.');
    const grouped = whole.replace(/\B(?=(\d{3})+(?!\d))/g, ',');

    return `₱${grouped}.${cents}`;
}

/**
 * Pesos typed into the field, as centavos. Null when it does not read as an
 * amount at all.
 *
 * Split on the point rather than multiplying a float by a hundred: 8.07
 * times 100 is 806.9999999999999, and rounding that is a guess that happens
 * to be right. Taking the two digits after the point is not a guess.
 */
export function pesosToCentavos(typed: string): number | null {
    const cleaned = typed.replace(/[\s,₱]/g, '');

    if (!/^\d*(\.\d{0,2})?$/.test(cleaned) || cleaned === '' || cleaned === '.') {
        return null;
    }

    const [whole, cents = ''] = cleaned.split('.');

    return Number(whole || '0') * 100 + Number(cents.padEnd(2, '0'));
}

type MoneyInputProps = Omit<
    InputHTMLAttributes<HTMLInputElement>,
    'className' | 'value' | 'onChange' | 'type'
> & {
    /** The amount, in whole centavos. Null shows an empty field. */
    valueCentavos: number | null;
    onChange: (centavos: number) => void;
    /**
     * What an emptied field means, where it means something other than
     * zero. Given this, clearing the box calls it instead of reporting 0 —
     * which is how a price list says "not charged" as against "charged
     * nothing". Left off, an empty field is zero.
     */
    onBlank?: () => void;
    hasError?: boolean;
};

/**
 * A price, in pesos.
 *
 * What is typed is held as text while the field has focus, so a half-typed
 * "500." is not rewritten under the cursor. It is tidied to two decimal
 * places on the way out, which is the moment the person has finished.
 */
export function MoneyInput({
    valueCentavos,
    onChange,
    onBlank,
    hasError,
    ...rest
}: MoneyInputProps) {
    const [typed, setTyped] = useState<string | null>(null);
    const shown = typed ?? (valueCentavos === null ? '' : centavosToPesos(valueCentavos));

    return (
        <div className="relative">
            <span
                className="text-muted-foreground pointer-events-none absolute inset-y-0 start-3 flex items-center text-sm"
                aria-hidden="true"
            >
                ₱
            </span>

            <input
                {...rest}
                type="text"
                inputMode="decimal"
                value={shown}
                className={`${singleLineClasses(hasError)} ps-7 text-end`}
                onChange={(event) => {
                    const next = event.target.value;
                    setTyped(next);

                    const centavos = pesosToCentavos(next);

                    // Nothing is reported while it does not read as an
                    // amount — the field keeps showing what was typed, and
                    // the last good value stands until it does.
                    if (centavos !== null) {
                        onChange(centavos);
                    }
                }}
                /*
                 * Everything selected, so typing replaces rather than
                 * inserts. A price shows 0.00 before anyone touches it, and
                 * clicking into the middle of that turns "700" into
                 * "0700.00" — which is what the hand expects to type and
                 * not at all what it means.
                 */
                onFocus={(event) => event.target.select()}
                onBlur={(event) => {
                    setTyped(null);

                    // An empty field means something rather than nothing-yet
                    // — zero by default, or whatever onBlank says where a
                    // blank is its own answer. Either way the save stands.
                    if (pesosToCentavos(event.target.value) === null) {
                        onBlank ? onBlank() : onChange(0);
                    }
                }}
            />
        </div>
    );
}
