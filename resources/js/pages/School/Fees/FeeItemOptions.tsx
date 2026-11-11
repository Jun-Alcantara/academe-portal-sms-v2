import { Button, Input, MoneyInput, ReorderableList } from '@/components/ui';
import { PlusIcon, TrashIcon } from '../icons';
import { removeRow, replaceRow } from '../rows';
import { newOptionRow, type OptionRow } from './types';

/**
 * The priced choices inside one fee item, such as Uniform: Small, Medium, Large.
 *
 * Most fee items have none at all. A Tuition with one price does not need a
 * list of one, so this stays empty until the school says otherwise.
 *
 * Prices are held and sent as whole centavos; MoneyInput is the only place
 * pesos and centavos meet.
 */
export function FeeItemOptions({
    rows,
    itemKey,
    errorFor,
    onChange,
}: {
    rows: OptionRow[];
    /** Unique on the page, so each row's inputs get ids of their own. */
    itemKey: string;
    /** The error against one option's field, if the server sent one. */
    errorFor: (index: number, field: string) => string | undefined;
    onChange: (rows: OptionRow[]) => void;
}) {
    return (
        <div>
            <ReorderableList
                items={rows}
                itemKey={(row) => row.key}
                onReorder={onChange}
                label="Options"
                tone="flat"
            >
                {(row, index) => (
                    <div className="flex grow items-center gap-1">
                        <Input
                            id={`option-name-${itemKey}-${row.key}`}
                            value={row.name}
                            placeholder="Option name"
                            aria-label="Option name"
                            hasError={Boolean(errorFor(index, 'name'))}
                            onChange={(event) =>
                                onChange(replaceRow(rows, { ...row, name: event.target.value }))
                            }
                        />

                        {/* Fixed width: a price is short, and letting it
                            share the name's full width makes a row of two
                            long boxes that reads as two names. */}
                        <span className="w-32 shrink-0">
                            <MoneyInput
                                id={`option-price-${itemKey}-${row.key}`}
                                valueCentavos={row.priceCentavos}
                                aria-label="Option price"
                                hasError={Boolean(errorFor(index, 'price_centavos'))}
                                onChange={(priceCentavos) =>
                                    onChange(replaceRow(rows, { ...row, priceCentavos }))
                                }
                            />
                        </span>

                        <span className="shrink-0">
                            <Button
                                type="button"
                                variant="ghost-destructive"
                                size="sm"
                                iconOnly
                                aria-label={`Remove ${row.name.trim() === '' ? 'this option' : row.name}`}
                                onClick={() => onChange(removeRow(rows, row.key))}
                            >
                                <TrashIcon />
                            </Button>
                        </span>
                    </div>
                )}
            </ReorderableList>

            <div className="mt-1.5">
                <Button
                    type="button"
                    variant="ghost-primary"
                    size="sm"
                    onClick={() => onChange([...rows, newOptionRow()])}
                >
                    <PlusIcon />
                    Add an option
                </Button>
            </div>
        </div>
    );
}
