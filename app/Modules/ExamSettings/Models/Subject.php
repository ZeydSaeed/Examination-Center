<?php

namespace App\Modules\ExamSettings\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;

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

    /**
     * The specialties it has a number of its own in (on the pivot).
     *
     * @return BelongsToMany<Specialty, $this>
     */
    public function numberedSpecialties(): BelongsToMany
    {
        return $this->belongsToMany(Specialty::class, 'study_specialty_subject_numbers')->withPivot('number')->withTimestamps();
    }

    public function ownNumberIn(Specialty $specialty): ?int
    {
        $number = DB::table('study_specialty_subject_numbers')
            ->where('specialty_id', $specialty->id)
            ->where('subject_id', $this->id)
            ->value('number');

        return is_numeric($number) ? (int) $number : null;
    }

    /**
     * Whether the branch's specialties sit it together, so that it takes the
     * branch's shared number: the merged cells of the envelope form. It is a
     * common subject, or several specialties of the branch are linked to it,
     * or the whole branch studies it along with another branch. What a
     * branch's specialties each study alone, such as industrial drawing, is
     * not shared although all of them have it.
     */
    public function isSharedIn(Branch $branch): bool
    {
        if ($this->is_common) {
            return true;
        }

        $this->loadMissing('specialties');
        $branch->loadMissing('specialties');
        $here = $this->specialties->where('branch_id', $branch->id);

        if ($here->where('covers_branch', false)->count() > 1) {
            return true;
        }

        $wholeBranch = $here->contains('covers_branch', true)
            || ($here->isNotEmpty() && $branch->specialties->count() === 1);

        return $wholeBranch && $this->specialties->where('branch_id', '!=', $branch->id)->isNotEmpty();
    }

    /** By itself, as a common subject, or through an entry for its whole branch. */
    public function isStudiedBy(Specialty $specialty): bool
    {
        $this->loadMissing('specialties');

        return $this->is_common || $this->specialties->contains(fn (Specialty $linked): bool => $linked->id === $specialty->id
            || ($linked->covers_branch && $linked->branch_id === $specialty->branch_id));
    }
}
