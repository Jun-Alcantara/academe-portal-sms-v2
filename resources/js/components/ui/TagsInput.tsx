import { HSSelect } from 'preline';
import { useEffect, useRef } from 'react';

const CHIP = [
    '<div class="bg-secondary text-secondary-foreground ring-secondary-line inline-flex items-center gap-0.5 rounded-md py-0.5 ps-2 pe-0.5 text-sm ring-1 ring-inset">',
    '<span data-title></span>',
    '<button type="button" data-remove tabindex="-1" aria-label="Remove" class="hover:bg-secondary-hover inline-flex size-5 items-center justify-center rounded-sm">',
    '<svg class="size-3" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>',
    '</button></div>',
].join('');

/**
 * Words typed as chips: Enter or a comma turns what is typed into one, the
 * × on a chip removes it, and Backspace in an empty box takes the last.
 * Pasting "Rosal, Sampaguita" makes two. The same word twice is kept once,
 * ignoring capitals.
 *
 * Preline's tags select does the chips. It is plain JavaScript that rebuilds
 * the markup it is given, so React only owns an empty box here, and Preline
 * builds inside it once. That is why the words are `defaultValues`: what is
 * typed afterwards lives in Preline, and comes back through `onChange`.
 */
export function TagsInput({
    defaultValues,
    onChange,
    placeholder,
    hasError = false,
    'aria-label': label,
}: {
    defaultValues: string[];
    onChange: (values: string[]) => void;
    placeholder?: string;
    hasError?: boolean;
    'aria-label': string;
}) {
    const box = useRef<HTMLDivElement>(null);
    const latest = useRef({ defaultValues, onChange, placeholder, label });
    latest.current = { defaultValues, onChange, placeholder, label };

    useEffect(() => {
        const { defaultValues: values, placeholder: hint, label: name } = latest.current;
        const select = document.createElement('select');
        select.multiple = true;
        values.forEach((value) => select.append(new Option(value, value, true, true)));
        box.current?.append(select);

        const tags = new HSSelect(select, {
            mode: 'tags',
            placeholder: hint ?? '',
            isAddTagOnEnter: false,
            wrapperClasses: 'flex min-h-7 flex-wrap items-center gap-1.5',
            tagsItemTemplate: CHIP,
            tagsInputClasses: 'placeholder:text-placeholder order-last min-w-24 grow border-0 bg-transparent p-0 text-sm outline-none focus:ring-0',
            dropdownClasses: 'hidden!',
        } as ConstructorParameters<typeof HSSelect>[1]);

        const current = () => (Array.isArray(tags.value) ? [...tags.value] : []);
        const report = () => latest.current.onChange(current());
        const input = select.parentElement?.querySelector<HTMLInputElement>('input');

        // Typing is the input's job: Tab lands on it, not on the wrapper.
        select.parentElement?.removeAttribute('tabindex');
        input?.setAttribute('tabindex', '0');
        input?.setAttribute('aria-label', name);

        const add = (text: string) => {
            const next = current();

            for (const word of text.split(',').map((part) => part.trim())) {
                if (word !== '' && !next.some((had) => had.toLowerCase() === word.toLowerCase())) {
                    tags.addOption({ title: word, val: word });
                    next.push(word);
                }
            }

            tags.setValue(next);
            input!.value = '';
            report();
        };

        const onKeydown = (event: KeyboardEvent) => {
            if (event.key === 'Enter' || event.key === ',') {
                event.preventDefault();
                event.stopImmediatePropagation();
                add(input!.value);
            } else if (event.key === 'Backspace' && input!.value === '' && current().length > 0) {
                tags.setValue(current().slice(0, -1));
                report();
            }
        };
        const onPaste = (event: ClipboardEvent) => {
            event.preventDefault();
            add(input!.value + (event.clipboardData?.getData('text') ?? ''));
        };
        // Leaving with a word still typed keeps it, so Save never drops it.
        const onBlur = () => input!.value.trim() !== '' && add(input!.value);

        input?.addEventListener('keydown', onKeydown, { capture: true });
        input?.addEventListener('paste', onPaste);
        input?.addEventListener('blur', onBlur);
        select.addEventListener('change', report);

        return () => {
            input?.removeEventListener('keydown', onKeydown, { capture: true });
            input?.removeEventListener('paste', onPaste);
            input?.removeEventListener('blur', onBlur);
            tags.destroy();
            box.current?.replaceChildren();
        };
    }, []);

    return (
        <div
            ref={box}
            className={[
                'bg-layer text-foreground block w-full cursor-text rounded-lg px-1.5 py-1 text-sm shadow-2xs ring-1 ring-inset transition-colors',
                'focus-within:outline-2 focus-within:outline-offset-0',
                hasError ? 'ring-destructive focus-within:outline-destructive' : 'ring-line-3 hover:ring-line-4 focus-within:outline-primary',
            ].join(' ')}
        />
    );
}
