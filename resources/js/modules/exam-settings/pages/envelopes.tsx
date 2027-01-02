import { Head } from '@inertiajs/react';
import { Printer } from 'lucide-react';
import Heading from '@/components/heading';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { useTranslations } from '@/hooks/use-translations';
import { cn } from '@/lib/utils';
import { envelopes } from '@/routes/exam-settings';

type Form = {
    title: string;
    department: string;
    session: string;
    year: string;
    centre: string[];
    columns: string[][];
    rows: {
        branch: { name: string; span: number } | null;
        specialty: string;
        cells: {
            column: number;
            span: number;
            number: number | null;
            /** What the number adds up, one per branch. */
            parts: number[];
        }[];
    }[];
    /** One per column of `columns`. */
    column_totals: (number | null)[];
    total: number | null;
    missing: string[];
};

const CELL = 'border border-foreground px-1 text-center';
const ROW_LABEL = cn(CELL, 'font-medium print:py-0');
const LABEL = cn(ROW_LABEL, 'bg-muted');
const HEAD = cn(CELL, 'bg-muted py-2 align-middle font-medium print:py-0.5');

/**
 * The colour of each branch, in the form's order: a band drawn behind the
 * table from the branch's own cell, as high as its rows and across the whole
 * width, so cells merged over several branches show each one's part.
 */
const BAND =
    "relative before:absolute before:-top-[3px] before:bottom-0 before:-inset-x-[100rem] before:-z-10 before:content-['']";
const BAND_COLOURS = [
    'before:bg-category-1',
    'before:bg-category-2',
    'before:bg-category-3',
    'before:bg-category-4',
    'before:bg-category-5',
    'before:bg-category-6',
];

/** A label of the form's footer, with room to write above it. */
function Signature({ label, value }: { label: string; value?: number | null }) {
    return (
        <div className="flex min-w-28 flex-col items-center gap-1">
            <span>{label}</span>
            <span className="flex h-7 w-full items-end justify-center border-b border-dotted border-foreground text-base font-semibold tabular-nums">
                {value}
            </span>
        </div>
    );
}

/**
 * The official envelope form on one landscape A4 page. Its words are the
 * form's own (EnvelopeForm), so it reads right to left in Arabic whatever
 * the interface language is.
 */
export default function Envelopes({ form }: { form: Form }) {
    const { t } = useTranslations();
    const title = t('Envelope summary');
    const branches = form.rows.flatMap((row) => row.branch?.name ?? []);

    return (
        <>
            <Head title={title} />
            <div className="flex flex-col gap-4 p-4 print:p-0">
                <div className="flex flex-wrap items-start justify-between gap-4 print:hidden">
                    <Heading
                        title={title}
                        description={t(
                            'The official form, filled with the numbers entered on the dashboard.',
                        )}
                    />
                    <Button onClick={() => window.print()}>
                        <Printer />
                        {t('Print')}
                    </Button>
                </div>

                {form.missing.length > 0 && (
                    <Alert variant="destructive" className="print:hidden">
                        <AlertTitle>
                            {t(
                                'Some names of the form are not in the settings',
                            )}
                        </AlertTitle>
                        <AlertDescription>
                            {t(
                                'Their cells stay empty until the names match: :names',
                                { names: form.missing.join('، ') },
                            )}
                        </AlertDescription>
                    </Alert>
                )}

                <section
                    dir="rtl"
                    lang="ar"
                    aria-label={form.title}
                    tabIndex={0}
                    data-slot="print-sheet"
                    className="overflow-x-auto rounded-xl border bg-card p-4 text-card-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none print:overflow-visible print:rounded-none print:border-0 print:p-0"
                >
                    <div className="min-w-[68rem] print:min-w-0">
                        <h2 className="mb-3 text-center text-base font-bold print:mb-1 print:text-sm">
                            {form.title} الدور (
                            <bdi> {form.session || '        '} </bdi>) للعام
                            الدراسي (<bdi> {form.year || '        '} </bdi>){' '}
                            {form.department}
                        </h2>

                        <div className="relative isolate overflow-clip">
                            <table className="w-full table-fixed border-collapse border-2 border-foreground text-xs leading-5 print:text-[10px] print:leading-[1.15]">
                                <colgroup>
                                    <col className="w-[6%]" />
                                    <col className="w-[7%]" />
                                    <col className="w-[11%]" />
                                    <col className="w-[5%]" />
                                    <col className="w-[5%]" />
                                    <col className="w-[13%]" />
                                    <col className="w-[11%]" />
                                    <col className="w-[11%]" />
                                    <col className="w-[8%]" />
                                    <col className="w-[8%]" />
                                    <col className="w-[9%]" />
                                    <col className="w-[6%]" />
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th scope="col" className={HEAD}>
                                            رقم واسم المركز
                                        </th>
                                        <th scope="col" className={HEAD}>
                                            الفرع
                                        </th>
                                        <th scope="col" className={HEAD}>
                                            الاختصاص
                                        </th>
                                        {form.columns.map((lines, column) => (
                                            <th
                                                key={column}
                                                scope="col"
                                                className={HEAD}
                                            >
                                                {lines.map((line, index) => (
                                                    <span
                                                        key={index}
                                                        className={cn(
                                                            'block',
                                                            lines.length > 1 &&
                                                                'underline underline-offset-2',
                                                        )}
                                                    >
                                                        {line}
                                                    </span>
                                                ))}
                                            </th>
                                        ))}
                                        <th scope="col" className={HEAD}>
                                            عدد المغلفات والملاحظات
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="print:leading-[1.55]">
                                    {form.rows.map((row, index) => (
                                        <tr
                                            key={index}
                                            // A heavier line where a branch starts.
                                            className={cn(
                                                row.branch &&
                                                    'border-t-3 border-foreground',
                                            )}
                                        >
                                            {index === 0 && (
                                                <td
                                                    rowSpan={form.rows.length}
                                                    className={cn(
                                                        CELL,
                                                        'font-semibold',
                                                    )}
                                                >
                                                    {form.centre.map((name) => (
                                                        <span
                                                            key={name}
                                                            className="block"
                                                        >
                                                            {name}
                                                        </span>
                                                    ))}
                                                </td>
                                            )}
                                            {row.branch && (
                                                <th
                                                    scope="rowgroup"
                                                    rowSpan={row.branch.span}
                                                    className={cn(
                                                        ROW_LABEL,
                                                        BAND,
                                                        BAND_COLOURS[
                                                            branches.indexOf(
                                                                row.branch.name,
                                                            ) %
                                                                BAND_COLOURS.length
                                                        ],
                                                    )}
                                                >
                                                    {row.branch.name}
                                                </th>
                                            )}
                                            <th
                                                scope="row"
                                                className={ROW_LABEL}
                                            >
                                                {row.specialty}
                                            </th>
                                            {row.cells.map((cell) => (
                                                <td
                                                    key={cell.column}
                                                    rowSpan={cell.span}
                                                    className={cn(
                                                        CELL,
                                                        'font-semibold tabular-nums',
                                                    )}
                                                >
                                                    {cell.number}
                                                    {cell.parts.length > 1 && (
                                                        <span
                                                            dir="ltr"
                                                            className="block text-[0.625rem] font-normal text-muted-foreground print:hidden"
                                                        >
                                                            {cell.parts.join(
                                                                ' + ',
                                                            )}
                                                        </span>
                                                    )}
                                                </td>
                                            ))}
                                            {index === 0 && (
                                                <td
                                                    rowSpan={form.rows.length}
                                                    className={cn(
                                                        CELL,
                                                        'font-semibold tabular-nums',
                                                    )}
                                                >
                                                    {form.total}
                                                </td>
                                            )}
                                        </tr>
                                    ))}
                                </tbody>
                                <tfoot className="print:leading-[1.55]">
                                    <tr className="border-t-3 border-foreground">
                                        <th
                                            scope="row"
                                            colSpan={3}
                                            className={cn(LABEL, 'font-bold')}
                                        >
                                            المجموع
                                        </th>
                                        {[
                                            ...form.column_totals,
                                            form.total,
                                        ].map((total, column) => (
                                            <td
                                                key={column}
                                                className={cn(
                                                    CELL,
                                                    'bg-muted font-bold tabular-nums',
                                                )}
                                            >
                                                {total}
                                            </td>
                                        ))}
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <div className="mt-4 flex justify-between gap-6 px-6 text-sm print:mt-1 print:text-xs">
                            <Signature label="اسم المستلم" />
                            <Signature label="عنوان الوظيفة" />
                            <Signature label="التاريخ" />
                            <Signature label="التوقيع" />
                            <Signature
                                label="مجموع الاغلفة"
                                value={form.total}
                            />
                        </div>
                    </div>
                </section>
            </div>
        </>
    );
}

Envelopes.layout = {
    breadcrumbs: [{ title: 'Envelope summary', href: envelopes() }],
};
