import { Button } from '@/components/ui';
import { PlusIcon } from '../icons';

/** The ways of splitting a year most schools use, ready to drop in. */
export const TERM_PRESETS: { name: string; terms: string[] }[] = [
    { name: 'Quarters', terms: ['Q1', 'Q2', 'Q3', 'Q4'] },
    { name: 'Semesters', terms: ['1st Semester', '2nd Semester'] },
    { name: 'Trimesters', terms: ['1st Trimester', '2nd Trimester', '3rd Trimester'] },
];

/**
 * One-click sets of terms for the Terms step: picking beats typing "Q1, Q2,
 * Q3, Q4" by hand, and the set can still be renamed or changed afterwards.
 */
export function TermPresets({ onPick }: { onPick: (preset: { name: string; terms: string[] }) => void }) {
    return (
        <div className="mb-4 flex flex-wrap items-center gap-2">
            <span className="text-muted-foreground text-sm">Quick add:</span>
            {TERM_PRESETS.map((preset) => (
                <Button key={preset.name} type="button" variant="ghost-primary" size="sm" onClick={() => onPick(preset)}>
                    <PlusIcon />
                    {preset.name} ({preset.terms.length})
                </Button>
            ))}
        </div>
    );
}
