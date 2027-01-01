import { Head } from '@inertiajs/react';
import { useTranslations } from '@/hooks/use-translations';
import SubjectNumbers from '@/modules/exam-settings/components/subject-numbers';
import type { StudyPlan } from '@/modules/exam-settings/lib/study-plan';
import { dashboard } from '@/routes';

/** The subjects' numbers; empty for those who do not manage exam settings. */
export default function Dashboard({
    studyPlan,
}: {
    studyPlan: StudyPlan | null;
}) {
    const { t } = useTranslations();

    return (
        <>
            <Head title={t('Dashboard')} />
            <h1 className="sr-only">{t('Dashboard')}</h1>
            {studyPlan && (
                <div className="p-4">
                    <SubjectNumbers {...studyPlan} />
                </div>
            )}
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
};
