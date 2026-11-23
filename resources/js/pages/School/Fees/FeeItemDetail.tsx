import { Button, Field, Input, MasterDetailPane, MoneyInput, Select } from '@/components/ui';
import { FeeItemOptions } from './FeeItemOptions';
import { RemoveWithDependants } from './RemoveWithDependants';
import type { CategoryRow, FeeItemRow, PageAnswer } from './types';

/** What the group picker offers for an item the school has not grouped. */
const NOT_GROUPED = '';

/**
 * The right-hand half of the fee items screen: the item being worked on.
 *
 * A name, the group it sits under, a base price, and the
 * priced choices it offers. Nothing here saves: the one Save at the top of
 * the screen writes every item that has been touched, and says how many
 * that is before it does.
 */
export function FeeItemDetail({
    row,
    categories,
    errors,
    autoFocusName,
    onChange,
    onDrop,
    onRemovedOnServer,
}: {
    row: FeeItemRow;
    categories: CategoryRow[];
    errors: Record<string, string>;
    /** Set for an item just added, so the cursor lands in the name. */
    autoFocusName: boolean;
    onChange: (row: FeeItemRow) => void;
    /** Drops an item that was never saved. Nothing can rely on it. */
    onDrop: () => void;
    onRemovedOnServer: (page: PageAnswer) => void;
}) {
    return (
        <MasterDetailPane
            title={row.name.trim() === '' ? 'New fee item' : row.name}
            actions={
                row.removeUrl === null ? (
                    <Button type="button" variant="ghost-destructive" size="sm" onClick={onDrop}>
                        Remove this fee item
                    </Button>
                ) : (
                    <RemoveWithDependants
                        id="remove-fee-item"
                        what="fee item"
                        name={row.name}
                        dependants={row.dependants}
                        url={row.removeUrl}
                        onRemoved={onRemovedOnServer}
                    />
                )
            }
        >
            <div className="space-y-6">
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field
                        label="Name"
                        htmlFor={`fee-item-${row.key}`}
                        required
                        error={errors.name}
                        help="What your school calls this charge, such as Tuition, Library, Uniform."
                    >
                        <Input
                            id={`fee-item-${row.key}`}
                            value={row.name}
                            autoFocus={autoFocusName}
                            hasError={Boolean(errors.name)}
                            onChange={(event) => onChange({ ...row, name: event.target.value })}
                        />
                    </Field>

                    <Field
                        label="Group"
                        htmlFor={`fee-item-group-${row.key}`}
                        error={errors.fee_category_id}
                        help="Where it is shown in the list. Optional."
                    >
                        <Select
                            id={`fee-item-group-${row.key}`}
                            value={row.categoryId === null ? NOT_GROUPED : String(row.categoryId)}
                            options={[
                                { value: NOT_GROUPED, label: 'Not grouped' },
                                ...categories.map((category) => ({
                                    value: String(category.id),
                                    label: category.name,
                                })),
                            ]}
                            onChange={(event) =>
                                onChange({
                                    ...row,
                                    categoryId:
                                        event.target.value === NOT_GROUPED
                                            ? null
                                            : Number(event.target.value),
                                })
                            }
                        />
                    </Field>

                    <Field
                        label="Base price"
                        htmlFor={`fee-item-price-${row.key}`}
                        required={row.options.length === 0}
                        error={errors.base_price_centavos}
                        help={
                            row.options.length > 0
                                ? 'Options use their own prices.'
                                : 'Fills in the schedule of fees.'
                        }
                    >
                        <MoneyInput
                            id={`fee-item-price-${row.key}`}
                            valueCentavos={row.basePriceCentavos}
                            hasError={Boolean(errors.base_price_centavos)}
                            onChange={(basePriceCentavos) => onChange({ ...row, basePriceCentavos })}
                            onBlank={() => onChange({ ...row, basePriceCentavos: null })}
                        />
                    </Field>
                </div>

                <div>
                    <p className="text-foreground text-sm font-medium">Options</p>
                    <p className="text-muted-foreground mt-1.5 mb-2 text-xs">
                        Only for a charge that comes in more than one priced choice, like a uniform
                        by size. Leave it empty otherwise.
                    </p>
                    <FeeItemOptions
                        rows={row.options}
                        itemKey={row.key}
                        errorFor={(index, field) => errors[`options.${index}.${field}`]}
                        onChange={(options) => onChange({ ...row, options })}
                    />
                </div>
            </div>
        </MasterDetailPane>
    );
}
