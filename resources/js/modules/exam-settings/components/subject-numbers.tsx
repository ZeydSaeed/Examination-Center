import { router, useHttp } from '@inertiajs/react';
import { useId, useState } from 'react';
import type { KeyboardEvent } from 'react';
import { toast } from 'sonner';
import SubjectNumberController from '@/actions/App/Modules/ExamSettings/Http/SubjectNumberController';
import EmptyState from '@/components/empty-state';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useTranslations } from '@/hooks/use-translations';
import { studies } from '../lib/study-plan';
import type { Branch, StudyPlan, Subject } from '../lib/study-plan';

const MAX_DIGITS = 6;

/** Digits only; Arabic and Persian ones become 0-9. */
function digits(text: string): string {
    return text
        .replace(/[٠-٩]/g, (d) => String(d.charCodeAt(0) - 0x0660))
        .replace(/[۰-۹]/g, (d) => String(d.charCodeAt(0) - 0x06f0))
        .replace(/\D/g, '')
        .slice(0, MAX_DIGITS);
}

function Choice({
    id,
    label,
    placeholder,
    value,
    options,
    onChange,
    disabled,
}: {
    id: string;
    label: string;
    placeholder: string;
    value: string;
    options: { uuid: string; name: string }[];
    onChange: (value: string) => void;
    disabled?: boolean;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>{label}</Label>
            <Select value={value} onValueChange={onChange} disabled={disabled}>
                <SelectTrigger id={id} className="w-full">
                    <SelectValue placeholder={placeholder} />
                </SelectTrigger>
                <SelectContent>
                    {options.map((option) => (
                        <SelectItem key={option.uuid} value={option.uuid}>
                            {option.name}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );
}

/** Enter goes down to the next number, as in a spreadsheet. */
function focusNext(event: KeyboardEvent<HTMLInputElement>) {
    if (event.key !== 'Enter') {
        return;
    }

    event.preventDefault();
    const inputs = [
        ...(event.currentTarget
            .closest('table')
            ?.querySelectorAll<HTMLInputElement>('tbody input') ?? []),
    ];
    const next = inputs[inputs.indexOf(event.currentTarget) + 1];

    if (next) {
        next.focus();
        next.select();
    } else {
        event.currentTarget.blur();
    }
}

/** The numbers with one specialty's changed; null takes it out. */
function withNumber(
    numbers: Record<string, number>,
    specialty: string,
    number: number | null,
): Record<string, number> {
    const { [specialty]: _previous, ...others } = numbers;

    return number === null ? others : { ...others, [specialty]: number };
}

/** Saves when left. What was typed stays until the server has accepted it. */
function NumberInput({
    branch,
    specialty,
    subject,
}: {
    branch: Branch;
    specialty: string;
    subject: Subject;
}) {
    const { t } = useTranslations();
    const http = useHttp<{ number: number | null }>({ number: null });
    const shared = subject.shared_in.includes(branch.uuid);
    const current = shared
        ? branch.shared_number
        : (subject.numbers[specialty] ?? null);
    const [draft, setDraft] = useState<string | null>(null);
    const errorId = useId();
    const error = http.errors.number;

    const save = async () => {
        if (draft === null) {
            return;
        }

        const number = draft === '' ? null : Number(draft);

        if (number === current) {
            setDraft(null);
            http.clearErrors();

            return;
        }

        const failed = () =>
            toast.error(
                t('The number of :name was not saved.', { name: subject.name }),
            );

        http.transform(() => ({ number }));

        try {
            await http.put(
                SubjectNumberController.url({
                    specialty,
                    subject: subject.uuid,
                }),
                {
                    onSuccess: () => {
                        if (shared) {
                            router.replaceProp(
                                'studyPlan.branches',
                                (branches: unknown) =>
                                    Array.isArray(branches)
                                        ? (branches as Branch[]).map((other) =>
                                              other.uuid === branch.uuid
                                                  ? {
                                                        ...other,
                                                        shared_number: number,
                                                    }
                                                  : other,
                                          )
                                        : branches,
                            );
                        } else {
                            router.replaceProp(
                                'studyPlan.subjects',
                                (subjects: unknown) =>
                                    Array.isArray(subjects)
                                        ? (subjects as Subject[]).map((other) =>
                                              other.uuid === subject.uuid
                                                  ? {
                                                        ...other,
                                                        numbers: withNumber(
                                                            other.numbers,
                                                            specialty,
                                                            number,
                                                        ),
                                                    }
                                                  : other,
                                          )
                                        : subjects,
                            );
                        }

                        // Pages fetched ahead still hold the old number.
                        router.flushAll();
                        setDraft(null);
                    },
                    onError: failed,
                },
            );
        } catch {
            failed();
        }
    };

    return (
        <>
            <Input
                type="text"
                inputMode="numeric"
                autoComplete="off"
                dir="ltr"
                className="w-32 text-center tabular-nums"
                aria-label={t('Number of :name', { name: subject.name })}
                aria-invalid={error ? true : undefined}
                aria-describedby={error ? errorId : undefined}
                value={draft ?? current?.toString() ?? ''}
                readOnly={http.processing}
                onChange={(event) => setDraft(digits(event.target.value))}
                onKeyDown={focusNext}
                onBlur={() => void save()}
            />
            {error && (
                <p id={errorId} className="mt-1 text-sm text-destructive-text">
                    {error}
                </p>
            )}
        </>
    );
}

/**
 * Choose a branch and a specialty, and enter the number of each subject the
 * specialty studies. The subjects shared in a branch have one number there:
 * entering it for one enters it for all of them. Any other subject has its
 * own number in each specialty.
 */
export default function SubjectNumbers({
    branches,
    specialties,
    subjects,
}: StudyPlan) {
    const { t } = useTranslations();
    const captionId = useId();
    const [branch, setBranch] = useState('');
    const [specialty, setSpecialty] = useState('');

    const chosenBranch = branches.find((b) => b.uuid === branch);
    const all = specialties.filter((s) => s.branch === branch);
    // An entry such as "all specialties" stands for the others: numbers are
    // entered for the real ones, when there are any.
    const real = all.filter((s) => !s.covers_branch);
    const ofBranch = real.length > 0 ? real : all;
    const chosen = ofBranch.find((s) => s.uuid === specialty);
    const shown = chosen
        ? subjects.filter((subject) => studies(chosen, subject, specialties))
        : [];

    return (
        <div className="flex flex-col gap-6">
            <div className="grid gap-4 rounded-xl border bg-card p-4 md:grid-cols-2">
                <Choice
                    id="dashboard-branch"
                    label={t('Branch')}
                    placeholder={t('Choose a branch')}
                    value={branch}
                    options={branches}
                    onChange={(value) => {
                        setBranch(value);
                        setSpecialty('');
                    }}
                />
                <Choice
                    id="dashboard-specialty"
                    label={t('Specialty')}
                    placeholder={t('Choose a specialty')}
                    value={chosen ? specialty : ''}
                    options={ofBranch}
                    onChange={setSpecialty}
                    disabled={branch === ''}
                />
            </div>

            {chosen && shown.length === 0 && (
                <EmptyState title={t('Nothing here yet')} />
            )}
            {chosenBranch && chosen && shown.length > 0 && (
                <section
                    aria-labelledby={captionId}
                    className="overflow-x-auto rounded-xl border bg-card"
                >
                    <table className="w-full text-sm">
                        <caption
                            id={captionId}
                            className="px-4 py-3 text-start text-base font-semibold"
                        >
                            {t('Subjects of :name', { name: chosen.name })}
                        </caption>
                        <thead className="bg-table-head text-table-head-foreground">
                            <tr className="border-y">
                                <th
                                    scope="col"
                                    className="w-14 px-4 py-3 text-center"
                                >
                                    {t('No.')}
                                </th>
                                <th
                                    scope="col"
                                    className="px-4 py-3 text-start"
                                >
                                    {t('Subject name')}
                                </th>
                                <th
                                    scope="col"
                                    className="w-40 px-4 py-3 text-start"
                                >
                                    {t('Number')}
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {shown.map((subject, index) => {
                                const shared =
                                    subject.shared_in.includes(branch);

                                return (
                                    <tr key={`${specialty} ${subject.uuid}`}>
                                        <td className="px-4 py-2 text-center tabular-nums">
                                            {index + 1}
                                        </td>
                                        <th
                                            scope="row"
                                            className="px-4 py-2 text-start font-medium"
                                        >
                                            {subject.name}
                                            <span className="block text-xs font-normal text-muted-foreground">
                                                {shared
                                                    ? t(
                                                          'Shared: one number for all shared subjects of the branch',
                                                      )
                                                    : t(
                                                          'A number of its own for this specialty',
                                                      )}
                                            </span>
                                        </th>
                                        <td className="px-4 py-2">
                                            <NumberInput
                                                branch={chosenBranch}
                                                specialty={specialty}
                                                subject={subject}
                                            />
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </section>
            )}
        </div>
    );
}
