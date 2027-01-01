import { Head } from '@inertiajs/react';
import { useTranslations } from '@/hooks/use-translations';
import { dashboard } from '@/routes';

/** Empty on purpose: the application's own content goes here. */
export default function Dashboard() {
    const { t } = useTranslations();

    return (
        <>
            <Head title={t('Dashboard')} />
            {/* Names the page for assistive technology; nothing is shown. */}
            <h1 className="sr-only">{t('Dashboard')}</h1>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
};
