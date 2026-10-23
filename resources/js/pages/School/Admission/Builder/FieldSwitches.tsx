import { Switch } from '@/components/ui';
import type { PictureField } from './types';

/** Whether a question is asked, and whether it must be answered. A system question is always both. */
export function FieldSwitches({
    field,
    onChange,
}: {
    field: PictureField;
    onChange: (changes: Partial<PictureField>) => void;
}) {
    return (
        <div className="flex flex-wrap gap-6">
            <Switch
                id={`field-${field.key}-enabled`}
                label="Asked on the form"
                help={field.system ? 'Always asked.' : undefined}
                checked={field.enabled || field.system}
                disabled={field.system}
                onChange={(event) => onChange({ enabled: event.target.checked })}
            />
            <Switch
                id={`field-${field.key}-required`}
                label="Required"
                help={field.system ? 'Always required.' : undefined}
                checked={field.required || field.system}
                disabled={field.system}
                onChange={(event) => onChange({ required: event.target.checked })}
            />
        </div>
    );
}
