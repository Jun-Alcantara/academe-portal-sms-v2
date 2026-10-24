import { Badge, Button } from '@/components/ui';
import { TYPE_LABELS, type PictureField } from './types';

/**
 * One question in its group's list: what it is called and asks, and how it
 * stands. Edit opens everything about it in a modal.
 */
export function FieldRow({
    field,
    hasError,
    deadRule,
    editorId,
    onEdit,
}: {
    field: PictureField;
    hasError: boolean;
    /** Its rule depends on a question the form does not ask. */
    deadRule: boolean;
    /** The modal the Edit button opens. */
    editorId: string;
    onEdit: () => void;
}) {
    const asked = field.enabled || field.system;

    return (
        <div className="min-w-0 grow">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="min-w-0">
                    <p
                        className={`truncate text-sm ${asked ? 'text-foreground' : 'text-muted-foreground line-through'}`}
                    >
                        {field.label || 'Untitled question'}
                        {hasError && <span className="text-destructive ms-1">•</span>}
                    </p>
                    <div className="mt-1 flex flex-wrap gap-1">
                        <Badge>{TYPE_LABELS[field.type] ?? field.type}</Badge>
                        {field.system && <Badge tone="info">Always asked</Badge>}
                        {!field.system && field.required && asked && (
                            <Badge tone="info">Required</Badge>
                        )}
                        {!asked && <Badge>Off</Badge>}
                        {field.custom && <Badge>Added by your school</Badge>}
                        {field.showIf && !deadRule && <Badge>Shown only sometimes</Badge>}
                        {deadRule && (
                            <Badge tone="warning">Depends on a question that is off</Badge>
                        )}
                    </div>
                </div>

                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    data-hs-overlay={`#${editorId}`}
                    onClick={onEdit}
                >
                    Edit
                </Button>
            </div>
        </div>
    );
}
