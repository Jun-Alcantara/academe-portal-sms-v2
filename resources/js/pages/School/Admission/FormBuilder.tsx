import { Head, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';
import { Alert, Button, FloatingActions } from '@/components/ui';
import { SchoolShell } from '../SchoolShell';
import { DraftBanner, type DraftInfo } from './Builder/DraftBanner';
import { GroupList } from './Builder/GroupList';
import { GroupFields } from './Builder/GroupFields';
import { GroupPreview } from './Builder/GroupPreview';
import { LockedGroupFields } from './Builder/LockedGroupFields';
import { LOCKED_GROUP, newGroup, type Choice, type PictureGroup } from './Builder/types';
import { useFormBuilder } from './Builder/useFormBuilder';

interface Props {
    groups: PictureGroup[];
    version: string;
    draft: DraftInfo | null;
    addableTypes: string[];
    studentCategories: Choice[];
    liveFormUrl: string;
    placesUrl: string;
    settingsUrl: string;
    saveUrl: string;
    draftUrl: string;
    discardUrl: string;
    logoutUrl: string;
}

/**
 * The school's admission form, question by question. One form per school.
 *
 * Three panels: the groups, the open group's questions, and that group as
 * parents see it. Save puts the changes on the public form straight away.
 * Save as draft keeps them aside, with a preview link of their own, and the
 * live form stays as it is until the draft is saved or discarded.
 */
export default function FormBuilder(props: Props) {
    const builder = useFormBuilder(props.groups, props.version, {
        save: props.saveUrl,
        draft: props.draftUrl,
        discard: props.discardUrl,
    });
    const [openGroup, setOpenGroup] = useState(props.groups[0]?.key ?? '');
    const groupIndex = builder.groups.findIndex((group) => group.key === openGroup);
    const group = builder.groups[groupIndex];
    const pageErrors = usePage().props.errors;
    const formError = builder.errors.form ?? pageErrors.form;

    return (
        <SchoolShell logoutUrl={props.logoutUrl}>
            <Head title="Admission form" />

            <div className="mx-auto max-w-[100rem] space-y-5">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-foreground text-xl font-semibold">Admission form</h1>
                        <p className="text-muted-foreground mt-1 text-sm">
                            What your form asks, and in what order. Turn questions off, make them
                            required, or add your own.
                        </p>
                    </div>
                    <Button
                        type="button"
                        variant="secondary"
                        onClick={() => window.open(props.liveFormUrl, '_blank', 'noreferrer')}
                    >
                        Open the live form
                    </Button>
                </div>

                {props.draft && (
                    <DraftBanner
                        draft={props.draft}
                        processing={builder.processing}
                        onDiscard={builder.discard}
                    />
                )}

                {formError && <Alert tone="error" title={formError} />}

                <div className="grid gap-4 lg:grid-cols-[16rem_1fr] 2xl:grid-cols-[16rem_24rem_1fr]">
                    <Panel>
                        <GroupList
                            groups={builder.groups}
                            openKey={openGroup}
                            errors={builder.errors}
                            onOpen={setOpenGroup}
                            onReorder={builder.setGroups}
                            onAdd={() => {
                                const group = newGroup();
                                builder.setGroups([...builder.groups, group]);
                                setOpenGroup(group.key);
                            }}
                        />
                    </Panel>

                    <Panel>
                        {group?.key === LOCKED_GROUP && <LockedGroupFields group={group} />}
                        {group && group.key !== LOCKED_GROUP && (
                            <GroupFields
                                key={group.key}
                                group={group}
                                index={groupIndex}
                                groups={builder.groups}
                                addableTypes={props.addableTypes}
                                studentCategories={props.studentCategories}
                                errors={builder.errors}
                                onChange={builder.setGroup}
                                onRemove={() => {
                                    builder.setGroups(
                                        builder.groups.filter(
                                            (candidate) => candidate.key !== group.key,
                                        ),
                                    );
                                    setOpenGroup(builder.groups[0]?.key ?? '');
                                }}
                            />
                        )}
                    </Panel>

                    {/* Below the other two until the screen is wide enough for three across. */}
                    <div className="lg:col-span-2 2xl:col-span-1">
                        <Panel>
                            {group && (
                                <GroupPreview
                                    key={group.key}
                                    group={group}
                                    groups={builder.groups}
                                    placesUrl={props.placesUrl}
                                />
                            )}
                        </Panel>
                    </div>
                </div>

                <FloatingActions>
                    <Button type="button" loading={builder.processing} onClick={builder.save}>
                        Save
                    </Button>
                    <Button
                        type="button"
                        variant="secondary"
                        disabled={builder.processing}
                        onClick={builder.saveDraft}
                    >
                        Save as draft
                    </Button>
                    <p className="text-muted-foreground max-w-64 text-xs">
                        Save changes the form parents see now. A draft waits, with a preview link,
                        until you save it.
                    </p>
                </FloatingActions>
            </div>
        </SchoolShell>
    );
}

/** One of the page's side-by-side surfaces, each the full height of the row. */
function Panel({ children }: { children: ReactNode }) {
    return (
        <div className="bg-card ring-card-line h-full min-w-0 overflow-hidden rounded-2xl shadow-xs ring-1">
            {children}
        </div>
    );
}
