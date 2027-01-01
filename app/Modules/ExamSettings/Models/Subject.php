<?php

namespace App\Modules\ExamSettings\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A subject (المادة), stored once and shared by every specialty that
 * teaches it.
 *
 * @property bool $is_common belongs to every branch and specialty, whatever its links
 */
class Subject extends SettingRecord
{
    protected $table = 'study_subjects';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_common' => 'boolean'];
    }

    /**
     * @return BelongsToMany<Specialty, $this>
     */
    public function specialties(): BelongsToMany
    {
        return $this->belongsToMany(Specialty::class, 'study_specialty_subject');
    }
}
