import { Link } from '@inertiajs/react';

interface StackCheckProps {
    page: string;
    otherHref: string;
    otherLabel: string;
}

const stack = [
    ['Backend', 'Laravel'],
    ['Frontend bridge', 'Inertia.js'],
    ['UI framework', 'React with TypeScript'],
    ['Styling', 'Tailwind CSS'],
    ['Components', 'Preline UI'],
    ['Database', 'MySQL'],
    ['Roles & permissions', 'spatie/laravel-permission'],
];

/**
 * A throwaway page used to check the base installation by hand.
 * Delete it once the first real screen exists.
 */
export default function StackCheck({ page, otherHref, otherLabel }: StackCheckProps) {
    return (
        <div className="flex min-h-full items-center justify-center p-6">
            <div className="w-full max-w-xl rounded-2xl bg-white p-8 shadow-sm ring-1 ring-gray-200">
                <p className="text-xs font-semibold tracking-widest text-indigo-600 uppercase">
                    SMS v2 — {page}
                </p>
                <h1 className="mt-2 text-2xl font-semibold text-gray-900">
                    Base installation is running
                </h1>
                <p className="mt-2 text-sm text-gray-600">
                    Open the dropdown, move to the other page, and open it again. If it
                    still opens there, Preline survived the Inertia navigation.
                </p>

                <dl className="mt-6 divide-y divide-gray-100 border-y border-gray-100">
                    {stack.map(([layer, choice]) => (
                        <div key={layer} className="flex justify-between gap-4 py-2 text-sm">
                            <dt className="text-gray-500">{layer}</dt>
                            <dd className="font-medium text-gray-900">{choice}</dd>
                        </div>
                    ))}
                </dl>

                <div className="mt-6 flex items-center gap-3">
                    <div className="hs-dropdown relative inline-flex">
                        <button
                            id="stack-check-dropdown"
                            type="button"
                            className="hs-dropdown-toggle inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                            aria-haspopup="menu"
                            aria-expanded="false"
                            aria-label="Preline dropdown"
                        >
                            Preline dropdown
                            <svg
                                className="size-4 transition-transform hs-dropdown-open:rotate-180"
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
                        </button>

                        <div
                            className="hs-dropdown-menu z-10 hidden min-w-56 rounded-lg bg-white p-1 opacity-0 shadow-lg ring-1 ring-gray-200 transition-[opacity,margin] duration-150 hs-dropdown-open:opacity-100"
                            role="menu"
                            aria-orientation="vertical"
                            aria-labelledby="stack-check-dropdown"
                        >
                            <span className="block rounded-md px-3 py-2 text-sm text-gray-700">
                                If you can read this, Preline is running.
                            </span>
                        </div>
                    </div>

                    <Link
                        href={otherHref}
                        className="rounded-lg px-4 py-2 text-sm font-medium text-gray-700 ring-1 ring-gray-300 hover:bg-gray-50"
                    >
                        {otherLabel}
                    </Link>
                </div>
            </div>
        </div>
    );
}
