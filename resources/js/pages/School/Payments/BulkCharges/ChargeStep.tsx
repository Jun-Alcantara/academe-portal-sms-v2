import type { ReactNode } from 'react';
import { Button, Card } from '@/components/ui';

/**
 * Step one of a bulk charge: the charge and who it is for. Next stays
 * off until there is enough to work out the students it reaches.
 */
export function ChargeStep({
    ready,
    onNext,
    children,
}: {
    ready: boolean;
    onNext: () => void;
    children: ReactNode;
}) {
    return (
        <Card
            footer={
                <div className="flex justify-end">
                    <Button disabled={!ready} onClick={onNext}>
                        Next: check the students
                    </Button>
                </div>
            }
        >
            <div className="space-y-6">{children}</div>
        </Card>
    );
}
