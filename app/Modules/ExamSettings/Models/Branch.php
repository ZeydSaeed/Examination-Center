<?php

namespace App\Modules\ExamSettings\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A branch of vocational study (الفرع).
 */
class Branch extends SettingRecord
{
    protected $table = 'study_branches';

    /**
     * @return HasMany<Specialty, $this>
     */
    public function specialties(): HasMany
    {
        return $this->hasMany(Specialty::class);
    }
}
