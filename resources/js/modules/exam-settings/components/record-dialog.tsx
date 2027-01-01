import { Form } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import FormField from '@/components/form-field';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useTranslations } from '@/hooks/use-translations';
import type { RouteFormDefinition } from '@/wayfinder';

/**
 * The form for adding or changing one named entry, in a dialog. Further
 * fields (a branch, specialties) come as children.
 */
export default function RecordDialog({
    trigger,
    title,
    description,
    form,
    name = '',
    children,
}: {
    trigger: ReactNode;
    title: string;
    description: string;
    form: RouteFormDefinition<'get' | 'post'>;
    name?: string;
    children?: (errors: Record<string, string>) => ReactNode;
}) {
    const { t } = useTranslations();
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent className="max-h-[90svh] overflow-y-auto">
                <DialogTitle>{title}</DialogTitle>
                <DialogDescription>{description}</DialogDescription>

                <Form
                    {...form}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="space-y-6"
                    data-test="record-form"
                >
                    {({ processing, errors }) => (
                        <>
                            <FormField
                                name="name"
                                label={t('Name')}
                                error={errors.name}
                                required
                            >
                                {(control) => (
                                    <Input
                                        {...control}
                                        defaultValue={name}
                                        maxLength={150}
                                        autoComplete="off"
                                    />
                                )}
                            </FormField>

                            {children?.(errors)}

                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button type="button" variant="secondary">
                                        {t('Cancel')}
                                    </Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    {t('Save')}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
