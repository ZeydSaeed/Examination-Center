import { Pencil, Trash2 } from 'lucide-react';
import type { ReactNode } from 'react';
import ConfirmAction from '@/components/confirm-action';
import { Button } from '@/components/ui/button';
import { useTranslations } from '@/hooks/use-translations';
import type { RouteFormDefinition } from '@/wayfinder';
import RecordDialog from './record-dialog';

/** Change and delete, for one entry of any list. */
export default function RowActions({
    name,
    updateForm,
    deleteForm,
    deleteWarning,
    children,
}: {
    name: string;
    updateForm: RouteFormDefinition<'get' | 'post'>;
    deleteForm: RouteFormDefinition<'get' | 'post'>;
    deleteWarning: string;
    children?: (errors: Record<string, string>) => ReactNode;
}) {
    const { t } = useTranslations();

    return (
        <div className="flex shrink-0 items-center gap-1">
            <RecordDialog
                trigger={
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label={t('Edit :name', { name })}
                    >
                        <Pencil />
                    </Button>
                }
                title={t('Edit')}
                description={name}
                form={updateForm}
                name={name}
            >
                {children}
            </RecordDialog>
            <ConfirmAction
                trigger={
                    <Button
                        variant="ghost"
                        size="icon"
                        className="text-destructive-text"
                        aria-label={t('Delete :name', { name })}
                    >
                        <Trash2 />
                    </Button>
                }
                title={t('Delete ":name"?', { name })}
                description={deleteWarning}
                confirmLabel={t('Delete')}
                form={deleteForm}
            />
        </div>
    );
}
