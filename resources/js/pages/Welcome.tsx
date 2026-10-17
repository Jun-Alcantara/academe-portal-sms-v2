import { Head } from '@inertiajs/react';
import StackCheck from '@/components/StackCheck';

export default function Welcome() {
    return (
        <>
            <Head title="Home" />
            <StackCheck page="Home" otherHref="/second" otherLabel="Second page" />
        </>
    );
}
