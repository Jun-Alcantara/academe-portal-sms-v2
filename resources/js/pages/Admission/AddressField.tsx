import { useEffect, useState } from 'react';
import { Field, Input, Select } from '@/components/ui';
import type { AddressAnswer, Place } from './types';

const EMPTY: AddressAnswer = {
    region: '',
    province: '',
    city: '',
    barangay: '',
    street: '',
};

/**
 * An address picked from the PSA's official list, one step at a time:
 * region, then province, then city or municipality, then barangay, each
 * list narrowed by the one before. The street is typed.
 *
 * Changing a step clears the steps after it, since a barangay of the old
 * city is no barangay of the new one.
 */
export function AddressField({
    id,
    label,
    required,
    value,
    error,
    placesUrl,
    onChange,
}: {
    id: string;
    label: string;
    required: boolean;
    value: AddressAnswer | null;
    error?: string;
    placesUrl: string;
    onChange: (value: AddressAnswer) => void;
}) {
    const answer = value ?? EMPTY;
    const regions = usePlaces(placesUrl, {});
    const provinces = usePlaces(placesUrl, answer.region ? { region: answer.region } : null);
    const cities = usePlaces(
        placesUrl,
        answer.province ? { region: answer.region, province: answer.province } : null,
    );
    const barangays = usePlaces(placesUrl, answer.city ? { city: answer.city } : null);

    const step = (
        name: keyof AddressAnswer,
        places: Place[],
        placeholder: string,
        after: (keyof AddressAnswer)[],
    ) => (
        <Select
            id={`${id}-${name}`}
            aria-label={placeholder}
            value={answer[name]}
            placeholder={placeholder}
            disabled={places.length === 0}
            hasError={Boolean(error)}
            options={places.map((place) => ({
                value: place.code,
                label: place.name,
            }))}
            onChange={(event) =>
                onChange({
                    ...answer,
                    [name]: event.target.value,
                    ...Object.fromEntries(after.map((later) => [later, ''])),
                })
            }
        />
    );

    return (
        <Field label={label} htmlFor={`${id}-region`} required={required} error={error}>
            <div className="grid gap-3 sm:grid-cols-2">
                {step('region', regions, 'Region', ['province', 'city', 'barangay'])}
                {step('province', provinces, 'Province', ['city', 'barangay'])}
                {step('city', cities, 'City or municipality', ['barangay'])}
                {step('barangay', barangays, 'Barangay', [])}
                <div className="sm:col-span-2">
                    <Input
                        id={`${id}-street`}
                        aria-label="House number and street"
                        placeholder="House number and street"
                        value={answer.street}
                        hasError={Boolean(error)}
                        onChange={(event) => onChange({ ...answer, street: event.target.value })}
                    />
                </div>
            </div>
        </Field>
    );
}

/** One step's list, asked of the server once the step before it is answered. */
function usePlaces(url: string, query: Record<string, string> | null): Place[] {
    const [places, setPlaces] = useState<Place[]>([]);
    const search = query === null ? null : new URLSearchParams(query).toString();

    useEffect(() => {
        if (search === null) {
            setPlaces([]);

            return;
        }

        const controller = new AbortController();

        fetch(`${url}?${search}`, {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        })
            .then((response) => (response.ok ? response.json() : { places: [] }))
            .then((body: { places: Place[] }) => setPlaces(body.places))
            .catch(() => undefined);

        return () => controller.abort();
    }, [url, search]);

    return places;
}
