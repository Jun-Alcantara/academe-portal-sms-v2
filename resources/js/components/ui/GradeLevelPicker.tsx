import { bandTone } from './bandTones';

export interface GradeLevelPickerGroup {
    key: string;
    /** Such as Elementary. */
    name: string;
    /** Lowest first. */
    levels: { id: number; name: string; note?: string }[];
}

/**
 * Grade levels to pick one from, set out by education level: each group
 * under its name with a stripe of its own shade (the same shades as
 * GradeLadder), its grade levels as tiles to click.
 *
 * A tile may carry a short note, such as that the grade level already
 * has fees of its own. Picking it still works; the note is only so the
 * school knows what it is about to open.
 */
export function GradeLevelPicker({
    groups,
    onPick,
}: {
    groups: GradeLevelPickerGroup[];
    onPick: (gradeLevelId: number) => void;
}) {
    const shown = groups.filter((group) => group.levels.length > 0);

    if (shown.length === 0) {
        return <p className="text-muted-foreground text-sm">No grade levels yet.</p>;
    }

    return (
        <div className="space-y-5">
            {shown.map((group, index) => (
                <section key={group.key} aria-label={group.name} className="flex gap-3">
                    <span className={`w-1 shrink-0 rounded-full ${bandTone(index).fill}`} aria-hidden="true" />

                    <div className="min-w-0 grow">
                        <h3 className="text-special-label text-[0.8125rem] font-semibold">{group.name}</h3>

                        <ul className="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                            {group.levels.map((level) => (
                                <li key={level.id}>
                                    <button
                                        type="button"
                                        onClick={() => onPick(level.id)}
                                        className="border-border bg-card hover:border-primary hover:bg-primary/10 focus-visible:ring-ring block h-full w-full rounded-lg border px-3 py-2 text-start transition-colors focus-visible:ring-2 focus-visible:outline-none"
                                    >
                                        <span className="text-foreground block truncate text-sm font-medium">
                                            {level.name}
                                        </span>
                                        {level.note && (
                                            <span className="text-muted-foreground block truncate text-xs">
                                                {level.note}
                                            </span>
                                        )}
                                    </button>
                                </li>
                            ))}
                        </ul>
                    </div>
                </section>
            ))}
        </div>
    );
}
