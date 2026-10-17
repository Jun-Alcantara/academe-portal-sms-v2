import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Button, Card, MasterDetail, MasterDetailEmpty, ReorderableList } from '@/components/ui';
import { newRow, removeRow, replaceRow, toPayload, toRows, type Row } from './rows';
import { SetupShell, type WizardProps } from './SetupShell';
import { StepActions } from './StepActions';
import { TermSetDetail, type TermSetRow } from './TermSetDetail';

interface Props extends WizardProps {
    termSets: { id: number; name: string; terms: { id: number; name: string }[] }[];
}

/**
 * Step three. Names only — a term's dates change every year while its name
 * does not, so the dates are asked for once a school year exists.
 *
 * The sets run down the left and the one being worked on fills the right.
 * Most schools have one or two sets of four or six terms, and a card holding
 * cards made that look far more complicated than it is.
 */
export default function TermSets({ termSets, ...wizard }: Props) {
    const [rows, setRows] = useState<TermSetRow[]>(() =>
        termSets.map((termSet) => ({
            ...toRows([termSet])[0],
            terms: toRows(termSet.terms),
        })),
    );
    const [selectedKey, setSelectedKey] = useState<string | null>(rows[0]?.key ?? null);
    /*
     * The set just added, so the cursor can land in its name. Cleared the
     * moment anything else is picked: a cursor that jumps every time you
     * glance at another set is worse than one that never moves.
     */
    const [focusKey, setFocusKey] = useState<string | null>(null);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    const selected = rows.find((row) => row.key === selectedKey) ?? null;

    const add = () => {
        const row: TermSetRow = { ...newRow(), terms: [newRow()] };
        setRows([...rows, row]);
        // Straight to the new one, cursor in its name: adding a set you then
        // have to go and find, and click into, is a step backwards.
        setSelectedKey(row.key);
        setFocusKey(row.key);
    };

    const remove = (key: string) => {
        const remaining = removeRow(rows, key);
        setRows(remaining);

        if (selectedKey === key) {
            setSelectedKey(remaining[0]?.key ?? null);
        }
    };

    const submit = () => {
        setProcessing(true);
        router.post(
            window.location.pathname,
            {
                term_sets: rows.map((row) => ({
                    ...toPayload([row])[0],
                    terms: toPayload(row.terms),
                })),
            },
            { onError: setErrors, onFinish: () => setProcessing(false) },
        );
    };

    return (
        <SetupShell {...wizard}>
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    submit();
                }}
            >
                <MasterDetail
                    list={
                        <TermSetList
                            rows={rows}
                            selectedKey={selectedKey}
                            errors={errors}
                            onReorder={setRows}
                            onSelect={(key) => {
                                setSelectedKey(key);
                                setFocusKey(null);
                            }}
                            onAdd={add}
                        />
                    }
                    detail={
                        selected === null ? (
                            <MasterDetailEmpty>
                                Add a set of terms to begin — most schools need one, called
                                something like Quarters or Semesters.
                            </MasterDetailEmpty>
                        ) : (
                            <TermSetDetail
                                /* Keyed, so switching sets remounts the panel
                                   — which is what lets the name field focus
                                   itself on a set that was just added, and
                                   only on that one. */
                                key={selected.key}
                                row={selected}
                                index={rows.indexOf(selected)}
                                errors={errors}
                                autoFocusName={selected.key === focusKey}
                                onChange={(next) => setRows(replaceRow(rows, next))}
                                onRemove={() => remove(selected.key)}
                            />
                        )
                    }
                />

                <StepActions processing={processing} error={errors.term_sets} />
            </form>
        </SetupShell>
    );
}

function TermSetList({
    rows,
    selectedKey,
    errors,
    onReorder,
    onSelect,
    onAdd,
}: {
    rows: TermSetRow[];
    selectedKey: string | null;
    errors: Record<string, string>;
    onReorder: (rows: TermSetRow[]) => void;
    onSelect: (key: string) => void;
    onAdd: () => void;
}) {
    /*
     * A card of its own, so its top edge lines up with the panel beside it.
     * Two siblings, not one inside the other — the rows within are flat.
     */
    return (
        <Card title="Sets of terms">
            <ReorderableList
                items={rows}
                itemKey={(row) => row.key}
                onReorder={onReorder}
                label="Sets of terms"
                isSelected={(row) => row.key === selectedKey}
                tone="flat"
            >
                {(row, index) => (
                    <TermSetSummary
                        row={row}
                        hasError={Object.keys(errors).some((key) =>
                            key.startsWith(`term_sets.${index}.`),
                        )}
                        selected={row.key === selectedKey}
                        onSelect={() => onSelect(row.key)}
                    />
                )}
            </ReorderableList>

            <div className="mt-1.5">
                <Button type="button" variant="ghost" size="sm" onClick={onAdd}>
                    <PlusIcon />
                    Add a set of terms
                </Button>
            </div>
        </Card>
    );
}

function PlusIcon() {
    return (
        <svg
            viewBox="0 0 20 20"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.75"
            strokeLinecap="round"
            className="size-4"
            aria-hidden="true"
        >
            <path d="M10 5v10M5 10h10" />
        </svg>
    );
}

/**
 * One row of the list. A button, not a heading: picking it is the only thing
 * it does, and whichever is picked fills the panel beside it.
 */
function TermSetSummary({
    row,
    hasError,
    selected,
    onSelect,
}: {
    row: TermSetRow;
    hasError: boolean;
    selected: boolean;
    onSelect: () => void;
}) {
    const named = row.name.trim() === '' ? 'New set of terms' : row.name;

    return (
        <button
            type="button"
            onClick={onSelect}
            aria-current={selected ? 'true' : undefined}
            className="focus-visible:ring-ring grow rounded py-1 text-start focus-visible:ring-2 focus-visible:outline-none"
        >
            <span className="text-foreground block truncate text-sm">
                {named}
                {/* Errors live on the panel, which may be showing another set
                    entirely — so the list has to say where to look. */}
                {hasError && <span className="text-destructive ms-1">•</span>}
            </span>
            <span className="text-muted-foreground block text-xs">
                {row.terms.length} {row.terms.length === 1 ? 'term' : 'terms'}
            </span>
        </button>
    );
}
