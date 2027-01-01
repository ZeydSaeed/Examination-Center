<?php

namespace App\Modules\ExamSettings\Application\Queries;

use App\Modules\ExamSettings\Contracts\StudyPlan;
use App\Modules\ExamSettings\Models\Branch;
use App\Modules\ExamSettings\Models\Specialty;
use App\Modules\ExamSettings\Models\Subject;
use Illuminate\Support\Facades\DB;

/** The plan is small, so pages receive all of it and filter in the browser. */
class StudyPlanQuery implements StudyPlan
{
    public function all(): array
    {
        $branches = Branch::query()->with('specialties')->orderBy('id')->get();
        $own = $this->ownNumbers();

        return [
            'branches' => array_values($branches
                ->map(fn (Branch $branch): array => ['uuid' => $branch->uuid, 'name' => $branch->name, 'shared_number' => $branch->shared_number])
                ->all()),
            'specialties' => array_values(Specialty::query()->with('branch')->orderBy('branch_id')->orderBy('id')->get()
                ->map(fn (Specialty $specialty): array => [
                    'uuid' => $specialty->uuid,
                    'name' => $specialty->name,
                    'branch' => $specialty->branch?->uuid,
                    'covers_branch' => $specialty->covers_branch,
                ])
                ->all()),
            'subjects' => array_values(Subject::query()->with('specialties')->orderByDesc('is_common')->orderBy('id')->get()
                ->map(fn (Subject $subject): array => [
                    'uuid' => $subject->uuid,
                    'name' => $subject->name,
                    'specialties' => array_values($subject->specialties->map(fn (Specialty $specialty): string => $specialty->uuid)->all()),
                    'is_common' => $subject->is_common,
                    'shared_in' => array_values($branches->filter(fn (Branch $branch): bool => $subject->isSharedIn($branch))->map(fn (Branch $branch): string => $branch->uuid)->all()),
                    'numbers' => $own[$subject->id] ?? [],
                ])
                ->all()),
        ];
    }

    /**
     * @return array<int, array<string, int>> subject id => specialty UUID => number
     */
    private function ownNumbers(): array
    {
        $numbers = [];

        foreach (DB::table('study_specialty_subject_numbers')
            ->join('study_specialties', 'study_specialties.id', '=', 'specialty_id')
            ->get(['subject_id', 'study_specialties.uuid', 'number']) as $row) {
            $numbers[(int) $row->subject_id][(string) $row->uuid] = (int) $row->number;
        }

        return $numbers;
    }
}
