<?php

namespace App\Modules\ExamSettings\Application\Actions;

use App\Models\User;
use App\Modules\ExamSettings\Models\Branch;
use App\Modules\ExamSettings\Models\Specialty;
use App\Modules\ExamSettings\Models\Subject;
use App\Platform\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Sets the number of a subject for a specialty; null clears it. The shared
 * subjects of a branch have one number between them, so setting it for one
 * sets it for all of them in every specialty of the branch. Any other
 * subject has a number of its own in each specialty.
 */
class SetSubjectNumber
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(User $actor, Specialty $specialty, Subject $subject, ?int $number): void
    {
        DB::transaction(function () use ($actor, $specialty, $subject, $number): void {
            $branch = Branch::query()->whereKey($specialty->branch_id)->lockForUpdate()->firstOrFail();
            $subject = Subject::query()->whereKey($subject->id)->lockForUpdate()->firstOrFail();
            $shared = $subject->isSharedIn($branch);
            $previous = $shared ? $branch->shared_number : $subject->ownNumberIn($specialty);

            if ($previous === $number) {
                return;
            }

            if ($shared) {
                $branch->forceFill(['shared_number' => $number])->save();
            } elseif ($number === null) {
                $subject->numberedSpecialties()->detach($specialty->id);
            } else {
                $subject->numberedSpecialties()->syncWithoutDetaching([$specialty->id => ['number' => $number]]);
            }

            $this->audit->record(
                'exam_settings.updated',
                $subject,
                $shared ? ['branch' => $branch->name, 'for_shared_subjects' => true] : ['branch' => $branch->name, 'specialty' => $specialty->name],
                ['number' => ['from' => $previous, 'to' => $number]],
                actor: $actor,
            );
        });
    }
}
