<?php

namespace App\Modules\ExamSettings\Models;

use App\Modules\ExamSettings\Domain\SettingList;

/**
 * An entry of one of the simple lists (SettingList).
 *
 * @property SettingList $list
 * @property bool $is_selected
 */
class ListItem extends SettingRecord
{
    protected $table = 'exam_setting_items';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['list' => SettingList::class, 'is_selected' => 'boolean'];
    }
}
