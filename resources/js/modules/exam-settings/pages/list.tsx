import { Form, Head, router } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import ListItemController from '@/actions/App/Modules/ExamSettings/Http/ListItemController';
import StudyPlanController from '@/actions/App/Modules/ExamSettings/Http/StudyPlanController';
import EmptyState from '@/components/empty-state';
import FormField from '@/components/form-field';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { useTranslations } from '@/hooks/use-translations';
import RowActions from '../components/row-actions';

type Item = { uuid: string; name: string; selected: boolean };

/**
 * One simple list of the exam settings: a form to add an entry, and the
 * entries below it, each with a tick, a change and a delete.
 */
export default function SettingListPage({
    list,
    items,
}: {
    list: string;
    items: Item[];
}) {
    const { t } = useTranslations();
    const titles: Record<string, string> = {
        'academic-years': t('Academic year'),
        'exam-sessions': t('Exam session'),
        'exam-centers': t('Exam centres'),
        'center-numbers': t('Exam centre numbers'),
        schools: t('School names'),
    };
    const title = titles[list] ?? list;
    const selected = items.filter((item) => item.selected).length;

    return (
        <>
            <Head title={title} />
            <div className="flex w-full max-w-3xl flex-col gap-6 p-4">
                <Heading
                    title={title}
                    description={t(
                        'Add entries, then tick the ones to use. You can tick more than one.',
                    )}
                />

                <Form
                    // A fresh form for each list, as the page stays mounted.
                    key={list}
                    {...ListItemController.store.form(list)}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    className="rounded-xl border bg-card p-4"
                    data-test="add-form"
                >
                    {({ processing, errors }) => (
                        <div className="flex items-end gap-2">
                            <FormField
                                name="name"
                                label={t('Name')}
                                error={errors.name}
                                required
                                className="flex-1"
                            >
                                {(control) => (
                                    <Input
                                        {...control}
                                        maxLength={150}
                                        autoComplete="off"
                                    />
                                )}
                            </FormField>
                            <Button type="submit" disabled={processing}>
                                <Plus />
                                {t('Add')}
                            </Button>
                        </div>
                    )}
                </Form>

                {items.length === 0 ? (
                    <EmptyState
                        title={t('Nothing here yet')}
                        description={t('Use the form above to add the first.')}
                    />
                ) : (
                    <section className="rounded-xl border bg-card">
                        <p
                            className="border-b px-4 py-3 text-sm text-muted-foreground"
                            aria-live="polite"
                        >
                            {t(':selected of :total selected', {
                                selected,
                                total: items.length,
                            })}
                        </p>
                        <ul className="divide-y">
                            {items.map((item) => (
                                <li
                                    key={item.uuid}
                                    className="flex items-center gap-3 px-4 py-2"
                                >
                                    <label className="flex min-w-0 flex-1 cursor-pointer items-center gap-3 py-1">
                                        <Checkbox
                                            checked={item.selected}
                                            onCheckedChange={(checked) =>
                                                router.put(
                                                    ListItemController.select.url(
                                                        {
                                                            list,
                                                            item: item.uuid,
                                                        },
                                                    ),
                                                    {
                                                        selected:
                                                            checked === true,
                                                    },
                                                    { preserveScroll: true },
                                                )
                                            }
                                        />
                                        <span className="break-words">
                                            {item.name}
                                        </span>
                                    </label>
                                    <RowActions
                                        name={item.name}
                                        updateForm={ListItemController.update.form(
                                            { list, item: item.uuid },
                                        )}
                                        deleteForm={ListItemController.destroy.form(
                                            { list, item: item.uuid },
                                        )}
                                        deleteWarning={t(
                                            'This cannot be undone.',
                                        )}
                                    />
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
            </div>
        </>
    );
}

SettingListPage.layout = {
    breadcrumbs: [
        { title: 'Exam settings', href: StudyPlanController.index() },
    ],
};
