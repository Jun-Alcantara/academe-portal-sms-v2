import { Checkbox } from '@/components/ui';
import type { RoleChoice } from './types';

interface RolePickerProps {
    roles: RoleChoice[];
    selected: number[];
    onChange: (selected: number[]) => void;
    error?: string;
    disabled?: boolean;
}

/**
 * The school's roles as tick boxes. A role the person looking cannot give is
 * still listed, greyed out with the reason, so nobody is left wondering why a
 * box will not tick.
 *
 * A role already held stays tickable off only if it could have been given:
 * taking one away is held to the same rule as giving it.
 */
export function RolePicker({ roles, selected, onChange, error, disabled }: RolePickerProps) {
    const toggle = (id: number, checked: boolean) =>
        onChange(checked ? [...selected, id] : selected.filter((item) => item !== id));

    return (
        <div>
            <div className="grid gap-3 sm:grid-cols-2">
                {roles.map((role) => (
                    <Checkbox
                        key={role.id}
                        id={`role-${role.id}`}
                        label={role.name}
                        help={role.reason ?? undefined}
                        checked={selected.includes(role.id)}
                        disabled={disabled || !role.grantable}
                        onChange={(event) => toggle(role.id, event.target.checked)}
                    />
                ))}
            </div>

            {error && <p className="text-destructive mt-2 text-xs">{error}</p>}
        </div>
    );
}
