import { useForm } from '@inertiajs/react';
import { Alert, GradeLadder, PictureChoice } from '@/components/ui';
import { InfoIcon } from '../icons';
import { SetupShell, type WizardProps } from './SetupShell';
import { StepActions } from './StepActions';

interface Template {
    id: number;
    name: string;
    termSets: string[];
    categories: { name: string; gradeLevels: string[] }[];
}

interface Props extends WizardProps {
    templates: Template[];
    /** The answer already given, or empty if none has been. */
    chosen: string;
    wouldReplace: { termSets: number; gradeLevels: number; sections: number };
}

const SCRATCH = 'scratch';

/**
 * Step two. Starting from a ready-made setup turns the next two steps from
 * typing into checking, which for a K-12 school is the difference between
 * twenty rows entered by hand and a list that is already right.
 *
 * Big cards rather than small round buttons: this choice sets the course
 * of the next two steps, and the ready-made one draws what it brings.
 */
export default function StartingPoint({ templates, chosen, wouldReplace, ...wizard }: Props) {
    const form = useForm({ starting_point: chosen });
    const choice = form.data.starting_point;

    // Only a change of mind destroys anything. Pressing on with the same
    // answer leaves a school that has since been edited by hand alone.
    const changed = chosen !== '' && choice !== chosen;
    const hasWork = wouldReplace.termSets + wouldReplace.gradeLevels + wouldReplace.sections > 0;
    const setChoice = (value: string) => form.setData('starting_point', value);

    return (
        <SetupShell {...wizard}>
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    form.post(window.location.pathname);
                }}
            >
                {changed && hasWork && <ReplacementWarning counts={wouldReplace} />}

                <div className="space-y-3">
                    {templates.map((template, index) => (
                        <TemplateChoice
                            key={template.id}
                            template={template}
                            recommended={index === 0}
                            checked={choice === String(template.id)}
                            onChoose={() => setChoice(String(template.id))}
                        />
                    ))}

                    <PictureChoice
                        id="starting-point-scratch"
                        name="starting-point"
                        title="Build my own"
                        description="Type your own terms and grade levels on the next two steps."
                        checked={choice === SCRATCH}
                        onChange={() => setChoice(SCRATCH)}
                    />
                </div>

                <StepActions processing={form.processing} error={form.errors.starting_point} />
            </form>
        </SetupShell>
    );
}

function TemplateChoice({
    template,
    recommended,
    checked,
    onChoose,
}: {
    template: Template;
    recommended: boolean;
    checked: boolean;
    onChoose: () => void;
}) {
    const levels = template.categories.reduce((sum, category) => sum + category.gradeLevels.length, 0);

    return (
        <PictureChoice
            id={`starting-point-${template.id}`}
            name="starting-point"
            title={`Use the ${template.name} setup`}
            badge={recommended ? 'Recommended' : undefined}
            description={`${template.termSets.join(' and ')}, plus all ${levels} grade levels in order. Saves you typing them.`}
            checked={checked}
            onChange={onChoose}
        >
            <GradeLadder
                groups={template.categories.map((category) => ({
                    name: category.name,
                    levels: category.gradeLevels,
                }))}
            />
            {/* A school without, say, a high school should not read this as all or nothing. */}
            <p className="text-primary-700 dark:text-primary-300 mt-3 flex items-center gap-1.5 text-sm font-medium">
                <InfoIcon />
                You can still add or remove groups and grade levels later.
            </p>
        </PictureChoice>
    );
}

/**
 * Changing the starting point throws away what the earlier choice produced,
 * including anything edited by hand since. Said plainly and with numbers,
 * because "this will replace your setup" tells nobody what they are losing.
 */
function ReplacementWarning({ counts }: { counts: Props['wouldReplace'] }) {
    const parts = [
        counts.termSets > 0 && `${counts.termSets} set${counts.termSets === 1 ? '' : 's'} of terms`,
        counts.gradeLevels > 0 && `${counts.gradeLevels} grade level${counts.gradeLevels === 1 ? '' : 's'}`,
        counts.sections > 0 && `${counts.sections} section${counts.sections === 1 ? '' : 's'}`,
    ].filter(Boolean);

    return (
        <div className="mb-4">
            <Alert tone="warning" title="This will replace what you have already set up">
                Carrying on removes {parts.join(', ')}, including any changes you made to them by hand. Go back to your
                earlier choice if you would rather keep them.
            </Alert>
        </div>
    );
}
