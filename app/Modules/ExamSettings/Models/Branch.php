<?php

namespace App\Modules\ExamSettings\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A branch of vocational study (الفرع).
 *
 * @property int|null $shared_number the one number of all its shared subjects (Subject::isSharedIn)
 */
class Branch extends SettingRecord
{
    protected $table = 'study_branches';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['shared_number' => 'integer'];
    }

    /**
     * @return HasMany<Specialty, $this>
     */
    public function specialties(): HasMany
    {
        return $this->hasMany(Specialty::class);
    }
}
