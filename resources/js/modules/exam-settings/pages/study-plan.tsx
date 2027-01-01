import { Head } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import StudyPlanController from '@/actions/App/Modules/ExamSettings/Http/StudyPlanController';
import EmptyState from '@/components/empty-state';
import FormField from '@/components/form-field';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useTranslations } from '@/hooks/use-translations';
import { cn } from '@/lib/utils';
import RecordDialog from '../components/record-dialog';
import RowActions from '../components/row-actions';

type Branch = { uuid: string; name: string };
type Specialty = {
    uuid: string;
    name: string;
    branch: string;
    /** Its subjects belong to every specialty of the branch. */
    covers_branch: boolean;
};
type Subject = {
    uuid: string;
    name: string;
    specialties: string[];
    /** Belongs to every branch and specialty. */
    is_common: boolean;
};

/** Nothing chosen yet: the panels stay hidden. */
const NONE = '';
const ALL = 'all';

function Filter({
    id,
    label,
    allLabel,
    value,
    options,
    onChange,
    placeholder,
    disabled,
    children,
}: {
    id: string;
    label: string;
    allLabel: string;
    value: string;
    options: Branch[];
    onChange: (value: string) => void;
    placeholder?: string;
    disabled?: boolean;
    /** Actions on the chosen entry, beside the list. */
    children?: ReactNode;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>{label}</Label>
            <div className="flex items-center gap-1">
                <Select
                    value={value}
                    onValueChange={onChange}
                    disabled={disabled}
                >
                    <SelectTrigger id={id} className="w-full">
                        <SelectValue placeholder={placeholder} />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={ALL}>{allLabel}</SelectItem>
                        {options.map((option) => (
                            <SelectItem key={option.uuid} value={option.uuid}>
                                {option.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                {children}
            </div>
        </div>
    );
}

function Panel({
    title,
    count,
    action,
    children,
}: {
    title: string;
    count: number;
    action: ReactNode;
    children: ReactNode;
}) {
    const { t } = useTranslations();

    return (
        <section className="flex min-w-0 flex-col rounded-xl border bg-card">
            <header className="flex items-center gap-2 border-b px-4 py-3">
                <h2 className="font-semibold">{title}</h2>
                <Badge variant="secondary">{count}</Badge>
                <div className="ms-auto">{action}</div>
            </header>
            {count === 0 ? (
                <EmptyState
                    title={t('Nothing here yet')}
                    headingLevel={3}
                    bordered={false}
                />
            ) : (
                <ul className="divide-y">{children}</ul>
            )}
        </section>
    );
}

function BranchField({
    branches,
    value,
    error,
}: {
    branches: Branch[];
    value?: string;
    error?: string;
}) {
    const { t } = useTranslations();

    return (
        <FormField name="branch" label={t('Branch')} error={error} required>
            {({ id, name, ...control }) => (
                <Select name={name} defaultValue={value}>
                    <SelectTrigger
                        id={id}
                        className="w-full"
                        aria-invalid={control['aria-invalid']}
                        aria-describedby={control['aria-describedby']}
                    >
                        <SelectValue placeholder={t('Choose a branch')} />
                    </SelectTrigger>
                    <SelectContent>
                        {branches.map((branch) => (
                            <SelectItem key={branch.uuid} value={branch.uuid}>
                                {branch.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            )}
        </FormField>
    );
}

/** Ticked for an entry such as "all specialties" of a branch. */
function CoversBranchField({ checked = false }: { checked?: boolean }) {
    const { t } = useTranslations();

    return (
        <label className="flex cursor-pointer items-center gap-2 text-sm">
            <Checkbox name="covers_branch" value="1" defaultChecked={checked} />
            {t('Its subjects are for all specialties of the branch')}
        </label>
    );
}

/**
 * One entry of a panel. Pressing its name chooses it, as the lists above
 * do, and pressing it again clears the choice; the chosen one stands out.
 */
function Row({
    name,
    detail,
    chosen,
    onChoose,
    children,
}: {
    name: string;
    detail?: string;
    chosen: boolean;
    onChoose: (chosen: boolean) => void;
    children: ReactNode;
}) {
    return (
        <li
            data-chosen={chosen || undefined}
            className={cn(
                'flex items-center gap-2 border-s-4 border-s-transparent pe-4',
                chosen && 'border-s-primary bg-accent text-accent-foreground',
            )}
        >
            <button
                type="button"
                aria-pressed={chosen}
                onClick={() => onChoose(!chosen)}
                className="min-w-0 flex-1 cursor-pointer rounded-md px-3 py-3 text-start outline-none focus-visible:ring-2 focus-visible:ring-ring"
            >
                <span
                    data-slot="row-name"
                    className={cn(
                        'block break-words',
                        chosen && 'font-semibold',
                    )}
                >
                    {name}
                </span>
                {detail && (
                    <span className="block text-sm text-muted-foreground">
                        {detail}
                    </span>
                )}
            </button>
            {children}
        </li>
    );
}

/**
 * Who studies a subject: everyone, or the ticked specialties, grouped by
 * branch.
 */
function SpecialtiesField({
    branches,
    specialties,
    checked,
    common = false,
    error,
}: {
    branches: Branch[];
    specialties: Specialty[];
    common?: boolean;
    checked: string[];
    error?: string;
}) {
    const { t } = useTranslations();
    const [isCommon, setCommon] = useState(common);

    return (
        <div className="grid gap-4">
            <label className="flex cursor-pointer items-center gap-2 text-sm font-medium">
                <Checkbox
                    name="is_common"
                    value="1"
                    checked={isCommon}
                    onCheckedChange={(next) => setCommon(next === true)}
                />
                {t('For all branches and specialties')}
            </label>
            {!isCommon && (
                <fieldset className="grid gap-3">
                    <legend className="mb-2 text-sm font-medium">
                        {t('Specialties that study it')}
                    </legend>
                    {branches.map((branch) => {
                        const own = specialties.filter(
                            (s) => s.branch === branch.uuid,
                        );

                        return own.length === 0 ? null : (
                            <div key={branch.uuid} className="grid gap-2">
                                <p className="text-sm text-muted-foreground">
                                    {branch.name}
                                </p>
                                {own.map((specialty) => (
                                    <label
                                        key={specialty.uuid}
                                        className="flex cursor-pointer items-center gap-2 ps-2 text-sm"
                                    >
                                        <Checkbox
                                            name="specialties[]"
                                            value={specialty.uuid}
                                            defaultChecked={checked.includes(
                                                specialty.uuid,
                                            )}
                                        />
                                        {specialty.name}
                                    </label>
                                ))}
                            </div>
                        );
                    })}
                    <p
                        aria-live="polite"
                        className="text-sm text-destructive-text empty:hidden"
                    >
                        {error}
                    </p>
                </fieldset>
            )}
        </div>
    );
}

/**
 * Branches, specialties and subjects. The panels appear once a branch is
 * chosen, with its specialties and the subjects they teach;
 * choosing a specialty narrows the subjects further. Choosing a subject only
 * marks it. What is chosen stands out in its panel.
 */
export default function StudyPlan({
    branches,
    specialties,
    subjects,
}: {
    branches: Branch[];
    specialties: Specialty[];
    subjects: Subject[];
}) {
    const { t } = useTranslations();
    const [chosenBranch, setBranch] = useState(NONE);
    const [chosenSpecialty, setSpecialty] = useState(ALL);
    const [chosenSubject, setSubject] = useState(ALL);

    // Each choice starts the ones below it afresh.
    const chooseSpecialty = (value: string) => {
        setSpecialty(value);
        setSubject(ALL);
    };
    const chooseBranch = (value: string) => {
        setBranch(value);
        chooseSpecialty(ALL);
    };

    // A choice that was deleted meanwhile counts as no choice.
    const branch = branches.some((b) => b.uuid === chosenBranch)
        ? chosenBranch
        : chosenBranch === ALL
          ? ALL
          : NONE;
    const current = branches.find((b) => b.uuid === branch);
    const ofBranch = specialties.filter(
        (s) => branch === ALL || s.branch === branch,
    );
    const specialty = ofBranch.some((s) => s.uuid === chosenSpecialty)
        ? chosenSpecialty
        : ALL;
    const chosenSpecialtyBranch = ofBranch.find(
        (s) => s.uuid === specialty,
    )?.branch;
    const inScope = ofBranch
        .filter(
            (s) =>
                specialty === ALL ||
                s.uuid === specialty ||
                (s.covers_branch && s.branch === chosenSpecialtyBranch),
        )
        .map((s) => s.uuid);
    // Unfiltered, a subject left without specialties still shows.
    const shownSubjects =
        branch === ALL && specialty === ALL
            ? subjects
            : subjects.filter(
                  (subject) =>
                      subject.is_common ||
                      subject.specialties.some((uuid) =>
                          inScope.includes(uuid),
                      ),
              );
    const branchName = (uuid: string) =>
        branches.find((b) => b.uuid === uuid)?.name ?? '';
    const chosen = ofBranch.find((s) => s.uuid === specialty) ?? current;
    const title = t('Branches, specialties and subjects');

    const addButton = (label: string) => (
        <Button size="sm" aria-label={label}>
            <Plus />
            {t('Add')}
        </Button>
    );

    return (
        <>
            <Head title={title} />
            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={title}
                        description={t(
                            'Choose a branch to see its specialties and subjects.',
                        )}
                    />
                    <RecordDialog
                        trigger={
                            <Button variant="secondary">
                                <Plus />
                                {t('Add a branch')}
                            </Button>
                        }
                        title={t('Add a branch')}
                        description={t('Write the name of the branch.')}
                        form={StudyPlanController.storeBranch.form()}
                    />
                </div>

                <div className="grid gap-4 rounded-xl border bg-card p-4 md:grid-cols-3">
                    <Filter
                        id="filter-branch"
                        label={t('Branch')}
                        allLabel={t('All branches')}
                        value={branch}
                        options={branches}
                        onChange={chooseBranch}
                        placeholder={t('Choose a branch')}
                    >
                        {current && (
                            <RowActions
                                name={current.name}
                                updateForm={StudyPlanController.updateBranch.form(
                                    current.uuid,
                                )}
                                deleteForm={StudyPlanController.destroyBranch.form(
                                    current.uuid,
                                )}
                                deleteWarning={t(
                                    'A branch can be deleted only when it has no specialties.',
                                )}
                            />
                        )}
                    </Filter>
                    <Filter
                        id="filter-specialty"
                        label={t('Specialty')}
                        allLabel={t('All specialties')}
                        value={specialty}
                        options={ofBranch}
                        onChange={chooseSpecialty}
                        disabled={branch === NONE}
                    />
                    <Filter
                        id="filter-subject"
                        label={t('Subject')}
                        allLabel={t('All subjects')}
                        value={
                            shownSubjects.some((s) => s.uuid === chosenSubject)
                                ? chosenSubject
                                : ALL
                        }
                        options={shownSubjects}
                        onChange={setSubject}
                        disabled={branch === NONE}
                    />
                </div>

                {branch !== NONE && (
                    <div className="grid items-start gap-4 lg:grid-cols-2">
                        <Panel
                            title={
                                current
                                    ? t('Specialties of :name', {
                                          name: current.name,
                                      })
                                    : t('Specialties')
                            }
                            count={ofBranch.length}
                            action={
                                <RecordDialog
                                    trigger={addButton(t('Add a specialty'))}
                                    title={t('Add a specialty')}
                                    description={t(
                                        'Write its name and choose its branch.',
                                    )}
                                    form={StudyPlanController.storeSpecialty.form()}
                                >
                                    {(errors) => (
                                        <>
                                            <BranchField
                                                branches={branches}
                                                value={current?.uuid}
                                                error={errors.branch}
                                            />
                                            <CoversBranchField />
                                        </>
                                    )}
                                </RecordDialog>
                            }
                        >
                            {ofBranch.map((row) => (
                                <Row
                                    key={row.uuid}
                                    name={row.name}
                                    detail={
                                        row.covers_branch
                                            ? `${branchName(row.branch)} · ${t('for the whole branch')}`
                                            : branchName(row.branch)
                                    }
                                    chosen={row.uuid === specialty}
                                    onChoose={(chosen) => {
                                        setBranch(row.branch);
                                        chooseSpecialty(
                                            chosen ? row.uuid : ALL,
                                        );
                                    }}
                                >
                                    <RowActions
                                        name={row.name}
                                        updateForm={StudyPlanController.updateSpecialty.form(
                                            row.uuid,
                                        )}
                                        deleteForm={StudyPlanController.destroySpecialty.form(
                                            row.uuid,
                                        )}
                                        deleteWarning={t(
                                            'Its subjects stay, but are no longer linked to it. This cannot be undone.',
                                        )}
                                    >
                                        {(errors) => (
                                            <>
                                                <BranchField
                                                    branches={branches}
                                                    value={row.branch}
                                                    error={errors.branch}
                                                />
                                                <CoversBranchField
                                                    checked={row.covers_branch}
                                                />
                                            </>
                                        )}
                                    </RowActions>
                                </Row>
                            ))}
                        </Panel>

                        <Panel
                            title={
                                chosen
                                    ? t('Subjects of :name', {
                                          name: chosen.name,
                                      })
                                    : t('Subjects')
                            }
                            count={shownSubjects.length}
                            action={
                                <RecordDialog
                                    trigger={addButton(t('Add a subject'))}
                                    title={t('Add a subject')}
                                    description={t(
                                        'Write its name and tick the specialties that study it.',
                                    )}
                                    form={StudyPlanController.storeSubject.form()}
                                >
                                    {(errors) => (
                                        <SpecialtiesField
                                            branches={branches}
                                            specialties={specialties}
                                            checked={
                                                specialty === ALL
                                                    ? []
                                                    : [specialty]
                                            }
                                            error={errors.specialties}
                                        />
                                    )}
                                </RecordDialog>
                            }
                        >
                            {shownSubjects.map((row) => (
                                <Row
                                    key={row.uuid}
                                    name={row.name}
                                    detail={
                                        row.is_common
                                            ? t(
                                                  'Shared by all branches and specialties',
                                              )
                                            : row.specialties.length > 1
                                              ? t(
                                                    'Shared by :count specialties',
                                                    {
                                                        count: row.specialties
                                                            .length,
                                                    },
                                                )
                                              : undefined
                                    }
                                    chosen={row.uuid === chosenSubject}
                                    onChoose={(chosen) =>
                                        setSubject(chosen ? row.uuid : ALL)
                                    }
                                >
                                    <RowActions
                                        name={row.name}
                                        updateForm={StudyPlanController.updateSubject.form(
                                            row.uuid,
                                        )}
                                        deleteForm={StudyPlanController.destroySubject.form(
                                            row.uuid,
                                        )}
                                        deleteWarning={t(
                                            'It is removed from every specialty that studies it. This cannot be undone.',
                                        )}
                                    >
                                        {(errors) => (
                                            <SpecialtiesField
                                                branches={branches}
                                                specialties={specialties}
                                                common={row.is_common}
                                                checked={row.specialties}
                                                error={errors.specialties}
                                            />
                                        )}
                                    </RowActions>
                                </Row>
                            ))}
                        </Panel>
                    </div>
                )}
            </div>
        </>
    );
}

StudyPlan.layout = {
    breadcrumbs: [
        { title: 'Exam settings', href: StudyPlanController.index() },
    ],
};
