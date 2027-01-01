<?php

namespace App\Modules\ExamSettings\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * A named row of the exam settings. The bigint id stays internal; the UUID
 * is what URLs and pages carry.
 *
 * @property int $id
 * @property string $uuid
 * @property string $name
 */
abstract class SettingRecord extends Model
{
    use HasUuids;

    /**
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
