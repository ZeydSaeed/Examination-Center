<?php

namespace App\Modules\ExamSettings\Application\Queries;

use App\Modules\ExamSettings\Contracts\StudyPlan;
use App\Modules\ExamSettings\Domain\EnvelopeForm;
use App\Modules\ExamSettings\Domain\SettingList;
use App\Modules\ExamSettings\Models\ListItem;

/**
 * The official envelope form filled with the numbers of the dashboard. A
 * merged cell has the shared number of its branch, or the sum where it spans
 * several; any other cell has its specialty's own. The total counts every
 * cell once.
 */
class EnvelopeListQuery
{
    public function __construct(private readonly StudyPlan $plan) {}

    /**
     * @return array{
     *     title: string, department: string, session: string, year: string, centre: list<string>,
     *     columns: list<list<string>>,
     *     rows: list<array{branch: array{name: string, span: int}|null, specialty: string, cells: list<array{column: int, span: int, number: int|null, parts: list<int>}>}>,
     *     column_totals: list<int|null>, total: int|null, missing: list<string>,
     * }
     */
    public function get(): array
    {
        $plan = $this->plan->all();
        $branches = array_column($plan['branches'], null, 'name');
        $subjects = array_column($plan['subjects'], null, 'name');
        $specialties = [];

        foreach ($plan['specialties'] as $specialty) {
            $specialties[$specialty['branch'] ?? ''][$this->plain($specialty['name'])] = $specialty['uuid'];
        }

        $missing = [];
        /** The plan's branch and specialty of each row. */
        $studiers = [];

        foreach (EnvelopeForm::BRANCHES as [, $branch, $names]) {
            $uuid = $branches[$branch]['uuid'] ?? '';

            if ($uuid === '') {
                $missing[] = $branch;
            }

            foreach ($names as $name) {
                $specialty = $specialties[$uuid][$this->plain($name)] ?? '';

                if ($uuid !== '' && $specialty === '') {
                    $missing[] = $name;
                }

                $studiers[] = ['branch' => $branch, 'uuid' => $uuid, 'specialty' => $specialty];
            }
        }

        $cellsOf = [];
        $columnTotals = [];

        foreach (EnvelopeForm::COLUMNS as $column => [, $cells]) {
            $row = 0;
            $entered = [];

            foreach ($cells as [$span, $name]) {
                $subject = $name === null ? null : ($subjects[$name] ?? null);

                if ($name !== null && $subject === null) {
                    $missing[] = $name;
                }

                $parts = [];

                foreach (array_slice($studiers, $row, $span) as $studier) {
                    if ($subject === null) {
                        continue;
                    }

                    // The branch's number once, or one for each specialty.
                    $shared = in_array($studier['uuid'], $subject['shared_in'], true);
                    $number = $shared
                        ? ($branches[$studier['branch']]['shared_number'] ?? null)
                        : ($subject['numbers'][$studier['specialty']] ?? null);

                    if ($number !== null) {
                        $parts[$shared ? $studier['uuid'] : $studier['specialty']] = $number;
                    }
                }

                $parts = array_values($parts);
                $entered = [...$entered, ...$parts];
                $cellsOf[$row][] = [
                    'column' => $column,
                    'span' => $span,
                    'number' => $parts === [] ? null : array_sum($parts),
                    'parts' => $parts,
                ];
                $row += $span;
            }

            $columnTotals[] = $entered === [] ? null : array_sum($entered);
        }

        $rows = [];

        foreach (EnvelopeForm::BRANCHES as [$label, , $names]) {
            foreach (array_keys($names) as $index => $specialty) {
                $rows[] = [
                    'branch' => $index === 0 ? ['name' => $label, 'span' => count($names)] : null,
                    'specialty' => $specialty,
                    'cells' => $cellsOf[count($rows)] ?? [],
                ];
            }
        }

        $totals = array_filter($columnTotals, fn (?int $total): bool => $total !== null);

        return [
            'title' => EnvelopeForm::TITLE,
            'department' => EnvelopeForm::DEPARTMENT,
            'session' => implode('، ', $this->chosen(SettingList::ExamSessions)),
            'year' => implode('، ', $this->chosen(SettingList::AcademicYears)),
            'centre' => [...$this->chosen(SettingList::CenterNumbers), ...$this->chosen(SettingList::ExamCenters)],
            'columns' => array_column(EnvelopeForm::COLUMNS, 0),
            'rows' => $rows,
            'column_totals' => $columnTotals,
            'total' => $totals === [] ? null : array_sum($totals),
            'missing' => array_values(array_unique($missing)),
        ];
    }

    /** Spelling differences of hamza, alef maksura and ta marbuta aside. */
    private function plain(string $name): string
    {
        return strtr($name, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه']);
    }

    /**
     * The ticked entries of a list; the only entry counts as ticked.
     *
     * @return list<string>
     */
    private function chosen(SettingList $list): array
    {
        $items = ListItem::query()->where('list', $list)->orderBy('id')->get();
        $chosen = $items->count() === 1 ? $items : $items->where('is_selected', true);

        return array_values($chosen->map(fn (ListItem $item): string => $item->name)->all());
    }
}
