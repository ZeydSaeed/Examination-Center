<?php

namespace App\Modules\ExamSettings\Application\Actions;

use App\Models\User;
use App\Modules\ExamSettings\Models\SettingRecord;
use App\Modules\ExamSettings\Models\Subject;
use App\Platform\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Adds or changes one entry of the exam settings. For a subject, also sets
 * the specialties that teach it.
 */
class SaveRecord
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<int>|null  $specialtyIds  subjects only; null leaves them alone
     */
    public function handle(User $actor, SettingRecord $record, array $attributes, ?array $specialtyIds = null): void
    {
        DB::transaction(function () use ($actor, $record, $attributes, $specialtyIds): void {
            if ($record->exists) {
                $record = $record->newQuery()->whereKey($record->id)->lockForUpdate()->firstOrFail();
            }

            $record->forceFill($attributes);
            $isNew = ! $record->exists;
            $changes = $isNew ? [] : AuditLogger::changesOf($record, array_keys($attributes));
            $record->save();

            $links = $record instanceof Subject && $specialtyIds !== null
                ? $record->specialties()->sync($specialtyIds)
                : ['attached' => [], 'detached' => []];
            $relinked = $links['attached'] !== [] || $links['detached'] !== [];

            if ($isNew) {
                $this->audit->record('exam_settings.created', $record, ['name' => $record->name], actor: $actor);
            } elseif ($changes !== [] || $relinked) {
                $this->audit->record('exam_settings.updated', $record, $relinked ? [
                    'specialties_added' => count($links['attached']),
                    'specialties_removed' => count($links['detached']),
                ] : [], $changes, actor: $actor);
            }
        });
    }
}
