<?php

namespace App\Modules\ExamSettings\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A specialty of one branch (الاختصاص).
 *
 * @property int $branch_id
 * @property bool $covers_branch its subjects belong to every specialty of the branch
 */
class Specialty extends SettingRecord
{
    protected $table = 'study_specialties';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['covers_branch' => 'boolean'];
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsToMany<Subject, $this>
     */
    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'study_specialty_subject');
    }
}
