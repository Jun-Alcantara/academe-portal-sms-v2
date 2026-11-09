import { useEffect, useId, useMemo, useRef, useState } from 'react';
import { singleLineClasses } from './Field';

export interface SearchableOption {
    value: string;
    label: string;
    /** Smaller text under the label, e.g. a student number or a grade level. */
    hint?: string;
}

interface SearchableSelectProps {
    options: SearchableOption[];
    /** Leave out to let the control track its own selection. */
    value?: string;
    defaultValue?: string;
    onChange?: (value: string) => void;
    placeholder?: string;
    /** Placeholder for the search box inside the panel. */
    searchPlaceholder?: string;
    /** Shown when nothing matches what was typed. */
    emptyMessage?: string;
    hasError?: boolean;
    disabled?: boolean;
    id?: string;
    name?: string;
}

/**
 * A dropdown you can type into, for lists too long to scan: sections,
 * students, payment methods, the address pickers.
 *
 * Written in React rather than wired to Preline's advanced select: that one
 * needs Floating UI, a JSON config and generates its own markup, and like every
 * Preline component it has to be re-initialised whenever the markup changes.
 * This one is plain React, so it follows the colour scheme and the state of a
 * form without any of that.
 */
export function SearchableSelect({
    options,
    value,
    defaultValue = '',
    onChange,
    placeholder = 'Choose one',
    searchPlaceholder = 'Type to search…',
    emptyMessage = 'Nothing matches that.',
    hasError = false,
    disabled = false,
    id,
    name,
}: SearchableSelectProps) {
    const generatedId = useId();
    const fieldId = id ?? generatedId;
    const listId = `${fieldId}-list`;

    const [internalValue, setInternalValue] = useState(defaultValue);
    const selected = value ?? internalValue;

    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [highlighted, setHighlighted] = useState(0);

    const rootRef = useRef<HTMLDivElement>(null);
    const searchRef = useRef<HTMLInputElement>(null);

    const matches = useMemo(() => {
        const needle = query.trim().toLowerCase();

        if (!needle) {
            return options;
        }

        return options.filter((option) =>
            `${option.label} ${option.hint ?? ''}`.toLowerCase().includes(needle),
        );
    }, [options, query]);

    const selectedOption = options.find((option) => option.value === selected);

    // Opening should land the cursor in the search box, ready to type.
    useEffect(() => {
        if (open) {
            searchRef.current?.focus();
        } else {
            setQuery('');
            setHighlighted(0);
        }
    }, [open]);

    // Clicking anywhere else closes the panel.
    useEffect(() => {
        if (!open) {
            return;
        }

        const onPointerDown = (event: PointerEvent) => {
            if (!rootRef.current?.contains(event.target as Node)) {
                setOpen(false);
            }
        };

        document.addEventListener('pointerdown', onPointerDown);

        return () => document.removeEventListener('pointerdown', onPointerDown);
    }, [open]);

    const choose = (option: SearchableOption) => {
        if (value === undefined) {
            setInternalValue(option.value);
        }

        onChange?.(option.value);
        setOpen(false);
    };

    const onKeyDown = (event: React.KeyboardEvent) => {
        if (event.key === 'Escape') {
            setOpen(false);
            return;
        }

        if (event.key === 'ArrowDown') {
            event.preventDefault();
            setHighlighted((current) => Math.min(current + 1, matches.length - 1));
            return;
        }

        if (event.key === 'ArrowUp') {
            event.preventDefault();
            setHighlighted((current) => Math.max(current - 1, 0));
            return;
        }

        if (event.key === 'Enter' && matches[highlighted]) {
            event.preventDefault();
            choose(matches[highlighted]);
        }
    };

    return (
        <div className="relative" ref={rootRef}>
            {/* So the chosen value is submitted like any other form field. */}
            {name && <input type="hidden" name={name} value={selected} />}

            <button
                type="button"
                id={fieldId}
                disabled={disabled}
                onClick={() => setOpen((current) => !current)}
                onKeyDown={onKeyDown}
                aria-haspopup="listbox"
                aria-expanded={open}
                aria-controls={open ? listId : undefined}
                className={`${singleLineClasses(hasError)} flex items-center justify-between gap-2 pe-2 text-start`}
            >
                <span
                    className={selectedOption ? 'truncate' : 'text-muted-foreground-2 truncate'}
                >
                    {selectedOption?.label ?? placeholder}
                </span>
                <ChevronIcon open={open} />
            </button>

            {open && (
                <div className="bg-dropdown ring-dropdown-line absolute z-30 mt-1 w-full rounded-lg shadow-lg ring-1">
                    <div className="border-dropdown-line border-b p-1.5">
                        <input
                            ref={searchRef}
                            type="text"
                            value={query}
                            onChange={(event) => {
                                setQuery(event.target.value);
                                setHighlighted(0);
                            }}
                            onKeyDown={onKeyDown}
                            placeholder={searchPlaceholder}
                            aria-label={searchPlaceholder}
                            className="bg-surface text-foreground placeholder:text-muted-foreground-2 focus:outline-primary w-full rounded-md px-2.5 py-1.5 text-sm focus:outline-2"
                        />
                    </div>

                    <ul
                        id={listId}
                        role="listbox"
                        className="scrollbar-slim max-h-56 overflow-y-auto p-1"
                        aria-activedescendant={
                            matches[highlighted] ? `${fieldId}-opt-${matches[highlighted].value}` : undefined
                        }
                    >
                        {matches.length === 0 ? (
                            <li className="text-muted-foreground px-3 py-6 text-center text-sm">
                                {emptyMessage}
                            </li>
                        ) : (
                            matches.map((option, index) => {
                                const isSelected = option.value === selected;
                                const isHighlighted = index === highlighted;

                                return (
                                    <li key={option.value}>
                                        <button
                                            type="button"
                                            id={`${fieldId}-opt-${option.value}`}
                                            role="option"
                                            aria-selected={isSelected}
                                            onMouseEnter={() => setHighlighted(index)}
                                            onClick={() => choose(option)}
                                            className={[
                                                'flex w-full items-center justify-between gap-2 rounded-md px-3 py-2 text-start text-sm transition-colors',
                                                isHighlighted
                                                    ? 'bg-dropdown-item-hover'
                                                    : '',
                                                isSelected
                                                    ? 'text-primary font-medium'
                                                    : 'text-dropdown-item-foreground',
                                            ].join(' ')}
                                        >
                                            <span>
                                                <span className="block">{option.label}</span>
                                                {option.hint && (
                                                    <span className="text-muted-foreground block text-xs">
                                                        {option.hint}
                                                    </span>
                                                )}
                                            </span>
                                            {isSelected && <CheckIcon />}
                                        </button>
                                    </li>
                                );
                            })
                        )}
                    </ul>
                </div>
            )}
        </div>
    );
}

function ChevronIcon({ open }: { open: boolean }) {
    return (
        <svg
            className={`text-muted-foreground size-4 shrink-0 transition-transform ${open ? 'rotate-180' : ''}`}
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d="m6 9 6 6 6-6" />
        </svg>
    );
}

function CheckIcon() {
    return (
        <svg
            className="size-4 shrink-0"
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d="M20 6 9 17l-5-5" />
        </svg>
    );
}
