import { Button, Modal } from "@/components/ui";

export interface RemovedLevel {
    name: string;
    sections: number;
}

/**
 * Asked before the Grade levels step saves away a grade level that already
 * has sections. During setup a grade level is really deleted, and its
 * sections go with it; once the school is open it can only be archived.
 */
export function RemovedLevelsConfirm({
    id,
    levels,
    onConfirm,
}: {
    id: string;
    levels: RemovedLevel[];
    onConfirm: () => void;
}) {
    return (
        <Modal
            id={id}
            title="Delete sections along with these grade levels?"
            description="You removed grade levels that already have sections. Saving deletes them and their sections for good."
            footer={
                <>
                    <Button variant="secondary" data-hs-overlay={`#${id}`}>
                        Keep editing
                    </Button>
                    <Button
                        variant="destructive"
                        data-hs-overlay={`#${id}`}
                        onClick={onConfirm}
                    >
                        Delete and continue
                    </Button>
                </>
            }
        >
            <ul className="list-disc space-y-0.5 ps-5">
                {levels.map((level) => (
                    <li key={level.name}>
                        {level.name}: {level.sections}{" "}
                        {level.sections === 1 ? "section" : "sections"}
                    </li>
                ))}
            </ul>
        </Modal>
    );
}
