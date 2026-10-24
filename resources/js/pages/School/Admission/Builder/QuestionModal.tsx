import { Button, Modal } from '@/components/ui';
import { FieldEditor } from './FieldEditor';
import type { Choice, PictureField, PictureGroup } from './types';

/**
 * Everything about one question, in a modal over the builder. One per
 * group, showing whichever question's Edit was pressed last.
 */
export function QuestionModal({
    id,
    field,
    groups,
    addableTypes,
    studentCategories,
    errorFor,
    onChange,
    onRemove,
}: {
    id: string;
    /** Nothing open yet, before the first Edit. */
    field: PictureField | undefined;
    groups: PictureGroup[];
    addableTypes: string[];
    studentCategories: Choice[];
    /** The server's error for the question, or for one part of it. */
    errorFor: (part?: string) => string | undefined;
    onChange: (field: PictureField) => void;
    onRemove: () => void;
}) {
    return (
        <Modal
            id={id}
            title={field?.label || 'New question'}
            footer={
                <Button type="button" data-hs-overlay={`#${id}`}>
                    Done
                </Button>
            }
        >
            {field && (
                <>
                    {errorFor() && <p className="text-destructive pb-2 text-xs">{errorFor()}</p>}
                    <FieldEditor
                        key={field.key}
                        field={field}
                        groups={groups}
                        addableTypes={addableTypes}
                        studentCategories={studentCategories}
                        errorFor={errorFor}
                        onChange={onChange}
                        onRemove={onRemove}
                    />
                </>
            )}
        </Modal>
    );
}
