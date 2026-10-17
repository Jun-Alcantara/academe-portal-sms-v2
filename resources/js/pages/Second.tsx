import { Head } from '@inertiajs/react';
import StackCheck from '@/components/StackCheck';

export default function Second() {
    return (
        <>
            <Head title="Second page" />
            <StackCheck page="Second page" otherHref="/" otherLabel="Back home" />
        </>
    );
}
