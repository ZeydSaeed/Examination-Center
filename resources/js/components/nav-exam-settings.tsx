import { Link, usePage } from '@inertiajs/react';
import { ChevronDown, Settings } from 'lucide-react';
import { useId, useState } from 'react';
import {
    SidebarGroup,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useTranslations } from '@/hooks/use-translations';
// Named routes, not the pages' controllers: what the sidebar shares with a
// page moves whole into the bundle every page loads.
import { studyPlan } from '@/routes/exam-settings';
import { index as listIndex } from '@/routes/exam-settings/lists';

const ITEMS = [
    {
        title: 'Academic year',
        href: listIndex('academic-years'),
    },
    { title: 'Exam session', href: listIndex('exam-sessions') },
    { title: 'Exam centres', href: listIndex('exam-centers') },
    {
        title: 'Exam centre numbers',
        href: listIndex('center-numbers'),
    },
    { title: 'School names', href: listIndex('schools') },
    {
        title: 'Branches, specialties and subjects',
        href: studyPlan(),
    },
];

/** The sidebar's settings entry, which opens to the exam settings pages. */
export function NavExamSettings() {
    const { t } = useTranslations();
    const { permissions } = usePage().props.auth;
    const { isCurrentUrl } = useCurrentUrl();
    const { state, isMobile, setOpen: setSidebarOpen } = useSidebar();
    const listId = useId();
    const [open, setOpen] = useState(() =>
        ITEMS.some((item) => isCurrentUrl(item.href)),
    );

    if (!permissions.includes('exam_settings.manage')) {
        return null;
    }

    const toggle = () => {
        // As icons only there is no room for the entries: widen first.
        if (state === 'collapsed' && !isMobile) {
            setSidebarOpen(true);
            setOpen(true);

            return;
        }

        setOpen(!open);
    };

    return (
        <SidebarGroup className="px-2 py-0">
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton
                        tooltip={{ children: t('Settings') }}
                        className="group/settings"
                        aria-expanded={open}
                        aria-controls={open ? listId : undefined}
                        onClick={toggle}
                        data-test="nav-exam-settings"
                    >
                        <Settings />
                        <span>{t('Settings')}</span>
                        <ChevronDown className="ms-auto transition-transform group-aria-expanded/settings:rotate-180" />
                    </SidebarMenuButton>
                    {open && (
                        <SidebarMenuSub
                            id={listId}
                            className="translate-x-0 border-s border-l-0"
                        >
                            {ITEMS.map((item) => (
                                <SidebarMenuSubItem key={item.title}>
                                    <SidebarMenuSubButton
                                        asChild
                                        isActive={isCurrentUrl(item.href)}
                                        className="h-auto min-h-8 translate-x-0 py-1 [&>span:last-child]:whitespace-normal"
                                    >
                                        <Link href={item.href} prefetch>
                                            <span>{t(item.title)}</span>
                                        </Link>
                                    </SidebarMenuSubButton>
                                </SidebarMenuSubItem>
                            ))}
                        </SidebarMenuSub>
                    )}
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarGroup>
    );
}
