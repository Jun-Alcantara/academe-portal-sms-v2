import { Button, closeOverlay, Modal } from '@/components/ui';

export interface GroupPreset {
    name: string;
    levels: string[];
}

/** The groups most Philippine schools have, each with its grade levels in order. */
export const GROUP_PRESETS: GroupPreset[] = [
    { name: 'Kindergarten', levels: ['Kinder'] },
    { name: 'Elementary', levels: ['Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6'] },
    { name: 'Junior High School', levels: ['Grade 7', 'Grade 8', 'Grade 9', 'Grade 10'] },
    { name: 'Senior High School', levels: ['Grade 11', 'Grade 12'] },
];

/**
 * What "Add a group" opens: the usual groups, ready with their grade levels,
 * so a school types none of them, and an empty group for anything else.
 * A group already on the list is shown but cannot be added twice.
 */
export function AddGroupPicker({
    id,
    taken,
    onPick,
}: {
    id: string;
    /** Names of the groups already on the list. */
    taken: string[];
    /** A preset, or null for an empty group. */
    onPick: (preset: GroupPreset | null) => void;
}) {
    const pick = (preset: GroupPreset | null) => {
        closeOverlay(id);
        onPick(preset);
    };
    const isTaken = (name: string) => taken.some((each) => each.trim().toLowerCase() === name.toLowerCase());

    return (
        <Modal
            id={id}
            title="Add a group"
            description="Pick one to add it with its grade levels. You can rename or change anything after."
            footer={
                <Button variant="secondary" data-hs-overlay={`#${id}`}>
                    Cancel
                </Button>
            }
        >
            <ul className="space-y-2">
                {GROUP_PRESETS.map((preset) => (
                    <li key={preset.name}>
                        <PickButton
                            title={preset.name}
                            detail={
                                preset.levels.length === 1
                                    ? preset.levels[0]
                                    : `${preset.levels[0]} to ${preset.levels[preset.levels.length - 1]}`
                            }
                            disabledNote={isTaken(preset.name) ? 'Already added' : undefined}
                            onClick={() => pick(preset)}
                        />
                    </li>
                ))}
                <li>
                    <PickButton
                        title="Something else"
                        detail="An empty group to name and fill in yourself"
                        onClick={() => pick(null)}
                    />
                </li>
            </ul>
        </Modal>
    );
}

function PickButton({
    title,
    detail,
    disabledNote,
    onClick,
}: {
    title: string;
    detail: string;
    /** Set when this choice cannot be picked, saying why. */
    disabledNote?: string;
    onClick: () => void;
}) {
    return (
        <button
            type="button"
            disabled={disabledNote !== undefined}
            onClick={onClick}
            className="ring-card-line hover:bg-muted-hover focus-visible:outline-primary flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2.5 text-start ring-1 transition-colors focus-visible:outline-2 disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:bg-transparent"
        >
            <span className="min-w-0">
                <span className="text-foreground block text-sm font-medium">{title}</span>
                <span className="text-muted-foreground block text-xs">{detail}</span>
            </span>
            {disabledNote && <span className="text-muted-foreground shrink-0 text-xs">{disabledNote}</span>}
        </button>
    );
}
