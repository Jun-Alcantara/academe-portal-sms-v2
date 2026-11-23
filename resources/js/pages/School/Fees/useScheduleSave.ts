import { router } from '@inertiajs/react';
import { useState } from 'react';
import type { useScheduleDrafts } from './useScheduleDrafts';

type Drafts = ReturnType<typeof useScheduleDrafts>;

/**
 * The one Save on the schedule of fees, writing the grade levels' lists
 * and the education levels' lists together.
 *
 * One request, not two, so a change to all of Elementary and a change to
 * Grade 3 alone land together or not at all. The server writes the
 * education levels first, so Grade 3 is built on what Elementary now
 * charges.
 */
export function useScheduleSave({
    grades,
    educationLevels,
    schoolYearId,
    saveUrl,
}: {
    grades: Drafts;
    educationLevels: Drafts;
    schoolYearId: number | null;
    saveUrl: string;
}) {
    const [processing, setProcessing] = useState(false);
    const unsaved = grades.unsaved + educationLevels.unsaved;

    const discardAll = () => {
        grades.discardAll();
        educationLevels.discardAll();
    };

    const save = () => {
        if (schoolYearId === null || unsaved === 0) {
            return;
        }

        setProcessing(true);

        router.post(
            saveUrl,
            {
                school_year_id: schoolYearId,
                rows: grades.payload(),
                level_rows: educationLevels.payload(),
            },
            {
                preserveScroll: true,
                // Kept, so the list being worked on is still the one on
                // screen when the answer comes back.
                preserveState: true,
                onSuccess: discardAll,
                onFinish: () => setProcessing(false),
            },
        );
    };

    return { processing, unsaved, save, discardAll };
}
