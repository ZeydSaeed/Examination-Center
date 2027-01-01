<?php

namespace App\Modules\ExamSettings\Application\Actions;

use App\Models\User;
use App\Modules\ExamSettings\Models\Branch;
use App\Modules\ExamSettings\Models\SettingRecord;
use App\Platform\Audit\AuditLogger;
use App\Platform\Exceptions\DomainRuleViolation;
use Illuminate\Support\Facades\DB;

/**
 * Deletes one entry of the exam settings. A branch that still has
 * specialties is refused, so one click never removes a whole branch's plan.
 * Deleting a specialty or a subject removes only the links between them.
 */
class DeleteRecord
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(User $actor, SettingRecord $record): void
    {
        DB::transaction(function () use ($actor, $record): void {
            $locked = $record->newQuery()->whereKey($record->id)->lockForUpdate()->firstOrFail();

            if ($locked instanceof Branch && $locked->specialties()->exists()) {
                throw new DomainRuleViolation(__('This branch still has specialties. Delete or move them first.'), 'name');
            }

            $locked->delete();
            $this->audit->record('exam_settings.deleted', $locked, ['name' => $locked->name], actor: $actor);
        });
    }
}
