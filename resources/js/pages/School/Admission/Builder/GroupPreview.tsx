import { useState } from 'react';
import { MasterDetailEmpty, MasterDetailPane } from '@/components/ui';
import { FormGroupCard } from '@/pages/Admission/FormGroupCard';
import type { Answer, Answers, FieldType, FormGroup } from '@/pages/Admission/types';
import type { PictureGroup } from './types';

/**
 * The open group as parents see it, drawn by the public form's own pieces
 * and redrawn as the school edits. It can be filled in to try a rule out;
 * nothing is sent from it, and uploads stay off.
 */
export function GroupPreview({
    group,
    groups,
    placesUrl,
}: {
    group: PictureGroup;
    groups: PictureGroup[];
    placesUrl: string;
}) {
    const [answers, setAnswers] = useState<Answers>({});
    const shown = asParentsSeeIt(group);
    const asked = new Set(
        groups.flatMap((candidate) => asParentsSeeIt(candidate).fields).map((field) => field.key),
    );

    return (
        <MasterDetailPane title="Preview">
            {shown.fields.length === 0 ? (
                <MasterDetailEmpty>
                    Nothing in this group is asked, so parents do not see it.
                </MasterDetailEmpty>
            ) : (
                <div className="mx-auto max-w-2xl">
                    <FormGroupCard
                        group={shown}
                        asked={asked}
                        answers={answers}
                        errors={{}}
                        choicesFor={() => undefined}
                        placesUrl={placesUrl}
                        documentsUrl={null}
                        onAnswer={(key: string, value: Answer) =>
                            setAnswers({ ...answers, [key]: value })
                        }
                    />
                </div>
            )}
        </MasterDetailPane>
    );
}

/** Only the questions that are asked, in the shape the public form draws. */
function asParentsSeeIt(group: PictureGroup): FormGroup {
    return {
        key: group.key,
        label: group.label || 'New group',
        fields: group.fields
            .filter((field) => field.enabled || field.system)
            .map((field) => ({
                key: field.key,
                label: field.label || 'Untitled question',
                type: field.type as FieldType,
                options: field.options,
                helpText: field.helpText || null,
                width: field.width,
                required: field.required || field.system,
                showIf: field.showIf,
            })),
    };
}
