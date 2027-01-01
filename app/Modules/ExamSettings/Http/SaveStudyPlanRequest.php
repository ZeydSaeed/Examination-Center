<?php

namespace App\Modules\ExamSettings\Http;

use App\Modules\ExamSettings\Models\Branch;
use App\Modules\ExamSettings\Models\SettingRecord;
use App\Modules\ExamSettings\Models\Specialty;
use App\Modules\ExamSettings\Models\Subject;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A branch, a specialty (with its branch) or a subject (with the
 * specialties that teach it); the route says which.
 */
class SaveStudyPlanRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $name = ['required', 'string', 'max:150'];

        return match (true) {
            $this->routeIs('exam-settings.branches.*') => [
                'name' => [...$name, Rule::unique(Branch::class, 'name')->ignore($this->currentId('branch'))],
            ],
            $this->routeIs('exam-settings.specialties.*') => [
                'name' => [...$name, Rule::unique(Specialty::class, 'name')->where('branch_id', $this->branchId())->ignore($this->currentId('specialty'))],
                'branch' => ['required', 'uuid', Rule::exists(Branch::class, 'uuid')],
                'covers_branch' => ['boolean'],
            ],
            default => [
                'name' => [...$name, Rule::unique(Subject::class, 'name')->ignore($this->currentId('subject'))],
                'is_common' => ['boolean'],
                // A common subject belongs to all of them without links.
                'specialties' => [Rule::requiredIf(! $this->boolean('is_common')), 'array', 'max:200'],
                'specialties.*' => ['uuid', Rule::exists(Specialty::class, 'uuid')],
            ],
        };
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => __('Name'), 'branch' => __('Branch'), 'specialties' => __('Specialties')];
    }

    public function name(): string
    {
        return (string) $this->string('name');
    }

    public function branchId(): ?int
    {
        $uuid = $this->input('branch');

        return is_string($uuid) && preg_match('/^[0-9a-f-]{36}$/i', $uuid) === 1
            ? Branch::query()->where('uuid', $uuid)->first()?->id
            : null;
    }

    /**
     * @return list<int>|null null for a common subject: its links are left alone
     */
    public function specialtyIds(): ?array
    {
        if ($this->boolean('is_common')) {
            return null;
        }

        return array_values(Specialty::query()
            ->whereIn('uuid', (array) $this->input('specialties'))
            ->get()
            ->map(fn (Specialty $specialty): int => $specialty->id)
            ->all());
    }

    private function currentId(string $parameter): ?int
    {
        $record = $this->route($parameter);

        return $record instanceof SettingRecord ? $record->id : null;
    }
}
