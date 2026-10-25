import { Checkbox } from './Choice';

export interface PermissionOption {
    value: string;
    label: string;
}

export interface PermissionGroup {
    label: string;
    permissions: PermissionOption[];
}

interface PermissionChecklistProps {
    /** Prefixes every box's id, so two lists on one page cannot collide. */
    id: string;
    groups: PermissionGroup[];
    selected: string[];
    onChange: (selected: string[]) => void;
    /** Shows the ticks without letting them change. */
    disabled?: boolean;
}

/**
 * Tick boxes for what a role may do, grouped by the feature each belongs to.
 * Also used for the fee items a discount comes off, grouped by fee group:
 * any grouped list of things to tick is the same shape.
 *
 * Each group says how many of its boxes are ticked and can tick or clear them
 * all at once, because "everything in Fees" is how people think about a
 * cashier, not seven separate decisions.
 */
export function PermissionChecklist({
    id,
    groups,
    selected,
    onChange,
    disabled = false,
}: PermissionChecklistProps) {
    const toggle = (value: string, checked: boolean) =>
        onChange(checked ? [...selected, value] : selected.filter((item) => item !== value));

    const setGroup = (group: PermissionGroup, checked: boolean) => {
        const values = group.permissions.map((permission) => permission.value);
        const rest = selected.filter((item) => !values.includes(item));

        onChange(checked ? [...rest, ...values] : rest);
    };

    return (
        <div className="divide-card-divider ring-card-line divide-y rounded-xl ring-1">
            {groups.map((group) => {
                const ticked = group.permissions.filter((p) => selected.includes(p.value)).length;
                const all = ticked === group.permissions.length;

                return (
                    <fieldset key={group.label} className="px-4 py-3">
                        <div className="flex items-center justify-between gap-3">
                            <legend className="text-foreground text-sm font-semibold">
                                {group.label}
                                <span className="text-muted-foreground ms-2 text-xs font-normal">
                                    {ticked} of {group.permissions.length}
                                </span>
                            </legend>

                            {!disabled && (
                                <button
                                    type="button"
                                    onClick={() => setGroup(group, !all)}
                                    className="text-primary text-xs font-medium hover:underline"
                                >
                                    {all ? 'Clear all' : 'Tick all'}
                                </button>
                            )}
                        </div>

                        <div className="mt-2.5 grid gap-2.5 sm:grid-cols-2">
                            {group.permissions.map((permission) => (
                                <Checkbox
                                    key={permission.value}
                                    id={`${id}-${permission.value}`}
                                    label={permission.label}
                                    checked={selected.includes(permission.value)}
                                    disabled={disabled}
                                    onChange={(event) =>
                                        toggle(permission.value, event.target.checked)
                                    }
                                />
                            ))}
                        </div>
                    </fieldset>
                );
            })}
        </div>
    );
}
