import { Card, DetailList } from '@/components/ui';
import type { AnswerGroup, AnswerRow } from './types';

/**
 * Every answer on the application, grouped and ordered as on the form.
 * A file opens in a new tab, through a link made fresh on the click.
 */
export function AnswerGroups({ groups }: { groups: AnswerGroup[] }) {
    return (
        <div className="space-y-6">
            {groups.map((group) => (
                <Card key={group.label} title={group.label}>
                    <DetailList
                        items={group.answers.map((answer) => ({
                            key: answer.key,
                            label: answer.label,
                            value: shown(answer),
                        }))}
                    />
                </Card>
            ))}
        </div>
    );
}

function shown(answer: AnswerRow) {
    if (answer.document === null) {
        return answer.value;
    }

    return (
        <a
            href={answer.document.url}
            target="_blank"
            rel="noopener"
            className="text-primary hover:underline"
        >
            {answer.document.name}
        </a>
    );
}
