import { formatPeso } from '@/components/ui';
import type { FeeItemChoice } from './types';

/**
 * The charge in one line, above the students it reaches:
 * "Uniform (Medium) · ₱550.00 each · due Nov 20, 2026".
 */
export function chargeSummary(
    item: FeeItemChoice | undefined,
    optionId: number | null,
    amount: number | null,
    dueOn: string,
): string {
    const option = item?.options.find((size) => size.id === optionId);
    const name = option ? `${item?.name} (${option.name})` : (item?.name ?? '');

    return `${name} · ${formatPeso(amount ?? 0)} each · due ${asShortDate(dueOn)}`;
}

/** "2026-11-20" as "Nov 20, 2026", built from its parts so no time zone moves the day. */
function asShortDate(iso: string): string {
    const [year, month, day] = iso.split('-').map(Number);

    return new Date(year, month - 1, day).toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
}
