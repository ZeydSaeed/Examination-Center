import { Link, usePage } from '@inertiajs/react';
import { ChevronDown, Settings } from 'lucide-react';
import { useState } from 'react';
import ListItemController from '@/actions/App/Modules/ExamSettings/Http/ListItemController';
import StudyPlanController from '@/actions/App/Modules/ExamSettings/Http/StudyPlanController';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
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

const ITEMS = [
    {
        title: 'Academic year',
        href: ListItemController.index('academic-years'),
    },
    { title: 'Exam session', href: ListItemController.index('exam-sessions') },
    { title: 'Exam centres', href: ListItemController.index('exam-centers') },
    {
        title: 'Exam centre numbers',
        href: ListItemController.index('center-numbers'),
    },
    { title: 'School names', href: ListItemController.index('schools') },
    {
        title: 'Branches, specialties and subjects',
        href: StudyPlanController.index(),
    },
];

/** The sidebar's settings entry, which opens to the exam settings pages. */
export function NavExamSettings() {
    const { t } = useTranslations();
    const { permissions } = usePage().props.auth;
    const { isCurrentUrl } = useCurrentUrl();
    const { state, isMobile, setOpen: setSidebarOpen } = useSidebar();
    const [open, setOpen] = useState(() =>
        ITEMS.some((item) => isCurrentUrl(item.href)),
    );

    if (!permissions.includes('exam_settings.manage')) {
        return null;
    }

    const change = (next: boolean) => {
        // As icons only there is no room for the entries: widen first.
        if (state === 'collapsed' && !isMobile) {
            setSidebarOpen(true);
            setOpen(true);

            return;
        }

        setOpen(next);
    };

    return (
        <SidebarGroup className="px-2 py-0">
            <SidebarMenu>
                <Collapsible asChild open={open} onOpenChange={change}>
                    <SidebarMenuItem>
                        <CollapsibleTrigger asChild>
                            <SidebarMenuButton
                                tooltip={{ children: t('Settings') }}
                                className="group/settings"
                                data-test="nav-exam-settings"
                            >
                                <Settings />
                                <span>{t('Settings')}</span>
                                <ChevronDown className="ms-auto transition-transform group-data-[state=open]/settings:rotate-180" />
                            </SidebarMenuButton>
                        </CollapsibleTrigger>
                        <CollapsibleContent>
                            <SidebarMenuSub className="translate-x-0 border-s border-l-0">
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
                        </CollapsibleContent>
                    </SidebarMenuItem>
                </Collapsible>
            </SidebarMenu>
        </SidebarGroup>
    );
}
